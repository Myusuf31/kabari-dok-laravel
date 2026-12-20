<?php

namespace App\Services;

use App\Support\Kueri;
use App\Support\Periode;
use App\Support\Waktu;

/**
 * Metrik pribadi dokter. Ketepatan waktu & konfirmasi memakai IndikatorMutu, sumber yang sama dengan halaman Metrik Humas/Admin,
 * jadi angkanya selalu sama. Ditambah data pelayanan nyata: pasien dilayani, lama layanan, dan penilaian pasien.
 */
class MetrikDokter
{
    public static function data(int $dokterId, Periode $p): array
    {
        $m = IndikatorMutu::dokter($dokterId, $p);
        $k = Kueri::satu("SELECT COALESCE(SUM(k.status = 'SELESAI'), 0) AS selesai, COALESCE(SUM(k.status = 'TIDAK_HADIR'), 0) AS absen,
                AVG(CASE WHEN k.status = 'SELESAI' AND k.selesai - k.mulai BETWEEN 60000 AND 5400000 THEN (k.selesai - k.mulai) / 60000 END) AS lama
            FROM kunjungan k JOIN sesi s ON s.id = k.sesi_id WHERE s.dokter_id = ? AND s.tanggal BETWEEN ? AND ?", [$dokterId, $m['dari'], $m['sampai']]);
        $r = Kueri::satu('SELECT COUNT(*) AS n, AVG(t.skor) AS rata FROM testimoni t JOIN kunjungan k ON k.id = t.kunjungan_id JOIN sesi s ON s.id = k.sesi_id
            WHERE s.dokter_id = ? AND s.tanggal BETWEEN ? AND ?', [$dokterId, $m['dari'], $m['sampai']]);
        $m['layanan'] = ['selesai' => (int) $k['selesai'], 'absen' => (int) $k['absen'], 'lama' => $k['lama'] === null ? null : (int) round((float) $k['lama']),
            'rencana' => (int) round((float) Kueri::nilai('SELECT avg_min FROM dokter WHERE id = ?', [$dokterId])), 'ulasan' => (int) $r['n'], 'rata' => $r['rata'] === null ? null : round((float) $r['rata'], 1)];
        $m['saran'] = self::saran($m);

        return $m;
    }

    /** Catatan singkat untuk dokter sendiri: fakta dulu, lalu langkah yang bisa dilakukan. */
    private static function saran(array $m): array
    {
        $t = $m['total'];
        if (! $t['sesi']) {
            return ['Belum ada praktik yang bisa dinilai pada periode ini.'];
        }
        $o = [];
        if ($t['terlambat']) {
            $o[] = "{$t['terlambat']} dari {$t['berjalan']} praktik mulai terlambat, rata-rata {$t['rata_telat']} menit."
                .($m['hari_telat'] ? " Paling sering hari {$m['hari_telat']}." : '').' Bila tahu akan terlambat, balas WA konfirmasi lebih awal agar jam pasien ikut bergeser.';
        } elseif ($t['berjalan']) {
            $o[] = 'Semua praktik pada periode ini mulai tepat waktu.';
        }
        if ($t['lupa']) {
            $o[] = "{$t['lupa']} konfirmasi tidak Anda jawab sendiri atau melewati batas waktu, sehingga admisi perlu menelepon.";
        }
        if ($t['batal_mendadak']) {
            $o[] = "{$t['batal_mendadak']} praktik dibatalkan kurang dari ".IndikatorMutu::BATAL_MENDADAK_JAM.' jam sebelum mulai. Kabari admisi lebih awal supaya pasien sempat memilih jadwal lain.';
        }
        $l = $m['layanan'];
        if ($l['lama'] !== null && $l['selesai'] >= 5 && abs($l['lama'] - $l['rencana']) >= 4) {
            $o[] = "Rata-rata layanan {$l['lama']} menit per pasien, perkiraan sistem {$l['rencana']} menit. Minta admisi menyesuaikan jam praktik bila selisih ini menetap.";
        }

        return $o;
    }
}
