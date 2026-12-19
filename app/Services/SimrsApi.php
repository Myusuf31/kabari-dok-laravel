<?php

namespace App\Services;

use App\Exceptions\GalatKabari;
use App\Support\Kueri;
use App\Support\Teks;
use App\Support\Waktu;

/**
 * Adaptor SIMRS lewat API (nyata, hanya membaca): poli, dokter, jadwal, izin dokter, registrasi rawat jalan.
 * Untuk demo sumbernya SIMRS Khanza SIMULASI; untuk SIMRS vendor cukup ganti alamat API, token, dan pemetaan data.
 */
class SimrsApi
{
    public const HARI = ['SENIN' => 1, 'SELASA' => 2, 'RABU' => 3, 'KAMIS' => 4, 'JUMAT' => 5, 'SABTU' => 6, 'AKHAD' => 0, 'MINGGU' => 0];
    public const INTERVAL_DTK = 60;

    public static function aktif(): bool { return Pengaturan::ambil('SIMRS_API_AKTIF') === '1' && Pengaturan::ambil('SIMRS_API_URL') !== ''; }

    /** Panggil API SIMRS. Melempar HttpError(502) dengan pesan jelas bila gagal. */
    public static function ambil(string $r, array $q = [], ?string $url = null, ?string $token = null): array {
        $url = $url ?? Pengaturan::ambil('SIMRS_API_URL'); $token = $token ?? Pengaturan::ambil('SIMRS_API_TOKEN');
        if ($url === '') throw new GalatKabari(400, 'Alamat API SIMRS belum diisi.');
        if (!preg_match('~^https?://~i', $url)) throw new GalatKabari(400, 'Alamat API harus diawali http:// atau https://');
        $full = $url . (strpos($url, '?') === false ? '?' : '&') . http_build_query(['r' => $r] + $q);
        $ch = curl_init($full);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => ['X-Token: ' . $token, 'Accept: application/json', 'User-Agent: KABARI-DOK/1.0']]);
        $body = curl_exec($ch); $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch);
        curl_close($ch);
        if ($body === false) throw new GalatKabari(502, 'SIMRS tidak dapat dihubungi: ' . $err);
        $j = json_decode((string) $body, true);
        if (!is_array($j) || !isset($j['metadata'])) throw new GalatKabari(502, "Jawaban SIMRS tidak dikenali (HTTP $code).");
        if ((int) $j['metadata']['code'] !== 200) throw new GalatKabari(502, 'SIMRS menolak: ' . ($j['metadata']['message'] ?? "kode {$j['metadata']['code']}"));
        return is_array($j['response']) ? $j['response'] : [];
    }

    public static function normNama(string $s): string {
        $s = mb_strtolower($s);
        $s = preg_replace('/\b(poli|klinik|poliklinik)\b/u', '', $s);
        return preg_replace('/[^a-z0-9]/', '', $s);
    }

    /** Sinkronisasi penuh. Mengembalikan ringkasan; dicatat di simrs_log. */
    public static function sinkron(string $oleh): array {
        $mulai = microtime(true);
        $res = ['poli_baru_dipetakan' => 0, 'dokter_baru_dipetakan' => 0, 'dokter_tak_dikenal' => [], 'jadwal_berubah' => [], 'izin_diterapkan' => [], 'izin_dilewati' => [],
            'registrasi_masuk' => 0, 'registrasi_batal' => 0, 'registrasi_dilewati' => [], 'pasien_tanpa_wa' => 0];
        try {
            // 1. poliklinik
            $poliK = self::ambil('poliklinik')['list'] ?? [];
            $poliKabari = Kueri::semua('SELECT id, nama, kode_simrs FROM poli');
            foreach ($poliK as $p) {
                if (Kueri::nilai('SELECT 1 FROM poli WHERE kode_simrs = ?', [$p['kd_poli']])) continue;
                foreach ($poliKabari as $pk) if (!$pk['kode_simrs'] && self::normNama($pk['nama']) === self::normNama($p['nm_poli'])) {
                    Kueri::jalankan('UPDATE poli SET kode_simrs = ? WHERE id = ?', [$p['kd_poli'], $pk['id']]); $res['poli_baru_dipetakan']++; break;
                }
            }
            // 2. dokter
            $dokK = self::ambil('dokter')['list'] ?? [];
            $peta = [];
            foreach ($dokK as $d) {
                $id = Kueri::nilai('SELECT id FROM dokter WHERE kode_simrs = ?', [$d['kd_dokter']]);
                if (!$id) {
                    foreach (Kueri::semua('SELECT id, nama FROM dokter WHERE kode_simrs IS NULL OR kode_simrs = \'\'') as $dk) if (self::normNama($dk['nama']) === self::normNama($d['nm_dokter'])) {
                        Kueri::jalankan('UPDATE dokter SET kode_simrs = ? WHERE id = ?', [$d['kd_dokter'], $dk['id']]); $id = $dk['id']; $res['dokter_baru_dipetakan']++; break;
                    }
                }
                if ($id) $peta[$d['kd_dokter']] = (int) $id; else $res['dokter_tak_dikenal'][] = $d['kd_dokter'] . ' ' . $d['nm_dokter'];
            }
            // 3. jadwal mingguan
            $jadK = [];
            foreach (self::ambil('jadwal')['list'] ?? [] as $j) {
                if (!isset($peta[$j['kd_dokter']]) || !isset(self::HARI[strtoupper($j['hari_kerja'])])) continue;
                $jadK[$peta[$j['kd_dokter']]][self::HARI[strtoupper($j['hari_kerja'])]][] = substr($j['jam_mulai'], 0, 5) . '-' . substr($j['jam_selesai'], 0, 5);
            }
            foreach ($jadK as $did => $perHari) {
                $lama = [];
                foreach (Kueri::semua('SELECT hari, jam_mulai, jam_selesai FROM jadwal WHERE dokter_id = ? ORDER BY hari, jam_mulai', [$did]) as $j) $lama[(int) $j['hari']][] = $j['jam_mulai'] . '-' . $j['jam_selesai'];
                $baru = $perHari; foreach ($baru as &$x) sort($x); unset($x); ksort($baru); ksort($lama);
                if ($baru == $lama) continue;
                $teks = []; foreach ($baru as $h => $r) $teks[$h] = implode(', ', $r);
                KelolaDokter::simpanJadwal($did, $teks);
                $s = KelolaDokter::sinkronSesi($did);
                $res['jadwal_berubah'][] = (string) Kueri::nilai('SELECT nama FROM dokter WHERE id = ?', [$did]) . ($s['berpasien_tidak_cocok'] ? " ({$s['berpasien_tidak_cocok']} sesi berpasien perlu ditangani)" : '');
            }
            // 4. izin / perubahan praktik harian
            $sejak = (int) Pengaturan::ambil('SIMRS_IZIN_TERAKHIR', '0');
            foreach (self::ambil('izin', ['sejak_id' => $sejak])['list'] ?? [] as $iz) {
                $sejak = max($sejak, (int) $iz['id']);
                $did = $peta[$iz['kd_dokter']] ?? null;
                $nama = $did ? (string) Kueri::nilai('SELECT nama FROM dokter WHERE id = ?', [$did]) : $iz['kd_dokter'];
                $sesi = $did ? Kueri::satu("SELECT id FROM sesi WHERE dokter_id = ? AND tanggal = ? AND status NOT IN ('BATAL','SELESAI') ORDER BY jam_mulai LIMIT 1", [$did, $iz['tanggal']]) : null;
                if (!$sesi) { $res['izin_dilewati'][] = "$nama {$iz['tanggal']}: tidak ada sesi aktif"; continue; }
                try {
                    $jenis = $iz['jenis'] === 'BATAL' ? 'BATAL' : 'TERLAMBAT';
                    $r = OperasionalPoli::ubahStatusSesi((int) $sesi['id'], $jenis, ['delay' => (int) $iz['menit'], 'catatan' => (string) ($iz['keterangan'] ?? ''), 'via' => 'SIMRS', 'simrs_id' => (int) $iz['id']], 'SIMRS', 'SIMRS');
                    $res['izin_diterapkan'][] = $r['pesan'];
                } catch (GalatKabari $e) { $res['izin_dilewati'][] = "$nama {$iz['tanggal']}: " . $e->getMessage(); }
            }
            Kueri::jalankan('INSERT INTO pengaturan (kunci, nilai) VALUES (\'SIMRS_IZIN_TERAKHIR\', ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)', [(string) $sejak]);
            // 5. registrasi rawat jalan hari ini s.d. 2 hari ke depan
            $hari = Waktu::tanggal(Waktu::sekarang());
            foreach (self::ambil('registrasi', ['dari' => $hari, 'sampai' => Waktu::tambahHari($hari, 2)])['list'] ?? [] as $rg) {
                $ref = 'KHZ:' . $rg['no_rawat'];
                $ada = Kueri::satu('SELECT id, status FROM kunjungan WHERE ref_simrs = ?', [$ref]);
                if (strcasecmp((string) $rg['stts'], 'Batal') === 0) {
                    if ($ada && $ada['status'] === 'TERDAFTAR') { Kueri::jalankan("UPDATE kunjungan SET status = 'BATAL' WHERE id = ?", [$ada['id']]); $res['registrasi_batal']++; }
                    continue;
                }
                if ($ada) continue;
                $did = $peta[$rg['kd_dokter']] ?? null;
                $sesi = $did ? Kueri::satu("SELECT id FROM sesi WHERE dokter_id = ? AND tanggal = ? AND status NOT IN ('BATAL','SELESAI') ORDER BY jam_mulai LIMIT 1", [$did, $rg['tgl_registrasi']]) : null;
                if (!$sesi) { $res['registrasi_dilewati'][] = "{$rg['no_rawat']} ({$rg['nm_pasien']}): sesi dokter tidak ditemukan"; continue; }
                if (strlen(Teks::normWa($rg['no_tlp'] ?? '')) < 10) { $res['registrasi_dilewati'][] = "{$rg['no_rawat']} ({$rg['nm_pasien']}): nomor telepon tidak valid"; continue; }
                $setuju = !empty($rg['setuju_wa']);
                $jenis = ($rg['kd_pj'] ?? '') === 'BPJ' ? 'BPJS' : 'UMUM';
                Antrean::simpanPendaftaran((int) $sesi['id'], (string) $rg['nm_pasien'], (string) $rg['no_tlp'], 'SIMRS', null, $jenis, null, $jenis === 'BPJS' ? 'DARI_SIMRS' : null, $setuju, $ref);
                Antrean::hitungUlang((int) $sesi['id']);
                $res['registrasi_masuk']++;
                if (!$setuju && !(int) Kueri::nilai('SELECT consent FROM pasien WHERE no_wa = ?', [Teks::normWa($rg['no_tlp'])])) $res['pasien_tanpa_wa']++;
            }
            $res['durasi_ms'] = (int) round((microtime(true) - $mulai) * 1000);
            $ringkas = sprintf('Sinkron API: %d jadwal berubah, %d izin diterapkan, %d registrasi masuk, %d dibatalkan%s%s',
                count($res['jadwal_berubah']), count($res['izin_diterapkan']), $res['registrasi_masuk'], $res['registrasi_batal'],
                $res['dokter_tak_dikenal'] ? ', ' . count($res['dokter_tak_dikenal']) . ' dokter tak dikenal' : '', $res['pasien_tanpa_wa'] ? ", {$res['pasien_tanpa_wa']} pasien tanpa persetujuan WA" : '');
            SimrsCsv::log('SINKRON_API', $ringkas, $oleh, true);
            if ($res['jadwal_berubah'] || $res['izin_diterapkan'] || $res['registrasi_masuk']) Audit::catat($oleh, 'SIMRS_SINKRON', 'simrs', null, ['ringkas' => $ringkas]);
            $res['ok'] = true; $res['ringkas'] = $ringkas;
        } catch (GalatKabari $e) {
            SimrsCsv::log('SINKRON_API', 'Gagal: ' . $e->getMessage(), $oleh, false);
            $res['ok'] = false; $res['ringkas'] = 'Gagal: ' . $e->getMessage();
        }
        $simpan = $res; unset($simpan['izin_dilewati'], $simpan['registrasi_dilewati']);
        Kueri::jalankan("INSERT INTO pengaturan (kunci, nilai) VALUES ('SIMRS_SYNC_HASIL', ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)", [json_encode($res + ['jam' => Waktu::jam(Waktu::sekarang()), 'tanggal' => Waktu::tanggal(Waktu::sekarang())], JSON_UNESCAPED_UNICODE)]);
        return $res;
    }

    /** Sinkron otomatis "malas": dipanggil dari polling dasbor staf & cron; berjalan paling sering tiap SIMRS_SYNC_INTERVAL_DTK (waktu nyata). */
    public static function sinkronOtomatis(): ?array {
        if (!self::aktif()) return null;
        $nyata = (int) (microtime(true) * 1000);
        $terakhir = (int) Pengaturan::ambil('SIMRS_SYNC_TERAKHIR', '0');
        if ($nyata - $terakhir < self::INTERVAL_DTK * 1000) return null;
        // kunci sederhana: hanya satu proses yang berhasil memajukan cap waktu
        $n = Kueri::ubah("UPDATE pengaturan SET nilai = ? WHERE kunci = 'SIMRS_SYNC_TERAKHIR' AND nilai = ?", [(string) $nyata, (string) $terakhir]);
        if (!$n) { if (Kueri::nilai("SELECT 1 FROM pengaturan WHERE kunci = 'SIMRS_SYNC_TERAKHIR'")) return null; Kueri::jalankan("INSERT IGNORE INTO pengaturan (kunci, nilai) VALUES ('SIMRS_SYNC_TERAKHIR', ?)", [(string) $nyata]); }
        return self::sinkron('otomatis');
    }
}
