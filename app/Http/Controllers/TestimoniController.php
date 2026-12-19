<?php

namespace App\Http\Controllers;

use App\Exceptions\GalatKabari;
use App\Services\Audit;
use App\Services\Komplain;
use App\Services\Notifikasi;
use App\Services\Publik;
use App\Support\Kueri;
use App\Support\Teks;
use App\Support\Waktu;
use Illuminate\Http\Request;

/**
 * Testimoni pasien: daftar publik dan formulir.
 */
class TestimoniController extends Controller
{
    // Testimoni pasien: daftar publik + formulir (hanya untuk kunjungan yang sudah SELESAI, satu kali per kunjungan).
    public function testimoni(Request $req)
    {
        $galat = null;
        $kodeIn = strtoupper(trim((string) ($req->input('kode', ''))));
        $terkirim = false;
        $k = null;
        if ($req->isMethod('post')) {
            try {
                if (!empty($req->post('website'))) throw new GalatKabari(400, 'Permintaan tidak valid.');
                if ($req->has('cek')) {                         // cek identitas: kode booking + nomor WA
                    $ok = Kueri::satu('SELECT k.kode FROM kunjungan k JOIN pasien p ON p.id = k.pasien_id WHERE k.kode = ? AND p.no_wa = ?', [$kodeIn, Teks::normWa($req->post('no_wa') ?? '')]);
                    if (!$ok) throw new GalatKabari(404, 'Kode booking atau nomor WhatsApp tidak cocok.');
                    return redirect(url('testimoni?kode=' . $ok['kode']));
                }
                $k = Kueri::satu('SELECT k.*, p.nama, po.nama AS poli FROM kunjungan k JOIN pasien p ON p.id = k.pasien_id JOIN sesi s ON s.id = k.sesi_id JOIN poli po ON po.id = s.poli_id WHERE k.kode = ?', [$kodeIn]);
                if ($e = Publik::alasanTolakTestimoni($k)) throw new GalatKabari(409, $e);
                $skor = (int) ($req->post('skor') ?? 0);
                $kom = trim((string) ($req->post('komentar') ?? ''));
                if ($skor < 1 || $skor > 5) throw new GalatKabari(400, 'Pilih jumlah bintang (1–5).');
                if (mb_strlen($kom) < 5) throw new GalatKabari(400, 'Tulis testimoni singkat (minimal 5 karakter).');
                if (mb_strlen($kom) > 500) throw new GalatKabari(400, 'Testimoni maksimal 500 karakter.');
                $tid = Kueri::jalankan("INSERT INTO testimoni (kunjungan_id, nama, poli, skor, komentar, status, contoh, dibuat) VALUES (?, ?, ?, ?, ?, 'MENUNGGU', 0, ?)",
                    [$k['id'], Teks::namaSingkat($k['nama']), $k['poli'], $skor, $kom, Waktu::sekarang()]);
                Audit::catat('PASIEN', 'TESTIMONI_BARU', 'kunjungan', (int) $k['id'], ['skor' => $skor]);
                Notifikasi::keStaf('ADMISI', null, 'TESTIMONI', 'Testimoni baru (' . $skor . '★) menunggu ditinjau.', null);
                if ($skor <= 3) {      // feedback loop: ulasan kurang puas otomatis menjadi tiket untuk ditindaklanjuti Humas
                    Komplain::buat(['sumber' => 'TESTIMONI', 'nama' => $k['nama'], 'isi' => $kom, 'skor' => $skor, 'poli' => $k['poli'], 'kunjungan_id' => (int) $k['id'],
                        'kontak' => (string) Kueri::nilai('SELECT p.no_wa FROM pasien p WHERE p.id = ?', [$k['pasien_id']]), 'ref_id' => (int) $tid]);
                }
                $terkirim = $skor;
            } catch (GalatKabari $e) { $galat = $e->getMessage(); }
        } elseif ($kodeIn !== '') {
            $k = Kueri::satu('SELECT k.*, p.nama, po.nama AS poli FROM kunjungan k JOIN pasien p ON p.id = k.pasien_id JOIN sesi s ON s.id = k.sesi_id JOIN poli po ON po.id = s.poli_id WHERE k.kode = ?', [$kodeIn]);
            $galat = Publik::alasanTolakTestimoni($k);
            if ($galat) $k = null;
        }
        $stat = Publik::statistikTestimoni();
        $daftar = Publik::testimoni(30);
        return view('publik.testimoni', compact('terkirim', 'k', 'galat', 'stat', 'daftar'));
    }
}
