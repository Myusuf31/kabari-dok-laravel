<?php

namespace App\Services;

use App\Exceptions\GalatKabari;
use App\Support\Kueri;
use App\Support\Waktu;

/**
 * Jadwal ulang mandiri lewat tautan sekali pakai.
 */
class JadwalUlang
{
    public static function buatToken(int $kunjunganId): string {
        $t = bin2hex(random_bytes(16));
        Kueri::jalankan('INSERT INTO reschedule_token (token, kunjungan_id, exp) VALUES (?, ?, ?)', [$t, $kunjunganId, Waktu::sekarang() + config('kabari.token_ttl_h') * 3600000]);
        return $t;
    }

    // ---------- jadwal ulang mandiri (tautan sekali pakai) ----------
    public static function cekToken(string $t): array {
        $tk = preg_match('/^[a-f0-9]{32}$/', $t) ? Kueri::satu('SELECT * FROM reschedule_token WHERE token = ?', [$t]) : null;
        if (!$tk) throw new GalatKabari(404, 'Tautan tidak dikenal.');
        if ($tk['dipakai']) throw new GalatKabari(410, 'Tautan ini sudah dipakai. Cek tiket Anda untuk jadwal terbaru.');
        if ((int) $tk['exp'] < Waktu::sekarang()) throw new GalatKabari(410, 'Tautan sudah kedaluwarsa. Hubungi admisi untuk jadwal pengganti.');
        return $tk;
    }

    /** Opsi sesi pengganti: dokter yang sama dulu, lalu dokter lain di klinik yang sama (7 hari ke depan). */
    public static function opsi(array $lama): array {
        $today = Waktu::tanggal(Waktu::sekarang());
        $rows = Antrean::cariSesi("s.poli_id = ? AND s.id <> ? AND s.tanggal BETWEEN ? AND ? AND s.status NOT IN ('BATAL','SELESAI') AND s.tutup = 0",
            [$lama['poli_id'], $lama['id'], $today, Waktu::tambahHari($today, Antrean::MAKS_HARI_DAFTAR)]);
        $o = [];
        foreach ($rows as $s) {
            if (Waktu::keMs($s['tanggal'], $s['jam_selesai']) <= Waktu::sekarang() + 1800000) continue;
            $s['label_tanggal'] = Waktu::indo($s['tanggal']);
            $s['dokter_sama'] = (int) $s['dokter_id'] === (int) $lama['dokter_id'];
            $s['estimasi_daftar'] = Waktu::jam(Antrean::estimasiPendaftarBaru(Antrean::sesiLengkap((int) $s['id'])));
            $o[] = $s;
        }
        usort($o, fn($a, $b) => [!$a['dokter_sama'], $a['tanggal'], $a['jam_mulai']] <=> [!$b['dokter_sama'], $b['tanggal'], $b['jam_mulai']]);
        return array_slice($o, 0, 10);
    }

    public static function jalankan(string $token, int $sesiBaru): array {
        $tk = self::cekToken($token);
        $k = Kueri::satu('SELECT k.*, p.nama, p.no_wa FROM kunjungan k JOIN pasien p ON p.id = k.pasien_id WHERE k.id = ?', [$tk['kunjungan_id']]);
        $lama = Antrean::sesiLengkap((int) $k['sesi_id']);
        $valid = array_column(self::opsi($lama), 'id');
        if (!in_array($sesiBaru, array_map('intval', $valid), true)) throw new GalatKabari(409, 'Sesi itu tidak tersedia lagi. Pilih sesi lain.');
        $r = Antrean::daftar(['sesiId' => $sesiBaru, 'nama' => $k['nama'], 'noWa' => $k['no_wa'], 'consent' => true, 'sumber' => 'ONLINE', 'aktor' => 'PASIEN', 'silent' => true, 'gantiKunjungan' => (int) $k['id'],
            'profil' => ['pasienId' => (int) $k['pasien_id'], 'jenis_pasien' => $k['jenis_pasien']]]);
        Kueri::jalankan("UPDATE kunjungan SET status = 'DIJADWAL_ULANG', respons = 'RESCHEDULE', pindah_ke = ? WHERE id = ?", [$r['kunjungan']['id'], $k['id']]);
        Kueri::jalankan('UPDATE reschedule_token SET dipakai = ? WHERE token = ?', [Waktu::sekarang(), $tk['token']]);
        Antrean::hitungUlang((int) $k['sesi_id']);
        $s = Antrean::sesiLengkap((int) $r['kunjungan']['sesi_id']);
        Notifikasi::kirim(['tujuan' => 'PASIEN', 'noWa' => $k['no_wa'], 'template' => 'RESCHEDULE_OK', 'sesiId' => (int) $s['id'], 'kunjunganId' => (int) $r['kunjungan']['id'],
            'isi' => "Jadwal baru Anda sudah tercatat.\n{$s['dokter']}, Poli {$s['poli']}\n" . Waktu::indo($s['tanggal']) . ", praktik {$s['jam_mulai']} WIB\nNomor antrean: {$r['kunjungan']['label']}\nPerkiraan dilayani: ±" .
                Waktu::jam((int) $r['kunjungan']['estimasi']) . " WIB\nKode booking: {$r['kunjungan']['kode']}"]);
        Audit::catat('PASIEN', 'RESCHEDULE', 'kunjungan', (int) $k['id'], ['ke' => (int) $r['kunjungan']['id']]);
        return ['kunjungan' => $r['kunjungan'], 'sesi' => $s];
    }
}
