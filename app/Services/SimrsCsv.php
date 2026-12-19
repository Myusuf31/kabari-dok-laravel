<?php

namespace App\Services;

use App\Exceptions\GalatKabari;
use App\Support\Kueri;
use App\Support\Waktu;

/**
 * Pertukaran data SIMRS lewat CSV: impor jadwal, ekspor antrean, templat, dan log.
 */
class SimrsCsv
{
    public const HARI = ['senin' => 1, 'selasa' => 2, 'rabu' => 3, 'kamis' => 4, 'jumat' => 5, 'sabtu' => 6, 'minggu' => 0,
        '1' => 1, '2' => 2, '3' => 3, '4' => 4, '5' => 5, '6' => 6, '7' => 0, '0' => 0];

    public static function log(string $jenis, string $ringkas, string $oleh, bool $ok = true): void {
        Kueri::jalankan('INSERT INTO simrs_log (jenis, ringkas, oleh, hasil, dibuat) VALUES (?, ?, ?, ?, ?)', [$jenis, mb_substr($ringkas, 0, 500), $oleh, $ok ? 'OK' : 'GAGAL', Waktu::sekarang()]);
    }

    // sambungan API (lihat SimrsApi)
    /** Cegah "CSV injection": sel yang diawali = + - @ dianggap rumus oleh Excel. */
    public static function aman($v): string {
        $v = (string) $v;
        return ($v !== '' && strpos('=+-@', $v[0]) !== false && !is_numeric($v)) ? "'" . $v : $v;
    }

    /**
     * Impor jadwal mingguan dari CSV: kode_dokter,hari,jam_mulai,jam_selesai  (hari = Senin..Minggu atau 1..7; 1=Senin, 7=Minggu).
     * $terapkan=false -> hanya memeriksa (pratinjau). Mengembalikan ringkasan; melempar HttpError bila berkas tidak sah.
     */
    public static function imporJadwal(string $path, bool $terapkan, string $oleh): array {
        $fh = @fopen($path, 'r');
        if (!$fh) throw new GalatKabari(400, 'Berkas tidak dapat dibaca.');
        $baris = []; $galat = []; $n = 0;
        $first = fgets($fh); rewind($fh);
        $sep = (substr_count((string) $first, ';') > substr_count((string) $first, ',')) ? ';' : ',';      // Excel Indonesia memakai titik koma
        while (($r = fgetcsv($fh, 1000, $sep)) !== false) {
            $n++;
            if ($n === 1 && isset($r[0])) { $r[0] = preg_replace('/^\xEF\xBB\xBF/', '', $r[0]); if (preg_match('/kode/i', $r[0])) continue; }   // lewati judul kolom
            if (count(array_filter($r, fn($x) => trim((string) $x) !== '')) === 0) continue;
            if ($n > 2000) throw new GalatKabari(400, 'Berkas terlalu besar (maks 2000 baris).');
            [$kode, $hari, $m, $s] = array_pad(array_map('trim', $r), 4, '');
            $h = self::HARI[strtolower($hari)] ?? null;
            $m = preg_replace('/^(\d):/', '0$1:', str_replace('.', ':', $m)); $s = preg_replace('/^(\d):/', '0$1:', str_replace('.', ':', $s));
            if ($kode === '') { $galat[] = "Baris $n: kode dokter kosong."; continue; }
            if ($h === null) { $galat[] = "Baris $n: hari \"$hari\" tidak dikenal."; continue; }
            if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $m) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $s) || $s <= $m) { $galat[] = "Baris $n: jam \"$m–$s\" tidak valid."; continue; }
            $baris[$kode][$h][] = $m . '-' . $s;
        }
        fclose($fh);
        $cocok = []; $takDikenal = [];
        foreach ($baris as $kode => $perHari) {
            $d = Kueri::satu('SELECT id, nama FROM dokter WHERE kode_simrs = ?', [$kode]);
            if ($d) $cocok[] = ['id' => (int) $d['id'], 'nama' => $d['nama'], 'kode' => $kode, 'hari' => $perHari];
            else $takDikenal[] = $kode;
        }
        $res = ['dokter_cocok' => count($cocok), 'kode_tak_dikenal' => $takDikenal, 'galat' => $galat, 'diterapkan' => false, 'dokter' => array_map(fn($c) => $c['nama'], $cocok)];
        if ($terapkan && $cocok && !$galat) {
            $sesiTidakCocok = 0; $dihapus = 0;
            foreach ($cocok as $c) {
                $teks = []; foreach ($c['hari'] as $h => $r) $teks[$h] = implode(', ', $r);
                KelolaDokter::simpanJadwal($c['id'], $teks);
                $s = KelolaDokter::sinkronSesi($c['id']); $dihapus += $s['dihapus']; $sesiTidakCocok += $s['berpasien_tidak_cocok'];
            }
            $res['diterapkan'] = true; $res['sesi_dihapus'] = $dihapus; $res['sesi_berpasien_tidak_cocok'] = $sesiTidakCocok;
            Audit::catat($oleh, 'SIMRS_IMPOR_JADWAL', 'dokter', null, ['dokter' => count($cocok)]);
        }
        $status = $terapkan ? 'IMPOR_JADWAL' : 'PERIKSA_JADWAL';
        self::log($status, count($cocok) . ' dokter cocok, ' . count($takDikenal) . ' kode tak dikenal, ' . count($galat) . ' galat' . ($res['diterapkan'] ? ' — diterapkan' : ($terapkan ? ' — TIDAK diterapkan' : ' — pratinjau')), $oleh, !$galat);
        return $res;
    }

    /** Ekspor antrean satu tanggal (CSV UTF-8 dengan BOM agar terbuka rapi di Excel). Berisi data pasien: batasi aksesnya & catat di log. */
    public static function eksporAntrean(string $tgl, string $oleh): string {
        $rows = Kueri::semua("SELECT s.tanggal, s.jam_mulai, d.kode_simrs, d.nama AS dokter, p.nama AS klinik, k.nomor, k.label, k.kode, ps.nama AS pasien, ps.no_wa,
                            k.jenis_bayar, k.no_bpjs, k.sumber, k.status
                     FROM kunjungan k JOIN sesi s ON s.id = k.sesi_id JOIN dokter d ON d.id = s.dokter_id JOIN poli p ON p.id = s.poli_id JOIN pasien ps ON ps.id = k.pasien_id
                     WHERE s.tanggal = ? ORDER BY p.id, s.jam_mulai, k.nomor", [$tgl]);
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['tanggal', 'jam_mulai', 'kode_dokter_simrs', 'dokter', 'klinik', 'nomor_antrean', 'label_antrean', 'kode_booking', 'nama_pasien', 'no_wa', 'jenis_pasien', 'no_kartu_bpjs', 'daftar_via', 'status']);
        foreach ($rows as $r) fputcsv($out, array_map(self::aman(...), [$r['tanggal'], $r['jam_mulai'], $r['kode_simrs'], $r['dokter'], $r['klinik'], $r['nomor'], $r['label'], $r['kode'], $r['pasien'], $r['no_wa'],
            $r['jenis_bayar'], $r['no_bpjs'], $r['sumber'], $r['status']]));
        rewind($out); $csv = stream_get_contents($out); fclose($out);
        self::log('EKSPOR_ANTREAN', 'Ekspor antrean ' . $tgl . ': ' . count($rows) . ' baris', $oleh);
        Audit::catat($oleh, 'SIMRS_EKSPOR_ANTREAN', 'kunjungan', null, ['tanggal' => $tgl, 'baris' => count($rows)]);
        return $csv;
    }

    /** Templat CSV impor berisi jadwal mingguan yang ada saat ini (kode kosong bila dokter belum punya kode SIMRS). */
    public static function templatJadwal(): string {
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['kode_dokter', 'hari', 'jam_mulai', 'jam_selesai', 'nama_dokter (hanya keterangan)']);
        foreach (Kueri::semua('SELECT d.id, d.kode_simrs, d.nama FROM dokter d WHERE d.aktif = 1 ORDER BY d.id') as $d) {
            foreach (Kueri::semua('SELECT hari, jam_mulai, jam_selesai FROM jadwal WHERE dokter_id = ? ORDER BY hari, jam_mulai', [$d['id']]) as $j) {
                fputcsv($out, [$d['kode_simrs'], Waktu::HARI[(int) $j['hari']], $j['jam_mulai'], $j['jam_selesai'], $d['nama']]);
            }
        }
        rewind($out); $csv = stream_get_contents($out); fclose($out);
        return $csv;
    }
}
