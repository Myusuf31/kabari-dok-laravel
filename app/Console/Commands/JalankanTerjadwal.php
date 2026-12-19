<?php

namespace App\Console\Commands;

use App\Services\Terjadwal;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class JalankanTerjadwal extends Command
{
    protected $signature = 'kabari:terjadwal';

    protected $description = 'Jalankan pekerjaan terjadwal KABARI-DOK (sesi, batas waktu, konfirmasi & pengingat, sinkron SIMRS)';

    public function handle(): int
    {
        // cron hosting memanggil perintah ini langsung tiap menit: jangan sampai dua proses berjalan bersamaan dan WA terkirim dua kali
        $kunci = Cache::lock('kabari-terjadwal', 300);
        if (! $kunci->get()) {
            $this->line('Proses sebelumnya masih berjalan.');

            return self::SUCCESS;
        }
        try {
            if (app()->isProduction() && $this->adaMigrasiBaru()) {
                $kode = Artisan::call('migrate', ['--force' => true]);
                $this->line(Artisan::output());
                if ($kode !== 0) {
                    return self::FAILURE;
                }
            }
            $this->line(json_encode(Terjadwal::jalankan(), JSON_UNESCAPED_UNICODE));
        } finally {
            $kunci->release();
        }

        return self::SUCCESS;
    }

    /** Setelah deploy dari GitHub, kolom/tabel baru dipasang sendiri oleh cron (FTP tidak bisa menjalankan perintah). */
    private function adaMigrasiBaru(): bool
    {
        $berkas = array_map(fn ($f) => basename($f, '.php'), glob(database_path('migrations/*.php')) ?: []);

        return array_diff($berkas, DB::table('migrations')->pluck('migration')->all()) !== [];
    }
}
