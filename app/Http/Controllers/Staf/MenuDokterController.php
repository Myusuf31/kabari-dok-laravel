<?php

namespace App\Http\Controllers\Staf;

use App\Http\Controllers\Controller;
use App\Services\JadwalDokter;
use App\Services\MetrikDokter;
use Illuminate\Http\Request;

/**
 * Halaman khusus dokter yang sedang masuk: jadwal ke depan dan metrik dirinya sendiri.
 */
class MenuDokterController extends Controller
{
    public function jadwal(Request $req)
    {
        return view('staf.jadwal-saya', ['j' => JadwalDokter::mendatang((int) $req->user()->dokter_id)]);
    }

    public function metrik(Request $req)
    {
        $p = \App\Support\Periode::baca($req->query());

        return view('staf.metrik-saya', ['m' => MetrikDokter::data((int) $req->user()->dokter_id, $p), 'periode' => $p]);
    }
}
