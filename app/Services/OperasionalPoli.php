<?php

namespace App\Services;

use App\Exceptions\GalatKabari;
use App\Support\Kueri;
use App\Support\Teks;
use App\Support\Waktu;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Operasional poli: ubah status sesi, kabari pasien, panggil antrean, akhiri sesi.
 */
class OperasionalPoli
{
    public static function ubahStatusSesi(int $sesiId, string $jenis, array $payload, string $sumber, string $aktor): array {
        $s = Antrean::sesiLengkap($sesiId);
        if (!$s) throw new GalatKabari(404, 'Sesi tidak ditemukan.');
        if (in_array($s['status'], ['BATAL', 'SELESAI'], true)) throw new GalatKabari(409, 'Sesi ini sudah ' . mb_strtolower(Antrean::LABEL_STATUS[$s['status']]) . '.');

        if ($jenis === 'KONFIRMASI_HADIR') {
            Kueri::jalankan("UPDATE sesi SET status = 'TERKONFIRMASI' WHERE id = ?", [$sesiId]);
        } elseif ($jenis === 'TERLAMBAT') {
            $d = max(5, min(240, (int) ($payload['delay'] ?? 15)));
            Kueri::jalankan("UPDATE sesi SET status = CASE WHEN status = 'BERLANGSUNG' THEN status ELSE 'TERLAMBAT' END, delay = ? WHERE id = ?", [$d, $sesiId]);
            $payload['delay'] = $d;
        } elseif ($jenis === 'BATAL') {
            Kueri::jalankan("UPDATE sesi SET status = 'BATAL' WHERE id = ?", [$sesiId]);
        } elseif ($jenis === 'TUTUP_PENDAFTARAN') {
            Kueri::jalankan('UPDATE sesi SET tutup = 1 WHERE id = ?', [$sesiId]);
        } else {
            throw new GalatKabari(400, 'Jenis perubahan tidak dikenal.');
        }

        $eventId = Kueri::jalankan('INSERT INTO perubahan (sesi_id, jenis, sumber, oleh, payload, dibuat) VALUES (?, ?, ?, ?, ?, ?)',
            [$sesiId, $jenis, $sumber, $aktor, json_encode($payload), Waktu::sekarang()]);
        Audit::catat($aktor, 'SESI_' . $jenis, 'sesi', $sesiId, $payload);
        if ($jenis === 'TERLAMBAT') Antrean::hitungUlang($sesiId);

        $terdampak = in_array($jenis, ['TERLAMBAT', 'BATAL'], true) ? self::kabariPasien($eventId) : 0;
        $pesan = [
            'KONFIRMASI_HADIR' => "{$s['dokter']} konfirmasi hadir ({$s['tanggal']}, {$s['jam_mulai']}).",
            'TERLAMBAT' => "{$s['dokter']} terlambat ±" . ($payload['delay'] ?? 0) . " menit. {$terdampak} pasien sedang diberi tahu.",
            'BATAL' => "{$s['dokter']} membatalkan praktik {$s['tanggal']}, {$s['jam_mulai']}. {$terdampak} pasien sedang diberi tahu.",
            'TUTUP_PENDAFTARAN' => "Pendaftaran sesi {$s['dokter']} ({$s['jam_mulai']}) ditutup.",
        ][$jenis];
        Notifikasi::keStaf('ADMISI', (int) $s['poli_id'], $jenis, $pesan, $eventId);
        Notifikasi::keStaf('PERAWAT_POLI', (int) $s['poli_id'], $jenis, $pesan, $eventId);
        return ['eventId' => $eventId, 'terdampak' => $terdampak, 'pesan' => $pesan];
    }

    /** Kirim kabar ke semua pasien TERDAFTAR pada sesi yang berubah (terlambat/batal) — tombol balasan WA. */
    public static function kabariPasien(int $eventId): int {
        $ev = Kueri::satu('SELECT * FROM perubahan WHERE id = ?', [$eventId]);
        $s = Antrean::sesiLengkap((int) $ev['sesi_id']);
        $pl = json_decode($ev['payload'] ?: '{}', true) ?: [];
        $mulai = Waktu::keMs($s['tanggal'], $s['jam_mulai']);
        $menit = ($mulai - Waktu::sekarang()) < 2 * 3600000 ? config('kabari.patient_timeout_urgent_min') : config('kabari.patient_timeout_min');
        $batas = Waktu::sekarang() + $menit * 60000;
        $targets = Kueri::semua("SELECT k.*, p.nama, p.no_wa, p.consent FROM kunjungan k JOIN pasien p ON p.id = k.pasien_id WHERE k.sesi_id = ? AND k.status = 'TERDAFTAR' ORDER BY k.nomor", [$s['id']]);
        foreach ($targets as $k) {
            if (!(int) $k['consent']) {
                // pasien belum menyetujui WA (mis. didaftarkan dari SIMRS): jangan kirim WA, langsung masuk daftar "perlu ditelepon"
                Kueri::jalankan("UPDATE kunjungan SET respons = 'TANPA_RESPONS' WHERE id = ?", [$k['id']]);
                Kueri::jalankan("INSERT INTO notif (event_id, sesi_id, kunjungan_id, tujuan_tipe, no_wa, template, isi, tombol, status, dibuat, catatan)
                     VALUES (?, ?, ?, 'PASIEN', ?, ?, ?, '[]', 'PERLU_DITELEPON', ?, 'Tanpa persetujuan WA — hubungi lewat telepon')",
                    [$eventId, (int) $s['id'], (int) $k['id'], $k['no_wa'], 'PERUBAHAN_' . $ev['jenis'], 'Tidak dikirim lewat WA (pasien belum menyetujui pemberitahuan WhatsApp).', Waktu::sekarang()]);
                Notifikasi::keStaf('ADMISI', (int) $s['poli_id'], 'PERLU_DITELEPON', "{$k['nama']} ({$k['label']}) belum menyetujui WA. Kabari perubahan jadwal lewat telepon.", $eventId);
                continue;
            }
            Kueri::jalankan("UPDATE kunjungan SET respons = 'MENUNGGU' WHERE id = ?", [$k['id']]);
            if ($ev['jenis'] === 'TERLAMBAT') {
                $isi = "Halo {$k['nama']}, {$s['dokter']} (Poli {$s['poli']}) pada " . Waktu::indo($s['tanggal']) . " terlambat sekitar {$pl['delay']} menit.\nPerkiraan Anda dilayani menjadi ±" .
                    Waktu::jam((int) $k['estimasi']) . " WIB (antrean {$k['label']}).\nMohon pilih salah satu:";
                $tombol = [['id' => 'TETAP_DATANG', 'label' => 'Tetap datang'], ['id' => 'RESCHEDULE', 'label' => 'Pilih jadwal lain'], ['id' => 'BATAL', 'label' => 'Batalkan kunjungan']];
            } else {
                $isi = "Halo {$k['nama']}, mohon maaf, praktik {$s['dokter']} (Poli {$s['poli']}) pada " . Waktu::indo($s['tanggal']) . " pukul {$s['jam_mulai']} WIB dibatalkan.\nSilakan pilih jadwal pengganti atau batalkan kunjungan:";
                $tombol = [['id' => 'RESCHEDULE', 'label' => 'Pilih jadwal lain'], ['id' => 'BATAL', 'label' => 'Batalkan kunjungan']];
            }
            Notifikasi::kirim(['tujuan' => 'PASIEN', 'noWa' => $k['no_wa'], 'template' => 'PERUBAHAN_' . $ev['jenis'], 'isi' => $isi, 'tombol' => $tombol,
                'eventId' => $eventId, 'sesiId' => (int) $s['id'], 'kunjunganId' => (int) $k['id'], 'batas' => $batas]);
        }
        return count($targets);
    }

    // ---------- operasional poli ----------
    public static function mulaiSesi(int $sesiId, string $aktor): void {
        $s = Antrean::sesiLengkap($sesiId);
        if (!$s || in_array($s['status'], ['BATAL', 'SELESAI'], true)) throw new GalatKabari(409, 'Sesi ini tidak aktif.');
        Kueri::jalankan("UPDATE sesi SET status = 'BERLANGSUNG' WHERE id = ?", [$sesiId]);
        Antrean::hitungUlang($sesiId);
        Audit::catat($aktor, 'SESI_MULAI', 'sesi', $sesiId);
    }

    public static function panggilBerikutnya(int $sesiId, string $aktor): void {
        $s = Antrean::sesiLengkap($sesiId);
        if (!$s || in_array($s['status'], ['BATAL', 'SELESAI'], true)) throw new GalatKabari(409, 'Sesi ini tidak aktif.');
        DB::beginTransaction();
        try {
            Kueri::satu('SELECT id FROM sesi WHERE id = ? FOR UPDATE', [$sesiId]);
            $cur = Kueri::satu("SELECT * FROM kunjungan WHERE sesi_id = ? AND status = 'DILAYANI'", [$sesiId]);
            if ($cur) {
                Kueri::jalankan("UPDATE kunjungan SET status = 'SELESAI', selesai = ? WHERE id = ?", [Waktu::sekarang(), $cur['id']]);
                $durasi = (Waktu::sekarang() - (int) $cur['mulai']) / 60000;
                if ($durasi > 1 && $durasi < 90) Kueri::jalankan('UPDATE dokter SET avg_min = ROUND(0.8 * avg_min + 0.2 * ?, 1) WHERE id = ?', [$durasi, $s['dokter_id']]);
            }
            $next = Kueri::satu("SELECT * FROM kunjungan WHERE sesi_id = ? AND status = 'TERDAFTAR' ORDER BY nomor LIMIT 1", [$sesiId]);
            if ($next) Kueri::jalankan("UPDATE kunjungan SET status = 'DILAYANI', mulai = ? WHERE id = ?", [Waktu::sekarang(), $next['id']]);
            Kueri::jalankan("UPDATE sesi SET status = 'BERLANGSUNG', sedang_dilayani = ? WHERE id = ?", [$next ? $next['nomor'] : null, $sesiId]);
            DB::commit();
        } catch (Throwable $e) { DB::rollBack(); throw $e; }
        Antrean::hitungUlang($sesiId);
        Audit::catat($aktor, 'PANGGIL_BERIKUTNYA', 'sesi', $sesiId);
        if ($cur) self::kirimSurvei((int) $cur['id']);
    }

    /** Ajak pasien yang selesai dilayani menulis testimoni (WA berisi tautan, sekali per kunjungan). */
    public static function kirimSurvei(int $kunjunganId): void {
        if (Kueri::nilai("SELECT 1 FROM notif WHERE kunjungan_id = ? AND template = 'SURVEI'", [$kunjunganId])) return;
        $k = Kueri::satu('SELECT k.id, k.kode, k.sesi_id, p.nama, p.no_wa FROM kunjungan k JOIN pasien p ON p.id = k.pasien_id WHERE k.id = ?', [$kunjunganId]);
        if (!$k) return;
        Notifikasi::kirim(['tujuan' => 'PASIEN', 'noWa' => $k['no_wa'], 'template' => 'SURVEI', 'sesiId' => (int) $k['sesi_id'], 'kunjunganId' => (int) $k['id'],
            'isi' => "Terima kasih telah berobat di " . config('kabari.hospital') . ", {$k['nama']}.\nBagaimana pelayanan kami? Tulis testimoni singkat Anda:\n" . url('testimoni?kode=' . $k['kode'])]);
    }

    public static function tidakHadir(int $sesiId, string $aktor): void {
        $cur = Kueri::satu("SELECT * FROM kunjungan WHERE sesi_id = ? AND status = 'DILAYANI'", [$sesiId]);
        if (!$cur) throw new GalatKabari(409, 'Tidak ada pasien yang sedang dipanggil.');
        Kueri::jalankan("UPDATE kunjungan SET status = 'TIDAK_HADIR' WHERE id = ?", [$cur['id']]);
        Audit::catat($aktor, 'TIDAK_HADIR', 'kunjungan', (int) $cur['id']);
        self::panggilBerikutnya($sesiId, $aktor);
    }

    public static function selesaiSesi(int $sesiId, string $aktor): void {
        $cur = Kueri::satu("SELECT id FROM kunjungan WHERE sesi_id = ? AND status = 'DILAYANI'", [$sesiId]);
        if ($cur) self::kirimSurvei((int) $cur['id']);
        Kueri::jalankan("UPDATE kunjungan SET status = 'SELESAI', selesai = ? WHERE sesi_id = ? AND status = 'DILAYANI'", [Waktu::sekarang(), $sesiId]);
        Kueri::jalankan("UPDATE sesi SET status = 'SELESAI', sedang_dilayani = NULL WHERE id = ?", [$sesiId]);
        Audit::catat($aktor, 'SESI_SELESAI', 'sesi', $sesiId);
    }

    /** Detail sesi untuk staf: ringkasan + antrean lengkap (nama penuh, WA tersamar). */
    public static function detailSesi(int $sesiId): ?array {
        $s = Antrean::sesiLengkap($sesiId);
        if (!$s) return null;
        $antre = Kueri::semua("SELECT k.id, k.label, k.kode, k.nomor, k.sumber, k.status, k.estimasi, k.respons, k.jenis_bayar, k.no_bpjs, k.jenis_pasien, p.nama, p.no_wa, p.no_rm
                      FROM kunjungan k JOIN pasien p ON p.id = k.pasien_id WHERE k.sesi_id = ? ORDER BY k.nomor", [$sesiId]);
        $sedang = null;
        $list = [];
        foreach ($antre as $k) {
            $row = ['id' => (int) $k['id'], 'label' => $k['label'], 'nama' => $k['nama'], 'no_rm' => $k['no_rm'], 'jenis_pasien' => $k['jenis_pasien'], 'wa' => Teks::samarkanWa($k['no_wa']), 'sumber' => $k['sumber'], 'bayar' => $k['jenis_bayar'], 'bpjs' => $k['jenis_bayar'] === 'BPJS' ? Bpjs::samarkan($k['no_bpjs']) : null,
                'status' => $k['status'], 'estimasi' => $k['estimasi'] ? Waktu::jam((int) $k['estimasi']) : null, 'respons' => $k['respons']];
            if ($k['status'] === 'DILAYANI') $sedang = $row;
            $list[] = $row;
        }
        return ['sesi' => Antrean::ringkasSesi($s), 'sedang' => $sedang, 'antrean' => $list, 'jam' => gmdate('H:i:s', intdiv(Waktu::sekarang() + Waktu::WIB_MS, 1000))];
    }
}
