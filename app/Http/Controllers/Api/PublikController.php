<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\GalatKabari;
use App\Http\Controllers\Controller;
use App\Services\Bpjs;
use App\Services\PasienSimrs;
use App\Services\Publik;
use App\Services\WhatsApp;
use App\Support\Kueri;
use Illuminate\Http\Request;

/**
 * API publik tanpa sesi: Pantau Poli, status tiket, jawaban pasien, cek pasien lama, dan cek kepesertaan BPJS (simulasi).
 */
class PublikController extends Controller
{
    /** GET /api/board?tanggal=YYYY-MM-DD (tanpa identitas pasien) */
    public function papan(Request $req)
    {
        return $this->json(Publik::papan($req->query('tanggal')));
    }

    /** GET /api/ticket?kode=XXXXXX (tanpa nomor WA, nama disingkat) */
    public function tiket(Request $req)
    {
        $t = Publik::tiket((string) $req->query('kode', ''));

        return $t ? $this->json($t) : $this->json(['error' => 'Tiket tidak ditemukan.'], 404);
    }

    /** POST /api/respons {kode, pilihan}: jawaban pasien dari halaman tiket (efek sama dengan tombol WhatsApp) */
    public function respons(Request $req)
    {
        $in = $this->isi($req);
        $k = Kueri::satu('SELECT * FROM kunjungan WHERE kode = ?', [strtoupper(trim((string) ($in['kode'] ?? '')))]);
        if (! $k) {
            throw new GalatKabari(404, 'Tiket tidak ditemukan.');
        }
        $n = Kueri::satu("SELECT * FROM notif WHERE kunjungan_id = ? AND event_id IS NOT NULL AND respons IS NULL AND status <> 'GAGAL' ORDER BY id DESC LIMIT 1", [$k['id']]);
        if (! $n) {
            throw new GalatKabari(409, 'Tidak ada perubahan yang perlu dijawab.');
        }
        WhatsApp::terimaTombol($n['no_wa'], $n['wa_id'], (string) ($in['pilihan'] ?? ''));

        return $this->json(Publik::tiket($k['kode']));
    }

    /** POST /api/pasien_lama {no_rm, tgl_lahir}: cek data pasien lama. Hanya mengembalikan data tersamar. */
    public function pasienLama(Request $req)
    {
        $in = $this->isi($req);

        return $this->json(PasienSimrs::ringkas(PasienSimrs::cari((string) ($in['no_rm'] ?? ''), (string) ($in['tgl_lahir'] ?? ''), (string) $req->ip())));
    }

    /**
     * POST /api/bpjs {no}: cek kepesertaan lewat NIK (16 digit) atau nomor kartu (13 digit).
     * PURWARUPA: hasil SIMULASI. Nomor kartu lengkap tidak pernah dikirim ke browser.
     */
    public function bpjs(Request $req)
    {
        $in = $this->isi($req);
        $no = preg_replace('/\D/', '', (string) ($in['no'] ?? $in['no_kartu'] ?? ''));
        // pembatas sederhana: 30 pengecekan per IP per menit (waktu nyata)
        $ip = 'IP:'.$req->ip();
        $nyata = (int) (microtime(true) * 1000);
        if ((int) Kueri::nilai("SELECT COUNT(*) FROM audit_log WHERE aksi = 'BPJS_CEK' AND aktor = ? AND at > ?", [$ip, $nyata - 60000]) >= 30) {
            throw new GalatKabari(429, 'Terlalu banyak pengecekan. Coba lagi sebentar.');
        }
        Kueri::jalankan("INSERT INTO audit_log (aktor, aksi, entitas, entitas_id, data, at) VALUES (?, 'BPJS_CEK', 'bpjs', NULL, ?, ?)",
            [$ip, json_encode(['via' => strlen($no) === 16 ? 'NIK' : 'KARTU', 'no' => Bpjs::samarkan($no)]), $nyata]);
        $r = Bpjs::cek($no);
        unset($r['no_kartu']);

        return $this->json($r + ['aktif' => $r['status'] === 'AKTIF']);
    }
}
