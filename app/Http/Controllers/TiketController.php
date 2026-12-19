<?php

namespace App\Http\Controllers;

use App\Services\Publik;
use App\Support\Kueri;
use App\Support\Teks;
use Illuminate\Http\Request;

/**
 * Cek tiket dan halaman tiket pasien.
 */
class TiketController extends Controller
{
    public function tiket(Request $req)
    {
        $galat = null;
        $kodeIn = strtoupper(trim((string) ($req->input('kode', ''))));
        if ($req->isMethod('post')) {            // cek tiket: kode booking + no WA harus cocok
                $ok = Kueri::satu('SELECT k.kode FROM kunjungan k JOIN pasien p ON p.id = k.pasien_id WHERE k.kode = ? AND p.no_wa = ?', [$kodeIn, Teks::normWa($req->post('no_wa') ?? '')]);
                if ($ok) { return redirect(url('tiket?kode=' . $ok['kode'])); }
                $galat = 'Kode booking atau nomor WhatsApp tidak cocok.';
            $kodeIn = '';
        }
        $t = (!$galat && $kodeIn !== '' && $req->isMethod('get')) ? Publik::tiket($kodeIn) : null;
        if ($kodeIn !== '' && !$t && !$galat) $galat = 'Tiket dengan kode itu tidak ditemukan.';
        if (!$t) return view('publik.tiket-cari', compact('galat'));
        return view('publik.tiket', ['t' => $t, 'baru' => !empty($req->query('baru')), 'lewatJam' => !empty($req->query('w'))]);
    }
}
