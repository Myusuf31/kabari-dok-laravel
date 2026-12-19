<?php

namespace App\Http\Controllers;

use App\Exceptions\GalatKabari;
use App\Services\Antrean;
use App\Services\PasienSimrs;
use Illuminate\Http\Request;

/**
 * Pendaftaran online: pasien lama (nomor rekam medis + tanggal lahir) atau pasien baru.
 */
class PendaftaranController extends Controller
{
    public function daftar(Request $req)
    {
        $sesiId = (int) ($req->input('sesi', 0));
        $s = $sesiId ? Antrean::sesiLengkap($sesiId) : null;
        $galat = null;
        $teks = fn (string $k) => trim((string) ($req->post($k) ?? ''));
        $isi = ['pasien' => in_array($teks('pasien'), ['LAMA', 'BARU'], true) ? $teks('pasien') : '', 'noRm' => $teks('no_rm'), 'tglLahirLama' => $teks('tgl_lahir_lama'),
            'nama' => $teks('nama'), 'tglLahir' => $teks('tgl_lahir'), 'jk' => $teks('jk'), 'alamat' => $teks('alamat'), 'noWa' => $teks('no_wa'),
            'jenis' => $teks('jenis_bayar') === 'BPJS' ? 'BPJS' : 'UMUM', 'noBpjs' => $teks('no_bpjs')];
        if ($s && $req->isMethod('post')) {
            try {
                if (!empty($req->post('website'))) throw new GalatKabari(400, 'Permintaan tidak valid.');   // honeypot anti-bot
                $data = match ($isi['pasien']) {
                    'LAMA' => $this->pasienLama($isi, (string) $req->ip()),
                    'BARU' => $this->pasienBaru($isi),
                    default => throw new GalatKabari(400, 'Pilih dahulu: pasien lama atau pasien baru.'),
                };
                $r = Antrean::daftar($data + ['sesiId' => $sesiId, 'consent' => !empty($req->post('consent')), 'sumber' => 'ONLINE', 'jenisBayar' => $isi['jenis']]);
                return redirect(url('tiket?kode=' . $r['kunjungan']['kode'] . '&baru=1' . ($r['warning'] ? '&w=1' : '')));
            } catch (GalatKabari $e) {
                $galat = $e->getMessage();
            }
        }
        if (!$s) return view('publik.daftar-kosong');
        return view('publik.daftar', compact('s', 'sesiId', 'galat', 'isi'));
    }

    /** Pasien lama: identitas diambil dari SIMRS (dicocokkan ulang di server), bukan dari isian browser. */
    private function pasienLama(array $isi, string $ip): array
    {
        $p = PasienSimrs::cari($isi['noRm'], $isi['tglLahirLama'], $ip);
        $ganti = $isi['noWa'] !== '';

        return ['nama' => $p['nama'], 'noWa' => $ganti ? $isi['noWa'] : $p['no_wa'], 'nomorDariSimrs' => !$ganti,
            'noBpjs' => $isi['noBpjs'] !== '' ? $isi['noBpjs'] : $p['no_peserta'],
            'profil' => ['jenis_pasien' => 'LAMA'] + array_intersect_key($p, array_flip(['no_rm', 'tgl_lahir', 'jk', 'alamat']))];
    }

    /** Pasien baru: isian ringkas, sama dengan data dasar pasien di SIMRS. */
    private function pasienBaru(array $isi): array
    {
        if (mb_strlen($isi['nama']) < 2) throw new GalatKabari(400, 'Isi nama pasien.');
        if (!PasienSimrs::tanggalLahirSah($isi['tglLahir'])) throw new GalatKabari(400, 'Isi tanggal lahir pasien dengan benar.');
        if (!in_array($isi['jk'], ['L', 'P'], true)) throw new GalatKabari(400, 'Pilih jenis kelamin pasien.');
        if (mb_strlen($isi['alamat']) < 5) throw new GalatKabari(400, 'Isi alamat pasien.');

        return ['nama' => mb_substr($isi['nama'], 0, 100), 'noWa' => $isi['noWa'], 'noBpjs' => $isi['noBpjs'],
            'profil' => ['jenis_pasien' => 'BARU', 'tgl_lahir' => $isi['tglLahir'], 'jk' => $isi['jk'], 'alamat' => mb_substr($isi['alamat'], 0, 200)]];
    }
}
