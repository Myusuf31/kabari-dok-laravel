<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\LiveChat;
use Illuminate\Http\Request;

/**
 * API chat pasien (tanpa sesi; pemilik percakapan = token): POST ?r=mulai | ?r=kirim, GET ?r=poll&token=...&after=ID
 */
class ChatController extends Controller
{
    public function __invoke(Request $req)
    {
        $in = $this->isi($req);
        switch ($req->query('r')) {
            case 'mulai':
                return $this->json(LiveChat::mulai($in));
            case 'kirim':
                LiveChat::kirimPasien((string) ($in['token'] ?? ''), (string) ($in['isi'] ?? ''));

                return $this->json(['ok' => true]);
            case 'poll':
                return $this->json(LiveChat::pollPasien((string) $req->query('token', ''), (int) $req->query('after', 0)));
        }

        return $this->json(['error' => 'Endpoint tidak dikenal.'], 404);
    }
}
