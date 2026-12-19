<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\GalatKabari;
use App\Http\Controllers\Controller;
use App\Services\WaGateway;
use App\Services\WhatsApp;
use Illuminate\Http\Request;
use Throwable;

/**
 * Callback (webhook) dari gateway WhatsApp tim (WAHA). Pesan masuk dari WA asli diproses sama seperti balasan di simulator.
 * Alamat: https://<domain>/api/wa_callback.php?key=<WA_CALLBACK_KEY> (akhiran .php dipertahankan agar pengaturan WAHA tidak berubah).
 * Pengaman: kunci di URL harus cocok, ATAU IP pengirim termasuk WA_CALLBACK_IPS (bila kunci tidak dikirim).
 */
class WaCallbackController extends Controller
{
    public function __invoke(Request $req)
    {
        $kunci = config('kabari.wa_callback_key');
        $key = (string) ($req->query('key') ?? $req->header('X-Callback-Key') ?? '');
        $ipBoleh = in_array($req->ip(), array_filter(array_map('trim', explode(',', config('kabari.wa_callback_ips')))), true);
        $keyOk = $kunci !== '' && $key !== '' && hash_equals($kunci, $key);
        if (! $keyOk && ! ($key === '' && $ipBoleh)) {
            return $this->json(['ok' => false, 'error' => 'Tidak diizinkan.'], 403);
        }
        if ($req->isMethod('get')) {          // cek hidup dari sisi gateway
            return $this->json(['ok' => true, 'layanan' => 'KABARI-DOK WA callback']);
        }
        try {
            $raw = $req->getContent();
            $in = json_decode($raw, true);
            $m = WaGateway::bacaCallback((is_array($in) ? $in : $req->post()) ?: []);
            if (! $m) {
                WaGateway::log('IN', '-', null, 200, true, 'Callback tanpa pesan teks (diabaikan): '.mb_substr($raw, 0, 150));

                return $this->json(['ok' => true, 'diabaikan' => 'bukan pesan teks']);
            }
            if ($m['fromMe']) {
                return $this->json(['ok' => true, 'diabaikan' => 'pesan keluar sendiri']);
            }
            $r = WhatsApp::terimaTeks(WaGateway::pengirimSebenarnya($m['from']), $m['text']);
            WaGateway::log('IN', $m['from'], null, 200, true, 'Pesan masuk'.(! empty($r['dikenali']) ? ' → dibaca sebagai '.($r['hasil'] ?? '') : ' (tidak cocok dengan pertanyaan terbuka)'));

            return $this->json(['ok' => true] + $r);
        } catch (GalatKabari $e) {
            WaGateway::log('IN', '-', null, $e->status, false, $e->getMessage());

            return $this->json(['ok' => false, 'error' => $e->getMessage()], $e->status);
        } catch (Throwable $e) {
            report($e);

            return $this->json(['ok' => false, 'error' => 'Terjadi kesalahan di server.'], 500);
        }
    }
}
