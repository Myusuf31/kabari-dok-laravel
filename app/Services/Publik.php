<?php

namespace App\Services;

use App\Support\Kueri;
use App\Support\Teks;
use App\Support\Waktu;

/**
 * Data untuk halaman & API publik (tanpa nama lengkap / nomor WA pasien).
 */
class Publik
{
    public const LABEL_KUNJUNGAN = [
        'TERDAFTAR' => 'Terdaftar', 'DILAYANI' => 'Sedang dilayani', 'SELESAI' => 'Selesai', 'TIDAK_HADIR' => 'Tidak hadir',
        'BATAL' => 'Dibatalkan', 'DIJADWAL_ULANG' => 'Dijadwalkan ulang',
    ];
    // ---------- direktori dokter (Cari Dokter Spesialis) ----------
    public const HARI_PENDEK = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    public const URUT_HARI = [1, 2, 3, 4, 5, 6, 0];

    /** Papan publik satu tanggal: daftar sesi + 3 chip tanggal. */
    public static function papan(?string $tanggal = null): array {
        Notifikasi::tandaiDiterima();
        $today = Waktu::tanggal(Waktu::sekarang());
        if (!$tanggal || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || $tanggal < Waktu::tambahHari($today, -1) || $tanggal > Waktu::tambahHari($today, 14)) $tanggal = $today;
        $hari = [];
        foreach ([0, 1, 2] as $i) {
            $t = Waktu::tambahHari($today, $i);
            $hari[] = ['tanggal' => $t, 'label' => $i === 0 ? 'Hari ini' : ($i === 1 ? 'Besok' : Waktu::pendek($t))];
        }
        $sesi = array_map(Antrean::sesiPublik(...), Antrean::cariSesi('s.tanggal = ?', [$tanggal]));
        return [
            'now' => Waktu::sekarang(), 'tanggal' => $tanggal, 'label' => Waktu::indo($tanggal), 'jam' => gmdate('H:i:s', intdiv(Waktu::sekarang() + Waktu::WIB_MS, 1000)),
            'hari' => $hari, 'sesi' => $sesi,
        ];
    }

    /** Sesi satu dokter mulai tanggal tertentu (berurutan menurut tanggal). */
    public static function sesiDokter(int $dokterId, string $dari, int $hari = 7): array {
        $rows = Kueri::semua("SELECT s.*, d.nama AS dokter, d.avg_min, p.nama AS poli, p.kode AS poli_kode FROM sesi s
            JOIN dokter d ON d.id = s.dokter_id JOIN poli p ON p.id = s.poli_id
            WHERE s.dokter_id = ? AND s.tanggal >= ? AND s.tanggal < ? ORDER BY s.tanggal, s.jam_mulai", [$dokterId, $dari, Waktu::tambahHari($dari, $hari)]);
        return array_map(function ($s) {
            $r = Antrean::sesiPublik(Antrean::ringkasSesi($s));
            $r['tanggal'] = $s['tanggal'];
            $belumLewat = Waktu::keMs($s['tanggal'], $s['jam_selesai']) > Waktu::sekarang();
            $r['bisa_daftar'] = $r['bisa_daftar'] && $belumLewat;
            $r['daftar_loket'] = $r['daftar_loket'] && $belumLewat;
            $r['estimasi_baru'] = $r['bisa_daftar'] ? Waktu::jam(Antrean::estimasiPendaftarBaru(Antrean::sesiLengkap((int) $s['id']))) : null;
            return $r;
        }, $rows);
    }

    /** Pilihan tanggal pendaftaran (hari ini s.d. H+7): [tanggal, label, terbuka (sesi yang bisa didaftari)]. $sesi dari sesiDokter(). */
    public static function tanggalDaftar(int $dokterId, array $sesi): array {
        $today = Waktu::tanggal(Waktu::sekarang());
        $cuti = CutiDokter::dalamRentang($dokterId, $today, Waktu::tambahHari($today, Antrean::MAKS_HARI_DAFTAR));
        $o = [];
        for ($i = 0; $i <= Antrean::MAKS_HARI_DAFTAR; $i++) {
            $t = Waktu::tambahHari($today, $i);
            $ada = array_values(array_filter($sesi, fn($s) => $s['tanggal'] === $t));
            $buka = array_values(array_filter($ada, fn($s) => $s['bisa_daftar']));
            $libur = array_filter($cuti, fn($c) => $c['mulai'] <= $t && $c['selesai'] >= $t);
            $loket = !$buka && array_filter($ada, fn($s) => $s['daftar_loket']);
            $label = $libur ? 'Cuti' : (!$ada ? 'Libur' : ($loket ? 'Di loket' : (!$buka ? (array_filter($ada, fn($s) => $s['status'] !== 'BATAL') ? 'Tutup' : 'Batal') : $buka[0]['jam_mulai'] . (count($buka) > 1 ? ' +' . (count($buka) - 1) : ''))));
            $o[] = ['tanggal' => $t, 'label' => $label, 'terbuka' => $libur ? [] : $buka];
        }
        return $o;
    }

    public static function tiket(string $kode): ?array {
        Notifikasi::tandaiDiterima();
        $k = Kueri::satu('SELECT k.*, p.nama FROM kunjungan k JOIN pasien p ON p.id = k.pasien_id WHERE k.kode = ?', [strtoupper(trim($kode))]);
        if (!$k) return null;
        $s = Antrean::sesiLengkap((int) $k['sesi_id']);
        $depan = (int) Kueri::nilai("SELECT COUNT(*) FROM kunjungan WHERE sesi_id = ? AND status = 'TERDAFTAR' AND nomor < ?", [$k['sesi_id'], $k['nomor']]);
        return [
            'kode' => $k['kode'], 'label' => $k['label'], 'status' => $k['status'], 'label_status' => self::LABEL_KUNJUNGAN[$k['status']] ?? $k['status'],
            'estimasi' => $k['estimasi'] ? Waktu::jam((int) $k['estimasi']) : null, 'di_depan' => $depan, 'nama' => Teks::namaSingkat($k['nama']),
            'jenis_bayar' => $k['jenis_bayar'], 'bpjs_kartu' => $k['jenis_bayar'] === 'BPJS' ? Bpjs::samarkan($k['no_bpjs']) : null, 'bpjs_simulasi' => $k['jenis_bayar'] === 'BPJS' && substr((string) $k['bpjs_status'], -8) === 'SIMULASI',
            'tanggal_label' => Waktu::indo($s['tanggal']), 'sesi' => Antrean::sesiPublik(Antrean::ringkasSesi($s)),
            'respons' => $k['respons'], 'pilihan' => self::pilihanTiket($k), 'link_jadwal' => self::tautanJadwalUlang($k), 'kode_baru' => self::kodeBaru($k),
            'jam' => gmdate('H:i:s', intdiv(Waktu::sekarang() + Waktu::WIB_MS, 1000)),
        ];
    }

    /** Foto: taruh berkas di assets/img/dokter/<slug>.jpg|png|webp (slug = nama tanpa gelar, mis. hendra-cahya-kumara.jpg). */
    public static function fotoUrl(array $d): ?string {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $e) {
            $f = 'assets/img/dokter/' . $d['slug'] . '.' . $e;
            if (is_file(public_path() . '/' . $f)) return url($f);
        }
        return null;
    }

    public static function fotoHtml(array $d, string $kelas = ''): string {
        $src = self::fotoUrl($d);
        $isi = $src ? '<img src="' . e($src) . '" alt="' . e($d['nama']) . '" loading="lazy">' : '<span>' . e(Teks::inisial($d['slug'])) . '</span>';
        return '<div class="kb-foto ' . e($kelas) . ($src ? '' : ' ph') . '">' . $isi . '</div>';
    }

    /** [hari(0-6) => ['09:00–11:00', ...]] */
    public static function jadwalMingguan(int $dokterId): array {
        $o = [];
        foreach (Kueri::semua('SELECT hari, jam_mulai, jam_selesai FROM jadwal WHERE dokter_id = ? ORDER BY hari, jam_mulai', [$dokterId]) as $j) {
            $o[(int) $j['hari']][] = $j['jam_mulai'] . '–' . $j['jam_selesai'];
        }
        return $o;
    }

    public static function daftarDokter(): array {
        $hari = [];
        foreach (Kueri::semua('SELECT dokter_id, hari FROM jadwal GROUP BY dokter_id, hari') as $j) $hari[(int) $j['dokter_id']][(int) $j['hari']] = true;
        $rows = Kueri::semua('SELECT d.*, p.nama AS poli, p.kode AS poli_kode FROM dokter d JOIN poli p ON p.id = d.poli_id WHERE d.aktif = 1 ORDER BY p.id, d.id');
        foreach ($rows as &$r) {
            $h = [];
            foreach (self::URUT_HARI as $x) if (!empty($hari[(int) $r['id']][$x])) $h[] = self::HARI_PENDEK[$x];
            $r['hari'] = $h;
        }
        return $rows;
    }

    // ---------- testimoni ----------
    /** Testimoni yang boleh tampil publik: disetujui staf; data contoh hanya saat DEMO_MODE. */
    public static function testimoni(int $limit = 6): array {
        $w = "status = 'TAMPIL'" . (config('kabari.demo_mode') ? '' : ' AND contoh = 0');
        return Kueri::semua("SELECT id, nama, poli, skor, komentar, contoh, dibuat FROM testimoni WHERE $w ORDER BY dibuat DESC LIMIT " . (int) $limit);
    }

    public static function statistikTestimoni(): array {
        $w = "status = 'TAMPIL'" . (config('kabari.demo_mode') ? '' : ' AND contoh = 0');
        $r = Kueri::satu("SELECT COUNT(*) AS n, AVG(skor) AS rata FROM testimoni WHERE $w");
        return ['n' => (int) $r['n'], 'rata' => $r['n'] ? round((float) $r['rata'], 1) : 0];
    }

    // ---------- respons perubahan jadwal dari halaman tiket ----------
    /** Tombol yang menunggu jawaban pasien (sama dengan tombol di WhatsApp), atau []. */
    public static function pilihanTiket(array $k): array {
        if ($k['status'] !== 'TERDAFTAR') return [];
        $n = Kueri::satu("SELECT tombol FROM notif WHERE kunjungan_id = ? AND event_id IS NOT NULL AND respons IS NULL AND status <> 'GAGAL' ORDER BY id DESC LIMIT 1", [$k['id']]);
        return $n ? (json_decode($n['tombol'] ?: '[]', true) ?: []) : [];
    }

    public static function tautanJadwalUlang(array $k): ?string {
        if ($k['status'] !== 'TERDAFTAR' || $k['respons'] !== 'RESCHEDULE') return null;
        $t = Kueri::satu('SELECT token FROM reschedule_token WHERE kunjungan_id = ? AND dipakai IS NULL AND exp > ? ORDER BY exp DESC LIMIT 1', [$k['id'], Waktu::sekarang()]);
        return $t ? url('reschedule?token=' . $t['token']) : null;
    }

    public static function kodeBaru(array $k): ?string {
        return $k['status'] === 'DIJADWAL_ULANG' && $k['pindah_ke'] ? (string) Kueri::nilai('SELECT kode FROM kunjungan WHERE id = ?', [$k['pindah_ke']]) : null;
    }

    // ---------- survei / testimoni setelah dilayani ----------
    public static function alasanTolakTestimoni(?array $k): ?string {
        if (!$k) return 'Tiket tidak ditemukan.';
        if ($k['status'] !== 'SELESAI') return 'Testimoni bisa diisi setelah Anda selesai dilayani.';
        if (Kueri::nilai('SELECT 1 FROM testimoni WHERE kunjungan_id = ?', [$k['id']])) return 'Terima kasih, testimoni untuk kunjungan ini sudah kami terima.';
        return null;
    }
}
