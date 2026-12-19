<?php

namespace App\Http\Controllers\Staf;

use App\Exceptions\GalatKabari;
use App\Http\Controllers\Controller;
use App\Services\Audit;
use App\Services\Pengaturan;
use App\Services\WaGateway;
use App\Support\Kueri;
use App\Support\Teks;
use Illuminate\Http\Request;

/**
 * Saluran WhatsApp: simulator / WA asli, nomor uji, log (Admin).
 */
class KelolaWaController extends Controller
{
    // Pengaturan saluran WhatsApp: Simulator saja / WA asli (gateway tim) + simulator sebagai cadangan, nomor uji, kirim uji, callback, log.
    public function wa(Request $req)
    {
        $u = $req->user();
        $hasil = null; $galat = null;
        if ($req->isMethod('post')) {
            try {
                $a = (string) ($req->post('aksi') ?? '');
                if ($a === 'simpan') {
                    $mode = ($req->post('mode') ?? '') === 'gateway' ? 'gateway' : 'simulasi';
                    if ($mode === 'gateway' && config('kabari.wa_gateway_url') === '') throw new GalatKabari(400, 'Isi WA_GATEWAY_URL di .env sebelum mengaktifkan WA asli.');
                    $nomor = array_values(array_unique(array_filter(array_map(fn($x) => Teks::normWa(trim($x)), preg_split('/[\s,;]+/', (string) ($req->post('nomor_uji') ?? ''))), fn($x) => strlen($x) >= 10 && strlen($x) <= 15)));
                    if (count($nomor) > 20) throw new GalatKabari(400, 'Maksimal 20 nomor dokter/tim.');
                    Pengaturan::simpan('WA_MODE', $mode); Pengaturan::simpan('WA_NOMOR_UJI', implode(',', $nomor));
                    Pengaturan::simpan('WA_DOKTER_DEMO', $req->post('dokter_demo') === '1' ? '1' : '0');
                    Audit::catat($u['username'], 'WA_MODE', 'pengaturan', null, ['mode' => $mode, 'nomor_uji' => count($nomor)]);
                    session()->flash('flash', ['ok', $mode === 'gateway' ? 'WA asli diaktifkan. Simulator tetap menerima salinan semua pesan.' : 'Mode simulator saja diaktifkan.']);
                    return redirect(url('staf/kelola_wa'));
                } elseif ($a === 'uji') {
                    $no = Teks::normWa((string) ($req->post('no') ?? ''));
                    if (strlen($no) < 10) throw new GalatKabari(400, 'Isi nomor WhatsApp tujuan.');
                    if (!WaGateway::bolehAsli($no)) throw new GalatKabari(400, 'Mode demo: kirim uji hanya ke nomor yang ada di daftar nomor dokter/tim.');
                    $r = WaGateway::kirim($no, 'Pesan uji dari ' . config('kabari.site_name') . ' (' . config('kabari.hospital') . '). Bila pesan ini sampai, saluran WhatsApp asli berfungsi. Balas "tes" untuk menguji callback.');
                    Audit::catat($u['username'], 'WA_UJI_KIRIM', 'wa', null, ['ok' => $r['ok']]);
                    if (!$r['ok']) throw new GalatKabari(502, 'Gateway menolak/gagal: ' . $r['galat']);
                    $hasil = 'Pesan uji terkirim lewat gateway ke ' . Teks::samarkanWa($no) . '. Periksa HP tujuan.';
                } else throw new GalatKabari(400, 'Aksi tidak dikenal.');
            } catch (GalatKabari $e) { $galat = $e->getMessage(); }
        }
        $mode = WaGateway::mode(); $modeSimpan = Pengaturan::ambil('WA_MODE', 'simulasi');
        $nomorUji = WaGateway::nomorUji();
        $cbUrl = url('api/wa_callback.php') . (config('kabari.wa_callback_key') !== '' ? '?key=' . config('kabari.wa_callback_key') : '');
        $lokal = in_array($req->getHost(), ['localhost', '127.0.0.1'], true);
        $log = Kueri::semua('SELECT * FROM wa_gateway_log ORDER BY id DESC LIMIT 25');
        return view('staf.kelola-wa', compact('mode', 'hasil', 'galat', 'modeSimpan', 'nomorUji', 'cbUrl', 'lokal', 'log', 'u'));
    }
}
