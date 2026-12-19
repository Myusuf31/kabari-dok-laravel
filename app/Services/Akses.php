<?php

namespace App\Services;

use App\Models\User;

/**
 * Peran staf: beranda, lingkup data, dan menu.
 */
class Akses
{
    public const NAMA_PERAN = ['ADMIN' => 'Superadmin (Staf IT)', 'ADMISI' => 'Admisi', 'PERAWAT_POLI' => 'Perawat Poli', 'DOKTER' => 'Dokter', 'HUMAS' => 'Humas'];
    public const NAV_PASIEN = [
        ['beranda', '', 'Beranda', 'bi-house-door'],
        ['janji', 'poli', 'Buat Janji', 'bi-calendar-plus'],
        ['pantau', 'pantau', 'Pantau Poli', 'bi-broadcast'],
        ['tiket', 'tiket', 'Cek Tiket', 'bi-ticket-perforated'],
        ['kontak', '#kontak', 'Hubungi', 'bi-telephone'],
    ];

    public static function beranda(string $role): string {
        return ['ADMIN' => 'staf/admisi', 'ADMISI' => 'staf/admisi', 'PERAWAT_POLI' => 'staf/perawat', 'DOKTER' => 'staf/dokter', 'HUMAS' => 'staf/humas'][$role] ?? 'staf/login';
    }

    /** Batas data per peran: [potongan WHERE sesi, parameter]. */
    public static function lingkupSesi(User $u): array {
        if ($u['role'] === 'PERAWAT_POLI') return ['s.poli_id = ?', [$u['poli_id']]];
        if ($u['role'] === 'DOKTER') return ['s.dokter_id = ?', [$u['dokter_id']]];
        return ['1 = 1', []];
    }

    public static function bolehSesi(User $u, array $s): bool {
        if (in_array($u['role'], ['ADMIN', 'ADMISI'], true)) return true;
        if ($u['role'] === 'PERAWAT_POLI') return (int) $s['poli_id'] === (int) $u['poli_id'];
        if ($u['role'] === 'DOKTER') return (int) $s['dokter_id'] === (int) $u['dokter_id'];
        return false;
    }

    public static function peranPemberitahuan(User $u): ?string {
        return ['ADMIN' => 'ADMISI', 'ADMISI' => 'ADMISI', 'PERAWAT_POLI' => 'PERAWAT_POLI', 'HUMAS' => 'HUMAS'][$u['role']] ?? null;
    }

    // ---------- kerangka halaman staf ----------
    public static function menu(User $u): array {
        $chat = ['chat', 'staf/chat', 'Chat', 'bi-chat-dots'];
        $ubah = ['perubahan', 'staf/perubahan', 'Perubahan', 'bi-arrow-repeat'];
        $metrik = ['metrik', 'staf/metrik', 'Metrik', 'bi-bar-chart'];
        $testi = ['testimoni', 'staf/testimoni', 'Testimoni', 'bi-star'];
        $konf = ['konfirmasi', 'staf/konfirmasi', 'Konfirmasi Dokter', 'bi-telephone-outbound'];
        $jadwal = ['jadwal', null, 'Jadwal', 'bi-calendar-week', [['cuti', 'staf/cuti', 'Cuti Dokter'], ['perubahan', 'staf/perubahan', 'Perubahan']]];
        $pesan = ['pesan', 'staf/pesan', 'Pesan Unit', 'bi-chat-square-text'];
        $komplain = ['komplain', 'staf/komplain', 'Komplain', 'bi-exclamation-diamond'];
        $humas = ['humas', 'staf/humas', 'Dashboard Humas', 'bi-megaphone'];
        // umpan balik pasien dirangkum dalam satu dropdown agar bilah menu admisi/admin tidak melebar
        $umpan = ['umpan', null, 'Umpan Balik', 'bi-chat-heart', [['humas', 'staf/humas', 'Dashboard Humas'], ['komplain', 'staf/komplain', 'Komplain'], ['testimoni', 'staf/testimoni', 'Testimoni']]];
        $umpanAdmisi = ['umpan', null, 'Umpan Balik', 'bi-chat-heart', [['komplain', 'staf/komplain', 'Komplain'], ['testimoni', 'staf/testimoni', 'Testimoni']]];
        $m = [
            'ADMIN' => [['admisi', 'staf/admisi', 'Ringkasan', 'bi-grid'], $konf, ['walkin', 'staf/walkin', 'Walk-in', 'bi-person-plus'], ['perawat', 'staf/perawat', 'Papan Poli', 'bi-list-ol'], ['dokter', 'staf/dokter', 'Dokter', 'bi-person-badge'], $ubah, $chat, $pesan, $umpan, $metrik],
            'ADMISI' => [['admisi', 'staf/admisi', 'Ringkasan', 'bi-grid'], $konf, ['walkin', 'staf/walkin', 'Walk-in', 'bi-person-plus'], ['perawat', 'staf/perawat', 'Papan Poli', 'bi-list-ol'], $jadwal, $chat, $pesan, $umpanAdmisi, $metrik],
            'PERAWAT_POLI' => [['perawat', 'staf/perawat', 'Papan Poli', 'bi-list-ol'], ['walkin', 'staf/walkin', 'Walk-in', 'bi-person-plus'], $pesan],
            'DOKTER' => [['dokter', 'staf/dokter', 'Dashboard Dokter', 'bi-person-badge'], ['jadwal_saya', 'staf/jadwal_saya', 'Jadwal Saya', 'bi-calendar-week'], ['metrik_saya', 'staf/metrik_saya', 'Metrik Saya', 'bi-bar-chart'], $pesan, ['wajah', 'staf/wajah', 'Login Wajah', 'bi-person-bounding-box']],
            'HUMAS' => [$humas, $komplain, $testi, $pesan, $metrik, $ubah],
        ];
        $menu = $m[$u['role']] ?? [];
        if ($u['role'] === 'ADMIN') {
            // menu admin dirangkum dalam satu dropdown "Staf IT" agar bilah menu tidak melebar
            $menu = array_values(array_filter($menu, fn($m) => !in_array($m[0], ['dokter', 'walkin', 'perawat'], true)));
            $menu[] = ['kelola', null, 'Staf IT', 'bi-gear', [
                ['kelola_dokter', 'staf/kelola_dokter', 'Dokter & Jadwal'], ['cuti', 'staf/cuti', 'Cuti Dokter'], ['kelola_akun', 'staf/kelola_akun', 'Akun Staf'], ['kelola_kontak', 'staf/kelola_kontak', 'Kontak RS & Gambar'], ['kelola_simrs', 'staf/kelola_simrs', 'Integrasi SIMRS'], ['kelola_satusehat', 'staf/kelola_satusehat', 'Integrasi SATUSEHAT'], ['kelola_wa', 'staf/kelola_wa', 'Saluran WhatsApp'],
                ['walkin', 'staf/walkin', 'Walk-in'], ['perawat', 'staf/perawat', 'Papan Poli'], ['dokter', 'staf/dokter', 'Dashboard Dokter']]];
        }
        if (config('kabari.demo_mode') && in_array($u['role'], ['ADMIN', 'ADMISI'], true)) $menu[] = ['demo', 'demo/kontrol', 'Demo', 'bi-sliders'];
        return $menu;
    }
}
