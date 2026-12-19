<?php

use App\Http\Controllers\Api\FhirController;
use App\Http\Controllers\Api\StafController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\Demo\KontrolController;
use App\Http\Controllers\JadwalUlangController;
use App\Http\Controllers\Khanza;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\Staf\AkunController;
use App\Http\Controllers\Staf\CutiController;
use App\Http\Controllers\Staf\HalamanController;
use App\Http\Controllers\Staf\KelolaAkunController;
use App\Http\Controllers\Staf\KelolaDokterController;
use App\Http\Controllers\Staf\KelolaKontakController;
use App\Http\Controllers\Staf\KelolaSatusehatController;
use App\Http\Controllers\Staf\KelolaSimrsController;
use App\Http\Controllers\Staf\KelolaWaController;
use App\Http\Controllers\Staf\KomplainController;
use App\Http\Controllers\Staf\MasukController;
use App\Http\Controllers\Staf\MenuDokterController;
use App\Http\Controllers\Staf\WajahController;
use App\Http\Controllers\Staf\WalkinController;
use App\Http\Controllers\TestimoniController;
use App\Http\Controllers\TiketController;
use App\Services\Terjadwal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$formulir = ['get', 'post'];

// ---------- halaman pasien ----------
Route::get('/', [BerandaController::class, 'beranda']);
Route::get('poli', [BerandaController::class, 'poli']);
Route::get('dokter', [BerandaController::class, 'dokter']);
Route::get('pantau', [BerandaController::class, 'pantau']);
Route::get('integrasi', [BerandaController::class, 'integrasi']);
Route::match($formulir, 'daftar', [PendaftaranController::class, 'daftar']);
Route::match($formulir, 'tiket', [TiketController::class, 'tiket']);
Route::match($formulir, 'reschedule', [JadwalUlangController::class, 'pilih']);
Route::match($formulir, 'testimoni', [TestimoniController::class, 'testimoni']);

// ---------- staf ----------
Route::get('staf/login', [MasukController::class, 'form']);
Route::post('staf/login', [MasukController::class, 'masuk']);
Route::get('masuk-dokter', [MasukController::class, 'formDokter']);
Route::post('masuk-dokter', [MasukController::class, 'masukWajah']);
Route::get('staf/logout', [MasukController::class, 'keluar']);

Route::prefix('staf')->group(function () use ($formulir) {
    Route::middleware('staf')->group(function () use ($formulir) {
        Route::get('/', [HalamanController::class, 'index']);
        Route::get('pesan', [HalamanController::class, 'pesan']);
        Route::match($formulir, 'akun', [AkunController::class, 'akun']);
    });
    Route::middleware('staf:ADMISI,ADMIN')->group(function () use ($formulir) {
        Route::match($formulir, 'cuti', [CutiController::class, 'cuti']);
        Route::get('admisi', [HalamanController::class, 'admisi']);
        Route::get('konfirmasi', [HalamanController::class, 'konfirmasi']);
        Route::get('chat', [HalamanController::class, 'chat']);
        Route::get('simrs_unduh', [HalamanController::class, 'simrsUnduh']);
    });
    Route::middleware('staf:ADMISI,ADMIN,HUMAS')->group(function () use ($formulir) {
        Route::get('perubahan', [HalamanController::class, 'perubahan']);
        Route::get('perubahan_detail', [HalamanController::class, 'perubahanDetail']);
        Route::get('metrik', [HalamanController::class, 'metrik']);
        Route::get('testimoni', [HalamanController::class, 'testimoni']);
        Route::match($formulir, 'komplain', [KomplainController::class, 'komplain']);
    });
    Route::middleware('staf:PERAWAT_POLI,ADMISI,ADMIN')->group(function () use ($formulir) {
        Route::get('perawat', [HalamanController::class, 'perawat']);
        Route::match($formulir, 'walkin', [WalkinController::class, 'walkin']);
    });
    Route::get('dokter', [HalamanController::class, 'dokter'])->middleware('staf:DOKTER,ADMIN');
    Route::get('jadwal_saya', [MenuDokterController::class, 'jadwal'])->middleware('staf:DOKTER');
    Route::get('metrik_saya', [MenuDokterController::class, 'metrik'])->middleware('staf:DOKTER');
    Route::middleware('staf:DOKTER,ADMIN')->group(function () {
        Route::get('wajah', [WajahController::class, 'halaman']);
        Route::post('wajah', [WajahController::class, 'simpan']);
        Route::post('wajah/hapus', [WajahController::class, 'hapus']);
    });
    Route::get('humas', [HalamanController::class, 'humas'])->middleware('staf:HUMAS,ADMIN');
    Route::middleware('staf:ADMIN')->group(function () use ($formulir) {
        Route::match($formulir, 'kelola_akun', [KelolaAkunController::class, 'kelolaAkun']);
        Route::get('kelola_dokter', [KelolaDokterController::class, 'daftar']);
        Route::match($formulir, 'kelola_dokter_form', [KelolaDokterController::class, 'form']);
        Route::match($formulir, 'kelola_kontak', [KelolaKontakController::class, 'kontak']);
        Route::match($formulir, 'kelola_satusehat', [KelolaSatusehatController::class, 'satusehat']);
        Route::match($formulir, 'kelola_simrs', [KelolaSimrsController::class, 'simrs']);
        Route::match($formulir, 'kelola_wa', [KelolaWaController::class, 'wa']);
    });
});

// ---------- API yang membutuhkan login staf ----------
Route::match($formulir, 'api/staf', StafController::class)->middleware('staf');
Route::get('api/fhir', FhirController::class)->middleware('staf:ADMIN');

// ---------- khusus mode demo ----------
Route::middleware('demo')->group(function () use ($formulir) {
    Route::get('demo', fn () => redirect(url('demo/simulator')));
    Route::get('demo/simulator', [KontrolController::class, 'simulator'])->middleware(app()->isProduction() ? ['staf:ADMIN,ADMISI'] : []);
    Route::get('demo/kontrol', [KontrolController::class, 'halaman'])->middleware('staf:ADMIN,ADMISI');
    Route::match($formulir, 'api/demo', [KontrolController::class, 'api'])->middleware('staf:ADMIN,ADMISI');
    Route::match($formulir, 'simrs-khanza', [Khanza\SimulasiController::class, 'index'])->middleware('staf:ADMIN,ADMISI');
});
// API SIMRS Khanza simulasi: otentikasi lewat header X-Token, tanpa sesi
Route::get('simrs-khanza/api', Khanza\ApiController::class)->withoutMiddleware('web');
Route::get('simrs-khanza/api.php', Khanza\ApiController::class)->withoutMiddleware('web');

// ---------- cron lewat HTTP (bila hosting tidak bisa menjalankan perintah artisan) ----------
Route::get('cron', function (Request $req) {
    $kunci = config('kabari.cron_key');
    abort_if($kunci === '' || ! hash_equals($kunci, (string) $req->query('key', '')), 403, 'Tidak diizinkan.');

    return response()->json(Terjadwal::jalankan(), 200, [], JSON_UNESCAPED_UNICODE);
})->withoutMiddleware('web');

// ---------- alamat lama berakhiran .php (tautan di pesan WA yang sudah terkirim) dialihkan ke alamat baru ----------
Route::get('{lama}.php', function (Request $req, string $lama) {
    $baru = preg_replace('~(^|/)index$~', '', $lama);
    $q = $req->getQueryString();

    return redirect(url($baru).($q ? '?'.$q : ''), 301);
})->where('lama', '(?:(?:staf|demo|simrs-khanza|api)/)?[a-z_]+');
