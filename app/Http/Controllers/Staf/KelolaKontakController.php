<?php

namespace App\Http\Controllers\Staf;

use App\Exceptions\GalatKabari;
use App\Http\Controllers\Controller;
use App\Services\Audit;
use App\Services\KelolaDokter;
use App\Services\Pengaturan;
use App\Support\Teks;
use Illuminate\Http\Request;

/**
 * Kontak rumah sakit dan gambar utama (Admin).
 */
class KelolaKontakController extends Controller
{
    private const KOLOM = ['ALAMAT', 'TELEPON', 'WA', 'EMAIL', 'IGD', 'JAM', 'PETA_EMBED', 'PETA_LINK'];

    public function kontak(Request $req)
    {
        $u = $req->user();
        $galat = null;
        $nilai = [];
        foreach (self::KOLOM as $k) $nilai[$k] = Pengaturan::kontak($k);
        if ($req->isMethod('post')) {
            foreach (self::KOLOM as $k) $nilai[$k] = trim((string) ($req->post($k) ?? ''));
            try {
                if ($nilai['EMAIL'] !== '' && !filter_var($nilai['EMAIL'], FILTER_VALIDATE_EMAIL)) throw new GalatKabari(400, 'Format email tidak valid.');
                foreach (['WA' => 'WhatsApp', 'TELEPON' => 'Telepon', 'IGD' => 'IGD'] as $k => $l) {
                    $digit = preg_replace('/\D/', '', $nilai[$k]);
                    if ($nilai[$k] !== '' && (strlen($digit) < 6 || strlen($digit) > 16)) throw new GalatKabari(400, "Nomor {$l} tidak valid.");
                }
                if ($nilai['WA'] !== '') $nilai['WA'] = Teks::normWa($nilai['WA']);
                foreach (['PETA_EMBED' => 'Tautan embed peta', 'PETA_LINK' => 'Tautan petunjuk arah'] as $k => $l) {
                    if ($nilai[$k] !== '' && !preg_match('#^https://(www\.)?(google\.[a-z.]+/maps|maps\.google\.[a-z.]+|goo\.gl/maps|maps\.app\.goo\.gl)#i', $nilai[$k])) throw new GalatKabari(400, "{$l} harus tautan Google Maps (https://...).");
                }
                if (mb_strlen($nilai['ALAMAT']) > 300 || mb_strlen($nilai['JAM']) > 120) throw new GalatKabari(400, 'Teks terlalu panjang.');
                foreach (self::KOLOM as $k) Pengaturan::simpan('KONTAK_' . $k, $nilai[$k]);
                if (!empty($req->post('hapus_hero'))) KelolaDokter::hapusGambar('', 'hero');
                KelolaDokter::simpanGambar($req->file('hero'), '', 'hero');
                Audit::catat($u['username'], 'KONTAK_UBAH', 'pengaturan', null);
                session()->flash('flash', ['ok', 'Kontak RS dan gambar utama disimpan.']);
                return redirect(url('staf/kelola_kontak'));
            } catch (GalatKabari $e) { $galat = $e->getMessage(); }
        }
        $heroAda = null;
        foreach (['jpg', 'jpeg', 'webp', 'png'] as $e) if (is_file(public_path() . '/assets/img/hero.' . $e)) { $heroAda = url('assets/img/hero.' . $e) . '?t=' . filemtime(public_path() . '/assets/img/hero.' . $e); break; }
        return view('staf.kelola-kontak', compact('galat', 'nilai', 'heroAda', 'u'));
    }
}
