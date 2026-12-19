<?php

use App\Http\Middleware\ModeDemo;
use App\Http\Middleware\Staf;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // isian dibersihkan sendiri di controller/layanan (kata sandi tidak boleh dipangkas diam-diam)
        $middleware->remove([TrimStrings::class, ConvertEmptyStringsToNull::class]);
        $middleware->alias(['staf' => Staf::class, 'demo' => ModeDemo::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['password', 'lama', 'baru', 'ulang', 'nik', 'api_token']);

        $exceptions->render(function (Throwable $e, Request $req) {
            $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;
            if ($status === 419) {        // token formulir (CSRF) kedaluwarsa
                if ($req->is('api/*')) {
                    return $req->user()
                        ? response()->json(['error' => 'Sesi formulir kedaluwarsa. Muat ulang halaman.'], 400)
                        : response()->json(['error' => 'Sesi berakhir. Silakan masuk lagi.'], 401);
                }

                return response()->view('errors.galat', ['kode' => 400, 'pesan' => 'Sesi formulir kedaluwarsa. Kembali, muat ulang halaman, lalu coba lagi.'], 400);
            }
            if ($req->is('api/*')) {
                $pesan = [404 => 'Endpoint tidak dikenal.', 405 => 'Metode tidak diizinkan.', 403 => $e->getMessage() ?: 'Tidak diizinkan.'][$status] ?? 'Terjadi kesalahan di server.';

                return response()->json(['error' => $pesan], $status);
            }
            if ($e instanceof HttpExceptionInterface) {
                $pesan = $status === 404 && str_contains($e->getMessage(), 'route') ? '' : $e->getMessage();

                return response()->view('errors.galat', ['kode' => $status, 'pesan' => $pesan ?: 'Halaman tidak ditemukan atau tidak bisa dibuka.'], $status, $e->getHeaders());
            }

            return null;     // galat lain: halaman galat bawaan Laravel (rincian hanya saat APP_DEBUG=true)
        });
    })->create();
