<?php

namespace App\Services;

use App\Support\Kueri;
use App\Support\Waktu;

/**
 * Jejak audit.
 */
class Audit
{
    // ---------- util ----------
    public static function catat(string $aktor, string $aksi, string $entitas, ?int $id, array $data = []): void {
        Kueri::jalankan('INSERT INTO audit_log (aktor, aksi, entitas, entitas_id, data, at) VALUES (?, ?, ?, ?, ?, ?)',
            [$aktor, $aksi, $entitas, $id, json_encode($data, JSON_UNESCAPED_UNICODE), Waktu::sekarang()]);
    }
}
