<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Akses basis data singkat di atas DB facade Laravel: kueri berparameter, hasil berupa array asosiatif.
 */
class Kueri
{
    /** Semua baris. */
    public static function semua(string $sql, array $p = []): array
    {
        return array_map(fn ($r) => (array) $r, DB::select($sql, $p));
    }

    /** Satu baris pertama, atau null. */
    public static function satu(string $sql, array $p = []): ?array
    {
        $r = DB::selectOne($sql, $p);

        return $r === null ? null : (array) $r;
    }

    /** Nilai kolom pertama dari baris pertama, atau null. */
    public static function nilai(string $sql, array $p = []): mixed
    {
        $r = self::satu($sql, $p);

        return $r === null ? null : reset($r);
    }

    /** INSERT/UPDATE/DELETE; mengembalikan ID baris baru (untuk INSERT). */
    public static function jalankan(string $sql, array $p = []): int
    {
        DB::affectingStatement($sql, $p);

        return (int) DB::getPdo()->lastInsertId();
    }

    /** INSERT/UPDATE/DELETE; mengembalikan jumlah baris yang berubah. */
    public static function ubah(string $sql, array $p = []): int
    {
        return DB::affectingStatement($sql, $p);
    }
}
