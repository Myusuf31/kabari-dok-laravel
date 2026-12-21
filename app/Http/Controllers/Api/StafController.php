<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\GalatKabari;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Akses;
use App\Services\Antrean;
use App\Services\Audit;
use App\Services\IndikatorMutu;
use App\Services\Komplain;
use App\Services\KonfirmasiDokter;
use App\Services\Laporan;
use App\Services\LiveChat;
use App\Services\Notifikasi;
use App\Services\OperasionalPoli;
use App\Services\Pengingat;
use App\Services\PesanUnit;
use App\Services\SimrsApi;
use App\Services\WhatsApp;
use App\Services\WaGateway;
use App\Support\Kueri;
use App\Support\Periode;
use App\Support\Waktu;
use Illuminate\Http\Request;
use Throwable;

/**
 * API area staf: GET/POST /api/staf?r=<aksi>. POST wajib token CSRF (header X-CSRF-Token).
 */
class StafController extends Controller
{
    private const ADMISI = ['ADMISI', 'ADMIN'];

    private const LAPORAN = ['ADMISI', 'ADMIN', 'HUMAS'];

    /** aksi => [metode kelas ini, metode HTTP, peran yang boleh (null = semua staf)] */
    private const AKSI = [
        'sesi' => ['sesi', 'GET', null],
        'grafik' => ['grafik', 'GET', self::ADMISI],
        'detail' => ['detail', 'GET', null],
        'aksi' => ['aksi', 'POST', null],
        'alerts' => ['pemberitahuan', 'GET', null],
        'alerts_read' => ['pemberitahuanDibaca', 'POST', null],
        'events' => ['perubahan', 'GET', self::LAPORAN],
        'event_detail' => ['perubahanDetail', 'GET', self::LAPORAN],
        'followup' => ['tindakLanjut', 'POST', self::ADMISI],
        'konfirmasi' => ['konfirmasi', 'GET', self::ADMISI],
        'konfirmasi_kirim' => ['konfirmasiKirim', 'POST', self::ADMISI],
        'konfirmasi_telepon' => ['konfirmasiTelepon', 'POST', self::ADMISI],
        'pesan_daftar' => ['pesanDaftar', 'GET', null],
        'pesan_belum' => ['pesanBelum', 'GET', null],
        'pesan_kirim' => ['pesanKirim', 'POST', null],
        'humas' => ['humas', 'GET', ['HUMAS', 'ADMIN']],
        'humas_cari' => ['humasCari', 'GET', ['HUMAS', 'ADMIN']],
        'metrik' => ['metrik', 'GET', self::LAPORAN],
        'mutu' => ['mutu', 'GET', ['ADMIN', 'HUMAS']],       // manajemen, bukan petugas loket
        'audit' => ['audit', 'GET', self::LAPORAN],
        'chat_daftar' => ['chatDaftar', 'GET', self::ADMISI],
        'chat_baca' => ['chatBaca', 'GET', self::ADMISI],
        'chat_kirim' => ['chatKirim', 'POST', self::ADMISI],
        'chat_tutup' => ['chatTutup', 'POST', self::ADMISI],
        'testimoni_daftar' => ['testimoniDaftar', 'GET', self::LAPORAN],
        'testimoni_set' => ['testimoniSet', 'POST', self::LAPORAN],
    ];

    public function __invoke(Request $req)
    {
        $u = $req->user();
        Notifikasi::tandaiDiterima();
        $a = self::AKSI[(string) $req->query('r', '')] ?? null;
        if (! $a) {
            throw new GalatKabari(404, 'Endpoint tidak dikenal.');
        }
        [$metode, $http, $peran] = $a;
        if (! $req->isMethod($http)) {
            throw new GalatKabari(405, 'Metode tidak diizinkan.');
        }
        if ($peran && ! in_array($u->role, $peran, true)) {
            throw new GalatKabari(403, 'Peran Anda tidak diizinkan.');
        }

        return $this->json($this->$metode($u, $http === 'POST' ? $this->isi($req) : $req->query()));
    }

    private function jamDetik(): string
    {
        return gmdate('H:i:s', intdiv(Waktu::sekarang() + Waktu::WIB_MS, 1000));
    }

    private function hariIni(): string
    {
        return Waktu::tanggal(Waktu::sekarang());
    }

    // ---------- sesi praktik ----------

    /** Daftar sesi satu tanggal sesuai lingkup peran. */
    private function sesi(User $u, array $in): array
    {
        $today = $this->hariIni();
        $tgl = (string) ($in['tanggal'] ?? $today);
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) {
            $tgl = $today;
        }
        [$sql, $p] = Akses::lingkupSesi($u);
        $hari = [];
        foreach (['Hari ini', 'Besok', null] as $i => $label) {
            $t = Waktu::tambahHari($today, $i);
            $hari[] = ['tanggal' => $t, 'label' => $label ?? Waktu::pendek($t)];
        }

        return ['tanggal' => $tgl, 'label' => Waktu::indo($tgl), 'hari' => $hari, 'jam' => $this->jamDetik(),
            'sesi' => Antrean::cariSesi("s.tanggal = ? AND $sql", array_merge([$tgl], $p))];
    }

    /** Pasien per hari untuk grafik Ringkasan: 4 hari lalu sampai lusa. */
    private function grafik(): array
    {
        return Laporan::pasienPerHari($this->hariIni());
    }

    private function detail(User $u, array $in): array
    {
        $d = OperasionalPoli::detailSesi((int) ($in['id'] ?? 0));
        if (! $d) {
            throw new GalatKabari(404, 'Sesi tidak ditemukan.');
        }
        if (! Akses::bolehSesi($u, Antrean::sesiLengkap($d['sesi']['id']))) {
            throw new GalatKabari(403, 'Bukan sesi Anda.');
        }

        return $d;
    }

    private function aksi(User $u, array $in): array
    {
        $s = Antrean::sesiLengkap((int) ($in['sesi'] ?? 0));
        if (! $s) {
            throw new GalatKabari(404, 'Sesi tidak ditemukan.');
        }
        if (! Akses::bolehSesi($u, $s)) {
            throw new GalatKabari(403, 'Bukan sesi Anda.');
        }
        $id = (int) $s['id'];
        $aktor = $u->username;
        $sumber = ['DOKTER' => 'DASHBOARD_DOKTER', 'PERAWAT_POLI' => 'DASHBOARD_PERAWAT'][$u->role] ?? 'DASHBOARD_ADMISI';
        switch ((string) ($in['aksi'] ?? '')) {
            case 'status':
                $jenis = (string) ($in['jenis'] ?? '');
                if (! in_array($jenis, ['TERLAMBAT', 'BATAL', 'KONFIRMASI_HADIR'], true)) {
                    throw new GalatKabari(400, 'Jenis perubahan tidak dikenal.');
                }
                $pesan = OperasionalPoli::ubahStatusSesi($id, $jenis, ['delay' => (int) ($in['delay'] ?? 15)], $sumber, $aktor)['pesan'];
                break;
            case 'tutup':
                OperasionalPoli::ubahStatusSesi($id, 'TUTUP_PENDAFTARAN', [], $sumber, $aktor);
                $pesan = 'Pendaftaran ditutup.';
                break;
            case 'online':          // buka lagi pendaftaran online dalam batas 3 jam sebelum praktik, atau kembalikan ke tutup otomatis
                if (! in_array($u->role, self::ADMISI, true)) {
                    throw new GalatKabari(403, 'Hanya Admin dan Admisi yang bisa mengatur pendaftaran online.');
                }
                if (in_array($s['status'], ['BATAL', 'SELESAI'], true) || $s['tutup']) {
                    throw new GalatKabari(409, 'Sesi ini sudah tidak menerima pendaftaran.');
                }
                $buka = ($in['jenis'] ?? '') === 'BUKA';
                Kueri::jalankan('UPDATE sesi SET buka_online = ? WHERE id = ?', [$buka ? 1 : 0, $id]);
                Audit::catat($aktor, $buka ? 'ONLINE_DIBUKA' : 'ONLINE_TUTUP_OTOMATIS', 'sesi', $id);
                $pesan = $buka ? 'Pendaftaran online sesi ini dibuka lagi sampai praktik selesai.' : 'Pendaftaran online kembali tertutup otomatis (3 jam sebelum praktik).';
                break;
            case 'mulai':
                OperasionalPoli::mulaiSesi($id, $aktor);
                $pesan = 'Sesi dimulai.';
                break;
            case 'konfirmasi':
                if (! in_array($u->role, self::ADMISI, true)) {
                    throw new GalatKabari(403, 'Hanya admisi.');
                }
                Pengingat::kirimKonfirmasiDokter($id, 'PAGI');
                Audit::catat($aktor, 'KONFIRMASI_DOKTER_DIKIRIM', 'sesi', $id);
                $pesan = 'Permintaan konfirmasi dikirim ke WhatsApp dokter.';
                break;
            case 'next':
                OperasionalPoli::panggilBerikutnya($id, $aktor);
                $pesan = 'Antrean berikutnya dipanggil.';
                break;
            case 'noshow':
                OperasionalPoli::tidakHadir($id, $aktor);
                $pesan = 'Ditandai tidak hadir, antrean berikutnya dipanggil.';
                break;
            case 'selesai':
                OperasionalPoli::selesaiSesi($id, $aktor);
                $pesan = 'Sesi diakhiri.';
                break;
            default:
                throw new GalatKabari(400, 'Aksi tidak dikenal.');
        }

        return ['ok' => true, 'pesan' => $pesan];
    }

    // ---------- lonceng pemberitahuan ----------

    /** [potongan WHERE, parameter] pemberitahuan milik peran ini, atau null. */
    private function lingkupPemberitahuan(User $u): ?array
    {
        $role = Akses::peranPemberitahuan($u);
        if (! $role) {
            return null;
        }

        return $role === 'PERAWAT_POLI' ? ['role = ? AND poli_id = ?', [$role, $u->poli_id]] : ['role = ?', [$role]];
    }

    private function pemberitahuan(User $u): array
    {
        // sinkron SIMRS & pengingat "menumpang" polling dasbor (cadangan bila cron belum dipasang); kegagalannya tidak mengganggu dasbor
        foreach ([SimrsApi::sinkronOtomatis(...), Pengingat::dokter(...), Pengingat::giliran(...)] as $tugas) {
            try {
                $tugas();
            } catch (Throwable $e) {
                report($e);
            }
        }
        if (! $l = $this->lingkupPemberitahuan($u)) {
            return ['unread' => 0, 'items' => []];
        }
        [$w, $p] = $l;
        $items = Kueri::semua("SELECT id, jenis, pesan, ref, dibaca, dibuat FROM alert_staf WHERE $w ORDER BY id DESC LIMIT 30", $p);
        foreach ($items as &$a) {
            $a['jam'] = Waktu::jam((int) $a['dibuat']);
            $a['tanggal'] = Waktu::tanggal((int) $a['dibuat']);
        }

        return ['unread' => (int) Kueri::nilai("SELECT COUNT(*) FROM alert_staf WHERE $w AND dibaca = 0", $p), 'items' => $items,
            'chat_unread' => in_array($u->role, self::ADMISI, true) ? LiveChat::belumStaf() : 0];
    }

    private function pemberitahuanDibaca(User $u): array
    {
        if ($l = $this->lingkupPemberitahuan($u)) {
            Kueri::jalankan("UPDATE alert_staf SET dibaca = 1 WHERE {$l[0]}", $l[1]);
        }

        return ['ok' => true];
    }

    // ---------- perubahan jadwal & tindak lanjut telepon ----------

    private function perubahan(): array
    {
        return ['events' => Laporan::daftarEvent(Waktu::keMs(Waktu::tambahHari($this->hariIni(), -2), '00:00')), 'jam' => $this->jamDetik()];
    }

    private function perubahanDetail(User $u, array $in): array
    {
        $d = Laporan::detailEvent((int) ($in['id'] ?? 0));
        if (! $d) {
            throw new GalatKabari(404, 'Perubahan tidak ditemukan.');
        }

        return $d + ['jam_sekarang' => $this->jamDetik()];
    }

    private function tindakLanjut(User $u, array $in): array
    {
        WhatsApp::tindakLanjut((int) ($in['notif'] ?? 0), (string) ($in['hasil'] ?? ''), (string) ($in['catatan'] ?? ''), $u->nama, $u->username);

        return ['ok' => true, 'pesan' => 'Hasil telepon tersimpan.'];
    }

    // ---------- panel konfirmasi dokter ----------

    private function konfirmasi(User $u, array $in): array
    {
        $today = $this->hariIni();
        $besok = Waktu::tambahHari($today, 1);
        $tgl = ($in['tanggal'] ?? $today) === $besok ? $besok : $today;

        return KonfirmasiDokter::data($tgl) + ['jam' => $this->jamDetik(),
            'hari' => [['tanggal' => $today, 'label' => 'Hari ini'], ['tanggal' => $besok, 'label' => 'Besok']]];
    }

    private function konfirmasiKirim(User $u, array $in): array
    {
        $today = $this->hariIni();
        $tgl = (string) ($in['tanggal'] ?? $today);
        if ($tgl !== $today && $tgl !== Waktu::tambahHari($today, 1)) {
            throw new GalatKabari(400, 'Tanggal tidak valid.');
        }
        $n = KonfirmasiDokter::kirim($tgl, ! empty($in['sesi']) ? (int) $in['sesi'] : null, $u->username);

        return ['ok' => true, 'pesan' => $n ? "WA konfirmasi dikirim ke {$n} dokter. ".WaGateway::tujuanDokter(empty($in['sesi']) ? null : (string) Kueri::nilai('SELECT d.no_wa FROM sesi s JOIN dokter d ON d.id = s.dokter_id WHERE s.id = ?', [(int) $in['sesi']])) : 'Semua dokter sudah dikirimi konfirmasi.'];
    }

    private function konfirmasiTelepon(User $u, array $in): array
    {
        return ['ok' => true, 'pesan' => KonfirmasiDokter::telepon((int) ($in['sesi'] ?? 0), (string) ($in['hasil'] ?? ''), (int) ($in['delay'] ?? 15), (string) ($in['catatan'] ?? ''), $u)];
    }

    // ---------- pesan antar-unit ----------

    private function pesanDaftar(User $u, array $in): array
    {
        $d = PesanUnit::daftar($u);
        if (! empty($in['baca'])) {
            PesanUnit::tandaiBaca($u);
        }

        return ['items' => $d, 'jam' => Waktu::jam(Waktu::sekarang())];
    }

    private function pesanBelum(User $u): array
    {
        return ['belum' => PesanUnit::belum($u)];
    }

    private function pesanKirim(User $u, array $in): array
    {
        PesanUnit::kirim($u, (string) ($in['tujuan'] ?? ''), isset($in['poli']) ? (int) $in['poli'] : null, (string) ($in['isi'] ?? ''), ! empty($in['penting']));

        return ['ok' => true];
    }

    // ---------- laporan ----------

    private function humas(User $u, array $in): array
    {
        return Komplain::dataHumas(Periode::baca($in));
    }

    private function humasCari(User $u, array $in): array
    {
        return Komplain::cari((string) ($in['q'] ?? ''));
    }

    private function metrik(User $u, array $in): array
    {
        return Laporan::metrik(Periode::baca($in));
    }

    private function mutu(User $u, array $in): array
    {
        return IndikatorMutu::data(Periode::baca($in));
    }

    private function audit(User $u, array $in): array
    {
        return Laporan::audit(Periode::baca($in), (string) ($in['q'] ?? ''), (int) ($in['halaman'] ?? 1));
    }

    // ---------- live chat ----------

    private function chatDaftar(User $u, array $in): array
    {
        return ['threads' => LiveChat::daftar((string) ($in['status'] ?? 'OPEN')), 'belum' => LiveChat::belumStaf()];
    }

    private function chatBaca(User $u, array $in): array
    {
        return LiveChat::stafBaca((int) ($in['id'] ?? 0), (int) ($in['after'] ?? 0));
    }

    private function chatKirim(User $u, array $in): array
    {
        $id = (int) ($in['id'] ?? 0);
        LiveChat::stafKirim($id, (string) ($in['isi'] ?? ''), $u->nama);
        Audit::catat($u->username, 'CHAT_BALAS', 'chat', $id);

        return ['ok' => true];
    }

    private function chatTutup(User $u, array $in): array
    {
        $id = (int) ($in['id'] ?? 0);
        LiveChat::stafTutup($id);
        Audit::catat($u->username, 'CHAT_TUTUP', 'chat', $id);

        return ['ok' => true];
    }

    // ---------- moderasi testimoni ----------

    private function testimoniDaftar(User $u, array $in): array
    {
        $w = 'dibuat >= ? AND dibuat < ?';
        $p = Periode::baca($in, true)->ms();
        $q = mb_substr(trim((string) ($in['q'] ?? '')), 0, 80);
        if ($q !== '') {
            $w .= ' AND (nama LIKE ? OR poli LIKE ? OR komentar LIKE ?)';
            array_push($p, ...array_fill(0, 3, Komplain::pola($q)));
        }
        if (in_array($in['status'] ?? '', ['MENUNGGU', 'TAMPIL', 'DISEMBUNYIKAN'], true)) {
            $w .= ' AND status = ?';
            $p[] = $in['status'];
        }
        $rows = Kueri::semua("SELECT id, nama, poli, skor, komentar, status, contoh, dibuat FROM testimoni WHERE $w ORDER BY (status = 'MENUNGGU') DESC, dibuat DESC LIMIT 200", $p);
        foreach ($rows as &$t) {
            $t['tanggal'] = Waktu::pendek(Waktu::tanggal((int) $t['dibuat']));
            $t['jam'] = Waktu::jam((int) $t['dibuat']);
        }

        return ['items' => $rows];
    }

    private function testimoniSet(User $u, array $in): array
    {
        $st = (string) ($in['status'] ?? '');
        if (! in_array($st, ['TAMPIL', 'DISEMBUNYIKAN'], true)) {
            throw new GalatKabari(400, 'Status tidak valid.');
        }
        $id = (int) ($in['id'] ?? 0);
        Kueri::jalankan('UPDATE testimoni SET status = ? WHERE id = ?', [$st, $id]);
        Audit::catat($u->username, 'TESTIMONI_'.$st, 'testimoni', $id);

        return ['ok' => true];
    }
}
