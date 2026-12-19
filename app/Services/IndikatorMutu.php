<?php

namespace App\Services;

use App\Support\Kueri;
use App\Support\Waktu;
use Illuminate\Support\Facades\DB;

/**
 * Indikator mutu kedisiplinan praktik dokter & poli (Komite Mutu / manajemen).
 * Pada DEMO_MODE ditambah riwayat CONTOH (tabel mutu_contoh); data contoh selalu diberi label dan NAMA DOKTER DISAMARKAN.
 */
class IndikatorMutu
{
    public const TARGET = ['tepat' => 90, 'konfirmasi' => 90];
    // target internal (%), dapat disesuaikan Komite Mutu
    public const BATAL_MENDADAK_JAM = 2;

    public static function pakaiContoh(): bool { return config('kabari.demo_mode') && (int) Kueri::nilai('SELECT COUNT(*) FROM mutu_contoh') > 0; }

    /** Rekap per sesi dari data transaksi nyata (sesi yang jam mulainya sudah lewat). */
    public static function rekapNyata(string $dari, string $sampai): array {
        $rows = Kueri::semua("SELECT s.id, s.dokter_id, s.poli_id, s.tanggal, s.jam_mulai, s.status, s.delay,
                (SELECT COUNT(*) FROM kunjungan k WHERE k.sesi_id = s.id AND k.status NOT IN ('BATAL','DIJADWAL_ULANG')) AS pasien,
                (SELECT MIN(n.dibuat) FROM notif n WHERE n.sesi_id = s.id AND n.tujuan_tipe = 'DOKTER' AND n.template LIKE 'DOKTER_KONFIRMASI_%') AS kirim,
                (SELECT MIN(e.dibuat) FROM perubahan e WHERE e.sesi_id = s.id AND e.jenis IN ('KONFIRMASI_HADIR','TERLAMBAT','BATAL') AND e.sumber IN ('WA_DOKTER','DASHBOARD_DOKTER')) AS jawab,
                (SELECT COUNT(*) FROM alert_staf a WHERE a.ref = CONCAT('sesi:', s.id) AND a.jenis = 'ESKALASI_DOKTER') AS eskalasi,
                (SELECT COUNT(*) FROM perubahan e WHERE e.sesi_id = s.id AND e.jenis = 'TERLAMBAT') AS n_telat,
                (SELECT MAX(e.dibuat) FROM perubahan e WHERE e.sesi_id = s.id AND e.jenis = 'BATAL') AS waktu_batal
            FROM sesi s WHERE s.tanggal BETWEEN ? AND ?", [$dari, $sampai]);
        $now = Waktu::sekarang(); $out = [];
        foreach ($rows as $r) {
            $mulai = Waktu::keMs($r['tanggal'], $r['jam_mulai']);
            if ($mulai > $now && $r['status'] !== 'BATAL') continue;           // belum berjalan: belum bisa dinilai
            $kirim = $r['kirim'] ? (int) $r['kirim'] : null; $jawab = $r['jawab'] ? (int) $r['jawab'] : null;
            $batal = $r['status'] === 'BATAL';
            $telat = !$batal && ($r['status'] === 'TERLAMBAT' || (int) $r['n_telat'] > 0 || (int) $r['delay'] > 0);
            $out[] = [
                'dokter_id' => (int) $r['dokter_id'], 'poli_id' => (int) $r['poli_id'], 'tanggal' => $r['tanggal'], 'jam_mulai' => $r['jam_mulai'],
                'pasien' => (int) $r['pasien'], 'dikirimi' => (bool) $kirim, 'dijawab_sendiri' => (bool) $jawab,
                'menit_respons' => ($kirim && $jawab && $jawab >= $kirim) ? (int) round(($jawab - $kirim) / 60000) : null,
                'lupa' => (bool) $kirim && ((int) $r['eskalasi'] > 0 || !$jawab),
                'terlambat' => $telat, 'delay' => $telat ? (int) $r['delay'] : 0, 'batal' => $batal,
                'batal_mendadak' => $batal && $r['waktu_batal'] && (int) $r['waktu_batal'] > $mulai - self::BATAL_MENDADAK_JAM * 3600000,
                'contoh' => false,
            ];
        }
        return $out;
    }

    public static function rekapContoh(string $dari, string $sampai): array {
        return array_map(fn($r) => [
            'dokter_id' => (int) $r['dokter_id'], 'poli_id' => (int) $r['poli_id'], 'tanggal' => $r['tanggal'], 'jam_mulai' => $r['jam_mulai'],
            'pasien' => (int) $r['pasien'], 'dikirimi' => (bool) $r['dikirimi'], 'dijawab_sendiri' => (bool) $r['dijawab_sendiri'],
            'menit_respons' => $r['menit_respons'] === null ? null : (int) $r['menit_respons'], 'lupa' => (bool) $r['lupa'],
            'terlambat' => (bool) $r['terlambat'], 'delay' => (int) $r['delay'], 'batal' => (bool) $r['batal'], 'batal_mendadak' => (bool) $r['batal_mendadak'],
            'contoh' => true,
        ], Kueri::semua('SELECT * FROM mutu_contoh WHERE tanggal BETWEEN ? AND ?', [$dari, $sampai]));
    }

    /** Agregasi satu kelompok baris rekap. */
    public static function agregat(array $rows): array {
        $sesi = count($rows); $jalan = 0; $tepat = 0; $telat = 0; $delaySum = 0; $kirim = 0; $sendiri = 0; $lupa = 0; $resp = []; $batal = 0; $mendadak = 0; $terdampak = 0;
        foreach ($rows as $r) {
            if ($r['dikirimi']) { $kirim++; if ($r['dijawab_sendiri']) $sendiri++; if ($r['lupa']) $lupa++; }
            if ($r['menit_respons'] !== null) $resp[] = $r['menit_respons'];
            if ($r['batal']) { $batal++; if ($r['batal_mendadak']) $mendadak++; $terdampak += $r['pasien']; continue; }
            $jalan++;
            if ($r['terlambat']) { $telat++; $delaySum += $r['delay']; $terdampak += $r['pasien']; } else $tepat++;
        }
        sort($resp);
        $pct = fn($a, $b) => $b ? round($a / $b * 100, 1) : null;
        return [
            'sesi' => $sesi, 'berjalan' => $jalan, 'tepat' => $tepat, 'terlambat' => $telat,
            'persen_tepat' => $pct($tepat, $jalan), 'rata_telat' => $telat ? (int) round($delaySum / $telat) : null,
            'dikirimi' => $kirim, 'dijawab_sendiri' => $sendiri, 'lupa' => $lupa, 'persen_konfirmasi' => $pct($sendiri, $kirim),
            'median_respons' => $resp ? $resp[intdiv(count($resp), 2)] : null,
            'batal' => $batal, 'batal_mendadak' => $mendadak, 'pasien_terdampak' => $terdampak,
        ];
    }

    /** Status indikator terhadap target: baik / perhatian / buruk (null = belum ada data). */
    public static function status(?float $nilai, int $target): ?string {
        if ($nilai === null) return null;
        return $nilai >= $target ? 'baik' : ($nilai >= $target - 15 ? 'perhatian' : 'buruk');
    }

    /** Baris rekap satu periode, dipakai bersama oleh halaman Metrik (Humas/Admin) dan Metrik Saya (dokter) agar angkanya sama. */
    private static function periode(int $hari): array {
        $hari = in_array($hari, [7, 30, 60], true) ? $hari : 30;
        $sampai = Waktu::tanggal(Waktu::sekarang()); $dari = Waktu::tambahHari($sampai, -($hari - 1));
        $contoh = self::pakaiContoh();
        return [$hari, $dari, $sampai, $contoh, array_merge(self::rekapNyata($dari, $sampai), $contoh ? self::rekapContoh($dari, $sampai) : [])];
    }

    private static function samaran(int $nomor): string { return 'Dokter ' . str_pad((string) $nomor, 2, '0', STR_PAD_LEFT); }

    private static function seninDari(string $tgl): string { return Waktu::tambahHari($tgl, -((Waktu::hariKe($tgl) + 6) % 7)); }

    private static function denganStatus(array $a): array {
        return $a + ['st_tepat' => self::status($a['persen_tepat'], self::TARGET['tepat']), 'st_konfirmasi' => self::status($a['persen_konfirmasi'], self::TARGET['konfirmasi'])];
    }

    /** Indikator untuk satu dokter (halaman Metrik Saya), dengan rata-rata seluruh RS sebagai pembanding. */
    public static function dokter(int $dokterId, int $hari = 30): array {
        [$hari, $dari, $sampai, $contoh, $semua] = self::periode($hari);
        $rows = array_values(array_filter($semua, fn($r) => $r['dokter_id'] === $dokterId));
        $minggu = []; $telat = [];
        foreach ($rows as $r) {
            $minggu[self::seninDari($r['tanggal'])][] = $r;
            if ($r['terlambat']) { $w = Waktu::hariKe($r['tanggal']); $telat[$w] = ($telat[$w] ?? 0) + 1; }
        }
        ksort($minggu); arsort($telat);
        $tren = [];
        foreach ($minggu as $senin => $g) {
            $a = self::agregat($g);
            $tren[] = ['label' => 'Mg ' . preg_replace('/^.*,\s*/', '', Waktu::pendek($senin)), 'persen_tepat' => $a['persen_tepat'], 'tepat' => $a['tepat'], 'berjalan' => $a['berjalan'], 'st' => self::status($a['persen_tepat'], self::TARGET['tepat'])];
        }
        $nama = $contoh ? self::samaran((int) Kueri::nilai('SELECT COUNT(*) FROM dokter WHERE id <= ?', [$dokterId])) : (string) Kueri::nilai('SELECT nama FROM dokter WHERE id = ?', [$dokterId]);
        return ['hari' => $hari, 'dari' => $dari, 'sampai' => $sampai, 'label' => Waktu::indo($dari) . ' – ' . Waktu::indo($sampai), 'contoh' => $contoh, 'nama' => $nama, 'target' => self::TARGET,
            'total' => self::denganStatus(self::agregat($rows)), 'rata_rs' => self::agregat($semua), 'tren' => $tren, 'hari_telat' => $telat && reset($telat) >= 2 ? Waktu::HARI[array_key_first($telat)] : null];
    }

    public static function data(int $hari = 30): array {
        [$hari, $dari, $sampai, $contoh, $rows] = self::periode($hari);

        $dokter = []; foreach (Kueri::semua('SELECT d.id, d.nama, d.poli_id FROM dokter d ORDER BY d.id') as $i => $d) $dokter[(int) $d['id']] = $d + ['nomor' => $i + 1];
        $poli = []; foreach (Kueri::semua('SELECT id, kode, nama FROM poli') as $p) $poli[(int) $p['id']] = $p;
        $nama = fn(int $id) => $contoh ? self::samaran($dokter[$id]['nomor'] ?? 0) : ($dokter[$id]['nama'] ?? '—');

        $byD = []; $byP = []; $byMinggu = []; $byHari = array_fill(0, 7, []);
        foreach ($rows as $r) {
            $byD[$r['dokter_id']][] = $r; $byP[$r['poli_id']][] = $r; $byHari[Waktu::hariKe($r['tanggal'])][] = $r;
            $byMinggu[self::seninDari($r['tanggal'])][] = $r;
        }
        $listD = [];
        foreach ($byD as $id => $g) {
            $a = self::agregat($g);
            $a += ['id' => $id, 'nama' => $nama($id), 'poli' => $poli[$dokter[$id]['poli_id'] ?? 0]['nama'] ?? '—',
                'st_tepat' => self::status($a['persen_tepat'], self::TARGET['tepat']), 'st_konfirmasi' => self::status($a['persen_konfirmasi'], self::TARGET['konfirmasi'])];
            $a['perlu_perhatian'] = in_array('buruk', [$a['st_tepat'], $a['st_konfirmasi']], true) || $a['batal_mendadak'] >= 2;
            $listD[] = $a;
        }
        $listP = [];
        foreach ($byP as $id => $g) {
            $a = self::agregat($g);
            $listP[] = $a + ['id' => $id, 'kode' => $poli[$id]['kode'] ?? '', 'nama' => $poli[$id]['nama'] ?? '—', 'dokter' => count(array_unique(array_column($g, 'dokter_id'))),
                'st_tepat' => self::status($a['persen_tepat'], self::TARGET['tepat']), 'st_konfirmasi' => self::status($a['persen_konfirmasi'], self::TARGET['konfirmasi'])];
        }
        usort($listD, fn($a, $b) => [$a['persen_tepat'] ?? 101, $a['persen_konfirmasi'] ?? 101] <=> [$b['persen_tepat'] ?? 101, $b['persen_konfirmasi'] ?? 101]);
        usort($listP, fn($a, $b) => [$b['persen_tepat'] ?? -1, $b['persen_konfirmasi'] ?? -1] <=> [$a['persen_tepat'] ?? -1, $a['persen_konfirmasi'] ?? -1]);
        ksort($byMinggu);
        $tren = [];
        foreach ($byMinggu as $senin => $g) { $a = self::agregat($g); $tren[] = ['minggu' => $senin, 'label' => 'Mg ' . preg_replace('/^.*,\s*/', '', Waktu::pendek($senin)), 'berjalan_minggu' => Waktu::tambahHari($senin, 6) > $sampai, 'persen_tepat' => $a['persen_tepat'], 'persen_konfirmasi' => $a['persen_konfirmasi'], 'sesi' => $a['sesi']]; }
        $hariAgg = [];
        foreach ($byHari as $w => $g) if ($g) { $a = self::agregat($g); $hariAgg[] = ['hari' => Waktu::HARI[$w], 'w' => $w, 'persen_tepat' => $a['persen_tepat'], 'terlambat' => $a['terlambat'], 'berjalan' => $a['berjalan']]; }

        $total = self::agregat($rows);
        return ['hari' => $hari, 'dari' => $dari, 'sampai' => $sampai, 'label' => Waktu::indo($dari) . ' – ' . Waktu::indo($sampai),
            'contoh' => $contoh, 'target' => self::TARGET, 'total' => $total + ['st_tepat' => self::status($total['persen_tepat'], self::TARGET['tepat']), 'st_konfirmasi' => self::status($total['persen_konfirmasi'], self::TARGET['konfirmasi'])],
            'dokter' => $listD, 'poli' => $listP, 'tren' => $tren, 'per_hari' => $hariAgg, 'analisa' => self::analisa($total, $listD, $listP, $tren, $hariAgg)];
    }

    /** Analisa naratif berbasis aturan: temuan + rekomendasi tindak lanjut. */
    public static function analisa(array $t, array $dok, array $poli, array $tren, array $perHari): array {
        $T = self::TARGET; $temuan = []; $rek = [];
        if (!$t['sesi']) return ['temuan' => ['Belum ada sesi praktik yang bisa dinilai pada periode ini.'], 'rekomendasi' => []];
        $temuan[] = "Dari {$t['sesi']} sesi praktik, {$t['berjalan']} berjalan dan {$t['batal']} dibatalkan. Ketepatan waktu mulai praktik "
            . ($t['persen_tepat'] ?? 0) . "% (target {$T['tepat']}%), kepatuhan konfirmasi " . ($t['persen_konfirmasi'] ?? 0) . "% (target {$T['konfirmasi']}%).";
        if ($t['pasien_terdampak']) $temuan[] = "Sekitar {$t['pasien_terdampak']} kunjungan pasien terdampak keterlambatan atau pembatalan" . ($t['rata_telat'] ? ", dengan rata-rata keterlambatan {$t['rata_telat']} menit." : '.');

        $telat = array_values(array_filter($dok, fn($d) => $d['berjalan'] >= 3 && $d['terlambat'] > 0));
        usort($telat, fn($a, $b) => [$a['persen_tepat'], -$a['rata_telat']] <=> [$b['persen_tepat'], -$b['rata_telat']]);
        if ($telat) {
            $top = array_slice($telat, 0, 3);
            $temuan[] = 'Paling sering terlambat: ' . implode('; ', array_map(fn($d) => "{$d['nama']} ({$d['poli']}) {$d['terlambat']} dari {$d['berjalan']} sesi, rata-rata {$d['rata_telat']} menit", $top)) . '.';
            $berat = array_filter($top, fn($d) => $d['st_tepat'] === 'buruk');
            if ($berat) $rek[] = 'Lakukan pembinaan/umpan balik langsung kepada ' . implode(', ', array_column($berat, 'nama'))
                . ' dan kaji ulang jam mulai praktiknya; bila keterlambatan konsisten di jam yang sama, pertimbangkan menggeser jam praktik resmi agar estimasi pasien akurat.';
        } else $temuan[] = 'Tidak ada dokter dengan pola keterlambatan berulang pada periode ini.';

        $lupa = array_values(array_filter($dok, fn($d) => $d['lupa'] >= 2));
        usort($lupa, fn($a, $b) => $b['lupa'] <=> $a['lupa']);
        if ($lupa) {
            $top = array_slice($lupa, 0, 3);
            $temuan[] = 'Sering lupa/terlambat menjawab konfirmasi (perlu ditelepon admisi): ' . implode('; ', array_map(fn($d) => "{$d['nama']} {$d['lupa']}× dari {$d['dikirimi']} permintaan", $top)) . '.';
            $rek[] = 'Untuk dokter yang sering lupa konfirmasi: pastikan nomor WA yang terdaftar benar-benar aktif dipakai, tambahkan pengingat kedua 30 menit sebelum batas jawab, atau sepakati PIC (asisten/perawat poli) yang boleh mengonfirmasi atas nama dokter.';
        }
        $mendadak = array_filter($dok, fn($d) => $d['batal_mendadak'] >= 2);
        if ($mendadak) {
            $temuan[] = 'Pembatalan mendadak (< ' . self::BATAL_MENDADAK_JAM . ' jam sebelum praktik) berulang: ' . implode(', ', array_map(fn($d) => "{$d['nama']} {$d['batal_mendadak']}×", $mendadak)) . '.';
            $rek[] = 'Terapkan aturan pemberitahuan cuti/izin minimal H-1 untuk dokter dengan pembatalan mendadak berulang, agar pasien bisa dialihkan lebih awal.';
        }
        $nilai = array_values(array_filter($poli, fn($p) => $p['berjalan'] >= 4 && $p['persen_tepat'] !== null));
        if ($nilai) {
            usort($nilai, fn($a, $b) => $b['persen_tepat'] <=> $a['persen_tepat']);
            $baik = array_slice(array_filter($nilai, fn($p) => $p['persen_tepat'] >= $T['tepat']), 0, 3);
            $buruk = array_slice(array_reverse(array_filter($nilai, fn($p) => $p['persen_tepat'] < $T['tepat'])), 0, 3);
            if ($baik) {
                $temuan[] = 'Poli paling tepat waktu: ' . implode(', ', array_map(fn($p) => "{$p['nama']} ({$p['persen_tepat']}%)", $baik)) . '.';
                $rek[] = 'Jadikan ' . $baik[0]['nama'] . ' sebagai contoh praktik baik (alur persiapan & komunikasi dokter–perawat) untuk poli lain.';
            }
            if ($buruk) {
                $temuan[] = 'Poli di bawah target ketepatan waktu: ' . implode(', ', array_map(fn($p) => "{$p['nama']} ({$p['persen_tepat']}%)", $buruk)) . '.';
                $rek[] = 'Bahas hasil ini di rapat Komite Mutu bersama kepala poli: ' . implode(', ', array_column($buruk, 'nama')) . '; tetapkan rencana perbaikan dan pantau ulang 30 hari.';
            }
        }
        $hariIsi = array_values(array_filter($perHari, fn($h) => $h['berjalan'] >= 5 && $h['persen_tepat'] !== null));
        if (count($hariIsi) >= 3) {
            usort($hariIsi, fn($a, $b) => $a['persen_tepat'] <=> $b['persen_tepat']);
            $terburuk = $hariIsi[0]; $rata = array_sum(array_column($hariIsi, 'persen_tepat')) / count($hariIsi);
            if ($terburuk['persen_tepat'] < $rata - 5) {
                $temuan[] = "Hari {$terburuk['hari']} paling banyak keterlambatan (ketepatan {$terburuk['persen_tepat']}%, rata-rata hari lain " . round($rata, 1) . '%).';
                $rek[] = "Periksa beban jadwal hari {$terburuk['hari']} (operasi pagi, visite, rapat) yang bisa menunda praktik poli.";
            }
        }
        $tr = array_values(array_filter($tren, fn($x) => $x['persen_tepat'] !== null));
        if (count($tr) >= 4) {
            $n = count($tr); $h = intdiv($n, 2);
            $awal = array_sum(array_column(array_slice($tr, 0, $h), 'persen_tepat')) / $h;
            $akhir = array_sum(array_column(array_slice($tr, $h), 'persen_tepat')) / ($n - $h);
            $sel = round($akhir - $awal, 1);
            $temuan[] = abs($sel) < 2 ? 'Tren ketepatan waktu relatif stabil antar minggu.'
                : ('Tren ketepatan waktu ' . ($sel > 0 ? 'membaik' : 'memburuk') . ' ' . abs($sel) . ' poin dibanding paruh awal periode.');
        }
        if ($t['median_respons'] !== null) $temuan[] = "Median waktu dokter menjawab konfirmasi: {$t['median_respons']} menit sejak pesan dikirim.";
        if (!$rek) $rek[] = 'Seluruh indikator memenuhi target. Pertahankan dan pantau rutin setiap bulan.';
        return ['temuan' => $temuan, 'rekomendasi' => $rek];
    }

    /** DEMO: isi riwayat CONTOH 8 minggu ke belakang mengikuti jadwal mingguan dokter. Deterministik (hasil sama tiap reset). */
    public static function isiContoh(): int {
        Kueri::jalankan('DELETE FROM mutu_contoh');
        $today = Waktu::tanggal(Waktu::sekarang()); $n = 0;
        $jadwal = Kueri::semua('SELECT j.dokter_id, j.hari, j.jam_mulai, d.poli_id, d.slug FROM jadwal j JOIN dokter d ON d.id = j.dokter_id WHERE d.aktif = 1');
        $prof = [];
        foreach ($jadwal as $j) {
            if (!isset($prof[$j['dokter_id']])) {
                mt_srand(crc32($j['slug']));
                $tipe = mt_rand(1, 100);    // sebagian kecil dokter dibuat "bermasalah" agar analisa punya temuan
                $prof[$j['dokter_id']] = [
                    'telat' => $tipe <= 15 ? mt_rand(35, 55) / 100 : ($tipe <= 40 ? mt_rand(12, 25) / 100 : mt_rand(0, 8) / 100),
                    'delay' => mt_rand(10, $tipe <= 15 ? 60 : 30),
                    'lupa' => $tipe > 80 ? mt_rand(25, 45) / 100 : mt_rand(0, 10) / 100,
                    'batal' => $tipe > 92 ? 0.08 : 0.02,
                ];
            }
        }
        mt_srand(20261123);
        DB::beginTransaction();
        for ($i = 56; $i >= 1; $i--) {
            $tgl = Waktu::tambahHari($today, -$i); $w = Waktu::hariKe($tgl);
            foreach ($jadwal as $j) {
                if ((int) $j['hari'] !== $w) continue;
                $p = $prof[$j['dokter_id']];
                $senin = $w === 1 ? 0.10 : 0;                                   // pola: Senin lebih sering terlambat
                $batal = mt_rand(1, 1000) / 1000 < $p['batal'];
                $mendadak = $batal && mt_rand(1, 100) <= 50;
                $lupa = mt_rand(1, 1000) / 1000 < $p['lupa'];
                $telat = !$batal && mt_rand(1, 1000) / 1000 < $p['telat'] + $senin;
                $delay = $telat ? max(5, (int) round(($p['delay'] + mt_rand(-8, 15)) / 5) * 5) : 0;
                Kueri::jalankan('INSERT INTO mutu_contoh (dokter_id, poli_id, tanggal, jam_mulai, pasien, dikirimi, dijawab_sendiri, menit_respons, lupa, terlambat, delay, batal, batal_mendadak)
                     VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?, ?)',
                    [$j['dokter_id'], $j['poli_id'], $tgl, $j['jam_mulai'], mt_rand(3, 18), $lupa ? 0 : 1, $lupa ? null : mt_rand(2, 95), $lupa ? 1 : 0, $telat ? 1 : 0, $delay, $batal ? 1 : 0, $mendadak ? 1 : 0]);
                $n++;
            }
        }
        DB::commit();
        mt_srand();
        return $n;
    }
}
