<?php

namespace App\Services;

use App\Support\Kueri;
use App\Support\Teks;

/**
 * Saluran WhatsApp sungguhan lewat gateway tim (WAHA), berdampingan dengan simulator.
 * PENGAMAN DEMO: selama DEMO_MODE=true, nomor pasien/dokter contoh tidak dikirimi WA asli karena bisa milik orang lain. WA asli hanya untuk:
 *  - pasien yang mendaftar lewat formulir online/loket (pasien.daftar_sungguhan = 1), otomatis;
 *  - dokter/tim yang nomornya dimasukkan Admin di Saluran WhatsApp (WA_NOMOR_UJI).
 */
class WaGateway
{
    public static function mode(): string { return Pengaturan::ambil('WA_MODE', 'simulasi') === 'gateway' && config('kabari.wa_gateway_url') !== '' ? 'gateway' : 'simulasi'; }

    public static function nomorUji(): array {
        return array_values(array_filter(array_map(fn($x) => Teks::normWa(trim($x)), preg_split('/[\s,;]+/', Pengaturan::ambil('WA_NOMOR_UJI'))), fn($x) => strlen($x) >= 10));
    }

    /** true selama pesan otomatis/massal dikirim ke dokter yang tidak diprioritaskan: hanya simulator, agar HP demo tidak kebanjiran WA. */
    public static bool $massal = false;

    /**
     * Mode demo: pesan untuk dokter MANA PUN dialihkan ke satu HP demo (nomor pertama di daftar dokter/tim), jadi dokter yang dipilih penguji bisa acak
     * tanpa menyamakan nomor dokter. Simulator tetap memakai nomor dokter masing-masing. null = tidak dialihkan.
     */
    public static function hpDemoDokter(): ?string {
        return config('kabari.demo_mode') && !self::$massal && Pengaturan::ambil('WA_DOKTER_DEMO') === '1' ? (self::nomorUji()[0] ?? null) : null;
    }

    /** Balasan WA asli dari HP demo dianggap dari dokter yang pesannya terakhir dialihkan ke HP itu; nomor lain tidak berubah. */
    public static function pengirimSebenarnya(string $from): string {
        return Teks::normWa($from) === self::hpDemoDokter() ? (Pengaturan::ambil('WA_DOKTER_DEMO_AKHIR') ?: $from) : $from;
    }

    /**
     * Kiriman otomatis/massal ke dokter: $kirim(idSesi) dipanggil untuk setiap sesi. Semua tampil di simulator; ke HP demo hanya sesi uji
     * (paling banyak 5, lihat sesiUji). Dokter bernomor asli selalu menerima langsung di nomornya. Bila dipicu dari halaman web, HP demo juga mendapat satu ringkasan untuk sisanya.
     */
    public static function kirimMassal(array $ids, callable $kirim): void {
        if (!$ids) return;
        $ids = array_map('intval', $ids);
        $utama = array_slice(self::sesiUji($ids), 0, 5);
        $lain = array_values(array_diff($ids, $utama));
        self::$massal = true;
        try { foreach ($lain as $id) $kirim($id); } finally { self::$massal = false; }
        static $sudahRingkas = false;          // satu ringkasan per aksi
        if ($lain && !$sudahRingkas && !app()->runningInConsole() && self::mode() === 'gateway' && ($hp = self::hpDemoDokter())) {
            $sudahRingkas = true;
            self::kirim($hp, '[DEMO] Pesan otomatis juga dikirim ke ' . count($lain) . ' dokter ' . ($utama ? 'lain' : '') . "\nLihat isinya di Simulator WA. Untuk mengirim ke HP ini, klik kirim pada satu dokter di halaman Konfirmasi Dokter.");
        }
        foreach ($utama as $id) $kirim($id);          // terakhir, supaya balasan dari HP demo masuk ke dokter ini
    }

    /** Keterangan untuk petugas: ke mana WA dokter dikirim. */
    public static function tujuanDokter(?string $phone = null): string {
        if (self::mode() !== 'gateway') return 'Pesan tampil di Simulator WA (WA asli sedang dimatikan).';
        if ($phone && self::bolehAsli($phone, 'DOKTER')) return 'WA asli dikirim ke nomor dokter ' . Teks::samarkanWa($phone) . '.';
        return self::hpDemoDokter() ? 'WA asli masuk ke HP demo, salinannya di Simulator WA.'
            : 'Nomor dokter yang tidak terdaftar di Staf IT → Saluran WhatsApp hanya tampil di Simulator WA.';
    }

    /** Nomor contoh dokter (data demo) berpola 62811 0000 xxxx. Nomor yang sudah diganti Admin di Kelola Dokter dianggap asli: WA dikirim ke sana. */
    public static function nomorDokterAsli(string $phone): bool {
        $p = Teks::normWa($phone);
        return !preg_match('/^628110000/', $p) && (bool) Kueri::nilai('SELECT 1 FROM dokter WHERE no_wa = ? AND aktif = 1', [$p]);
    }

    /** Sesi yang sedang diuji: dokternya bernomor asli, atau punya pasien dari formulir pendaftaran. */
    public static function sesiUji(array $ids): array {
        if (!$ids) return [];
        return array_map('intval', array_column(Kueri::semua('SELECT s.id FROM sesi s JOIN dokter d ON d.id = s.dokter_id WHERE s.id IN (' . implode(',', array_map('intval', $ids)) . ")
            AND (d.no_wa NOT LIKE '628110000%' OR EXISTS (SELECT 1 FROM kunjungan k JOIN pasien p ON p.id = k.pasien_id
                WHERE k.sesi_id = s.id AND k.status = 'TERDAFTAR' AND p.daftar_sungguhan = 1)) ORDER BY s.id"), 'id'));
    }

    /** $tujuan: PASIEN | DOKTER. Pendaftaran pasien hanya membuka pesan untuk PASIEN; pesan dokter perlu nomor yang diisi Admin (bukan nomor contoh). */
    public static function bolehAsli(string $phone, string $tujuan = ''): bool {
        if (!config('kabari.demo_mode') || in_array(Teks::normWa($phone), self::nomorUji(), true)) return true;
        if ($tujuan === 'DOKTER') return self::nomorDokterAsli($phone);
        return $tujuan === 'PASIEN' && (bool) Kueri::nilai('SELECT 1 FROM pasien WHERE no_wa = ? AND daftar_sungguhan = 1 AND consent = 1', [Teks::normWa($phone)]);
    }

    /** Tombol balasan diubah menjadi pilihan bernomor (gateway umumnya hanya mendukung teks). */
    public static function renderTeks(string $teks, string $tombolJson): string {
        $t = json_decode($tombolJson ?: '[]', true) ?: [];
        if (!$t) return $teks;
        $baris = []; foreach ($t as $i => $b) $baris[] = ($i + 1) . '. ' . $b['label'];
        return $teks . "\n\nBalas dengan angka:\n" . implode("\n", $baris);
    }

    public static function log(string $arah, string $phone, ?int $notifId, int $http, bool $ok, string $ringkas): void {
        Kueri::jalankan('INSERT INTO wa_gateway_log (arah, phone, notif_id, http, hasil, ringkas, dibuat) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$arah, Teks::samarkanWa($phone), $notifId, $http, $ok ? 'OK' : 'GAGAL', mb_substr($ringkas, 0, 400), (int) (microtime(true) * 1000)]);
    }

    public static function formatNomor(string $phone): string {
        $p = Teks::normWa($phone);
        if (config('kabari.wa_gateway_no_format') === '0') return '0' . substr($p, 2);
        if (config('kabari.wa_gateway_no_format') === 'jid') return $p . '@s.whatsapp.net';
        if (config('kabari.wa_gateway_no_format') === 'cus') return $p . '@c.us';        // WAHA (WhatsApp HTTP API)
        return $p;
    }

    /** Field tambahan tetap pada setiap kiriman, mis. {"session":"kabar"} untuk WAHA. */
    public static function extra(): array {
        $x = json_decode((string) config('kabari.wa_gateway_extra'), true);
        return is_array($x) ? $x : [];
    }

    /** Kirim satu pesan teks lewat gateway. Tidak melempar galat; mengembalikan ['ok', 'http', 'galat']. */
    public static function kirim(string $phone, string $teks, ?int $notifId = null): array {
        if (config('kabari.wa_gateway_url') === '') return ['ok' => false, 'http' => 0, 'galat' => 'WA_GATEWAY_URL belum diisi di .env'];
        $url = config('kabari.wa_gateway_url'); $headers = ['Content-Type: application/json', 'Accept: application/json', 'User-Agent: KABARI-DOK/1.0'];
        $auth = config('kabari.wa_gateway_auth');
        if (config('kabari.wa_gateway_key') !== '') {
            if ($auth === 'bearer') $headers[] = 'Authorization: Bearer ' . config('kabari.wa_gateway_key');
            elseif ($auth === 'basic') $headers[] = 'Authorization: Basic ' . base64_encode(config('kabari.wa_gateway_key'));   // WA_GATEWAY_KEY = "user:sandi"
            elseif (strpos($auth, 'header:') === 0) $headers[] = substr($auth, 7) . ': ' . config('kabari.wa_gateway_key');
            elseif (strpos($auth, 'query:') === 0) $url .= (strpos($url, '?') === false ? '?' : '&') . rawurlencode(substr($auth, 6)) . '=' . rawurlencode(config('kabari.wa_gateway_key'));
        }
        $body = json_encode(self::extra() + [config('kabari.wa_gateway_field_to') => self::formatNomor($phone), config('kabari.wa_gateway_field_msg') => $teks], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => $headers, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 12, CURLOPT_CONNECTTIMEOUT => 5]);
        $resp = curl_exec($ch); $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch);
        curl_close($ch);
        $j = is_string($resp) ? json_decode($resp, true) : null;
        $ok = $resp !== false && $code >= 200 && $code < 300 && !(is_array($j) && (($j['status'] ?? null) === false || ($j['success'] ?? null) === false));
        $galat = $ok ? '' : ($resp === false ? 'Tidak terhubung: ' . $err : "HTTP $code: " . mb_substr(is_array($j) ? ($j['message'] ?? $j['error'] ?? json_encode($j)) : (string) $resp, 0, 200));
        self::log('OUT', $phone, $notifId, $code, $ok, $ok ? 'Terkirim ke WhatsApp asli' : $galat);
        return ['ok' => $ok, 'http' => $code, 'galat' => $galat];
    }

    /** Dipanggil wa_send() untuk setiap pesan keluar. Pesan simulator sudah tercatat; ini meneruskan ke WA asli bila mode gateway. */
    public static function teruskan(string $phone, string $teks, string $tombolJson, int $notifId, string $tujuan = ''): void {
        if (self::mode() !== 'gateway') return;
        $isi = self::renderTeks($teks, $tombolJson);
        $dokter = '';
        if (!self::bolehAsli($phone, $tujuan)) {
            $hp = $tujuan === 'DOKTER' ? self::hpDemoDokter() : null;
            if (!$hp) return;          // demo: nomor contoh → simulator saja
            $isi = '[DEMO] Pesan untuk ' . (Kueri::nilai('SELECT nama FROM dokter WHERE no_wa = ?', [Teks::normWa($phone)]) ?: 'dokter') . "\n\n" . $isi;
            $dokter = Teks::normWa($phone);
            $phone = $hp;
        }
        // ingat pesan terakhir di HP demo milik siapa, supaya balasannya masuk ke dokter yang benar ('' = pesan untuk pemilik nomor itu sendiri)
        if (Teks::normWa($phone) === (self::nomorUji()[0] ?? null)) Pengaturan::simpan('WA_DOKTER_DEMO_AKHIR', $dokter);
        $r = self::kirim($phone, $isi, $notifId);
        if (!$r['ok']) Notifikasi::keStaf('ADMISI', null, 'GAGAL_KIRIM', 'WA asli ke ' . Teks::samarkanWa($phone) . ' gagal (' . $r['galat'] . '). Pesan tetap tersedia di Simulator WA.', null);
    }

    /**
     * Baca isi callback dari gateway (bentuk umum gateway WA). Mengembalikan ['from' => ..., 'text' => ..., 'fromMe' => bool] atau null.
     * Mendukung: {from|sender|number|phone|remoteJid, message|text|body|msg} datar, maupun bertingkat (data/message/key).
     */
    public static function bacaCallback(array $in): ?array {
        $d = $in['data'] ?? $in['payload'] ?? $in;
        if (isset($d[0]) && is_array($d[0])) $d = $d[0];
        $ambil = function (array $a, array $keys) { foreach ($keys as $k) { $v = $a; foreach (explode('.', $k) as $p) { if (!is_array($v) || !array_key_exists($p, $v)) { $v = null; break; } $v = $v[$p]; } if (is_scalar($v) && (string) $v !== '') return (string) $v; } return null; };
        $from = $ambil($d, ['from', 'sender', 'number', 'phone', 'remoteJid', 'key.remoteJid', 'message.from', 'chatId']);
        $text = $ambil($d, ['message.conversation', 'message.extendedTextMessage.text', 'message.text', 'text.body', 'message', 'text', 'body', 'msg', 'pesan',
            'message.buttonsResponseMessage.selectedDisplayText', 'selectedButtonText']);
        $fromMe = filter_var($ambil($d, ['fromMe', 'key.fromMe', 'message.fromMe']) ?? 'false', FILTER_VALIDATE_BOOLEAN);
        if (!$from || $text === null) return null;
        // WhatsApp baru memakai "LID" (id samaran, akhiran @lid) sebagai pengirim. Cari nomor aslinya:
        // 1) kolom alternatif dari engine (GOWS: _data.Info.SenderAlt), 2) tanya API WAHA /api/{session}/lids/{lid}.
        if (substr($from, -4) === '@lid') {
            $alt = $ambil($d, ['_data.Info.SenderAlt', '_data.Info.Sender', 'participant', 'senderPn', 'pn']);
            if ($alt && substr($alt, -4) !== '@lid' && preg_match('/^\d{9,15}/', $alt)) $from = $alt;
            else $from = self::lidKeNomor($from, (string) ($in['session'] ?? '')) ?? $from;
        }
        $from = preg_replace('/[:@].*$/', '', $from);
        return ['from' => $from, 'text' => $text, 'fromMe' => $fromMe];
    }

    /** WAHA: ubah LID ("123…@lid") menjadi nomor telepon lewat API gateway yang sama. null bila tidak bisa. */
    public static function lidKeNomor(string $lid, string $session): ?string {
        if (config('kabari.wa_gateway_url') === '' || config('kabari.wa_gateway_key') === '') return null;
        $session = $session !== '' ? $session : (string) (self::extra()['session'] ?? 'default');
        $base = preg_replace('~/api/.*$~', '', config('kabari.wa_gateway_url'));
        $ch = curl_init($base . '/api/' . rawurlencode($session) . '/lids/' . rawurlencode($lid));
        $h = ['Accept: application/json']; $a = config('kabari.wa_gateway_auth');
        if (strpos($a, 'header:') === 0) $h[] = substr($a, 7) . ': ' . config('kabari.wa_gateway_key'); elseif ($a === 'bearer') $h[] = 'Authorization: Bearer ' . config('kabari.wa_gateway_key');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_HTTPHEADER => $h]);
        $j = json_decode((string) curl_exec($ch), true); curl_close($ch);
        $pn = is_array($j) ? ($j['pn'] ?? $j['phone'] ?? null) : null;
        return $pn ? (string) $pn : null;
    }
}
