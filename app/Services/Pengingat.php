<?php

namespace App\Services;

use App\Support\Kueri;
use App\Support\Waktu;

/**
 * Pekerjaan terjadwal: konfirmasi & pengingat dokter, pengingat giliran pasien, pemeriksa batas waktu.
 */
class Pengingat
{
    /**
     * Pengingat ke PASIEN menjelang gilirannya: dikirim sekali, ketika perkiraan jam dilayani tinggal ≤ PENGINGAT_GILIRAN_MENIT.
     * Perkiraan bersifat dinamis (ikut keterlambatan dokter & laju antrean), jadi pemeriksaan dijalankan tiap menit.
     * (Konfirmasi H-1 & pagi ditujukan ke DOKTER; kabar keterlambatan/pembatalan ke pasien dikirim terpisah saat status berubah.)
     * Tidak dikirim bila: pasien belum setuju WA, sesi batal/selesai, sudah dipanggil, atau baru mendaftar (< 30 menit, sudah menerima tiket).
     */
    /**
     * Pengingat ke DOKTER 1 jam sebelum praktik dimulai (melengkapi konfirmasi H-1 & pagi). Sekali per sesi.
     * Belum/ sudah konfirmasi hadir → tombol Hadir / Terlambat / Batal (jawaban langsung berlaku & pasien dikabari).
     * Sudah tercatat terlambat → hanya informasi jam mulai efektif.
     */
    public const PENGINGAT_DOKTER_MENIT = 60;
    public const PENGINGAT_GILIRAN_MENIT = 60;
    public const PENGINGAT_CUTI_HARI = 3;

    // ---------- konfirmasi praktik dokter (preventif) ----------
    public static function kirimKonfirmasiDokter(int $sesiId, string $jenis): void {
        $s = Antrean::sesiLengkap($sesiId);
        $n = (int) Kueri::nilai("SELECT COUNT(*) FROM kunjungan WHERE sesi_id = ? AND status = 'TERDAFTAR'", [$sesiId]);
        $deadline = min(Waktu::sekarang() + config('kabari.doctor_confirm_timeout_min') * 60000, Waktu::keMs($s['tanggal'], $s['jam_mulai']) - 3600000);
        Kueri::jalankan("UPDATE sesi SET status = CASE WHEN status = 'TERJADWAL' THEN 'MENUNGGU_KONFIRMASI' ELSE status END, konfirmasi_deadline = ?, eskalasi = 0 WHERE id = ?",
            [max($deadline, Waktu::sekarang() + 300000), $sesiId]);
        Notifikasi::kirim(['tujuan' => 'DOKTER', 'noWa' => $s['dokter_wa'], 'template' => 'DOKTER_KONFIRMASI_' . $jenis, 'sesiId' => $sesiId,
            'isi' => 'Konfirmasi praktik ' . ($jenis === 'H1' ? 'besok' : 'hari ini') . "\n{$s['dokter']}, Poli {$s['poli']}\n" . Waktu::indo($s['tanggal']) .
                ", {$s['jam_mulai']}–{$s['jam_selesai']} WIB\nPasien terdaftar: {$n} orang\nMohon konfirmasi kehadiran:",
            'tombol' => [['id' => 'HADIR', 'label' => 'Hadir'], ['id' => 'TERLAMBAT', 'label' => 'Terlambat'], ['id' => 'BATAL', 'label' => 'Batal praktik']]]);
    }

    // ---------- pemeriksa batas waktu & pekerjaan terjadwal ----------
    public static function konfirmasi(string $jenis): int {
        $tgl = $jenis === 'H1' ? Waktu::tambahHari(Waktu::tanggal(Waktu::sekarang()), 1) : Waktu::tanggal(Waktu::sekarang());
        $st = $jenis === 'H1' ? "('TERJADWAL','MENUNGGU_KONFIRMASI')" : "('TERJADWAL','MENUNGGU_KONFIRMASI','TERKONFIRMASI')";
        $sesi = Kueri::semua("SELECT id FROM sesi WHERE tanggal = ? AND status IN $st", [$tgl]);
        WaGateway::kirimMassal(array_column($sesi, 'id'), fn(int $id) => self::kirimKonfirmasiDokter($id, $jenis));
        return count($sesi);
    }

    /**
     * Konfirmasi otomatis 24 jam sebelum praktik, dihitung per sesi (praktik besok pukul 09.00 → dikirim hari ini pukul 09.00). Sekali per sesi
     * (dikirim lagi bila nomor WA dokter diganti). Dipanggil tiap menit oleh penjadwal dan langsung saat waktu demo dilompatkan.
     * $ulang (demo, Atur hari & jam): sesi uji yang belum dijawab dikirim lagi supaya pengujian bisa diulang.
     */
    public static function konfirmasiH24(bool $ulang = false): int {
        if (!(int) Kueri::nilai("SELECT GET_LOCK('kabari:h24', 0)")) return 0;          // sedang dikerjakan proses lain
        try {
            $n = Waktu::sekarang();
            $rows = Kueri::semua("SELECT s.id, EXISTS (SELECT 1 FROM notif x WHERE x.sesi_id = s.id AND x.template = 'DOKTER_KONFIRMASI_H1' AND x.no_wa = d.no_wa) AS sudah
                FROM sesi s JOIN dokter d ON d.id = s.dokter_id WHERE s.tanggal = ? AND s.jam_mulai <= ? AND s.status IN ('TERJADWAL','MENUNGGU_KONFIRMASI') ORDER BY s.jam_mulai",
                [Waktu::tambahHari(Waktu::tanggal($n), 1), Waktu::jam($n)]);
            $ids = array_column(array_filter($rows, fn($r) => !$r['sudah']), 'id');
            if ($ulang) $ids = array_values(array_unique(array_merge($ids, WaGateway::sesiUji(array_column($rows, 'id')))));
            WaGateway::kirimMassal($ids, fn(int $id) => self::kirimKonfirmasiDokter($id, 'H1'));
            return count($ids);
        } finally {
            Kueri::nilai("SELECT RELEASE_LOCK('kabari:h24')");
        }
    }

    /** $ulang (demo, Atur hari & jam): pengingat sesi uji dikirim lagi. */
    public static function dokter(bool $ulang = false): int {
        $n = Waktu::sekarang();
        $rows = Kueri::semua("SELECT s.*, d.nama AS dokter, d.no_wa AS dokter_wa, p.nama AS poli,
                (SELECT COUNT(*) FROM kunjungan k WHERE k.sesi_id = s.id AND k.status = 'TERDAFTAR') AS pasien,
                EXISTS (SELECT 1 FROM notif x WHERE x.sesi_id = s.id AND x.template = 'DOKTER_PENGINGAT_1JAM') AS sudah
            FROM sesi s JOIN dokter d ON d.id = s.dokter_id JOIN poli p ON p.id = s.poli_id
            WHERE s.tanggal = ? AND s.status IN ('TERJADWAL','MENUNGGU_KONFIRMASI','TERKONFIRMASI','TERLAMBAT')", [Waktu::tanggal($n)]);
        $c = 0;
        $rows = array_filter($rows, function ($s) use ($n) { $sisa = Waktu::keMs($s['tanggal'], $s['jam_mulai']) - $n; return $sisa > 0 && $sisa <= self::PENGINGAT_DOKTER_MENIT * 60000; });
        $uji = $ulang ? WaGateway::sesiUji(array_column($rows, 'id')) : [];
        $rows = array_filter($rows, fn($s) => !$s['sudah'] || in_array((int) $s['id'], $uji, true));
        $rows = array_column($rows, null, 'id');
        WaGateway::kirimMassal(array_keys($rows), function (int $id) use ($rows, $n, &$c) {
            $s = $rows[$id];
            $mulai = Waktu::keMs($s['tanggal'], $s['jam_mulai']);
            $menit = max(5, (int) round(($mulai - $n) / 60000 / 5) * 5);
            $isi = "Pengingat praktik hari ini\n{$s['dokter']}, Poli {$s['poli']}\nMulai pukul {$s['jam_mulai']} WIB (sekitar {$menit} menit lagi) · {$s['pasien']} pasien terdaftar.";
            if ($s['status'] === 'TERLAMBAT') {
                $isi .= "\nTercatat terlambat ±{$s['delay']} menit; pasien sudah dikabari. Bila ada perubahan lagi, mohon kabari admisi.";
                $tombol = [];
            } else {
                $isi .= "\nMohon konfirmasi bila ada perubahan:";
                $tombol = [['id' => 'HADIR', 'label' => 'Hadir tepat waktu'], ['id' => 'TERLAMBAT', 'label' => 'Terlambat'], ['id' => 'BATAL', 'label' => 'Batal praktik']];
            }
            Notifikasi::kirim(['tujuan' => 'DOKTER', 'noWa' => $s['dokter_wa'], 'template' => 'DOKTER_PENGINGAT_1JAM', 'sesiId' => (int) $s['id'], 'isi' => $isi, 'tombol' => $tombol]);
            $c++;
        });
        return $c;
    }

    /**
     * Pengingat cuti ke DOKTER 3 hari sebelum cuti dimulai, pukul 08.00–20.59. Sekali per cuti. Cuti yang dicatat mendadak (kurang dari H-3) langsung diingatkan.
     * $ulang (demo, Atur hari & jam): pengingat dokter bernomor asli dikirim lagi supaya pengujian bisa diulang.
     */
    public static function cuti(bool $ulang = false): int {
        $n = Waktu::sekarang(); $today = Waktu::tanggal($n); $jam = Waktu::jam($n);
        if ($jam < '08:00' || $jam >= '21:00') return 0;
        $c = 0;
        foreach (Kueri::semua('SELECT c.*, d.nama, d.no_wa FROM cuti_dokter c JOIN dokter d ON d.id = c.dokter_id WHERE d.aktif = 1 AND c.mulai > ? AND c.mulai <= ? ORDER BY c.mulai',
            [$today, Waktu::tambahHari($today, self::PENGINGAT_CUTI_HARI)]) as $x) {
            if ($x['diingatkan'] && !($ulang && WaGateway::nomorDokterAsli($x['no_wa']))) continue;
            // klaim dulu agar penjadwal dan lompatan waktu demo tidak mengirim ganda
            if (!Kueri::ubah('UPDATE cuti_dokter SET diingatkan = ? WHERE id = ? AND diingatkan <=> ?', [$n, $x['id'], $x['diingatkan']])) continue;
            $akhir = Kueri::satu("SELECT tanggal, jam_mulai, jam_selesai FROM sesi WHERE dokter_id = ? AND tanggal >= ? AND tanggal < ? AND status NOT IN ('BATAL','SELESAI') ORDER BY tanggal DESC, jam_mulai DESC LIMIT 1", [$x['dokter_id'], $today, $x['mulai']]);
            Notifikasi::kirim(['tujuan' => 'DOKTER', 'noWa' => $x['no_wa'], 'template' => 'DOKTER_PENGINGAT_CUTI',
                'isi' => "Pengingat cuti\n{$x['nama']}\nCuti Anda mulai " . JadwalDokter::lagi(JadwalDokter::selisih($today, $x['mulai'])) . ': ' . CutiDokter::rentang($x['mulai'], $x['selesai']) . '.'
                    . ($akhir ? "\nPraktik terakhir sebelum cuti: " . Waktu::indo($akhir['tanggal']) . ", {$akhir['jam_mulai']}–{$akhir['jam_selesai']} WIB." : '')
                    . "\nPendaftaran pasien pada tanggal cuti sudah ditutup. Bila cuti berubah, mohon kabari admisi.\n\nMenu dokter dapat diakses di: " . url('masuk-dokter')]);
            $c++;
        }
        return $c;
    }

    public static function giliran(): int {
        $n = Waktu::sekarang();
        $rows = Kueri::semua("SELECT k.*, p.nama, p.no_wa, s.tanggal, s.status AS st_sesi, s.delay, d.nama AS dokter, po.nama AS poli
            FROM kunjungan k JOIN pasien p ON p.id = k.pasien_id JOIN sesi s ON s.id = k.sesi_id JOIN dokter d ON d.id = s.dokter_id JOIN poli po ON po.id = s.poli_id
            WHERE s.tanggal = ? AND s.status NOT IN ('BATAL','SELESAI') AND k.status = 'TERDAFTAR' AND p.consent = 1
              AND k.estimasi IS NOT NULL AND k.estimasi > ? AND k.estimasi <= ? AND k.dibuat < ?
              AND NOT EXISTS (SELECT 1 FROM notif x WHERE x.kunjungan_id = k.id AND x.template = 'PENGINGAT_GILIRAN')
            ORDER BY k.estimasi", [Waktu::tanggal($n), $n, $n + self::PENGINGAT_GILIRAN_MENIT * 60000, $n - 30 * 60000]);
        foreach ($rows as $k) {
            $depan = (int) Kueri::nilai("SELECT COUNT(*) FROM kunjungan WHERE sesi_id = ? AND status IN ('TERDAFTAR','DILAYANI') AND nomor < ?", [$k['sesi_id'], $k['nomor']]);
            $menit = max(5, (int) round(((int) $k['estimasi'] - $n) / 60000 / 5) * 5);
            $isi = "Halo {$k['nama']}, giliran Anda di Poli {$k['poli']} ({$k['dokter']}) sudah dekat.\n"
                . "Nomor antrean {$k['label']} · " . ($depan ? "{$depan} pasien lagi di depan Anda" : 'Anda berikutnya') . ".\n"
                . 'Perkiraan dilayani ±' . Waktu::jam((int) $k['estimasi']) . " WIB (sekitar {$menit} menit lagi)"
                . ($k['st_sesi'] === 'TERLAMBAT' ? ", sudah memperhitungkan keterlambatan dokter ±{$k['delay']} menit" : '') . ".\n"
                . 'Mohon sudah berada di ruang tunggu poli' . ($k['jenis_bayar'] === 'BPJS' ? ' dan membawa kartu BPJS/KIS' : '') . ".\nPantau antrean: " . url('tiket?kode=' . $k['kode']);
            Notifikasi::kirim(['tujuan' => 'PASIEN', 'noWa' => $k['no_wa'], 'template' => 'PENGINGAT_GILIRAN', 'sesiId' => (int) $k['sesi_id'], 'kunjunganId' => (int) $k['id'], 'isi' => $isi,
                'tombol' => [['id' => 'TETAP_DATANG', 'label' => 'Saya sudah/segera datang'], ['id' => 'BATAL', 'label' => 'Batalkan kunjungan']]]);
        }
        return count($rows);
    }

    public static function batasWaktu(): array {
        $n1 = $n2 = 0;
        foreach (Kueri::semua("SELECT n.*, s.poli_id, k.label, p.nama FROM notif n JOIN sesi s ON s.id = n.sesi_id JOIN kunjungan k ON k.id = n.kunjungan_id JOIN pasien p ON p.id = k.pasien_id
                      WHERE n.tujuan_tipe = 'PASIEN' AND n.status IN ('TERKIRIM','DITERIMA','DIBACA') AND n.batas IS NOT NULL AND n.batas < ?", [Waktu::sekarang()]) as $n) {
            Kueri::jalankan("UPDATE notif SET status = 'PERLU_DITELEPON' WHERE id = ?", [$n['id']]);
            Kueri::jalankan("UPDATE kunjungan SET respons = 'TANPA_RESPONS' WHERE id = ? AND respons = 'MENUNGGU'", [$n['kunjungan_id']]);
            Notifikasi::keStaf('ADMISI', (int) $n['poli_id'], 'PERLU_DITELEPON', "{$n['nama']} ({$n['label']}) belum merespons. Mohon dihubungi.", $n['event_id']);
            $n1++;
        }
        foreach (Kueri::semua("SELECT s.id, s.poli_id, d.nama FROM sesi s JOIN dokter d ON d.id = s.dokter_id WHERE s.status = 'MENUNGGU_KONFIRMASI' AND s.eskalasi = 0 AND s.konfirmasi_deadline < ?", [Waktu::sekarang()]) as $s) {
            Kueri::jalankan('UPDATE sesi SET eskalasi = 1 WHERE id = ?', [$s['id']]);
            Notifikasi::keStaf('ADMISI', (int) $s['poli_id'], 'ESKALASI_DOKTER', "{$s['nama']} belum menjawab konfirmasi praktik. Mohon hubungi langsung.", 'sesi:' . $s['id']);
            $n2++;
        }
        return ['perluDitelepon' => $n1, 'eskalasiDokter' => $n2];
    }

    /** Jalankan satu kali per hari per nama (penjaga agar cron tidak mengirim ganda). */
    public static function sekaliPerHari(string $nama, callable $fn) {
        $tgl = Waktu::tanggal(Waktu::sekarang());
        if (Kueri::nilai("SELECT 1 FROM audit_log WHERE aksi = ? AND data = ?", ['JOB_' . $nama, $tgl])) return null;
        Kueri::jalankan("INSERT INTO audit_log (aktor, aksi, entitas, entitas_id, data, at) VALUES ('SISTEM', ?, 'job', NULL, ?, ?)", ['JOB_' . $nama, $tgl, Waktu::sekarang()]);
        return $fn();
    }
}
