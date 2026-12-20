<?php

namespace App\Services;

use App\Exceptions\GalatKabari;
use App\Models\User;
use App\Support\Kueri;
use App\Support\Periode;
use App\Support\Teks;
use App\Support\Waktu;

/**
 * Tiket komplain (feedback loop Humas). Sumber: testimoni bintang <= 3, chat kategori Keluhan, atau dicatat petugas.
 * Etika: tidak ada "review gating" (memilih-milih hanya pasien puas untuk diminta ulasan publik).
 */
class Komplain
{
    public const KATEGORI = ['WAKTU_TUNGGU' => 'Waktu tunggu', 'JADWAL_DOKTER' => 'Jadwal dokter', 'PELAYANAN' => 'Sikap/pelayanan petugas',
        'FASILITAS' => 'Fasilitas & kebersihan', 'BIAYA' => 'Biaya / BPJS / administrasi', 'INFORMASI' => 'Informasi & komunikasi', 'LAINNYA' => 'Lainnya'];
    public const SUMBER = ['TESTIMONI' => 'Ulasan bintang rendah', 'CHAT' => 'Chat situs', 'LANGSUNG' => 'Datang langsung', 'TELEPON' => 'Telepon', 'WA' => 'WhatsApp', 'MEDSOS' => 'Media sosial / ulasan publik'];
    public const STATUS = ['BARU' => 'Baru', 'DITANGANI' => 'Ditangani', 'SELESAI' => 'Selesai'];
    public const SLA_JAM = ['TINGGI' => 4, 'SEDANG' => 24, 'RENDAH' => 72];
    // batas waktu tanggap pertama
    public const UNIT = ['Admisi', 'Poliklinik', 'Farmasi', 'Kasir/BPJS', 'Humas', 'Sarana & Prasarana', 'Manajemen'];

    /** Tebak kategori dari isi keluhan (kata kunci sederhana; petugas tetap bisa mengubah). */
    public static function tebakKategori(string $isi): string {
        $t = mb_strtolower($isi);
        $aturan = [
            'JADWAL_DOKTER' => '/\b(dokter|dokternya|jadwal|batal|telat|terlambat|tidak datang|tdk datang|ganti jadwal)\b/u',
            'WAKTU_TUNGGU' => '/\b(tunggu|menunggu|nunggu|lama|antre|antri|antrian|antrean|molor|berjam)\b/u',
            'PELAYANAN' => '/\b(petugas|perawat|satpam|judes|jutek|kasar|ketus|sikap|ramah|cuek|sopan|pelayanan)\b/u',
            'FASILITAS' => '/\b(parkir|toilet|wc|kotor|bau|ruang|ruangan|ac|panas|kursi|fasilitas|lift)\b/u',
            'BIAYA' => '/\b(biaya|mahal|bpjs|tagihan|bayar|kasir|klaim|rujukan|administrasi)\b/u',
            'INFORMASI' => '/\b(info|informasi|tidak dikabari|gak dikabari|nggak dikabari|wa|whatsapp|telepon|dihubungi)\b/u',
        ];
        foreach ($aturan as $k => $re) if (preg_match($re, $t)) return $k;
        return 'LAINNYA';
    }

    public static function kode(): string {
        do { $k = 'KP-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5)); } while (Kueri::nilai('SELECT 1 FROM komplain WHERE kode = ?', [$k]));
        return $k;
    }

    public static function log(int $id, string $oleh, string $aksi, ?string $catatan = null, ?int $at = null): void {
        Kueri::jalankan('INSERT INTO komplain_log (komplain_id, oleh, aksi, catatan, dibuat) VALUES (?, ?, ?, ?, ?)', [$id, $oleh, $aksi, $catatan, $at ?? Waktu::sekarang()]);
    }

    /** Buat tiket. $a: sumber, nama, isi, kontak?, poli?, skor?, kunjungan_id?, ref_id?, kategori?, prioritas?, oleh? */
    public static function buat(array $a): int {
        $isi = trim((string) ($a['isi'] ?? ''));
        if (mb_strlen($isi) < 3) throw new GalatKabari(400, 'Isi keluhan terlalu singkat.');
        $skor = isset($a['skor']) ? (int) $a['skor'] : null;
        $prio = $a['prioritas'] ?? ($skor !== null ? ($skor <= 1 ? 'TINGGI' : ($skor === 2 ? 'SEDANG' : 'RENDAH')) : 'SEDANG');
        if (!isset(self::SLA_JAM[$prio])) $prio = 'SEDANG';
        $kat = isset(self::KATEGORI[$a['kategori'] ?? '']) ? $a['kategori'] : self::tebakKategori($isi);
        $sumber = isset(self::SUMBER[$a['sumber'] ?? '']) ? $a['sumber'] : 'LANGSUNG';
        $dibuat = $a['dibuat'] ?? Waktu::sekarang();
        $id = Kueri::jalankan('INSERT INTO komplain (kode, sumber, ref_id, kunjungan_id, nama, kontak, poli, kategori, isi, skor, prioritas, status, batas, dibuat, contoh)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'BARU\', ?, ?, ?)',
            [self::kode(), $sumber, $a['ref_id'] ?? null, $a['kunjungan_id'] ?? null, mb_substr(trim((string) ($a['nama'] ?? 'Anonim')), 0, 80),
             !empty($a['kontak']) ? Teks::normWa((string) $a['kontak']) : null, $a['poli'] ?? null, $kat, mb_substr($isi, 0, 2000), $skor, $prio,
             $dibuat + self::SLA_JAM[$prio] * 3600000, $dibuat, !empty($a['contoh']) ? 1 : 0]);
        self::log($id, $a['oleh'] ?? 'SISTEM', 'DIBUAT', self::SUMBER[$sumber] . ($skor !== null ? " · {$skor}★" : ''), $dibuat);
        if (empty($a['contoh'])) {
            $pesan = 'Komplain baru (' . self::SUMBER[$sumber] . ', prioritas ' . strtolower($prio) . '): ' . mb_substr($isi, 0, 70);
            Notifikasi::keStaf('HUMAS', null, 'KOMPLAIN', $pesan, 'komplain:' . $id);
            Notifikasi::keStaf('ADMISI', null, 'KOMPLAIN', $pesan, 'komplain:' . $id);
        }
        return $id;
    }

    /** Ubah tiket: status, pic, unit, kategori, prioritas, catatan, resolusi; opsional kirim WA ke pasien (hanya bila ada nomor). */
    public static function ubah(int $id, array $in, User $u): string {
        $k = Kueri::satu('SELECT * FROM komplain WHERE id = ?', [$id]);
        if (!$k) throw new GalatKabari(404, 'Tiket tidak ditemukan.');
        $oleh = $u['nama'];
        $set = []; $p = []; $log = [];
        $st = (string) ($in['status'] ?? $k['status']);
        if (!isset(self::STATUS[$st])) throw new GalatKabari(400, 'Status tidak valid.');
        if ($st === 'SELESAI' && trim((string) ($in['resolusi'] ?? $k['resolusi'] ?? '')) === '') throw new GalatKabari(400, 'Isi ringkasan penyelesaian sebelum menutup tiket.');
        if ($st !== $k['status']) {
            $set[] = 'status = ?'; $p[] = $st; $log[] = ['STATUS', self::STATUS[$k['status']] . ' → ' . self::STATUS[$st]];
            if ($st !== 'BARU' && !$k['ditangani']) { $set[] = 'ditangani = ?'; $p[] = Waktu::sekarang(); }
            if ($st === 'SELESAI') { $set[] = 'selesai = ?'; $p[] = Waktu::sekarang(); }
            if ($st !== 'SELESAI' && $k['selesai']) { $set[] = 'selesai = NULL'; }
        }
        foreach (['pic' => 80, 'unit' => 40] as $f => $max) {
            $v = trim((string) ($in[$f] ?? $k[$f] ?? ''));
            if ($v !== (string) $k[$f]) { $set[] = "$f = ?"; $p[] = $v === '' ? null : mb_substr($v, 0, $max); $log[] = [strtoupper($f), $v === '' ? '—' : $v]; }
        }
        if (isset($in['kategori'], self::KATEGORI[$in['kategori']]) && $in['kategori'] !== $k['kategori']) { $set[] = 'kategori = ?'; $p[] = $in['kategori']; $log[] = ['KATEGORI', self::KATEGORI[$in['kategori']]]; }
        if (isset($in['prioritas'], self::SLA_JAM[$in['prioritas']]) && $in['prioritas'] !== $k['prioritas']) {
            $set[] = 'prioritas = ?'; $p[] = $in['prioritas']; $set[] = 'batas = ?'; $p[] = (int) $k['dibuat'] + self::SLA_JAM[$in['prioritas']] * 3600000; $log[] = ['PRIORITAS', strtolower($in['prioritas'])];
        }
        $res = trim((string) ($in['resolusi'] ?? ''));
        if ($res !== '' && $res !== (string) $k['resolusi']) { $set[] = 'resolusi = ?'; $p[] = mb_substr($res, 0, 2000); $log[] = ['RESOLUSI', $res]; }
        if ($set) { $p[] = $id; Kueri::jalankan('UPDATE komplain SET ' . implode(', ', $set) . ' WHERE id = ?', $p); }
        foreach ($log as [$a, $c]) self::log($id, $oleh, $a, $c);
        $cat = trim((string) ($in['catatan'] ?? ''));
        if ($cat !== '') { self::log($id, $oleh, 'CATATAN', mb_substr($cat, 0, 1000)); if (!$k['ditangani']) Kueri::jalankan('UPDATE komplain SET ditangani = ? WHERE id = ?', [Waktu::sekarang(), $id]); }
        $wa = trim((string) ($in['pesan_wa'] ?? ''));
        if ($wa !== '') {
            if (!$k['kontak']) throw new GalatKabari(400, 'Tiket ini tidak memiliki nomor WhatsApp pasien.');
            Notifikasi::kirim(['tujuan' => 'PASIEN', 'noWa' => $k['kontak'], 'template' => 'KOMPLAIN_TANGGAPAN', 'kunjunganId' => $k['kunjungan_id'] ? (int) $k['kunjungan_id'] : null, 'isi' => mb_substr($wa, 0, 1000)]);
            self::log($id, $oleh, 'WA_PASIEN', $wa);
            if (!$k['ditangani']) Kueri::jalankan('UPDATE komplain SET ditangani = ? WHERE id = ?', [Waktu::sekarang(), $id]);
        }
        Audit::catat($u['username'], 'KOMPLAIN_UBAH', 'komplain', $id, ['status' => $st]);
        return $log || $cat !== '' || $wa !== '' ? 'Tiket diperbarui.' : 'Tidak ada perubahan.';
    }

    public static function labelSla(array $k): array {      // [teks, kelas pil]
        if ($k['status'] === 'SELESAI') return ['Selesai', 'ok'];
        $sisa = (int) $k['batas'] - Waktu::sekarang();
        if ($k['status'] === 'BARU' && $sisa < 0) return ['Lewat batas ' . self::durasi(-$sisa), 'batal'];
        if ($k['status'] === 'BARU') return ['Tanggapi dalam ' . self::durasi($sisa), $sisa < 3600000 ? 'telat' : 'jalan'];
        return ['Sedang ditangani', 'telat'];
    }

    public static function durasi(int $ms): string {
        $m = (int) round($ms / 60000);
        if ($m < 60) return $m . ' mnt';
        if ($m < 1440) return round($m / 60) . ' jam';
        return round($m / 1440) . ' hari';
    }

    /** Data dasbor Humas untuk satu bulan atau satu tahun. */
    public static function dataHumas(Periode $p): array {
        $batas = $p->ms();
        $t = Kueri::satu('SELECT COUNT(*) AS n, AVG(skor) AS rata, COALESCE(SUM(skor >= 4), 0) AS puas, COALESCE(SUM(skor <= 2), 0) AS kecewa,
                  COALESCE(SUM(status = \'MENUNGGU\'), 0) AS moderasi FROM testimoni WHERE dibuat >= ? AND dibuat < ?', $batas);
        $dist = array_fill(1, 5, 0); foreach (Kueri::semua('SELECT skor, COUNT(*) AS n FROM testimoni WHERE dibuat >= ? AND dibuat < ? GROUP BY skor', $batas) as $r) $dist[(int) $r['skor']] = (int) $r['n'];
        $kp = Kueri::satu("SELECT COUNT(*) AS n, COALESCE(SUM(status <> 'SELESAI'), 0) AS terbuka, COALESCE(SUM(status = 'BARU' AND batas < ?), 0) AS lewat,
                   COALESCE(SUM(status = 'SELESAI'), 0) AS selesai, COALESCE(SUM(ditangani IS NOT NULL AND ditangani <= batas), 0) AS tepat, COALESCE(SUM(ditangani IS NOT NULL), 0) AS ditangani
                   FROM komplain WHERE dibuat >= ? AND dibuat < ?", [Waktu::sekarang(), ...$batas]);
        $resp = array_map(fn($r) => (int) round(((int) $r['ditangani'] - (int) $r['dibuat']) / 60000), Kueri::semua('SELECT dibuat, ditangani FROM komplain WHERE dibuat >= ? AND dibuat < ? AND ditangani IS NOT NULL', $batas));
        sort($resp);
        $tuntas = array_map(fn($r) => (int) round(((int) $r['selesai'] - (int) $r['dibuat']) / 3600000), Kueri::semua('SELECT dibuat, selesai FROM komplain WHERE dibuat >= ? AND dibuat < ? AND selesai IS NOT NULL', $batas));
        sort($tuntas);
        $kat = []; foreach (Kueri::semua('SELECT kategori, COUNT(*) AS n FROM komplain WHERE dibuat >= ? AND dibuat < ? GROUP BY kategori ORDER BY n DESC', $batas) as $r) $kat[] = ['kategori' => self::KATEGORI[$r['kategori']] ?? $r['kategori'], 'n' => (int) $r['n']];
        $poli = array_map(fn($r) => ['poli' => $r['poli'], 'n' => (int) $r['n']], Kueri::semua("SELECT COALESCE(NULLIF(poli, ''), 'Tidak spesifik') AS poli, COUNT(*) AS n FROM komplain WHERE dibuat >= ? AND dibuat < ? GROUP BY 1 ORDER BY n DESC LIMIT 6", $batas));
        $sumber = array_map(fn($r) => ['sumber' => self::SUMBER[$r['sumber']] ?? $r['sumber'], 'n' => (int) $r['n']], Kueri::semua('SELECT sumber, COUNT(*) AS n FROM komplain WHERE dibuat >= ? AND dibuat < ? GROUP BY sumber ORDER BY n DESC', $batas));
        $tren = $p->pangkas(array_map(fn($x) => ['pendek' => $x['pendek'], 'penuh' => $x['penuh'] . ($x['berjalan'] ? ' (masih berjalan)' : ''), 'komplain' => (int) Kueri::nilai('SELECT COUNT(*) FROM komplain WHERE dibuat >= ? AND dibuat < ?',
            [Waktu::keMs($x['dari'], '00:00'), Waktu::keMs(Waktu::tambahHari($x['sampai'], 1), '00:00')])], $p->titik()), 'komplain');
        $terbuka = Kueri::semua("SELECT id, kode, nama, poli, kategori, isi, prioritas, status, batas, dibuat, contoh FROM komplain WHERE status <> 'SELESAI'
                        ORDER BY (status = 'BARU' AND batas < ?) DESC, FIELD(prioritas,'TINGGI','SEDANG','RENDAH'), batas LIMIT 8", [Waktu::sekarang()]);
        foreach ($terbuka as &$k) { [$k['sla'], $k['sla_kelas']] = self::labelSla($k); $k['kategori_label'] = self::KATEGORI[$k['kategori']] ?? $k['kategori']; $k['isi'] = mb_substr($k['isi'], 0, 110); }
        unset($k);
        $chat = (int) Kueri::nilai('SELECT COUNT(*) FROM chat_thread WHERE dibuat >= ? AND dibuat < ?', $batas);
        $pct = fn($a, $b) => $b ? round($a / $b * 100, 1) : null;
        return [
            'ulasan' => (int) $t['n'], 'rata' => $t['rata'] !== null ? round((float) $t['rata'], 2) : null, 'persen_puas' => $pct((int) $t['puas'], (int) $t['n']),
            'kecewa' => (int) $t['kecewa'], 'moderasi' => (int) $t['moderasi'], 'distribusi' => $dist,
            'komplain' => (int) $kp['n'], 'terbuka' => (int) $kp['terbuka'], 'lewat_batas' => (int) $kp['lewat'], 'selesai' => (int) $kp['selesai'],
            'persen_tepat_waktu' => $pct((int) $kp['tepat'], (int) $kp['ditangani']), 'median_tanggap_menit' => $resp ? $resp[intdiv(count($resp), 2)] : null,
            'median_tuntas_jam' => $tuntas ? $tuntas[intdiv(count($tuntas), 2)] : null,
            'kategori' => $kat, 'poli' => $poli, 'sumber' => $sumber, 'tren' => $tren, 'daftar_terbuka' => $terbuka, 'chat' => $chat,
            'ada_contoh' => (int) Kueri::nilai('SELECT COUNT(*) FROM komplain WHERE contoh = 1') > 0,
        ];
    }

    /** Cari tiket komplain dan testimoni dari semua waktu (nomor tiket, nama, poli, kategori, isi). */
    public static function cari(string $q): array {
        $q = mb_substr(trim($q), 0, 80);
        if (mb_strlen($q) < 2) return ['komplain' => [], 'testimoni' => []];
        [$w, $p] = self::syaratCari($q);
        $kom = Kueri::semua("SELECT id, kode, nama, poli, kategori, isi, status, batas, dibuat, contoh FROM komplain WHERE $w ORDER BY dibuat DESC LIMIT 30", $p);
        $l = self::pola($q);
        $tes = Kueri::semua('SELECT id, nama, poli, skor, komentar, dibuat, contoh FROM testimoni WHERE nama LIKE ? OR poli LIKE ? OR komentar LIKE ? ORDER BY dibuat DESC LIMIT 30', [$l, $l, $l]);
        $tgl = fn($r) => Waktu::pendek(Waktu::tanggal((int) $r['dibuat'])) . ' ' . substr(Waktu::tanggal((int) $r['dibuat']), 0, 4);
        return [
            'komplain' => array_map(function ($k) use ($tgl) {
                [$sla, $kelas] = self::labelSla($k);
                return ['id' => (int) $k['id'], 'kode' => $k['kode'], 'nama' => $k['nama'], 'poli' => $k['poli'], 'kategori' => self::KATEGORI[$k['kategori']] ?? $k['kategori'], 'isi' => mb_substr($k['isi'], 0, 140), 'sla' => $sla, 'kelas' => $kelas, 'tanggal' => $tgl($k), 'contoh' => (bool) $k['contoh']];
            }, $kom),
            'testimoni' => array_map(fn($t) => ['nama' => $t['nama'], 'poli' => $t['poli'], 'skor' => (int) $t['skor'], 'isi' => mb_substr((string) $t['komentar'], 0, 140), 'tanggal' => $tgl($t), 'contoh' => (bool) $t['contoh']], $tes),
        ];
    }

    public static function pola(string $q): string { return '%' . addcslashes($q, '%_\\') . '%'; }

    /** Syarat pencarian tiket, dipakai dasbor Humas dan halaman Komplain: [potongan WHERE, parameter]. */
    public static function syaratCari(string $q): array {
        $l = self::pola($q);
        $w = 'kode LIKE ? OR nama LIKE ? OR poli LIKE ? OR isi LIKE ?'; $p = [$l, $l, $l, $l];
        $kat = array_keys(array_filter(self::KATEGORI, fn($nama) => mb_stripos($nama, $q) !== false));
        if ($kat) { $w .= ' OR kategori IN (' . implode(',', array_fill(0, count($kat), '?')) . ')'; array_push($p, ...$kat); }
        return ["($w)", $p];
    }

    /** DEMO: beberapa tiket CONTOH (label "contoh") agar dasbor Humas bisa diperagakan. */
    public static function isiContoh(): void {
        $poli = array_column(Kueri::semua('SELECT nama FROM poli ORDER BY id LIMIT 8'), 'nama');
        $data = [
            ['TESTIMONI', 'Bu Sri', 'Dokter datang terlambat hampir satu jam dan kami tidak dikabari sebelumnya.', 2, 0, 'SELESAI', 'Pasien dihubungi, dijelaskan dokter ada tindakan darurat; dokter kini wajib konfirmasi H-1.'],
            ['CHAT', 'Pak Hadi', 'Antre di loket pendaftaran lama sekali padahal sudah daftar online.', null, 1, 'SELESAI', 'Loket khusus pendaftar online dibuka pukul 07.00–10.00.'],
            ['TESTIMONI', 'Mbak Rina', 'Toilet di lantai 2 kotor dan bau.', 2, 3, 'DITANGANI', null],
            ['TELEPON', 'Pak Bambang', 'Petugas loket kurang ramah saat saya bertanya soal rujukan BPJS.', null, 2, 'DITANGANI', null],
            ['TESTIMONI', 'Ibu Wulan', 'Menunggu obat di farmasi lebih dari 1 jam.', 1, 5, 'SELESAI', 'Penambahan petugas farmasi di jam sibuk; pasien diberi permohonan maaf.'],
            ['CHAT', 'Anonim', 'Jadwal dokter anak di website berbeda dengan di loket.', null, 6, 'SELESAI', 'Jadwal kini diambil otomatis dari SIMRS; perbedaan diperbaiki.'],
            ['MEDSOS', 'Akun Google Maps', 'Parkir motor penuh, harus parkir jauh di luar.', 2, 9, 'BARU', null],
            ['TESTIMONI', 'Pak Joko', 'Sudah datang ternyata praktik dokter dibatalkan.', 1, 12, 'SELESAI', 'Pasien belum menyetujui WA; kini admisi menelepon pasien tanpa WA (fitur perlu ditelepon).'],
            ['LANGSUNG', 'Ibu Ani', 'Biaya administrasi tidak dijelaskan di awal.', null, 15, 'SELESAI', 'Informasi biaya ditambahkan di halaman pendaftaran.'],
            ['TESTIMONI', 'Mas Dian', 'Ruang tunggu panas, AC tidak menyala.', 3, 20, 'SELESAI', 'AC diperbaiki tim sarpras.'],
        ];
        foreach ($data as $i => [$sumber, $nama, $isi, $skor, $hariLalu, $status, $res]) {
            $t = Waktu::sekarang() - $hariLalu * 86400000 - ($i + 1) * 3600000;
            $id = self::buat(['sumber' => $sumber, 'nama' => $nama, 'isi' => $isi, 'skor' => $skor, 'poli' => $poli[$i % max(1, count($poli))] ?? null, 'contoh' => 1, 'dibuat' => $t, 'oleh' => 'contoh']);
            if ($status !== 'BARU') {
                $tg = $t + (($i % 3) + 1) * 3600000;
                Kueri::jalankan('UPDATE komplain SET status = ?, ditangani = ?, pic = ?, unit = ? WHERE id = ?', [$status, $tg, 'Humas (contoh)', self::UNIT[$i % count(self::UNIT)], $id]);
                self::log($id, 'Humas (contoh)', 'CATATAN', 'Pasien dihubungi untuk klarifikasi.', $tg);
            }
            if ($status === 'SELESAI') { Kueri::jalankan('UPDATE komplain SET selesai = ?, resolusi = ? WHERE id = ?', [$t + 30 * 3600000, $res, $id]); self::log($id, 'Humas (contoh)', 'RESOLUSI', $res, $t + 30 * 3600000); }
        }
    }
}
