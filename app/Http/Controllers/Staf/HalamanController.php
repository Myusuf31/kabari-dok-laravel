<?php

namespace App\Http\Controllers\Staf;

use App\Http\Controllers\Controller;
use App\Services\Akses;
use App\Services\Antrean;
use App\Services\Komplain;
use App\Services\SimrsCsv;
use App\Support\Kueri;
use App\Support\Waktu;
use Illuminate\Http\Request;

/**
 * Halaman staf yang isinya dimuat lewat API (papan admisi, papan poli, chat, metrik, dan lainnya).
 */
class HalamanController extends Controller
{
    public function index(Request $req)
    {
        return redirect(url(Akses::beranda($req->user()->role)));
    }

    public function admisi()
    {
        $tgl = Waktu::tanggal(Waktu::sekarang());
        // pengingat singkat: dokter hari ini yang belum konfirmasi
        $kd = Kueri::satu("SELECT COALESCE(SUM(status = 'MENUNGGU_KONFIRMASI' AND eskalasi = 1), 0) AS macet,
            COALESCE(SUM(status IN ('TERJADWAL','MENUNGGU_KONFIRMASI')), 0) AS belum FROM sesi WHERE tanggal = ?", [$tgl]);

        return view('staf.admisi', compact('tgl', 'kd'));
    }

    public function dokter(Request $req)
    {
        $u = $req->user();
        $sid = (int) $req->query('sesi', -1);
        if ($sid < 0 && $u->role === 'DOKTER') {       // dokter: langsung buka sesi aktif hari ini (?sesi=0 = daftar sesi)
            $sid = (int) Kueri::nilai("SELECT id FROM sesi WHERE dokter_id = ? AND tanggal = ? AND status NOT IN ('BATAL','SELESAI') ORDER BY jam_mulai LIMIT 1",
                [$u->dokter_id, Waktu::tanggal(Waktu::sekarang())]);
        }

        return $this->papan('staf.dokter', $req, $sid);
    }

    public function perawat(Request $req)
    {
        return $this->papan('staf.perawat', $req, (int) $req->query('sesi', 0));
    }

    private function papan(string $tampilan, Request $req, int $sid)
    {
        $s = $sid > 0 ? Antrean::sesiLengkap($sid) : null;
        $tolak = $s && ! Akses::bolehSesi($req->user(), $s);
        if ($tolak || ! $s) {
            $s = null;
            $sid = 0;
        }

        return response()->view($tampilan, compact('s', 'sid'), $tolak ? 403 : 200);
    }

    public function konfirmasi()
    {
        return view('staf.konfirmasi');
    }

    public function chat()
    {
        return view('staf.chat');
    }

    public function perubahan()
    {
        return view('staf.perubahan');
    }

    public function perubahanDetail(Request $req)
    {
        return view('staf.perubahan-detail', ['id' => (int) $req->query('id', 0)]);
    }

    public function metrik(Request $req)
    {
        return view('staf.metrik', ['u' => $req->user()]);
    }

    public function testimoni()
    {
        return view('staf.testimoni');
    }

    public function pesan(Request $req)
    {
        return view('staf.pesan', [
            'u' => $req->user(),
            'poli' => Kueri::semua('SELECT id, nama FROM poli ORDER BY nama'),
            'terbatas' => in_array($req->user()->role, ['DOKTER', 'PERAWAT_POLI'], true),
        ]);
    }

    /** Dashboard Humas: kepuasan pasien, komplain, topik keluhan, dan tindak lanjut. */
    public function humas(Request $req)
    {
        $d = Komplain::dataHumas((int) $req->query('hari', 30));
        $maks = fn (array $n) => max(1, 1, ...$n);
        $menit = $d['median_tanggap_menit'];

        return view('staf.humas', [
            'd' => $d,
            'fmt' => fn ($v, $suf = '') => $v === null ? '—' : str_replace('.', ',', (string) $v).$suf,
            'maxKat' => $maks(array_column($d['kategori'], 'n')),
            'maxPoli' => $maks(array_column($d['poli'], 'n')),
            'maxDist' => $maks(array_values($d['distribusi'])),
            'maxTren' => $maks(array_column($d['tren'], 'komplain')),
            'tanggap' => $menit === null ? '—' : ($menit < 60 ? $menit.' mnt' : round($menit / 60, 1).' jam'),
        ]);
    }

    /** Unduh CSV untuk pertukaran data SIMRS: ?jenis=antrean&tanggal=YYYY-MM-DD | ?jenis=templat */
    public function simrsUnduh(Request $req)
    {
        $jenis = (string) $req->query('jenis', '');
        if ($jenis === 'antrean') {
            $tgl = (string) $req->query('tanggal', Waktu::tanggal(Waktu::sekarang()));
            abort_unless((bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl), 400, 'Tanggal tidak valid.');
            $csv = SimrsCsv::eksporAntrean($tgl, $req->user()->username);
            $nama = "antrean-$tgl.csv";
        } elseif ($jenis === 'templat') {
            $csv = SimrsCsv::templatJadwal();
            $nama = 'templat-jadwal-dokter.csv';
        } else {
            abort(404, 'Jenis berkas tidak dikenal.');
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$nama.'"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
