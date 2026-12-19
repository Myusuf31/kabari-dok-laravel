<?php

use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\PublikController;
use App\Http\Controllers\Api\WaCallbackController;
use App\Http\Controllers\Api\WaSimulatorController;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

// API tanpa sesi/cookie (dipakai halaman pasien, simulator, dan gateway WhatsApp). API staf ada di routes/web.php.
Route::get('board', [PublikController::class, 'papan']);
Route::get('ticket', [PublikController::class, 'tiket']);
Route::post('respons', [PublikController::class, 'respons']);
Route::post('bpjs', [PublikController::class, 'bpjs']);
Route::post('pasien_lama', [PublikController::class, 'pasienLama']);
Route::match(['get', 'post'], 'chat', ChatController::class);
// Simulator menampilkan semua nomor & pesan dan bisa menjawab sebagai dokter: di hosting wajib masuk sebagai Admin/Admisi.
Route::match(['get', 'post'], 'wa', WaSimulatorController::class)->middleware(app()->isProduction()
    ? [EncryptCookies::class, StartSession::class, 'demo', 'staf:ADMIN,ADMISI']
    : ['demo']);

// Alamat callback WAHA dipertahankan persis seperti versi lama
Route::match(['get', 'post'], 'wa_callback.php', WaCallbackController::class);
Route::match(['get', 'post'], 'wa_callback', WaCallbackController::class);
