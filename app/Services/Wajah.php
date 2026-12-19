<?php

namespace App\Services;

use App\Exceptions\GalatKabari;
use App\Support\Kueri;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Login wajah dokter. Browser mengubah wajah menjadi 128 angka ciri (face-api); server hanya menerima dan membandingkan angka itu.
 * Foto tidak dikirim dan tidak disimpan. Cukup untuk demo: pemeriksaan "wajah hidup" (menoleh) dilakukan di browser, bukan perangkat khusus.
 */
class Wajah
{
    public const JUMLAH = 3;              // potret ciri per pengiriman
    private const BATAS = 0.47;           // jarak maksimum dianggap orang yang sama (makin kecil makin ketat; bawaan pustaka 0,6)
    private const SELISIH = 0.07;         // dokter terdekat harus jelas lebih mirip daripada dokter kedua

    /** Periksa kiriman browser: JUMLAH deret berisi 128 angka. */
    private static function sah(mixed $ciri): array
    {
        if (! is_array($ciri) || count($ciri) !== self::JUMLAH || ! array_is_list($ciri)) {
            throw new GalatKabari(400, 'Data wajah tidak lengkap. Ulangi.');
        }
        $o = [];
        foreach ($ciri as $c) {
            if (! is_array($c) || count($c) !== 128 || ! array_is_list($c)) {
                throw new GalatKabari(400, 'Data wajah tidak lengkap. Ulangi.');
            }
            $b = [];
            foreach ($c as $x) {
                if ((! is_int($x) && ! is_float($x)) || ! is_finite((float) $x) || abs($x) > 1.5) {
                    throw new GalatKabari(400, 'Data wajah tidak valid. Ulangi.');
                }
                $b[] = round((float) $x, 6);
            }
            $o[] = $b;
        }

        return $o;
    }

    private static function jarak(array $a, array $b): float
    {
        $s = 0.0;
        foreach ($a as $i => $x) {
            $s += ($x - $b[$i]) ** 2;
        }

        return sqrt($s);
    }

    /** [dokter_id => jarak rata-rata], terdekat dulu. */
    private static function peringkat(array $ciri): array
    {
        $o = [];
        foreach (Kueri::semua('SELECT w.dokter_id, w.ciri FROM wajah_dokter w JOIN dokter d ON d.id = w.dokter_id AND d.aktif = 1') as $r) {
            try {
                $simpan = json_decode(Crypt::decryptString($r['ciri']), true);
            } catch (Throwable) {
                continue;          // APP_KEY berganti: wajah harus didaftarkan ulang
            }
            $o[(int) $r['dokter_id']] = array_sum(array_map(fn ($c) => min(array_map(fn ($s) => self::jarak($c, $s), $simpan)), $ciri)) / count($ciri);
        }
        asort($o);

        return $o;
    }

    public static function kenali(mixed $ciri): ?int
    {
        $p = self::peringkat(self::sah($ciri));
        $id = array_key_first($p);
        $j = array_values($p);

        return $id !== null && $j[0] <= self::BATAS && (! isset($j[1]) || $j[1] - $j[0] >= self::SELISIH) ? $id : null;
    }

    public static function daftarkan(int $dokterId, mixed $ciri, string $oleh): void
    {
        $ciri = self::sah($ciri);
        if (max(self::jarak($ciri[0], $ciri[1]), self::jarak($ciri[0], $ciri[2]), self::jarak($ciri[1], $ciri[2])) > self::BATAS) {
            throw new GalatKabari(400, 'Potret wajah tidak konsisten. Pastikan hanya satu orang di depan kamera dan cahaya cukup.');
        }
        foreach (self::peringkat($ciri) as $id => $j) {
            if ($id !== $dokterId && $j <= self::BATAS + self::SELISIH) {
                throw new GalatKabari(409, 'Wajah ini sudah terdaftar untuk dokter lain. Satu wajah hanya untuk satu dokter.');
            }
        }
        Kueri::jalankan('REPLACE INTO wajah_dokter (dokter_id, ciri, oleh, dibuat) VALUES (?, ?, ?, ?)',
            [$dokterId, Crypt::encryptString(json_encode($ciri)), $oleh, (int) (microtime(true) * 1000)]);
        Audit::catat($oleh, 'WAJAH_DAFTAR', 'dokter', $dokterId);
    }

    public static function hapus(int $dokterId, string $oleh): void
    {
        Kueri::jalankan('DELETE FROM wajah_dokter WHERE dokter_id = ?', [$dokterId]);
        Audit::catat($oleh, 'WAJAH_HAPUS', 'dokter', $dokterId);
    }

    public static function ada(int $dokterId): bool
    {
        return (bool) Kueri::nilai('SELECT 1 FROM wajah_dokter WHERE dokter_id = ?', [$dokterId]);
    }
}
