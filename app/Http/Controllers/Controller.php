<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    /** Balasan JSON API: huruf Indonesia/tanda baca apa adanya dan tidak disimpan cache. */
    protected function json(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status, ['Cache-Control' => 'no-store'], JSON_UNESCAPED_UNICODE);
    }

    /** Isi permintaan POST: JSON, atau isian formulir bila bukan JSON. */
    protected function isi(Request $req): array
    {
        if (! $req->isMethod('post')) {
            return [];
        }

        return json_decode($req->getContent(), true) ?: $req->post();
    }
}
