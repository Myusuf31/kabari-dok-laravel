<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Halaman & API khusus demo hanya ada saat DEMO_MODE=true. */
class ModeDemo
{
    public function handle(Request $req, Closure $next)
    {
        if (! config('kabari.demo_mode')) {
            if ($req->is('api/*')) {
                return response()->json(['error' => 'Fitur ini hanya aktif pada mode demo.'], 403);
            }
            abort(404, 'Halaman demo dinonaktifkan.');
        }

        return $next($req);
    }
}
