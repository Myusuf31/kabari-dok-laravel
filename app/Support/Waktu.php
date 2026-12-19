<?php

namespace App\Support;

/**
 * Waktu WIB dengan dukungan "lompat waktu" demo. SEMUA logika memakai self::sekarang(), bukan now() bawaan Laravel.
 */
class Waktu
{
    // ---------- waktu (WIB = UTC+7). SEMUA logika memakai now(), bukan time() ----------
    public const WIB_MS = 7 * 3600000;
    public const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    public const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public static function geser(bool $fresh = false): int {
        static $c = null;
        if ($c === null || $fresh) $c = (int) (Kueri::nilai('SELECT offset_ms FROM clock WHERE id = 1') ?? 0);
        return $c;
    }

    public static function sekarang(): int { return (int) (microtime(true) * 1000) + self::geser(); }

    public static function tanggal(int $ts): string { return gmdate('Y-m-d', intdiv($ts + self::WIB_MS, 1000)); }

    public static function jam(int $ts): string { return gmdate('H:i', intdiv($ts + self::WIB_MS, 1000)); }

    public static function keMs(string $date, string $time): int { return strtotime($date . 'T' . $time . ':00Z') * 1000 - self::WIB_MS; }

    public static function tambahHari(string $date, int $n): string { return gmdate('Y-m-d', strtotime($date . 'T00:00:00Z') + $n * 86400); }

    public static function hariKe(string $date): int { return (int) gmdate('w', strtotime($date . 'T00:00:00Z')); }

    public static function indo(string $date): string {
        [$y, $m, $d] = array_map('intval', explode('-', $date));
        return self::HARI[self::hariKe($date)] . ', ' . $d . ' ' . self::BULAN[$m - 1] . ' ' . $y;
    }

    public static function pendek(string $date): string {
        [$y, $m, $d] = array_map('intval', explode('-', $date));
        return self::HARI[self::hariKe($date)] . ', ' . $d . ' ' . self::BULAN[$m - 1];
    }
}
