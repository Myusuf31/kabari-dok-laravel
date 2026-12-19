<?php

namespace App\Services;

use App\Support\Kueri;
use App\Support\Teks;
use App\Support\Waktu;
use Throwable;

/**
 * Mengambil balasan WA asli langsung dari server WAHA. Dipakai saat aplikasi berjalan di laptop: webhook tidak bisa menjangkau localhost.
 * Di hosting balasan masuk lewat WaCallbackController, jadi pengambilan ini mati sendiri (lihat aktif()).
 * Hanya chat yang punya pertanyaan belum dijawab (24 jam terakhir) yang dibaca, bukan seluruh percakapan di nomor WA itu.
 */
class WaMasuk
{
    private const MAKS_CHAT = 8;

    public static function aktif(): bool
    {
        $lokal = in_array(parse_url((string) config('app.url'), PHP_URL_HOST), ['localhost', '127.0.0.1'], true);

        return $lokal && WaGateway::mode() === 'gateway' && str_ends_with((string) config('kabari.wa_gateway_url'), '/api/sendText');
    }

    /** Mengembalikan jumlah balasan yang diproses. */
    public static function tarik(): int
    {
        Waktu::geser(true);          // proses penjadwal berumur panjang: baca ulang jam demo
        if (! self::aktif()) {
            return 0;
        }
        $jumlah = 0;
        foreach (self::menunggu() as $nomor => $sejak) {
            foreach (self::pesan((string) $nomor, $sejak) as $m) {
                if (! Kueri::ubah('INSERT IGNORE INTO wa_masuk (pesan_id, dibuat) VALUES (?, ?)', [$m['id'], (int) (microtime(true) * 1000)])) {
                    continue;
                }
                try {
                    $r = WhatsApp::terimaTeks(WaGateway::pengirimSebenarnya((string) $nomor), $m['teks']);
                    WaGateway::log('IN', (string) $nomor, null, 200, true, 'Balasan diambil'.(! empty($r['dikenali']) ? ' → dibaca sebagai '.($r['hasil'] ?? '') : ' (tidak dikenali)'));
                    $jumlah++;
                } catch (Throwable $e) {
                    report($e);
                    WaGateway::log('IN', (string) $nomor, null, 500, false, 'Balasan gagal diproses');
                }
            }
        }

        return $jumlah;
    }

    /** [nomor tujuan WA asli => waktu nyata (ms) pertanyaan terakhir yang belum dijawab]. */
    private static function menunggu(): array
    {
        $o = [];
        foreach (Kueri::semua("SELECT n.no_wa, n.tujuan_tipe, l.dibuat FROM wa_gateway_log l JOIN notif n ON n.id = l.notif_id
            WHERE l.arah = 'OUT' AND l.hasil = 'OK' AND l.dibuat > ? AND n.respons IS NULL AND n.tombol IS NOT NULL AND n.tombol <> '[]' ORDER BY l.id DESC LIMIT 60",
            [(int) (microtime(true) * 1000) - 86400000]) as $r) {
            $tujuan = WaGateway::bolehAsli($r['no_wa'], $r['tujuan_tipe']) ? Teks::normWa($r['no_wa']) : ($r['tujuan_tipe'] === 'DOKTER' ? WaGateway::hpDemoDokter() : null);
            if ($tujuan && ! isset($o[$tujuan]) && count($o) < self::MAKS_CHAT) {
                $o[$tujuan] = (int) $r['dibuat'];
            }
        }

        return $o;
    }

    /** Pesan masuk (bukan dari kita) sejak pertanyaan terakhir, urut dari yang lama: [['id', 'teks'], ...]. */
    private static function pesan(string $nomor, int $sejakMs): array
    {
        $sesi = rawurlencode((string) (WaGateway::extra()['session'] ?? 'default'));
        $h = ['Accept: application/json'];
        $auth = (string) config('kabari.wa_gateway_auth');
        if (str_starts_with($auth, 'header:')) {
            $h[] = substr($auth, 7).': '.config('kabari.wa_gateway_key');
        } elseif ($auth === 'bearer') {
            $h[] = 'Authorization: Bearer '.config('kabari.wa_gateway_key');
        }
        $ch = curl_init(str_replace('/api/sendText', '', config('kabari.wa_gateway_url'))."/api/{$sesi}/chats/{$nomor}@c.us/messages?limit=10&downloadMedia=false");
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_HTTPHEADER => $h]);
        $j = json_decode((string) curl_exec($ch), true);
        curl_close($ch);
        $o = [];
        foreach (is_array($j) && array_is_list($j) ? $j : [] as $m) {
            $teks = trim((string) ($m['body'] ?? ''));
            // kelonggaran 15 detik: jam laptop dan server WA bisa berbeda sedikit, dan catatan dibuat setelah pesan terkirim
            if (($m['fromMe'] ?? true) !== false || $teks === '' || empty($m['id']) || (int) ($m['timestamp'] ?? 0) * 1000 < $sejakMs - 15000) {
                continue;
            }
            $o[] = ['id' => mb_substr((string) $m['id'], 0, 190), 'teks' => $teks, 't' => (int) $m['timestamp']];
        }
        usort($o, fn ($a, $b) => $a['t'] <=> $b['t']);

        return $o;
    }
}
