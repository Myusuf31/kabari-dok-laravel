<?php

namespace App\Support;

/**
 * Penormalan nomor WhatsApp dan penyamaran identitas.
 */
class Teks
{
    /** Kelas & ikon pil status untuk tampilan publik */
    public static function ikonStatus(string $kelas): string {
        return ['ok' => 'bi-check-circle-fill', 'telat' => 'bi-hourglass-split', 'batal' => 'bi-x-octagon-fill', 'jalan' => 'bi-broadcast', 'selesai' => 'bi-flag-fill'][$kelas] ?? 'bi-circle';
    }

    public static function normWa(?string $no): string {
        $s = preg_replace('/[^0-9]/', '', (string) $no);
        if (strpos($s, '0') === 0) $s = '62' . substr($s, 1);
        if (strpos($s, '8') === 0) $s = '62' . $s;
        return $s;
    }

    public static function samarkanWa(?string $no): string { return $no ? substr($no, 0, 4) . '****' . substr($no, -4) : ''; }

    public static function namaSingkat(string $nama): string {            // "Siti Rahayu" -> "Siti R." (halaman publik tanpa identitas lengkap)
        $p = preg_split('/\s+/', trim($nama));
        return count($p) > 1 ? $p[0] . ' ' . mb_substr($p[1], 0, 1) . '.' : $p[0];
    }

    public static function inisial(string $slug): string {
        $k = array_values(array_filter(explode('-', $slug)));
        return strtoupper(mb_substr($k[0] ?? '?', 0, 1) . (count($k) > 1 ? mb_substr($k[1], 0, 1) : ''));
    }

    public static function bintang(int $skor, string $kelas = ''): string {
        $o = '<span class="kb-stars ' . e($kelas) . '" role="img" aria-label="' . $skor . ' dari 5 bintang">';
        for ($i = 1; $i <= 5; $i++) $o .= '<i class="bi ' . ($i <= $skor ? 'bi-star-fill' : 'bi-star') . '"></i>';
        return $o . '</span>';
    }

    /** Tautan WhatsApp dari nomor (format 62...) */
    public static function tautanWa(string $no, string $teks = ''): string {
        return 'https://wa.me/' . preg_replace('/\D/', '', $no) . ($teks !== '' ? '?text=' . rawurlencode($teks) : '');
    }
}
