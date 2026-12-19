<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('kabari:terjadwal')->everyMinute()->withoutOverlapping(5);

// Di laptop: ambil balasan WA asli dari server WA tiap 10 detik (di hosting balasan masuk lewat webhook, bagian ini mati sendiri).
Schedule::call(fn () => \App\Services\WaMasuk::tarik())->everyTenSeconds()->name('kabari:wa-masuk')->when(fn () => \App\Services\WaMasuk::aktif());
