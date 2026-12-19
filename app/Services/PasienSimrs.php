<?php

namespace App\Services;

use App\Exceptions\GalatKabari;
use App\Support\Kueri;
use App\Support\Teks;
use App\Support\Waktu;

/**
 * Pasien lama: cari di SIMRS dengan nomor rekam medis, dicocokkan dengan tanggal lahir.
 * Browser hanya menerima data tersamar (ringkas()); data lengkap hanya dipakai di server saat pendaftaran disimpan.
 */
class PasienSimrs
{
    public const PANJANG_RM = 7;          // sama dengan jumlah kotak No. RM di sampul rekam medis
    private const MAKS_GAGAL = 8;         // per alamat IP maupun per nomor RM
    private const JENDELA_MS = 600000;    // 10 menit (waktu nyata)

    /** Nomor RM boleh ditulis tanpa nol di depan. */
    public static function normRm(string $rm): string
    {
        $rm = preg_replace('/\D/', '', $rm);

        return $rm === '' ? '' : str_pad($rm, self::PANJANG_RM, '0', STR_PAD_LEFT);
    }

    public static function tanggalLahirSah(string $tgl): bool
    {
        return (bool) preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tgl, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            && $tgl >= '1900-01-01' && $tgl <= Waktu::tanggal(Waktu::sekarang());
    }

    /** Data pasien (HANYA untuk server). Melempar GalatKabari bila tidak cocok. */
    public static function cari(string $rm, string $tglLahir, string $ip): array
    {
        $rm = self::normRm($rm);
        if (strlen($rm) !== self::PANJANG_RM) {
            throw new GalatKabari(400, 'Isi nomor rekam medis ('.self::PANJANG_RM.' angka).');
        }
        if (! self::tanggalLahirSah($tglLahir)) {
            throw new GalatKabari(400, 'Isi tanggal lahir pasien dengan benar.');
        }
        // pencegah tebak-tebakan tanggal lahir
        $kunciRm = 'RM:'.substr(hash_hmac('sha256', $rm, (string) config('app.key')), 0, 16);
        $nyata = (int) (microtime(true) * 1000);
        foreach (['IP:'.$ip, $kunciRm] as $aktor) {
            if ((int) Kueri::nilai("SELECT COUNT(*) FROM audit_log WHERE aksi = 'RM_GAGAL' AND aktor = ? AND at > ?", [$aktor, $nyata - self::JENDELA_MS]) >= self::MAKS_GAGAL) {
                throw new GalatKabari(429, 'Terlalu banyak percobaan. Coba lagi 10 menit lagi atau hubungi bagian pendaftaran.');
            }
        }
        if (! SimrsApi::aktif()) {
            throw new GalatKabari(503, 'Data rekam medis sedang tidak dapat diperiksa. Silakan hubungi bagian pendaftaran.');
        }
        try {
            $p = SimrsApi::ambil('pasien', ['no_rkm_medis' => $rm, 'tgl_lahir' => $tglLahir])['list'][0] ?? null;
        } catch (GalatKabari $e) {
            logger()->warning("Cek pasien lama ke SIMRS gagal: ".$e->getMessage());
            throw new GalatKabari(503, 'Data rekam medis sedang tidak dapat diperiksa. Coba lagi sebentar atau hubungi bagian pendaftaran.');
        }
        if (! $p) {
            foreach (['IP:'.$ip, $kunciRm] as $aktor) {
                Kueri::jalankan("INSERT INTO audit_log (aktor, aksi, entitas, entitas_id, data, at) VALUES (?, 'RM_GAGAL', 'pasien', NULL, NULL, ?)", [$aktor, $nyata]);
            }
            // pesan sama untuk RM salah maupun tanggal lahir salah, agar keberadaan nomor RM tidak terungkap
            throw new GalatKabari(404, 'Nomor rekam medis dan tanggal lahir tidak cocok. Periksa kembali keduanya.');
        }
        // nomor yang pernah diperbarui pasien lewat KABARI-DOK didahulukan dari nomor di SIMRS
        $lokal = Kueri::satu('SELECT no_wa FROM pasien WHERE no_rm = ?', [$rm]);

        return [
            'no_rm' => $rm, 'nama' => (string) $p['nm_pasien'], 'tgl_lahir' => $tglLahir, 'jk' => $p['jk'] ?: null, 'alamat' => $p['alamat'] ?: null,
            'no_wa' => $lokal['no_wa'] ?? Teks::normWa($p['no_tlp'] ?? ''),
            'bpjs' => ($p['kd_pj'] ?? '') === 'BPJ', 'no_peserta' => preg_replace('/\D/', '', (string) ($p['no_peserta'] ?? '')),
        ];
    }

    /** Sebagian kecil data untuk ditampilkan agar pasien yakin datanya benar. */
    public static function ringkas(array $p): array
    {
        $kata = fn (string $k) => mb_substr($k, 0, 2).str_repeat('•', max(2, mb_strlen($k) - 2));

        return [
            'no_rm' => $p['no_rm'],
            'nama' => implode(' ', array_map($kata, preg_split('/\s+/', trim($p['nama'])))),
            'jk' => ['L' => 'Laki-laki', 'P' => 'Perempuan'][$p['jk']] ?? null,
            'wa' => strlen($p['no_wa']) >= 10 ? '0'.substr($p['no_wa'], 2, 2).'••••••'.substr($p['no_wa'], -3) : null,
            'bpjs' => $p['bpjs'],
            'kartu' => Bpjs::samarkan($p['no_peserta']) ?: null,
        ];
    }
}
