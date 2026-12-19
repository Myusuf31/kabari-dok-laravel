<?php

namespace App\Services;

use App\Exceptions\GalatKabari;
use App\Support\Kueri;
use App\Support\Waktu;

/**
 * SIMRS Khanza SIMULASI (bukan SIMRS sungguhan), tabel khz_*. Hanya aktif pada DEMO_MODE.
 */
class KhanzaSimulasi
{
    public const HARI = [0 => 'AKHAD', 1 => 'SENIN', 2 => 'SELASA', 3 => 'RABU', 4 => 'KAMIS', 5 => 'JUMAT', 6 => 'SABTU'];

    /** 10 pasien lama CONTOH (fiktif) untuk memperagakan pendaftaran dengan nomor rekam medis: RM, nama, tgl lahir, JK, alamat, telepon, penjamin, no. kartu. */
    public const PASIEN_LAMA = [
        ['0000101', 'Siti Rahmawati', '1985-03-12', 'P', 'Jl. Contoh Melati No. 1', '085800000201', 'BPJ', '0002000800101'],
        ['0000102', 'Budi Santoso', '1978-07-25', 'L', 'Jl. Contoh Mawar No. 2', '085800000202', 'UMU', null],
        ['0000103', 'Dewi Lestari', '1992-11-08', 'P', 'Jl. Contoh Kenanga No. 3', '085800000203', 'BPJ', '0002000800103'],
        ['0000104', 'Agus Prasetyo', '1969-01-30', 'L', 'Jl. Contoh Anggrek No. 4', '085800000204', 'UMU', null],
        ['0000105', 'Nur Aini', '2001-05-17', 'P', 'Jl. Contoh Dahlia No. 5', '085800000205', 'BPJ', '0002000800105'],
        ['0000106', 'Joko Susilo', '1956-09-03', 'L', 'Jl. Contoh Cempaka No. 6', '085800000206', 'BPJ', '0002000800106'],
        ['0000107', 'Rina Wulandari', '1988-12-21', 'P', 'Jl. Contoh Flamboyan No. 7', '085800000207', 'UMU', null],
        ['0000108', 'Rafi Pratama', '2017-04-09', 'L', 'Jl. Contoh Teratai No. 8', '085800000208', 'BPJ', '0002000800108'],
        ['0000109', 'Sri Handayani', '1963-06-14', 'P', 'Jl. Contoh Bougenville No. 9', '085800000209', 'UMU', null],
        ['0000110', 'Hendra Wijaya', '1995-02-28', 'L', 'Jl. Contoh Seruni No. 10', '085800000210', 'BPJ', '0002000800110'],
    ];

    public static function isiPasienLama(): void {
        foreach (self::PASIEN_LAMA as $p) Kueri::jalankan('REPLACE INTO khz_pasien (no_rkm_medis, nm_pasien, tgl_lahir, jk, alamat, no_tlp, kd_pj, no_peserta) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', $p);
    }

    /** Token API simulasi (dibuat acak sekali, disimpan di tabel pengaturan). */
    public static function token(): string {
        $t = Pengaturan::ambil('KHANZA_SIM_TOKEN');
        if (!$t) { $t = bin2hex(random_bytes(16)); Pengaturan::simpan('KHANZA_SIM_TOKEN', $t); }
        return $t;
    }

    /** Isi ulang SIMRS simulasi dari data dokter/jadwal KABARI-DOK + beberapa registrasi pasien contoh. */
    public static function isi(): array {
        foreach (['khz_izin_dokter', 'khz_reg_periksa', 'khz_pasien', 'khz_jadwal', 'khz_dokter', 'khz_poliklinik'] as $t) Kueri::jalankan("DELETE FROM $t");
        $poli = Kueri::semua('SELECT id, kode, nama FROM poli ORDER BY id');
        foreach ($poli as $i => $p) Kueri::jalankan('INSERT INTO khz_poliklinik (kd_poli, nm_poli) VALUES (?, ?)', ['U' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT), 'Poli ' . $p['nama']]);
        $kdPoli = []; foreach ($poli as $i => $p) $kdPoli[(int) $p['id']] = 'U' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT);
        $dok = Kueri::semua('SELECT id, nama, kode_simrs, poli_id, no_wa FROM dokter WHERE aktif = 1 ORDER BY id');
        foreach ($dok as $d) {
            if (!$d['kode_simrs']) continue;
            Kueri::jalankan("INSERT INTO khz_dokter (kd_dokter, nm_dokter, no_telp, status) VALUES (?, ?, ?, '1')", [$d['kode_simrs'], $d['nama'], '0' . substr((string) $d['no_wa'], 2)]);
            foreach (Kueri::semua('SELECT hari, jam_mulai, jam_selesai FROM jadwal WHERE dokter_id = ?', [$d['id']]) as $j) {
                Kueri::jalankan('INSERT IGNORE INTO khz_jadwal (kd_dokter, hari_kerja, jam_mulai, jam_selesai, kd_poli, kuota) VALUES (?, ?, ?, ?, ?, 20)',
                    [$d['kode_simrs'], self::HARI[(int) $j['hari']], $j['jam_mulai'] . ':00', $j['jam_selesai'] . ':00', $kdPoli[(int) $d['poli_id']] ?? null]);
            }
        }
        self::isiPasienLama();
        // registrasi contoh: besok & lusa, beberapa dokter (nomor telepon fiktif 0858-0000-0xxx, beda dari pasien contoh KABARI-DOK)
        $nama = ['Sutrisno', 'Aminah', 'Bambang Irawan', 'Kartini Dewi', 'Purnomo', 'Yuliani', 'Hartono', 'Sumiati', 'Gunawan', 'Lestari Ningsih', 'Darmaji', 'Wahyuni'];
        $today = Waktu::tanggal(Waktu::sekarang()); $n = 0;
        foreach ([1, 2] as $plus) {
            $tgl = Waktu::tambahHari($today, $plus);
            $jad = Kueri::semua("SELECT kd_dokter, kd_poli, jam_mulai FROM khz_jadwal WHERE hari_kerja = ? ORDER BY kd_dokter LIMIT 3", [self::HARI[Waktu::hariKe($tgl)]]);
            foreach ($jad as $j) {
                for ($k = 0; $k < 2 && $n < count($nama); $k++, $n++) self::registrasiBaru($nama[$n], '08580000' . str_pad((string) (100 + $n), 4, '0', STR_PAD_LEFT), $tgl, $j['kd_dokter'], $n % 3 === 0 ? 'BPJ' : 'UMU', $n % 4 !== 3);
            }
        }
        self::token();
        return ['poli' => count($poli), 'dokter' => (int) Kueri::nilai('SELECT COUNT(*) FROM khz_dokter'), 'jadwal' => (int) Kueri::nilai('SELECT COUNT(*) FROM khz_jadwal'), 'registrasi' => $n];
    }

    /** Registrasi rawat jalan baru di SIMRS simulasi (pasien dibuat bila nomor teleponnya belum ada). */
    public static function registrasiBaru(string $nama, string $tlp, string $tgl, string $kdDokter, string $kdPj, bool $setujuWa): string {
        $nama = trim($nama); $tlp = preg_replace('/[^0-9]/', '', $tlp);
        if (mb_strlen($nama) < 2) throw new GalatKabari(400, 'Isi nama pasien.');
        if (strlen($tlp) < 10) throw new GalatKabari(400, 'Isi nomor telepon pasien (min. 10 digit).');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) throw new GalatKabari(400, 'Tanggal tidak valid.');
        $j = Kueri::satu('SELECT kd_poli FROM khz_jadwal WHERE kd_dokter = ? AND hari_kerja = ? LIMIT 1', [$kdDokter, self::HARI[Waktu::hariKe($tgl)]]);
        if (!$j) throw new GalatKabari(409, 'Dokter tidak berpraktik pada hari tersebut menurut jadwal SIMRS.');
        $rm = Kueri::nilai('SELECT no_rkm_medis FROM khz_pasien WHERE no_tlp = ?', [$tlp]);
        if (!$rm) {
            $rm = str_pad((string) ((int) Kueri::nilai('SELECT COALESCE(MAX(CAST(no_rkm_medis AS UNSIGNED)), 100000) FROM khz_pasien') + 1), PasienSimrs::PANJANG_RM, '0', STR_PAD_LEFT);
            Kueri::jalankan('INSERT INTO khz_pasien (no_rkm_medis, nm_pasien, no_tlp) VALUES (?, ?, ?)', [$rm, $nama, $tlp]);
        }
        $urut = (int) Kueri::nilai('SELECT COUNT(*) FROM khz_reg_periksa WHERE tgl_registrasi = ?', [$tgl]) + 1;
        $noReg = str_pad((string) ((int) Kueri::nilai('SELECT COUNT(*) FROM khz_reg_periksa WHERE tgl_registrasi = ? AND kd_dokter = ?', [$tgl, $kdDokter]) + 1), 3, '0', STR_PAD_LEFT);
        $noRawat = str_replace('-', '/', $tgl) . '/' . str_pad((string) $urut, 6, '0', STR_PAD_LEFT);
        while (Kueri::nilai('SELECT 1 FROM khz_reg_periksa WHERE no_rawat = ?', [$noRawat])) $noRawat = str_replace('-', '/', $tgl) . '/' . str_pad((string) ++$urut, 6, '0', STR_PAD_LEFT);
        Kueri::jalankan("INSERT INTO khz_reg_periksa (no_rawat, no_reg, tgl_registrasi, jam_reg, kd_dokter, no_rkm_medis, kd_poli, stts, kd_pj, setuju_wa) VALUES (?, ?, ?, ?, ?, ?, ?, 'Belum', ?, ?)",
            [$noRawat, $noReg, $tgl, Waktu::jam(Waktu::sekarang()) . ':00', $kdDokter, $rm, $j['kd_poli'], $kdPj === 'BPJ' ? 'BPJ' : 'UMU', $setujuWa ? 1 : 0]);
        return $noRawat;
    }
}
