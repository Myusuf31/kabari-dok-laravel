<?php

namespace App\Http\Controllers\Staf;

use App\Exceptions\GalatKabari;
use App\Http\Controllers\Controller;
use App\Services\Audit;
use App\Services\Satusehat;
use App\Support\Kueri;
use Illuminate\Http\Request;

/**
 * Integrasi SATUSEHAT (Admin).
 */
class KelolaSatusehatController extends Controller
{
    // Integrasi SATUSEHAT (Kemenkes): tes koneksi, cari pasien/nakes via NIK, daftarkan lokasi poli, kirim kunjungan (Encounter), log.
    public function satusehat(Request $req)
    {
        $u = $req->user();
        $hasil = null; $galat = null; $aksi = '';
        if ($req->isMethod('post')) {
            try {
                $aksi = (string) ($req->post('aksi') ?? '');
                if ($aksi === 'tes') {
                    $r = Satusehat::tes(); $hasil = "Terhubung ke SATUSEHAT ({$r['lingkungan']}) — token diterima dalam {$r['ms']} ms.";
                } elseif ($aksi === 'pasien') {
                    $p = Satusehat::cariNik('Patient', (string) ($req->post('nik') ?? ''));
                    $hasil = $p ? "Pasien ditemukan: {$p['nama']} · ID IHS {$p['id']}" . ($p['lahir'] ? " · lahir {$p['lahir']}" : '') : 'Pasien dengan NIK tersebut tidak ditemukan di SATUSEHAT.';
                } elseif ($aksi === 'nakes') {
                    $d = Kueri::satu('SELECT id, nama, slug FROM dokter WHERE id = ?', [(int) ($req->post('dokter') ?? 0)]);
                    if (!$d) throw new GalatKabari(400, 'Pilih dokter KABARI-DOK.');
                    $n = Satusehat::cariNik('Practitioner', (string) ($req->post('nik') ?? ''));
                    if (!$n) throw new GalatKabari(404, 'Nakes dengan NIK tersebut tidak ditemukan di SATUSEHAT.');
                    Satusehat::simpanPeta(Satusehat::kunciDokter($d['slug']), $n['id']);
                    Audit::catat($u['username'], 'SATUSEHAT_NAKES', 'dokter', (int) $d['id'], ['ihs' => $n['id']]);
                    $hasil = "{$d['nama']} dipasangkan dengan nakes SATUSEHAT: {$n['nama']} (ID {$n['id']}).";
                } elseif ($aksi === 'lepas') {
                    $d = Kueri::satu('SELECT slug, nama FROM dokter WHERE id = ?', [(int) ($req->post('dokter') ?? 0)]);
                    if ($d) { Satusehat::simpanPeta(Satusehat::kunciDokter($d['slug']), null); $hasil = "Pasangan SATUSEHAT untuk {$d['nama']} dilepas."; }
                } elseif ($aksi === 'lokasi') {
                    $id = Satusehat::buatLokasi((int) ($req->post('poli') ?? 0), $u['username']); $hasil = "Lokasi poli terdaftar di SATUSEHAT: Location/$id";
                } elseif ($aksi === 'encounter') {
                    $r = Satusehat::kirimEncounter((string) ($req->post('kode') ?? ''), (string) ($req->post('nik') ?? ''), $u['username']);
                    $hasil = "Kunjungan terkirim ke SATUSEHAT: Encounter/{$r['encounter_id']} — pasien {$r['pasien']['nama']}, {$r['dokter']}, Poli {$r['poli']}. Cek juga menu \"Log transaksi FHIR\" di portal SATUSEHAT.";
                } else throw new GalatKabari(400, 'Aksi tidak dikenal.');
            } catch (GalatKabari $e) { $galat = $e->getMessage(); }
        }
        $siap = Satusehat::siap(); $lengkap = Satusehat::lengkap();
        $dokter = Kueri::semua('SELECT d.id, d.nama, d.slug, p.nama AS poli FROM dokter d JOIN poli p ON p.id = d.poli_id WHERE d.aktif = 1 ORDER BY p.id, d.nama');
        $poli = Kueri::semua('SELECT id, kode, nama FROM poli ORDER BY id');
        $log = Kueri::semua('SELECT * FROM satusehat_log ORDER BY id DESC LIMIT 20');
        $kodeContoh = (string) Kueri::nilai("SELECT k.kode FROM kunjungan k JOIN sesi s ON s.id = k.sesi_id WHERE k.status = 'TERDAFTAR' ORDER BY s.tanggal, k.id LIMIT 1");
        return view('staf.kelola-satusehat', compact('lengkap', 'hasil', 'galat', 'siap', 'dokter', 'poli', 'kodeContoh', 'log', 'u'));
    }
}
