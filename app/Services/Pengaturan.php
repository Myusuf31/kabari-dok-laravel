<?php

namespace App\Services;

use App\Support\Kueri;

/**
 * Pengaturan yang diubah admin lewat halaman Kelola (tabel pengaturan).
 */
class Pengaturan
{
    public static function ambil(string $kunci, string $bawaan = ''): string
    {
        return (string) (Kueri::nilai('SELECT nilai FROM pengaturan WHERE kunci = ?', [$kunci]) ?? $bawaan);
    }

    public static function simpan(string $kunci, string $nilai): void
    {
        Kueri::jalankan('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)', [$kunci, $nilai]);
    }

    /** Kontak RS; bila belum diatur admin memakai nilai di config/kabari.php (.env). */
    public static function kontak(string $kunci): string
    {
        return self::ambil('KONTAK_'.$kunci, (string) config('kabari.kontak.'.strtolower($kunci), ''));
    }
}
