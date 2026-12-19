<?php

namespace App\Http\Controllers\Khanza;

use App\Exceptions\GalatKabari;
use App\Http\Controllers\Controller;
use App\Services\KhanzaSimulasi;
use App\Support\Kueri;
use App\Support\Waktu;
use Illuminate\Http\Request;

/**
 * Layar petugas SIMRS Khanza SIMULASI (bukan SIMRS sungguhan). Data khz_* dibaca KABARI-DOK hanya lewat API.
 */
class SimulasiController extends Controller
{
    // SIMRS Khanza — SIMULASI. Layar petugas tiruan untuk mengubah data "SIMRS" saat demo integrasi KABARI-DOK.
    // Bukan SIMRS sungguhan; data di sini (tabel khz_*) dibaca KABARI-DOK HANYA lewat API (simrs-khanza/api.php).
    public function index(Request $req)
    {
        $u = $req->user();
        $tab = in_array($req->query('tab') ?? '', ['izin', 'jadwal', 'registrasi', 'api'], true) ? $req->input('tab') : 'izin';
        $pesan = session('khz_flash');
        $galat = null;
        $hariIni = Waktu::tanggal(Waktu::sekarang());
        if ($req->isMethod('post')) {
            try {
                $a = (string) ($req->post('aksi') ?? '');
                $kd = (string) ($req->post('kd_dokter') ?? '');
                $jam = fn($v) => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $v) ? (string) $v : null;
                if (in_array($a, ['izin', 'jadwal_ubah', 'jadwal_tambah', 'jadwal_hapus', 'reg_baru'], true) && !Kueri::nilai('SELECT 1 FROM khz_dokter WHERE kd_dokter = ?', [$kd])) throw new GalatKabari(400, 'Pilih dokter.');
                if ($a === 'izin') {
                    $tgl = (string) ($req->post('tanggal') ?? ''); $jenis = (string) ($req->post('jenis') ?? '');
                    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) throw new GalatKabari(400, 'Tanggal tidak valid.');
                    if (!in_array($jenis, ['BATAL', 'TERLAMBAT'], true)) throw new GalatKabari(400, 'Pilih jenis izin.');
                    $menit = (int) ($req->post('menit') ?? 0);
                    if ($jenis === 'TERLAMBAT' && ($menit < 5 || $menit > 240)) throw new GalatKabari(400, 'Isi keterlambatan 5–240 menit.');
                    Kueri::jalankan('INSERT INTO khz_izin_dokter (tanggal, kd_dokter, jenis, menit, keterangan, dibuat) VALUES (?, ?, ?, ?, ?, ?)',
                        [$tgl, $kd, $jenis, $jenis === 'TERLAMBAT' ? $menit : 0, mb_substr(trim((string) ($req->post('keterangan') ?? '')), 0, 200), Waktu::tanggal(Waktu::sekarang()) . ' ' . Waktu::jam(Waktu::sekarang()) . ':00']);
                    $msg = 'Izin dokter tersimpan di SIMRS. KABARI-DOK akan mengambilnya pada sinkronisasi berikutnya.';
                } elseif ($a === 'jadwal_ubah' || $a === 'jadwal_tambah') {
                    $hari = (string) ($req->post('hari_kerja') ?? ''); $m = $jam($req->post('jam_mulai') ?? ''); $s = $jam($req->post('jam_selesai') ?? '');
                    if (!in_array($hari, KhanzaSimulasi::HARI, true)) throw new GalatKabari(400, 'Hari tidak valid.');
                    if (!$m || !$s || $s <= $m) throw new GalatKabari(400, 'Jam praktik tidak valid.');
                    $poli = (string) Kueri::nilai('SELECT kd_poli FROM khz_jadwal WHERE kd_dokter = ? LIMIT 1', [$kd]);
                    if ($a === 'jadwal_ubah') Kueri::jalankan('DELETE FROM khz_jadwal WHERE kd_dokter = ? AND hari_kerja = ? AND jam_mulai = ?', [$kd, (string) ($req->post('hari_lama') ?? ''), (string) ($req->post('mulai_lama') ?? '') . ':00']);
                    Kueri::jalankan('INSERT INTO khz_jadwal (kd_dokter, hari_kerja, jam_mulai, jam_selesai, kd_poli, kuota) VALUES (?, ?, ?, ?, ?, 20) ON DUPLICATE KEY UPDATE jam_selesai = VALUES(jam_selesai)', [$kd, $hari, $m . ':00', $s . ':00', $poli ?: null]);
                    $msg = 'Jadwal dokter diperbarui di SIMRS.';
                } elseif ($a === 'jadwal_hapus') {
                    Kueri::jalankan('DELETE FROM khz_jadwal WHERE kd_dokter = ? AND hari_kerja = ? AND jam_mulai = ?', [$kd, (string) ($req->post('hari_lama') ?? ''), (string) ($req->post('mulai_lama') ?? '') . ':00']);
                    $msg = 'Baris jadwal dihapus dari SIMRS.';
                } elseif ($a === 'reg_baru') {
                    $no = KhanzaSimulasi::registrasiBaru((string) ($req->post('nama') ?? ''), (string) ($req->post('no_tlp') ?? ''), (string) ($req->post('tanggal') ?? ''), $kd, (string) ($req->post('kd_pj') ?? 'UMU'), !empty($req->post('setuju_wa')));
                    $msg = "Registrasi $no tersimpan di SIMRS.";
                } elseif ($a === 'reg_batal') {
                    Kueri::jalankan("UPDATE khz_reg_periksa SET stts = 'Batal' WHERE no_rawat = ?", [(string) ($req->post('no_rawat') ?? '')]);
                    $msg = 'Registrasi dibatalkan di SIMRS.';
                } else throw new GalatKabari(400, 'Aksi tidak dikenal.');
                session()->flash('khz_flash', $msg);
                $q = ['tab' => $tab]; if (!empty($req->post('kembali_dokter'))) $q['dokter'] = $req->input('kembali_dokter'); if (!empty($req->post('kembali_tgl'))) $q['tgl'] = $req->input('kembali_tgl');
                return redirect(url('simrs-khanza?' . http_build_query($q)));
            } catch (GalatKabari $e) { $galat = $e->getMessage(); }
        }
        $dokter = Kueri::semua("SELECT d.kd_dokter, d.nm_dokter, (SELECT p.nm_poli FROM khz_jadwal j JOIN khz_poliklinik p ON p.kd_poli = j.kd_poli WHERE j.kd_dokter = d.kd_dokter LIMIT 1) AS poli FROM khz_dokter d WHERE d.status = '1' ORDER BY poli, d.nm_dokter");
        $pilihDok = (string) ($req->query('dokter') ?? ($dokter[0]['kd_dokter'] ?? ''));
        $tglReg = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($req->query('tgl') ?? '')) ? $req->input('tgl') : Waktu::tambahHari($hariIni, 1);
        $izinTerakhir = (int) (Kueri::nilai("SELECT nilai FROM pengaturan WHERE kunci = 'SIMRS_IZIN_TERAKHIR'") ?: 0);
        $opsiDok = function (string $sel) use ($dokter) { $o = ''; foreach ($dokter as $d) $o .= '<option value="' . e($d['kd_dokter']) . '"' . ($d['kd_dokter'] === $sel ? ' selected' : '') . '>' . e($d['kd_dokter'] . ' — ' . $d['nm_dokter'] . ' (' . $d['poli'] . ')') . '</option>'; return $o; };
        return view('khanza.index', compact('u', 'hariIni', 'tab', 'pesan', 'galat', 'opsiDok', 'pilihDok', 'izinTerakhir', 'tglReg'));
    }
}
