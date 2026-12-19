<?php

namespace App\Http\Controllers;

use App\Exceptions\GalatKabari;
use App\Services\Antrean;
use App\Services\JadwalUlang;
use App\Support\Kueri;
use Illuminate\Http\Request;

/**
 * Pilih jadwal pengganti lewat tautan sekali pakai.
 */
class JadwalUlangController extends Controller
{
    // Pilih jadwal pengganti lewat tautan sekali pakai (dari WhatsApp / tiket). Berlaku 24 jam.
    public function pilih(Request $req)
    {
        $token = (string) ($req->input('token', ''));
        $galat = null; $fatal = null; $hasil = null; $tk = null; $k = null; $lama = null; $opsi = [];
        try {
            $tk = JadwalUlang::cekToken($token);
            $k = Kueri::satu('SELECT k.*, p.nama FROM kunjungan k JOIN pasien p ON p.id = k.pasien_id WHERE k.id = ?', [$tk['kunjungan_id']]);
            $lama = Antrean::sesiLengkap((int) $k['sesi_id']);
            if ($req->isMethod('post')) {
                try {
                    $hasil = JadwalUlang::jalankan($token, (int) ($req->post('sesi') ?? 0));
                } catch (GalatKabari $e) { $galat = $e->getMessage(); }
            }
            if (!$hasil) $opsi = JadwalUlang::opsi($lama);
        } catch (GalatKabari $e) {
            $fatal = $e->getMessage();
        }
        return view('publik.reschedule', compact('fatal', 'hasil', 'lama', 'k', 'galat', 'opsi', 'token'));
    }
}
