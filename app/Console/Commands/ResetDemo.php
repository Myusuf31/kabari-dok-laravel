<?php

namespace App\Console\Commands;

use App\Services\DataDemo;
use Illuminate\Console\Command;

class ResetDemo extends Command
{
    protected $signature = 'kabari:reset-demo {--force : Jalankan tanpa bertanya}';

    protected $description = 'Kosongkan SEMUA data transaksi lalu isi ulang data contoh';

    public function handle(): int
    {
        if (! config('kabari.demo_mode')) {
            $this->error('Ditolak: DEMO_MODE=false. Perintah ini menghapus seluruh data pendaftaran.');

            return self::FAILURE;
        }
        if (! $this->option('force') && ! $this->confirm('Semua pendaftaran, akun, dan jadwal akan dihapus lalu diisi data contoh. Lanjutkan?')) {
            return self::FAILURE;
        }
        $this->line(json_encode(DataDemo::isi(), JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }
}
