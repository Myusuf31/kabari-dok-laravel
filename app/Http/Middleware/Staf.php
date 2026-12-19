<?php

namespace App\Http\Middleware;

use App\Services\Akses;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Wajib masuk sebagai staf, opsional dengan peran tertentu: middleware('staf:ADMIN,ADMISI').
 * Sesi berlaku paling lama 8 jam sejak masuk.
 */
class Staf
{
    public const SESI_JAM = 8;

    public function handle(Request $req, Closure $next, string ...$peran)
    {
        if (Auth::check() && time() - (int) session('masuk_pada', 0) > self::SESI_JAM * 3600) {
            Auth::logout();
            $req->session()->invalidate();
        }
        $u = Auth::user();
        $api = $req->is('api/*');
        if (! $u) {
            return $api
                ? response()->json(['error' => 'Sesi berakhir. Silakan masuk lagi.'], 401)
                : redirect(url('staf/login?next='.urlencode($req->getRequestUri())));
        }
        if ($peran && ! in_array($u->role, $peran, true)) {
            return $api
                ? response()->json(['error' => 'Peran Anda tidak diizinkan.'], 403)
                : redirect(url(Akses::beranda($u->role)));
        }

        return $next($req);
    }
}
