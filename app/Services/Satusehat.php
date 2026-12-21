<?php

namespace App\Services;

use App\Exceptions\GalatKabari;
use App\Support\Kueri;
use App\Support\Waktu;

/**
 * Konektor SATUSEHAT (Kemenkes), FHIR R4: token, cari pasien/nakes via NIK, Location poli, dan Encounter.
 * Kredensial dibaca dari .env; tidak pernah disimpan di basis data dan tidak ditampilkan di layar.
 */
class Satusehat
{
    public const SISTEM_NIK = 'https://fhir.kemkes.go.id/id/nik';

    public static function base(): string {
        return config('kabari.satusehat_env') === 'production' ? 'https://api-satusehat.kemkes.go.id' : 'https://api-satusehat-stg.dto.kemkes.go.id';
    }

    public static function siap(): array {      // kelengkapan kredensial (tanpa menampilkan nilainya)
        return ['org' => config('kabari.satusehat_org_id') !== '', 'client_id' => config('kabari.satusehat_client_id') !== '', 'secret' => config('kabari.satusehat_client_secret') !== ''];
    }

    public static function lengkap(): bool { return !in_array(false, self::siap(), true); }

    public static function log(string $resource, string $method, int $http, string $ringkas, ?string $id = null, bool $ok = true): void {
        Kueri::jalankan('INSERT INTO satusehat_log (lingkungan, resource, method, http, hasil, ringkas, resource_id, dibuat) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [config('kabari.satusehat_env'), $resource, $method, $http, $ok ? 'OK' : 'GAGAL', mb_substr($ringkas, 0, 500), $id, (int) (microtime(true) * 1000)]);
    }

    /** Permintaan HTTP ke SATUSEHAT. Mengembalikan [kode HTTP, body terurai]. */
    public static function http(string $method, string $url, array $headers, ?string $body = null): array {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => array_merge(['Accept: application/json', 'User-Agent: KABARI-DOK/1.0'], $headers)]);
        if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        $resp = curl_exec($ch); $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch);
        curl_close($ch);
        if ($resp === false) throw new GalatKabari(502, 'Tidak dapat menghubungi SATUSEHAT: ' . $err);
        return [$code, json_decode((string) $resp, true) ?? ['_mentah' => mb_substr((string) $resp, 0, 300)]];
    }

    /** Pesan galat yang mudah dibaca dari OperationOutcome / respons OAuth. */
    public static function pesanGalat(array $j, int $code): string {
        if (($j['resourceType'] ?? '') === 'OperationOutcome') {
            $m = array_map(fn($i) => trim(($i['details']['text'] ?? '') . ' ' . ($i['diagnostics'] ?? '') . ' ' . implode(',', (array) ($i['expression'] ?? []))), $j['issue'] ?? []);
            return "HTTP $code: " . implode(' | ', array_filter($m));
        }
        return "HTTP $code: " . ($j['error_description'] ?? $j['error'] ?? $j['fault']['faultstring'] ?? $j['message'] ?? ($j['_mentah'] ?? 'respons tidak dikenal'));
    }

    public static function tokenBaru(): string { return self::token(true); }

    public static function token(bool $baru = false): string {
        if (!self::lengkap()) throw new GalatKabari(400, 'Kredensial SATUSEHAT belum lengkap. Isi SATUSEHAT_ORG_ID, SATUSEHAT_CLIENT_ID, dan SATUSEHAT_CLIENT_SECRET di berkas .env.');
        // Token berlaku ± 1 jam: dipakai ulang (memori proses + berkas cache di folder sementara server, izin 0600, di luar web root)
        // agar tidak terkena batas permintaan (HTTP 429). Waktu memakai jam NYATA (time()), bukan jam demo.
        static $mem = null;
        $cache = self::lokasiCacheToken();
        if (!$baru) {
            if ($mem && $mem['exp'] > time() + 60) return $mem['token'];
            $c = is_file($cache) ? json_decode((string) @file_get_contents($cache), true) : null;
            if (is_array($c) && ($c['exp'] ?? 0) > time() + 60 && !empty($c['token'])) { $mem = $c; return $c['token']; }
        }

        [$code, $j] = self::http('POST', self::base() . '/oauth2/v1/accesstoken?grant_type=client_credentials', ['Content-Type: application/x-www-form-urlencoded'],
            http_build_query(['client_id' => config('kabari.satusehat_client_id'), 'client_secret' => config('kabari.satusehat_client_secret')]));
        if ($code !== 200 || empty($j['access_token'])) {
            $p = $code === 401 ? 'HTTP 401: Client ID / Client Secret salah atau belum aktif untuk lingkungan ' . config('kabari.satusehat_env') . '. Salin ulang dari menu Kode Akses API (mode ' . config('kabari.satusehat_env') . ').'
                : ($code === 429 ? 'HTTP 429: terlalu banyak permintaan token ke SATUSEHAT dalam waktu singkat (batas dari Kemenkes). Tunggu ± 5–15 menit lalu coba lagi; token berikutnya akan disimpan dan dipakai ulang sehingga hal ini tidak berulang.'
                : self::pesanGalat($j, $code));
            self::log('oauth2', 'POST', $code, 'Token ditolak: ' . $p, null, false);
            throw new GalatKabari(502, 'Token SATUSEHAT ditolak — ' . $p);
        }
        $mem = ['token' => (string) $j['access_token'], 'exp' => time() + max(300, (int) ($j['expires_in'] ?? 3599))];
        if (@file_put_contents($cache, json_encode($mem), LOCK_EX) !== false) @chmod($cache, 0600);
        return $mem['token'];
    }

    /** Lokasi cache token: folder sementara sistem (bukan folder web), dibedakan per lingkungan & Client ID. */
    public static function lokasiCacheToken(): string {
        return rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'kabaridok_ss_' . substr(hash('sha256', config('kabari.satusehat_env') . '|' . config('kabari.satusehat_client_id') . '|' . config('kabari.satusehat_org_id')), 0, 20) . '.json';
    }

    public static function fhir(string $method, string $path, ?array $body = null, ?string $token = null): array {
        $token = $token ?? self::token();
        $kirim = fn(string $t) => self::http($method, self::base() . '/fhir-r4/v1/' . ltrim($path, '/'), ['Authorization: Bearer ' . $t, 'Content-Type: application/json'],
            $body !== null ? json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null);
        [$code, $j] = $kirim($token);
        if ($code === 401) {               // token tersimpan sudah tidak berlaku → buang cache, minta token baru sekali
            @unlink(self::lokasiCacheToken());
            [$code, $j] = $kirim(self::tokenBaru());
        }
        return [$code, $j];
    }

    public static function tes(): array {
        $t0 = microtime(true); self::token(); $ms = (int) round((microtime(true) - $t0) * 1000);
        self::log('oauth2', 'POST', 200, "Token diterima ($ms ms)");
        return ['ms' => $ms, 'lingkungan' => config('kabari.satusehat_env'), 'base' => self::base()];
    }

    public static function cariNik(string $resource, string $nik): ?array {
        $nik = preg_replace('/\D/', '', $nik);
        if (strlen($nik) !== 16) throw new GalatKabari(400, 'NIK harus 16 digit.');
        [$code, $j] = self::fhir('GET', $resource . '?identifier=' . rawurlencode(self::SISTEM_NIK . '|' . $nik));
        $label = 'NIK ' . substr($nik, 0, 4) . '••••' . substr($nik, -4);
        if ($code !== 200) { self::log($resource, 'GET', $code, "Cari $label gagal: " . self::pesanGalat($j, $code), null, false); throw new GalatKabari(502, self::pesanGalat($j, $code)); }
        $e = $j['entry'][0]['resource'] ?? null;
        self::log($resource, 'GET', 200, $e ? "Cari $label: ditemukan" : "Cari $label: tidak ditemukan", $e['id'] ?? null, true);
        if (!$e) return null;
        $nama = $e['name'][0]['text'] ?? trim(implode(' ', (array) ($e['name'][0]['given'] ?? [])) . ' ' . ($e['name'][0]['family'] ?? ''));
        return ['id' => (string) $e['id'], 'nama' => $nama, 'jk' => $e['gender'] ?? null, 'lahir' => $e['birthDate'] ?? null];
    }

    // ---------- pemetaan (disimpan di pengaturan agar bertahan setelah reset demo) ----------
    public static function ambilPeta(string $k): ?string { $v = Kueri::nilai('SELECT nilai FROM pengaturan WHERE kunci = ?', [$k]); return ($v === null || $v === false || $v === '') ? null : (string) $v; }

    public static function simpanPeta(string $k, ?string $v): void {
        if ($v === null) Kueri::jalankan('DELETE FROM pengaturan WHERE kunci = ?', [$k]);
        else Kueri::jalankan('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)', [$k, $v]);
    }

    public static function kunciDokter(string $slug): string { return 'SS_IHS_DOKTER_' . $slug; }

    public static function kunciPoli(string $kode): string { return 'SS_LOC_POLI_' . config('kabari.satusehat_env') . '_' . $kode; }

    /** Daftarkan poli sebagai Location di SATUSEHAT (sekali per poli per lingkungan). */
    public static function buatLokasi(int $poliId, string $oleh): string {
        $p = Kueri::satu('SELECT id, kode, nama FROM poli WHERE id = ?', [$poliId]);
        if (!$p) throw new GalatKabari(404, 'Poli tidak ditemukan.');
        if ($ada = self::ambilPeta(self::kunciPoli($p['kode']))) return $ada;
        $body = ['resourceType' => 'Location', 'status' => 'active', 'mode' => 'instance',
            'identifier' => [['system' => 'http://sys-ids.kemkes.go.id/location/' . config('kabari.satusehat_org_id'), 'value' => 'KBD-' . $p['kode']]],
            'name' => 'Poli ' . $p['nama'], 'description' => 'Poli ' . $p['nama'] . ' — ' . config('kabari.hospital') . ' (KABARI-DOK)',
            'physicalType' => ['coding' => [['system' => 'http://terminology.hl7.org/CodeSystem/location-physical-type', 'code' => 'ro', 'display' => 'Room']]],
            'managingOrganization' => ['reference' => 'Organization/' . config('kabari.satusehat_org_id')]];
        [$code, $j] = self::fhir('POST', 'Location', $body);
        if (!in_array($code, [200, 201], true) || empty($j['id'])) { self::log('Location', 'POST', $code, 'Daftar lokasi Poli ' . $p['nama'] . ' gagal: ' . self::pesanGalat($j, $code), null, false); throw new GalatKabari(502, self::pesanGalat($j, $code)); }
        self::simpanPeta(self::kunciPoli($p['kode']), (string) $j['id']);
        self::log('Location', 'POST', $code, 'Lokasi Poli ' . $p['nama'] . ' terdaftar', (string) $j['id']);
        Audit::catat($oleh, 'SATUSEHAT_LOKASI', 'poli', $poliId, ['id' => $j['id']]);
        return (string) $j['id'];
    }

    public static function iso(int $ms): string { return gmdate('Y-m-d\TH:i:s+00:00', intdiv($ms, 1000)); }

    /** Kirim kunjungan (Encounter rawat jalan) berdasarkan kode booking KABARI-DOK + NIK pasien (NIK tidak disimpan). */
    public static function kirimEncounter(string $kode, string $nikPasien, string $oleh): array {
        $k = Kueri::satu('SELECT k.*, p.nama AS pasien FROM kunjungan k JOIN pasien p ON p.id = k.pasien_id WHERE k.kode = ?', [strtoupper(trim($kode))]);
        if (!$k) throw new GalatKabari(404, preg_match('/^[A-Z]{2}-?\d+$/i', trim($kode))
            ? 'Yang diisi adalah nomor antrean (mis. AN-001). Isi kode booking 6 huruf/angka di bawah nomor antrean pada tiket, contoh: QYPR3C.'
            : 'Kode booking tidak ditemukan di situs ini. Pastikan kode diketik dari tiket di situs yang sama (online atau laptop), contoh: QYPR3C.');
        $s = Kueri::satu('SELECT s.*, d.nama AS dokter, d.slug, p.id AS pid, p.kode AS poli_kode, p.nama AS poli FROM sesi s JOIN dokter d ON d.id = s.dokter_id JOIN poli p ON p.id = s.poli_id WHERE s.id = ?', [$k['sesi_id']]);
        $prac = self::ambilPeta(self::kunciDokter($s['slug']));
        if (!$prac) throw new GalatKabari(409, "Dokter {$s['dokter']} belum dipasangkan dengan ID nakes SATUSEHAT (langkah 2).");
        $token = self::token();
        $pas = self::cariNik('Patient', $nikPasien);
        if (!$pas) throw new GalatKabari(404, 'Pasien dengan NIK tersebut tidak ditemukan di SATUSEHAT.');
        $loc = self::buatLokasi((int) $s['pid'], $oleh);
        $mulai = $k['mulai'] ? (int) $k['mulai'] : Waktu::keMs($s['tanggal'], $s['jam_mulai']);
        $body = ['resourceType' => 'Encounter', 'status' => 'arrived',
            'class' => ['system' => 'http://terminology.hl7.org/CodeSystem/v3-ActCode', 'code' => 'AMB', 'display' => 'ambulatory'],
            'subject' => ['reference' => 'Patient/' . $pas['id'], 'display' => $pas['nama']],
            'participant' => [['type' => [['coding' => [['system' => 'http://terminology.hl7.org/CodeSystem/v3-ParticipationType', 'code' => 'ATND', 'display' => 'attender']]]],
                'individual' => ['reference' => 'Practitioner/' . $prac, 'display' => $s['dokter']]]],
            'period' => ['start' => self::iso($mulai)],
            'location' => [['location' => ['reference' => 'Location/' . $loc, 'display' => 'Poli ' . $s['poli']]]],
            'statusHistory' => [['status' => 'arrived', 'period' => ['start' => self::iso($mulai)]]],
            'serviceProvider' => ['reference' => 'Organization/' . config('kabari.satusehat_org_id')],
            'identifier' => [['system' => 'http://sys-ids.kemkes.go.id/encounter/' . config('kabari.satusehat_org_id'), 'value' => 'KBD-' . $k['kode']]]];
        [$code, $j] = self::fhir('POST', 'Encounter', $body, $token);
        if (!in_array($code, [200, 201], true) || empty($j['id'])) { self::log('Encounter', 'POST', $code, "Kirim kunjungan {$k['kode']} gagal: " . self::pesanGalat($j, $code), null, false); throw new GalatKabari(502, self::pesanGalat($j, $code)); }
        self::log('Encounter', 'POST', $code, "Kunjungan {$k['kode']} ({$s['poli']}, {$s['dokter']}) terkirim", (string) $j['id']);
        Audit::catat($oleh, 'SATUSEHAT_ENCOUNTER', 'kunjungan', (int) $k['id'], ['encounter' => $j['id']]);
        return ['encounter_id' => (string) $j['id'], 'pasien' => $pas, 'lokasi' => $loc, 'dokter' => $s['dokter'], 'poli' => $s['poli']];
    }
}
