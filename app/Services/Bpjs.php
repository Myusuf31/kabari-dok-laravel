<?php

namespace App\Services;

use App\Exceptions\GalatKabari;

/**
 * Adaptor kepesertaan BPJS Kesehatan. STATUS: purwarupa memakai SIMULASI (BPJS_MODE=simulated), belum terhubung ke server BPJS
 * dan setiap tampilan hasilnya diberi label "simulasi". Bentuk keluaran meniru layanan peserta BPJS agar nanti cukup mengisi cekLive().
 */
class Bpjs
{
    public const LABEL = [
        'AKTIF' => 'Kepesertaan aktif', 'TIDAK_AKTIF' => 'Kepesertaan tidak aktif',
        'TIDAK_DITEMUKAN' => 'Peserta tidak ditemukan', 'FORMAT_SALAH' => 'Masukkan NIK (16 digit) atau nomor kartu BPJS (13 digit)',
    ];

    public static function formatKartu(string $no): bool { return (bool) preg_match('/^\d{13}$/', $no); }

    public static function formatNik(string $no): bool { return (bool) preg_match('/^\d{16}$/', $no); }

    public static function samarkan(?string $no): string { return $no && strlen($no) >= 8 ? substr($no, 0, 4) . '•••••' . substr($no, -3) : ''; }

    public static function simulasi(): bool { return config('kabari.bpjs_mode') !== 'live'; }

    /**
     * Cek kepesertaan dengan NIK (16 digit) atau nomor kartu (13 digit).
     * Mengembalikan ['status', 'label', 'simulasi', 'via' => NIK|KARTU, 'kartu' (disamarkan), 'no_kartu' (lengkap, HANYA untuk server),
     * 'peserta' => [nama, jenis, kelas, faskes, keterangan] | null].
     */
    public static function cek(string $input): array {
        $no = preg_replace('/\D/', '', $input);
        $via = strlen($no) === 16 ? 'NIK' : 'KARTU';
        if (config('kabari.bpjs_mode') === 'live') return self::cekLive($no, $via);
        return self::cekSimulasi($no, $via);
    }

    /**
     * SIMULASI (bukan data BPJS). Aturan uji:
     *  - Nomor kartu: berawalan 0000 -> tidak aktif, berawalan 9999 -> tidak ditemukan, lainnya -> aktif.
     *  - NIK: berawalan 99 -> tidak ditemukan, berakhiran 0000 -> tidak aktif, lainnya -> aktif.
     * Nama/kelas/faskes dibuat tetap (deterministik) dari nomor, semuanya data contoh.
     */
    public static function cekSimulasi(string $no, string $via): array {
        $kartu = null;
        if ($via === 'NIK') {
            if (!self::formatNik($no)) $st = 'FORMAT_SALAH';
            elseif (strpos($no, '99') === 0) $st = 'TIDAK_DITEMUKAN';
            else { $st = substr($no, -4) === '0000' ? 'TIDAK_AKTIF' : 'AKTIF'; $kartu = '0001' . substr($no, -9); }
        } else {
            if (!self::formatKartu($no)) $st = 'FORMAT_SALAH';
            elseif (strpos($no, '0000') === 0) { $st = 'TIDAK_AKTIF'; $kartu = $no; }
            elseif (strpos($no, '9999') === 0) $st = 'TIDAK_DITEMUKAN';
            else { $st = 'AKTIF'; $kartu = $no; }
        }
        $peserta = null;
        if ($kartu) {
            $h = crc32($no);
            $nama = ['Siti Rahmawati', 'Budi Santoso', 'Dewi Lestari', 'Agus Prasetyo', 'Rina Wulandari', 'Joko Susilo', 'Ani Kusumawati', 'Hendra Wijaya'];
            $jenis = ['PBI APBN', 'Pekerja Penerima Upah (PPU)', 'Peserta Mandiri (PBPU)', 'PBI APBD'];
            $faskes = ['Puskesmas Contoh Kota', 'Klinik Pratama Contoh', 'Praktik Dokter Keluarga Contoh', 'Puskesmas Contoh Selatan'];
            $peserta = [
                'nama' => $nama[$h % count($nama)], 'jenis' => $jenis[intdiv($h, 7) % count($jenis)],
                'kelas' => 'Kelas ' . (1 + intdiv($h, 11) % 3), 'faskes' => $faskes[intdiv($h, 13) % count($faskes)],
                'keterangan' => $st === 'TIDAK_AKTIF' ? 'Iuran menunggak (contoh)' : null,
            ];
        }
        $label = self::LABEL[$st];
        if ($st === 'TIDAK_DITEMUKAN') $label = $via === 'NIK' ? 'NIK tidak terdaftar sebagai peserta BPJS' : 'Nomor kartu tidak ditemukan';
        return ['status' => $st, 'label' => $label, 'simulasi' => true, 'via' => $via, 'kartu' => self::samarkan($kartu), 'no_kartu' => $kartu, 'peserta' => $peserta];
    }

    /**
     * Titik sambung konektor sungguhan (BELUM DIBUAT). Layanan peserta BPJS untuk faskes menyediakan pencarian lewat NIK maupun
     * nomor kartu. Syarat: kerja sama faskes dengan BPJS Kesehatan dan kredensial resmi (consumer id, secret key, user key) yang
     * disimpan di .env, bukan di kode. Saat diaktifkan, pertimbangkan menyamarkan nama pada endpoint publik.
     */
    public static function cekLive(string $no, string $via): array {
        throw new GalatKabari(501, 'Konektor BPJS Kesehatan belum dikonfigurasi. Gunakan BPJS_MODE=simulated untuk demo.');
    }
}
