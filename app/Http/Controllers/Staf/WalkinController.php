<?php

namespace App\Http\Controllers\Staf;

use App\Exceptions\GalatKabari;
use App\Http\Controllers\Controller;
use App\Services\Akses;
use App\Services\Antrean;
use App\Support\Waktu;
use Illuminate\Http\Request;

/**
 * Pendaftaran pasien di loket.
 */
class WalkinController extends Controller
{
    public function walkin(Request $req)
    {
        $u = $req->user();
        $galat = null; $hasil = null;
        $isi = ['nama' => '', 'noWa' => '', 'sesi' => (int) ($req->query('sesi') ?? 0)];
        if ($req->isMethod('post')) {
            $isi = ['nama' => trim((string) ($req->post('nama') ?? '')), 'noWa' => trim((string) ($req->post('no_wa') ?? '')), 'sesi' => (int) ($req->post('sesi') ?? 0)];
            try {
                $s = Antrean::sesiLengkap($isi['sesi']);
                if (!$s || !Akses::bolehSesi($u, $s)) throw new GalatKabari(403, 'Pilih sesi praktik yang valid.');
                $hasil = Antrean::daftar(['sesiId' => $isi['sesi'], 'nama' => $isi['nama'], 'noWa' => $isi['noWa'], 'consent' => !empty($req->post('consent')), 'sumber' => 'LOKET', 'aktor' => $u['username'],
                    'jenisBayar' => ($req->post('jenis_bayar') ?? 'UMUM') === 'BPJS' ? 'BPJS' : 'UMUM', 'noBpjs' => (string) ($req->post('no_bpjs') ?? '')]);
                $hasil['sesi'] = $s;
                $isi = ['nama' => '', 'noWa' => '', 'sesi' => $isi['sesi']];
            } catch (GalatKabari $e) { $galat = $e->getMessage(); }
        }
        $today = Waktu::tanggal(Waktu::sekarang());
        [$lingkup, $lp] = Akses::lingkupSesi($u);
        $opsi = Antrean::cariSesi("s.tanggal >= ? AND s.tanggal <= ? AND s.status NOT IN ('BATAL','SELESAI') AND s.tutup = 0 AND $lingkup", array_merge([$today, Waktu::tambahHari($today, 2)], $lp));
        usort($opsi, fn($a, $b) => [$a['tanggal'], $a['poli_id'], $a['jam_mulai']] <=> [$b['tanggal'], $b['poli_id'], $b['jam_mulai']]);
        return view('staf.walkin', compact('galat', 'opsi', 'isi', 'today', 'hasil', 'u'));
    }
}
