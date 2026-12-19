<?php

namespace App\Http\Controllers\Staf;

use App\Exceptions\GalatKabari;
use App\Http\Controllers\Controller;
use App\Services\CutiDokter;
use App\Support\Kueri;
use App\Support\Waktu;
use Illuminate\Http\Request;

/**
 * Cuti dokter (Admin, Admisi). Bila ada pasien terdaftar pada tanggal cuti, dampaknya ditampilkan dulu dan harus disetujui.
 */
class CutiController extends Controller
{
    public function cuti(Request $req)
    {
        $u = $req->user();
        $galat = null;
        $dampak = null;
        $teks = fn (string $k) => trim((string) ($req->post($k) ?? ''));
        $f = ['dokter_id' => (int) $req->input('dokter_id', 0), 'mulai' => $teks('mulai'), 'selesai' => $teks('selesai'), 'keterangan' => $teks('keterangan')];
        if ($req->isMethod('post')) {
            try {
                if ($teks('aksi') === 'hapus') {
                    $tetapBatal = CutiDokter::hapus((int) $req->post('id', 0), $u['username']);
                    session()->flash('flash', ['ok', 'Cuti dihapus dan sesi praktik dibuka lagi.'.($tetapBatal ? " {$tetapBatal} sesi tetap batal karena pasiennya sudah dikabari." : '')]);

                    return redirect(url('staf/cuti'));
                }
                $dampak = CutiDokter::terdampak($f['dokter_id'], $f['mulai'], $f['selesai']);
                if (! $dampak || $teks('yakin') === '1') {
                    $r = CutiDokter::simpan($f['dokter_id'], $f['mulai'], $f['selesai'], $f['keterangan'], $u['username']);
                    session()->flash('flash', ['ok', 'Cuti disimpan. '.($r['pasien'] ? "{$r['sesi_batal']} sesi dibatalkan dan {$r['pasien']} pasien diproses untuk dikabari." : 'Tidak ada pasien yang terdampak.')]);

                    return redirect(url('staf/cuti'));
                }
            } catch (GalatKabari $e) {
                $galat = $e->getMessage();
                $dampak = null;
            }
        }
        $dokter = Kueri::semua('SELECT d.id, d.nama, p.nama AS poli FROM dokter d JOIN poli p ON p.id = d.poli_id WHERE d.aktif = 1 ORDER BY d.nama');
        $daftar = CutiDokter::daftar();
        $hariIni = Waktu::tanggal(Waktu::sekarang());

        return view('staf.cuti', compact('u', 'galat', 'dampak', 'f', 'dokter', 'daftar', 'hariIni'));
    }
}
