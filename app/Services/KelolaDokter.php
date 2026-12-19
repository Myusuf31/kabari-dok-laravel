<?php

namespace App\Services;

use App\Exceptions\GalatKabari;
use App\Support\DataDokter;
use App\Support\Kueri;
use App\Support\Waktu;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Halaman Kelola: jadwal mingguan, penyelarasan sesi mendatang, dan unggahan gambar.
 */
class KelolaDokter
{
    public const URUT_HARI = [1, 2, 3, 4, 5, 6, 0];

    /** "09:00-11:00, 15:00-17:00" -> [['09:00','11:00'], ['15:00','17:00']] (validasi ketat). */
    public static function bacaJam(string $s, string $hariNama): array {
        $s = trim(str_replace(['–', '—', '.', ';', "\n"], ['-', '-', ':', ',', ','], $s));
        if ($s === '' || $s === '-') return [];
        $out = [];
        foreach (explode(',', $s) as $bagian) {
            $bagian = trim($bagian);
            if ($bagian === '') continue;
            if (!preg_match('/^(\d{1,2}):(\d{2})\s*-\s*(\d{1,2}):(\d{2})$/', $bagian, $m)) throw new GalatKabari(400, "Jam hari {$hariNama} tidak valid: \"{$bagian}\". Pakai format 09:00-11:00, pisahkan beberapa jam dengan koma.");
            [$h1, $m1, $h2, $m2] = [(int) $m[1], (int) $m[2], (int) $m[3], (int) $m[4]];
            if ($h1 > 23 || $h2 > 23 || $m1 > 59 || $m2 > 59) throw new GalatKabari(400, "Jam hari {$hariNama} di luar rentang: \"{$bagian}\".");
            $a = sprintf('%02d:%02d', $h1, $m1); $b = sprintf('%02d:%02d', $h2, $m2);
            if ($b <= $a) throw new GalatKabari(400, "Jam selesai harus setelah jam mulai (hari {$hariNama}: \"{$bagian}\").");
            $out[] = [$a, $b];
        }
        usort($out, fn($x, $y) => strcmp($x[0], $y[0]));
        for ($i = 1; $i < count($out); $i++) if ($out[$i][0] < $out[$i - 1][1]) throw new GalatKabari(400, "Jam hari {$hariNama} saling tumpang tindih.");
        return $out;
    }

    /** $perHari: hari(0=Minggu..6) => teks jam. Mengganti seluruh jadwal mingguan dokter. */
    public static function simpanJadwal(int $dokterId, array $perHari): void {
        $baru = [];
        foreach (self::URUT_HARI as $h) $baru[$h] = self::bacaJam((string) ($perHari[$h] ?? ''), Waktu::HARI[$h]);
        $sendiri = DB::transactionLevel() === 0;             // boleh dipanggil di dalam transaksi pemanggil
        if ($sendiri) DB::beginTransaction();
        try {
            Kueri::jalankan('DELETE FROM jadwal WHERE dokter_id = ?', [$dokterId]);
            foreach ($baru as $h => $rng) foreach ($rng as [$a, $b]) Kueri::jalankan('INSERT INTO jadwal (dokter_id, hari, jam_mulai, jam_selesai) VALUES (?, ?, ?, ?)', [$dokterId, $h, $a, $b]);
            if ($sendiri) DB::commit();
        } catch (Throwable $e) { if ($sendiri && DB::transactionLevel() > 0) DB::rollBack(); throw $e; }
    }

    /** Selaraskan sesi mendatang dengan jadwal terbaru. Sesi yang sudah berpasien tidak dihapus (dilaporkan). */
    public static function sinkronSesi(int $dokterId): array {
        $today = Waktu::tanggal(Waktu::sekarang());
        $hapus = Kueri::ubah("DELETE FROM sesi WHERE dokter_id = ? AND tanggal >= ? AND status IN ('TERJADWAL','MENUNGGU_KONFIRMASI','TERKONFIRMASI')
                    AND NOT EXISTS (SELECT 1 FROM kunjungan k WHERE k.sesi_id = sesi.id)", [$dokterId, $today]);
        $aktif = (int) Kueri::nilai('SELECT aktif FROM dokter WHERE id = ?', [$dokterId]);
        if ($aktif) Antrean::buatSesi($today, 15);
        $sisa = 0;
        foreach (Kueri::semua("SELECT s.id, s.tanggal, s.jam_mulai FROM sesi s WHERE s.dokter_id = ? AND s.tanggal >= ? AND s.status NOT IN ('BATAL','SELESAI')
                      AND EXISTS (SELECT 1 FROM kunjungan k WHERE k.sesi_id = s.id AND k.status = 'TERDAFTAR')", [$dokterId, $today]) as $s) {
            $cocok = Kueri::nilai('SELECT 1 FROM jadwal WHERE dokter_id = ? AND hari = ? AND jam_mulai = ?', [$dokterId, Waktu::hariKe($s['tanggal']), $s['jam_mulai']]);
            if (!$cocok || !$aktif) $sisa++;
        }
        return ['dihapus' => $hapus, 'berpasien_tidak_cocok' => $sisa];
    }

    public static function slugUnik(string $nama, int $kecuali = 0): string {
        $dasar = DataDokter::slug($nama) ?: 'dokter';
        $s = $dasar; $i = 2;
        while (Kueri::nilai('SELECT 1 FROM dokter WHERE slug = ? AND id <> ?', [$s, $kecuali])) $s = $dasar . '-' . $i++;
        return $s;
    }

    /** Unggah gambar (JPG/PNG/WEBP, maks 3 MB) ke assets/img/<sub>/<nama>.<ext>; kembalikan true bila ada berkas baru. */
    public static function simpanGambar(?UploadedFile $f, string $sub, string $nama): bool {
        if (!$f) return false;
        if (!$f->isValid()) throw new GalatKabari(400, 'Unggah gambar gagal. Coba lagi.');
        if ($f->getSize() > 3 * 1024 * 1024) throw new GalatKabari(400, 'Ukuran gambar maksimal 3 MB.');
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$f->getMimeType()] ?? null;      // jenis dari isi berkas, bukan nama
        if (!$ext || !@getimagesize($f->getRealPath())) throw new GalatKabari(400, 'Berkas harus gambar JPG, PNG, atau WEBP.');
        self::hapusGambar($sub, $nama);
        try { $f->move(public_path('assets/img' . ($sub === '' ? '' : '/' . $sub)), "$nama.$ext"); }
        catch (Throwable $e) { report($e); throw new GalatKabari(500, 'Gagal menyimpan gambar di server (periksa izin folder assets/img).'); }
        return true;
    }

    public static function hapusGambar(string $sub, string $nama): void {
        $dir = public_path() . '/assets/img' . ($sub === '' ? '' : '/' . $sub);
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $e) if (is_file("$dir/$nama.$e")) @unlink("$dir/$nama.$e");
    }
}
