<?php

namespace App\Http\Controllers\Staf;

use App\Exceptions\GalatKabari;
use App\Http\Controllers\Controller;
use App\Services\Wajah;
use App\Support\Kueri;
use Illuminate\Http\Request;

/**
 * Pendaftaran wajah untuk login dokter: dokter untuk dirinya sendiri, Superadmin untuk dokter mana pun (?dokter=ID).
 */
class WajahController extends Controller
{
    private function dokter(Request $req): array
    {
        $u = $req->user();
        $id = $u->role === 'DOKTER' ? (int) $u->dokter_id : (int) $req->query('dokter', 0);
        $d = Kueri::satu('SELECT id, nama FROM dokter WHERE id = ? AND aktif = 1', [$id]);
        if (! $d) {
            throw new GalatKabari(404, 'Dokter tidak ditemukan. Buka dari Staf IT → Akun Staf.');
        }

        return $d;
    }

    public function halaman(Request $req)
    {
        $d = $this->dokter($req);

        return view('staf.wajah', ['d' => $d, 'ada' => Wajah::ada((int) $d['id']), 'sendiri' => $req->user()->role === 'DOKTER']);
    }

    public function simpan(Request $req)
    {
        try {
            $d = $this->dokter($req);
            if ($req->input('setuju') !== true) {
                throw new GalatKabari(400, 'Centang persetujuan terlebih dahulu.');
            }
            Wajah::daftarkan((int) $d['id'], $req->input('ciri'), $req->user()->username);

            return response()->json(['ok' => true]);
        } catch (GalatKabari $e) {
            return response()->json(['error' => $e->getMessage()], $e->status);
        }
    }

    public function hapus(Request $req)
    {
        $d = $this->dokter($req);
        Wajah::hapus((int) $d['id'], $req->user()->username);
        session()->flash('flash', ['ok', 'Data wajah '.$d['nama'].' dihapus.']);

        return redirect(url('staf/wajah'.($req->user()->role === 'DOKTER' ? '' : '?dokter='.$d['id'])));
    }
}
