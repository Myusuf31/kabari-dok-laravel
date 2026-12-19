<?php

namespace App\Services;

use App\Exceptions\GalatKabari;
use App\Support\Kueri;
use App\Support\Teks;
use App\Support\Waktu;

/**
 * Live chat pasien <-> admisi (pasien anonim, dimiliki lewat token acak di browser pasien).
 */
class LiveChat
{
    public const KATEGORI = ['PERTANYAAN' => 'Pertanyaan', 'KELUHAN' => 'Keluhan', 'SARAN' => 'Saran'];
    public const MAKS = 1000;

    public static function ipHash(): string { return substr(sha1((request()->ip() ?? 'cli') . '|kabari-chat'), 0, 16); }

    public static function bersihkan(string $s, int $max): string {
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $s);        // buang karakter kontrol
        return mb_substr(trim($s), 0, $max);
    }

    public static function pesanJson(array $m): array {
        return ['id' => (int) $m['id'], 'dari' => $m['dari'], 'oleh' => $m['oleh'], 'isi' => $m['isi'], 'jam' => Waktu::jam((int) $m['dibuat'])];
    }

    public static function tambah(int $threadId, string $dari, ?string $oleh, string $isi): int {
        return Kueri::jalankan('INSERT INTO chat_pesan (thread_id, dari, oleh, isi, dibuat) VALUES (?, ?, ?, ?, ?)', [$threadId, $dari, $oleh, $isi, Waktu::sekarang()]);
    }

    public static function threadToken(string $token): array {
        $t = preg_match('/^[a-f0-9]{32}$/', $token) ? Kueri::satu('SELECT * FROM chat_thread WHERE token = ?', [$token]) : null;
        if (!$t) throw new GalatKabari(404, 'Percakapan tidak ditemukan.');
        return $t;
    }

    // ---------- sisi pasien ----------
    public static function mulai(array $in): array {
        $nama = self::bersihkan((string) ($in['nama'] ?? ''), 80);
        $kat = (string) ($in['kategori'] ?? 'PERTANYAAN');
        $pesan = self::bersihkan((string) ($in['pesan'] ?? ''), self::MAKS);
        $kontak = preg_replace('/\D/', '', (string) ($in['kontak'] ?? ''));
        if (!empty($in['website'])) throw new GalatKabari(400, 'Permintaan tidak valid.');
        if (mb_strlen($nama) < 2) throw new GalatKabari(400, 'Isi nama Anda.');
        if (!isset(self::KATEGORI[$kat])) $kat = 'PERTANYAAN';
        if ($pesan === '') throw new GalatKabari(400, 'Tulis pesan Anda.');
        if ($kontak !== '' && (strlen($kontak) < 9 || strlen($kontak) > 15)) throw new GalatKabari(400, 'Nomor WhatsApp tidak valid (kosongkan bila tidak ingin dihubungi).');
        if ((int) Kueri::nilai('SELECT COUNT(*) FROM chat_thread WHERE ip_hash = ? AND dibuat > ?', [self::ipHash(), Waktu::sekarang() - 3600000]) >= 5) {
            throw new GalatKabari(429, 'Terlalu banyak percakapan baru. Coba lagi nanti atau hubungi kami lewat telepon.');
        }
        $token = bin2hex(random_bytes(16));
        $id = Kueri::jalankan("INSERT INTO chat_thread (token, nama, kontak, kategori, status, ip_hash, dibuat, terakhir, belum_staf, belum_pasien) VALUES (?, ?, ?, ?, 'OPEN', ?, ?, ?, 1, 0)",
            [$token, $nama, $kontak === '' ? null : Teks::normWa($kontak), $kat, self::ipHash(), Waktu::sekarang(), Waktu::sekarang()]);
        self::tambah($id, 'PASIEN', $nama, $pesan);
        self::tambah($id, 'SISTEM', null, 'Terima kasih, ' . $nama . '. Pesan Anda sudah kami terima. Admisi akan membalas pada jam layanan (' . Pengaturan::kontak('JAM') . '). Untuk keadaan darurat, segera datang ke IGD.');
        Notifikasi::keStaf('ADMISI', null, 'CHAT', 'Chat baru dari ' . $nama . ' (' . self::KATEGORI[$kat] . '): ' . mb_substr($pesan, 0, 80), 'chat:' . $id);
        if ($kat === 'KELUHAN') {          // keluhan lewat chat otomatis menjadi tiket komplain (ditindaklanjuti Humas, tetap dibalas admisi di chat)
            Komplain::buat(['sumber' => 'CHAT', 'nama' => $nama, 'isi' => $pesan, 'kontak' => $kontak === '' ? null : $kontak, 'ref_id' => $id]);
        }
        return ['token' => $token];
    }

    public static function kirimPasien(string $token, string $isi): void {
        $t = self::threadToken($token);
        $isi = self::bersihkan($isi, self::MAKS);
        if ($isi === '') throw new GalatKabari(400, 'Tulis pesan Anda.');
        if ((int) Kueri::nilai("SELECT COUNT(*) FROM chat_pesan WHERE thread_id = ? AND dari = 'PASIEN' AND dibuat > ?", [$t['id'], Waktu::sekarang() - 300000]) >= 12) {
            throw new GalatKabari(429, 'Terlalu cepat. Mohon tunggu sebentar.');
        }
        self::tambah((int) $t['id'], 'PASIEN', $t['nama'], $isi);
        Kueri::jalankan("UPDATE chat_thread SET status = 'OPEN', terakhir = ?, belum_staf = belum_staf + 1 WHERE id = ?", [Waktu::sekarang(), $t['id']]);
        if ((int) $t['belum_staf'] === 0) {
            Notifikasi::keStaf('ADMISI', null, 'CHAT', 'Balasan baru dari ' . $t['nama'] . ': ' . mb_substr($isi, 0, 80), 'chat:' . $t['id']);
        }
    }

    public static function pollPasien(string $token, int $after): array {
        $t = self::threadToken($token);
        $msgs = array_map(self::pesanJson(...), Kueri::semua('SELECT * FROM chat_pesan WHERE thread_id = ? AND id > ? ORDER BY id LIMIT 100', [$t['id'], $after]));
        if ((int) $t['belum_pasien'] > 0) Kueri::jalankan('UPDATE chat_thread SET belum_pasien = 0 WHERE id = ?', [$t['id']]);
        return ['status' => $t['status'], 'nama' => $t['nama'], 'baru' => (int) $t['belum_pasien'], 'msgs' => $msgs];
    }

    // ---------- sisi staf (admisi) ----------
    public static function daftar(string $status = 'OPEN'): array {
        $w = $status === 'ALL' ? '1=1' : 'c.status = ' . ($status === 'CLOSED' ? "'CLOSED'" : "'OPEN'");
        $rows = Kueri::semua("SELECT c.id, c.nama, c.kontak, c.kategori, c.status, c.terakhir, c.belum_staf,
            (SELECT isi FROM chat_pesan m WHERE m.thread_id = c.id AND m.dari <> 'SISTEM' ORDER BY m.id DESC LIMIT 1) AS terakhir_isi
            FROM chat_thread c WHERE $w ORDER BY (c.belum_staf > 0) DESC, c.terakhir DESC LIMIT 100");
        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id']; $r['belum_staf'] = (int) $r['belum_staf'];
            $r['jam'] = Waktu::jam((int) $r['terakhir']); $r['tanggal'] = Waktu::tanggal((int) $r['terakhir']);
            $r['kategori_label'] = self::KATEGORI[$r['kategori']] ?? $r['kategori'];
            $r['terakhir_isi'] = mb_substr((string) $r['terakhir_isi'], 0, 90);
        }
        return $rows;
    }

    public static function belumStaf(): int { return (int) Kueri::nilai("SELECT COALESCE(SUM(belum_staf), 0) FROM chat_thread WHERE status = 'OPEN'"); }

    public static function stafBaca(int $id, int $after): array {
        $t = Kueri::satu('SELECT * FROM chat_thread WHERE id = ?', [$id]);
        if (!$t) throw new GalatKabari(404, 'Percakapan tidak ditemukan.');
        $msgs = array_map(self::pesanJson(...), Kueri::semua('SELECT * FROM chat_pesan WHERE thread_id = ? AND id > ? ORDER BY id LIMIT 200', [$id, $after]));
        if ((int) $t['belum_staf'] > 0) Kueri::jalankan('UPDATE chat_thread SET belum_staf = 0 WHERE id = ?', [$id]);
        return ['thread' => ['id' => (int) $t['id'], 'nama' => $t['nama'], 'kontak' => $t['kontak'], 'kategori_label' => self::KATEGORI[$t['kategori']] ?? $t['kategori'], 'status' => $t['status'],
            'dibuat' => Waktu::tanggal((int) $t['dibuat']) . ' ' . Waktu::jam((int) $t['dibuat'])], 'msgs' => $msgs];
    }

    public static function stafKirim(int $id, string $isi, string $nama): void {
        $t = Kueri::satu('SELECT * FROM chat_thread WHERE id = ?', [$id]);
        if (!$t) throw new GalatKabari(404, 'Percakapan tidak ditemukan.');
        $isi = self::bersihkan($isi, self::MAKS);
        if ($isi === '') throw new GalatKabari(400, 'Tulis balasan.');
        self::tambah($id, 'STAF', $nama, $isi);
        Kueri::jalankan("UPDATE chat_thread SET status = 'OPEN', terakhir = ?, belum_staf = 0, belum_pasien = belum_pasien + 1 WHERE id = ?", [Waktu::sekarang(), $id]);
    }

    public static function stafTutup(int $id): void {
        if (!Kueri::nilai('SELECT 1 FROM chat_thread WHERE id = ?', [$id])) throw new GalatKabari(404, 'Percakapan tidak ditemukan.');
        Kueri::jalankan("UPDATE chat_thread SET status = 'CLOSED', belum_staf = 0 WHERE id = ?", [$id]);
        self::tambah($id, 'SISTEM', null, 'Percakapan ditutup oleh admisi. Silakan mulai percakapan baru bila masih ada pertanyaan.');
        Kueri::jalankan('UPDATE chat_thread SET belum_pasien = belum_pasien + 1 WHERE id = ?', [$id]);
    }
}
