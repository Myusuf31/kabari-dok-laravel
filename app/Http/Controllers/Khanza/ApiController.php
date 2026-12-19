<?php

namespace App\Http\Controllers\Khanza;

use App\Http\Controllers\Controller;
use App\Services\KhanzaSimulasi;
use App\Support\Kueri;
use App\Support\Waktu;
use Illuminate\Http\Request;
use Throwable;

/**
 * SIMRS Khanza: API SIMULASI (bukan API resmi Khanza), untuk memperagakan integrasi SIMRS lewat API.
 * Otentikasi: header X-Token. GET ?r=ping | poliklinik | dokter | jadwal | registrasi&dari=&sampai= | izin&sejak_id=N | pasien&no_rkm_medis=&tgl_lahir=
 * Bentuk respons: {"metadata":{"code":200,"message":"Ok"},"response":{"list":[...]}}
 */
class ApiController extends Controller
{
    public function __invoke(Request $req)
    {
        try {
            if (! config('kabari.demo_mode')) {
                return $this->balas(404, 'SIMRS simulasi nonaktif.');
            }
            $tok = (string) $req->header('X-Token', '');
            if ($tok === '' || ! hash_equals(KhanzaSimulasi::token(), $tok)) {
                return $this->balas(401, 'Token tidak valid.');
            }
            $tgl = fn (string $k, string $def) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $req->query($k, '')) ? (string) $req->query($k) : $def;
            $hariIni = Waktu::tanggal(Waktu::sekarang());
            $dari = $tgl('dari', $hariIni);

            return match ($req->query('r')) {
                'ping' => $this->balas(200, 'Ok', ['sistem' => 'SIMRS Khanza (simulasi)', 'waktu' => $hariIni.' '.Waktu::jam(Waktu::sekarang())]),
                'poliklinik' => $this->daftar("SELECT kd_poli, nm_poli FROM khz_poliklinik WHERE status = '1' ORDER BY kd_poli"),
                'dokter' => $this->daftar("SELECT kd_dokter, nm_dokter, no_telp FROM khz_dokter WHERE status = '1' ORDER BY kd_dokter"),
                'jadwal' => $this->daftar("SELECT kd_dokter, hari_kerja, TIME_FORMAT(jam_mulai, '%H:%i') AS jam_mulai, TIME_FORMAT(jam_selesai, '%H:%i') AS jam_selesai, kd_poli, kuota
                    FROM khz_jadwal ORDER BY kd_dokter, FIELD(hari_kerja,'SENIN','SELASA','RABU','KAMIS','JUMAT','SABTU','AKHAD'), jam_mulai"),
                'registrasi' => $this->daftar("SELECT r.no_rawat, r.no_reg, r.tgl_registrasi, TIME_FORMAT(r.jam_reg, '%H:%i') AS jam_reg, r.kd_dokter, r.kd_poli, r.no_rkm_medis, p.nm_pasien, p.no_tlp,
                        r.stts, r.status_lanjut, r.kd_pj, r.setuju_wa
                    FROM khz_reg_periksa r JOIN khz_pasien p ON p.no_rkm_medis = r.no_rkm_medis
                    WHERE r.tgl_registrasi BETWEEN ? AND ? AND r.status_lanjut = 'Ralan' ORDER BY r.tgl_registrasi, r.no_rawat", [$dari, $tgl('sampai', $dari)]),
                'izin' => $this->daftar("SELECT id, tanggal, kd_dokter, jenis, menit, keterangan, DATE_FORMAT(dibuat, '%Y-%m-%d %H:%i') AS dibuat FROM khz_izin_dokter WHERE id > ? ORDER BY id",
                    [max(0, (int) $req->query('sejak_id', 0))]),
                // kedua syarat wajib: nomor RM saja tidak membuka data pasien
                'pasien' => $this->daftar('SELECT no_rkm_medis, nm_pasien, jk, tgl_lahir, alamat, no_tlp, kd_pj, no_peserta FROM khz_pasien WHERE no_rkm_medis = ? AND tgl_lahir = ?',
                    [(string) $req->query('no_rkm_medis', ''), $tgl('tgl_lahir', '0001-01-01')]),
                default => $this->balas(404, 'Layanan tidak dikenal.'),
            };
        } catch (Throwable $e) {
            report($e);

            return $this->balas(500, 'Terjadi kesalahan di server SIMRS.');
        }
    }

    private function daftar(string $sql, array $p = [])
    {
        return $this->balas(200, 'Ok', ['list' => Kueri::semua($sql, $p)]);
    }

    private function balas(int $kode, string $pesan, mixed $isi = null)
    {
        return response()->json(['metadata' => ['code' => $kode, 'message' => $pesan], 'response' => $isi], $kode,
            ['Cache-Control' => 'no-store'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
