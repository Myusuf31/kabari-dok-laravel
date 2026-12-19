<?php

namespace App\Http\Controllers\Demo;

use App\Exceptions\GalatKabari;
use App\Http\Controllers\Controller;
use App\Services\Antrean;
use App\Services\Audit;
use App\Services\DataDemo;
use App\Services\Pengaturan;
use App\Services\Pengingat;
use App\Services\WaGateway;
use App\Support\Kueri;
use App\Support\Waktu;
use Illuminate\Http\Request;

/**
 * Kontrol demo (khusus DEMO_MODE, ADMIN/ADMISI): lompat waktu, jalankan proses terjadwal, siapkan skenario, reset data.
 */
class KontrolController extends Controller
{
    public function halaman()
    {
        return view('demo.kontrol');
    }

    public function simulator()
    {
        return view('demo.simulator');
    }

    public function api(Request $req)
    {
        $in = $this->isi($req);
        $aktor = $req->user()->username;
        $r = (string) $req->query('r', 'state');
        if ($r === 'state') {
            return $this->json($this->keadaan() + ['skenario' => $this->sesiSkenario()]);
        }
        if (! $req->isMethod('post')) {       // semua aksi mengubah data: wajib POST (dengan token CSRF)
            return $this->json(['error' => 'Metode tidak diizinkan.'], 405);
        }

        return $this->json(match ($r) {
            'clock' => $this->aturJam($in, $aktor),
            'job' => $this->jalankanProses((string) ($in['job'] ?? ''), $aktor),
            'siap' => $this->siapkanSkenario($aktor),
            'wa_mode' => $this->modeWa(($in['mode'] ?? '') === 'gateway' ? 'gateway' : 'simulasi', $aktor),
            'reset' => DataDemo::isi() + $this->keadaan(),
            default => throw new GalatKabari(404, 'Endpoint tidak dikenal.'),
        });
    }

    private function nyata(): int
    {
        return (int) (microtime(true) * 1000);
    }

    private int $konfirmasiTerkirim = 0;

    private int $pengingatTerkirim = 0;

    private int $cutiTerkirim = 0;

    private function setJam(int $targetMs, bool $ulang = false): void
    {
        Kueri::jalankan('UPDATE clock SET offset_ms = ? WHERE id = 1', [$targetMs - $this->nyata()]);
        Waktu::geser(true);
        Antrean::buatSesi(Waktu::tanggal(Waktu::sekarang()), 15);   // sesi tersedia di sekitar tanggal demo (hanya hari praktik dokter)
        Pengingat::batasWaktu();
        $this->konfirmasiTerkirim = Pengingat::konfirmasiH24($ulang);      // lompat ke H-24 jam: konfirmasi ke dokter langsung terkirim
        $this->pengingatTerkirim = Pengingat::dokter($ulang);      // lompat waktu <= 1 jam sebelum praktik: pengingat ke dokter
        $this->cutiTerkirim = Pengingat::cuti($ulang);      // lompat ke H-3 cuti: pengingat cuti ke dokter
        Pengingat::giliran();     // lompat waktu mendekati giliran pasien: pengingat terkirim seperti di dunia nyata
    }

    private function keadaan(): array
    {
        $n = Waktu::sekarang();

        return ['now' => $n, 'tanggal' => Waktu::tanggal($n), 'jam' => Waktu::jam($n), 'label' => Waktu::indo(Waktu::tanggal($n)),
            'offset_menit' => (int) round(Waktu::geser() / 60000), 'nyata' => Waktu::tanggal($this->nyata()).' '.Waktu::jam($this->nyata())];
    }

    /** Sesi dokter demo berikutnya (dari tanggal NYATA) yang sudah punya pasien. */
    private function sesiSkenario(): ?array
    {
        return Kueri::satu("SELECT s.id, s.tanggal, s.jam_mulai, d.nama, (SELECT COUNT(*) FROM kunjungan k WHERE k.sesi_id = s.id AND k.status = 'TERDAFTAR') AS pasien
            FROM sesi s JOIN dokter d ON d.id = s.dokter_id WHERE d.slug = ? AND s.tanggal >= ? AND s.status IN ('TERJADWAL','MENUNGGU_KONFIRMASI','TERKONFIRMASI')
            HAVING pasien > 0 ORDER BY s.tanggal LIMIT 1", [DataDemo::DOKTER_DEMO_SLUG, Waktu::tanggal($this->nyata())]);
    }

    private function aturJam(array $in, string $aktor): array
    {
        if (! empty($in['real'])) {
            $this->setJam($this->nyata());
        } elseif (isset($in['geser'])) {
            $this->setJam(Waktu::sekarang() + (int) $in['geser'] * 60000);
        } else {
            $jam = (string) ($in['jam'] ?? '08:00');
            if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $jam)) {
                throw new GalatKabari(400, 'Format jam HH:MM.');
            }
            $hariIni = Waktu::tanggal($this->nyata());
            $tgl = (string) ($in['tanggal'] ?? '');
            if ($tgl === '') {
                $tgl = Waktu::tambahHari($hariIni, (int) ($in['hari'] ?? 0));
            }
            if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tgl, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                throw new GalatKabari(400, 'Format tanggal tidak valid.');
            }
            if ($tgl < Waktu::tambahHari($hariIni, -1) || $tgl > Waktu::tambahHari($hariIni, 60)) {
                throw new GalatKabari(400, 'Tanggal demo harus antara kemarin dan 60 hari ke depan.');
            }
            $this->setJam(Waktu::keMs($tgl, $jam), true);
        }
        Audit::catat($aktor, 'DEMO_JAM', 'clock', 1, ['jam' => Waktu::jam(Waktu::sekarang())]);

        return $this->keadaan() + ['konfirmasi' => $this->konfirmasiTerkirim, 'pengingat' => $this->pengingatTerkirim, 'cuti' => $this->cutiTerkirim];
    }

    private function jalankanProses(string $j, string $aktor): array
    {
        $res = match ($j) {
            'confirm-h1' => ['sesi' => Pengingat::konfirmasi('H1')],
            'confirm-morning' => ['sesi' => Pengingat::konfirmasi('PAGI')],
            'remind-turn' => ['pasien' => Pengingat::giliran()],
            'remind-doctor' => ['dokter' => Pengingat::dokter()],
            'timeout' => Pengingat::batasWaktu(),
            default => throw new GalatKabari(404, 'Proses tidak dikenal.'),
        };
        Audit::catat($aktor, 'DEMO_JOB', 'job', null, ['job' => $j] + $res);

        return $res;
    }

    /** Jam 06.00 pada hari praktik dokter demo + kirim konfirmasi pagi ke dokter. */
    private function siapkanSkenario(string $aktor): array
    {
        $s = $this->sesiSkenario();
        if (! $s) {
            throw new GalatKabari(409, 'Tidak ada sesi dokter demo yang berpasien. Reset data demo dulu.');
        }
        $this->setJam(Waktu::keMs($s['tanggal'], '06:00'));
        $n = Pengingat::konfirmasi('PAGI');
        Audit::catat($aktor, 'DEMO_SKENARIO', 'sesi', (int) $s['id']);

        return $this->keadaan() + ['sesi' => $n, 'dokter' => $s['nama'], 'pasien' => (int) $s['pasien']];
    }

    /** Pindah saluran WA cepat saat demo (cadangan bila WA asli bermasalah). */
    private function modeWa(string $m, string $aktor): array
    {
        if ($m === 'gateway' && config('kabari.wa_gateway_url') === '') {
            throw new GalatKabari(400, 'WA_GATEWAY_URL belum diisi di .env.');
        }
        Pengaturan::simpan('WA_MODE', $m);
        Audit::catat($aktor, 'WA_MODE', 'pengaturan', null, ['mode' => $m]);

        return ['mode' => WaGateway::mode()];
    }
}
