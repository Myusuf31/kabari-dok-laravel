<?php

namespace App\Services;

use App\Support\Kueri;
use App\Support\Waktu;

/**
 * Jadwal praktik ke depan untuk menu dokter. Sesi nyata tersedia 15 hari ke depan; setelah itu memakai jadwal mingguan.
 */
class JadwalDokter
{
    public const MINGGU = 4;

    /** ['minggu' => [[hari, ...7], ...], 'ringkas' => [...], 'cuti' => [...]] */
    public static function mendatang(int $dokterId): array
    {
        $today = Waktu::tanggal(Waktu::sekarang());
        $senin = Waktu::tambahHari($today, -((Waktu::hariKe($today) + 6) % 7));
        $akhir = Waktu::tambahHari($senin, self::MINGGU * 7 - 1);
        $sesi = [];
        foreach (Kueri::semua("SELECT s.id, s.tanggal, s.jam_mulai, s.jam_selesai, s.status, s.delay,
                (SELECT COUNT(*) FROM kunjungan k WHERE k.sesi_id = s.id AND k.status NOT IN ('BATAL','DIJADWAL_ULANG')) AS pasien
            FROM sesi s WHERE s.dokter_id = ? AND s.tanggal BETWEEN ? AND ? ORDER BY s.jam_mulai", [$dokterId, $today, $akhir]) as $s) {
            $sesi[$s['tanggal']][] = $s;
        }
        $mingguan = [];
        foreach (Kueri::semua('SELECT hari, jam_mulai, jam_selesai FROM jadwal WHERE dokter_id = ? ORDER BY jam_mulai', [$dokterId]) as $j) {
            $mingguan[(int) $j['hari']][] = $j + ['id' => null, 'status' => 'RENCANA', 'delay' => 0, 'pasien' => 0];
        }
        $cuti = CutiDokter::dalamRentang($dokterId, $today, Waktu::tambahHari($today, 365));
        $batasSesi = Waktu::tambahHari($today, 14);          // Antrean::buatSesi membuat 15 hari termasuk hari ini
        $minggu = [];
        $tujuh = ['sesi' => 0, 'menit' => 0, 'pasien' => 0];
        $berikut = null;
        for ($i = 0; $i < self::MINGGU * 7; $i++) {
            $t = Waktu::tambahHari($senin, $i);
            $libur = (bool) array_filter($cuti, fn ($c) => $c['mulai'] <= $t && $c['selesai'] >= $t);
            $isi = $t < $today ? [] : ($sesi[$t] ?? ($t > $batasSesi && ! $libur ? ($mingguan[Waktu::hariKe($t)] ?? []) : []));
            if ($libur) {
                $isi = array_values(array_filter($isi, fn ($s) => $s['status'] !== 'BATAL'));
            }
            foreach ($isi as $s) {
                if ($s['status'] === 'BATAL') {
                    continue;
                }
                if (! $berikut && $s['status'] !== 'SELESAI' && Waktu::keMs($t, $s['jam_selesai']) > Waktu::sekarang()) {
                    $berikut = $s + ['tanggal' => $t];
                }
                if ($t <= Waktu::tambahHari($today, 6)) {
                    $tujuh['sesi']++;
                    $tujuh['menit'] += intdiv(Waktu::keMs($t, $s['jam_selesai']) - Waktu::keMs($t, $s['jam_mulai']), 60000);
                    $tujuh['pasien'] += (int) $s['pasien'];
                }
            }
            $minggu[intdiv($i, 7)][] = ['tanggal' => $t, 'lewat' => $t < $today, 'hari_ini' => $t === $today, 'cuti' => $libur && $t >= $today, 'sesi' => $isi];
        }

        return ['minggu' => $minggu, 'tujuh' => $tujuh, 'berikut' => $berikut, 'cuti' => array_map(fn ($c) => ['mulai' => $c['mulai'], 'selesai' => $c['selesai'], 'lagi' => self::selisih($today, $c['mulai'])], $cuti)];
    }

    /** Pemberitahuan cuti di halaman dokter: sedang cuti, atau mulai paling lama 3 hari lagi. null = tidak ada. */
    public static function pemberitahuanCuti(int $dokterId): ?string
    {
        $today = Waktu::tanggal(Waktu::sekarang());
        $c = CutiDokter::dalamRentang($dokterId, $today, Waktu::tambahHari($today, Pengingat::PENGINGAT_CUTI_HARI))[0] ?? null;
        if (! $c) {
            return null;
        }
        $r = CutiDokter::rentang($c['mulai'], $c['selesai']);

        return $c['mulai'] <= $today ? "Anda sedang cuti: {$r}." : 'Cuti Anda mulai '.self::lagi(self::selisih($today, $c['mulai'])).": {$r}.";
    }

    public static function selisih(string $dari, string $ke): int
    {
        return intdiv(strtotime($ke.'T00:00:00Z') - strtotime($dari.'T00:00:00Z'), 86400);
    }

    public static function lagi(int $hari): string
    {
        return $hari <= 0 ? 'hari ini' : ($hari === 1 ? 'besok' : "{$hari} hari lagi");
    }
}
