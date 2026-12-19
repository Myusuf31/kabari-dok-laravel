<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // semua halaman staf mendapat $u = akun yang sedang masuk
        View::composer(['staf.*', 'demo.kontrol', 'khanza.*'], fn ($v) => $v->with('u', auth()->user()));
    }
}
