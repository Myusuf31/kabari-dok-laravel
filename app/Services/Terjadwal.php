<?php

namespace App\Services;

use App\Support\Waktu;
use Throwable;

/**
 * Pekerjaan tiap menit (php artisan schedule:run / kabari:terjadwal, atau /cron?key=...):
 * membuat sesi 15 hari ke depan, memeriksa batas waktu, konfirmasi & pengingat dokter, pengingat giliran pasien, sinkron SIMRS.
 */
class Terjadwal
{
    public static function jalankan(): array
    {
        $jam = Waktu::jam(Waktu::sekarang());
        Antrean::buatSesi(Waktu::tanggal(Waktu::sekarang()), 15);
        $out = ['jam' => $jam, 'timeout' => Pengingat::batasWaktu()];
        $out['konfirmasi_h24'] = Pengingat::konfirmasiH24();
        if ($jam >= '06:00' && $jam < '12:00') {
            $out['konfirmasi_pagi'] = Pengingat::sekaliPerHari('PAGI', fn () => Pengingat::konfirmasi('PAGI'));
        }
        $out['pengingat_dokter'] = Pengingat::dokter();
        $out['pengingat_cuti'] = Pengingat::cuti();
        $out['pengingat_giliran'] = Pengingat::giliran();
        try {
            if ($s = SimrsApi::sinkronOtomatis()) {
                $out['simrs'] = $s['ringkas'];
            }
        } catch (Throwable $e) {
            report($e);
            $out['simrs'] = 'Gagal: '.$e->getMessage();
        }

        return $out;
    }
}
