<?php

namespace App\Http\Controllers\Staf;

use App\Exceptions\GalatKabari;
use App\Http\Controllers\Controller;
use App\Services\Audit;
use App\Services\KhanzaSimulasi;
use App\Services\Pengaturan;
use App\Services\SimrsApi;
use App\Services\SimrsCsv;
use App\Support\Kueri;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Integrasi SIMRS: sambungan API, kode dokter, CSV (Admin).
 */
class KelolaSimrsController extends Controller
{
    // Integrasi SIMRS: kode padanan, impor jadwal CSV, ekspor antrean CSV, log. Sambungan langsung = belum tersedia (ditampilkan apa adanya).
    public function simrs(Request $req)
    {
        $u = $req->user();
        $hasil = null; $galat = null; $apiHasil = null;
        if (config('kabari.demo_mode') && Pengaturan::ambil('SIMRS_API_URL') === '') {      // demo: arahkan otomatis ke SIMRS Khanza simulasi di server yang sama
            Pengaturan::simpan('SIMRS_API_URL', config('kabari.khanza_api_url') ?: url('simrs-khanza/api')); Pengaturan::simpan('SIMRS_API_TOKEN', KhanzaSimulasi::token()); Pengaturan::simpan('SIMRS_API_AKTIF', '1');
        }
        if ($req->isMethod('post')) {
            try {
                $aksi = (string) ($req->post('aksi') ?? '');
                if ($aksi === 'api_simpan') {
                    $url = trim((string) ($req->post('api_url') ?? '')); $tok = trim((string) ($req->post('api_token') ?? ''));
                    if ($url !== '' && !preg_match('~^https?://[^\s]+$~i', $url)) throw new GalatKabari(400, 'Alamat API harus diawali http:// atau https://');
                    Pengaturan::simpan('SIMRS_API_URL', $url);
                    if ($tok !== '') Pengaturan::simpan('SIMRS_API_TOKEN', $tok);          // kosong = token lama dipertahankan
                    Pengaturan::simpan('SIMRS_API_AKTIF', !empty($req->post('api_aktif')) ? '1' : '0');
                    Audit::catat($u['username'], 'SIMRS_API_ATUR', 'pengaturan', null, ['url' => $url, 'aktif' => !empty($req->post('api_aktif'))]);
                    session()->flash('flash', ['ok', 'Pengaturan sambungan API SIMRS disimpan.']);
                    return redirect(url('staf/kelola_simrs#api'));
                } elseif ($aksi === 'api_tes') {
                    $t0 = microtime(true); $r = SimrsApi::ambil('ping');
                    $apiHasil = ['ok' => true, 'teks' => 'Terhubung ke ' . ($r['sistem'] ?? 'SIMRS') . ' (' . round((microtime(true) - $t0) * 1000) . ' ms). Waktu server SIMRS: ' . ($r['waktu'] ?? '—') . '.'];
                    SimrsCsv::log('TES_API', $apiHasil['teks'], $u['username']);
                } elseif ($aksi === 'api_sinkron') {
                    $r = SimrsApi::sinkron($u['username']);
                    Pengaturan::simpan('SIMRS_SYNC_TERAKHIR', (string) (int) (microtime(true) * 1000));
                    $apiHasil = ['ok' => $r['ok'], 'teks' => $r['ringkas'], 'detail' => $r];
                } elseif ($aksi === 'impor' || $aksi === 'periksa') {
                    $f = $req->file('berkas');
                    if (!$f) throw new GalatKabari(400, 'Pilih berkas CSV terlebih dahulu.');
                    if (!$f->isValid() || $f->getSize() > 1024 * 1024) throw new GalatKabari(400, 'Berkas gagal diunggah atau lebih dari 1 MB.');
                    if (!preg_match('/\.(csv|txt)$/i', $f->getClientOriginalName())) throw new GalatKabari(400, 'Berkas harus berekstensi .csv.');
                    $hasil = SimrsCsv::imporJadwal($f->getRealPath(), $aksi === 'impor', $u['username']);
                    if ($aksi === 'impor' && $hasil['galat']) $galat = 'Berkas memuat kesalahan, tidak ada data yang diterapkan. Perbaiki lalu coba lagi.';
                    if ($aksi === 'impor' && !$hasil['dokter_cocok']) $galat = 'Tidak ada kode dokter yang cocok. Pastikan kolom kode dokter sama dengan Kode SIMRS di data dokter.';
                } elseif ($aksi === 'kode') {
                    DB::beginTransaction();
                    try {
                        foreach ((array) ($req->post('kode') ?? []) as $did => $kode) {
                            $kode = trim((string) $kode);
                            if (mb_strlen($kode) > 30) throw new GalatKabari(400, 'Kode maksimal 30 karakter.');
                            if ($kode !== '' && Kueri::nilai('SELECT 1 FROM dokter WHERE kode_simrs = ? AND id <> ?', [$kode, (int) $did])) throw new GalatKabari(400, "Kode \"$kode\" dipakai lebih dari satu dokter.");
                            Kueri::jalankan('UPDATE dokter SET kode_simrs = ? WHERE id = ?', [$kode === '' ? null : $kode, (int) $did]);
                        }
                        DB::commit();
                    } catch (Throwable $e) { if (DB::transactionLevel() > 0) DB::rollBack(); throw $e; }
                    Audit::catat($u['username'], 'SIMRS_KODE_DOKTER', 'dokter', null);
                    session()->flash('flash', ['ok', 'Kode SIMRS dokter disimpan.']);
                    return redirect(url('staf/kelola_simrs'));
                }
            } catch (GalatKabari $e) {
                if (in_array($req->post('aksi') ?? '', ['api_tes', 'api_sinkron'], true)) { $apiHasil = ['ok' => false, 'teks' => $e->getMessage()]; SimrsCsv::log('TES_API', 'Gagal: ' . $e->getMessage(), $u['username'], false); }
                else $galat = $e->getMessage();
            }
        }
        $apiUrl = Pengaturan::ambil('SIMRS_API_URL'); $apiTok = Pengaturan::ambil('SIMRS_API_TOKEN'); $apiAktif = SimrsApi::aktif();
        $sync = json_decode(Pengaturan::ambil('SIMRS_SYNC_HASIL', '{}'), true) ?: [];
        $apiSim = $apiUrl !== '' && strpos($apiUrl, '/simrs-khanza/api') !== false;
        $dokter = Kueri::semua('SELECT d.id, d.nama, d.kode_simrs, p.nama AS klinik FROM dokter d JOIN poli p ON p.id = d.poli_id WHERE d.aktif = 1 ORDER BY p.id, d.id');
        $terisi = count(array_filter($dokter, fn($d) => $d['kode_simrs'] !== null && $d['kode_simrs'] !== ''));
        $log = Kueri::semua('SELECT * FROM simrs_log ORDER BY id DESC LIMIT 15');
        return view('staf.kelola-simrs', compact('apiAktif', 'apiSim', 'galat', 'apiUrl', 'apiTok', 'apiHasil', 'sync', 'hasil', 'terisi', 'dokter', 'log', 'u'));
    }
}
