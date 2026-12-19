<?php

namespace App\Services;

use App\Exceptions\GalatKabari;
use App\Support\Kueri;
use App\Support\Waktu;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Cuti dokter dalam rentang tanggal. Jadwal mingguan tidak diubah: sesi pada tanggal cuti tidak dibuat (lihat Antrean::buatSesi),
 * sesi kosong yang sudah ada dihapus, dan sesi yang berpasien dibatalkan agar pasiennya dikabari dan bisa memilih jadwal lain.
 */
class CutiDokter
{
    public const MAKS_HARI = 180;

    /** Cuti yang sedang atau akan berjalan. */
    public static function daftar(): array
    {
        return Kueri::semua('SELECT c.*, d.nama AS dokter, p.nama AS poli FROM cuti_dokter c JOIN dokter d ON d.id = c.dokter_id JOIN poli p ON p.id = d.poli_id
            WHERE c.selesai >= ? ORDER BY c.mulai, d.nama', [Waktu::tanggal(Waktu::sekarang())]);
    }

    /** Cuti seorang dokter yang menyentuh rentang tanggal. */
    public static function dalamRentang(int $dokterId, string $dari, string $sampai): array
    {
        return Kueri::semua('SELECT * FROM cuti_dokter WHERE dokter_id = ? AND mulai <= ? AND selesai >= ? ORDER BY mulai', [$dokterId, $sampai, $dari]);
    }

    private static function periksa(int $dokterId, string $mulai, string $selesai): void
    {
        $sah = fn (string $t) => preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $t, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
        if (! Kueri::nilai('SELECT 1 FROM dokter WHERE id = ? AND aktif = 1', [$dokterId])) {
            throw new GalatKabari(400, 'Pilih dokter.');
        }
        if (! $sah($mulai) || ! $sah($selesai)) {
            throw new GalatKabari(400, 'Isi tanggal mulai dan selesai cuti.');
        }
        if ($mulai < Waktu::tanggal(Waktu::sekarang())) {
            throw new GalatKabari(400, 'Tanggal mulai cuti tidak boleh sudah lewat.');
        }
        if ($selesai < $mulai) {
            throw new GalatKabari(400, 'Tanggal selesai harus sama atau setelah tanggal mulai.');
        }
        if ($selesai > Waktu::tambahHari($mulai, self::MAKS_HARI - 1)) {
            throw new GalatKabari(400, 'Cuti paling lama '.self::MAKS_HARI.' hari dalam satu pengajuan.');
        }
        if ($ada = self::dalamRentang($dokterId, $mulai, $selesai)) {
            throw new GalatKabari(409, 'Dokter ini sudah tercatat cuti '.self::rentang($ada[0]['mulai'], $ada[0]['selesai']).'. Hapus dahulu bila ingin mengubahnya.');
        }
        if (Kueri::nilai("SELECT 1 FROM sesi WHERE dokter_id = ? AND tanggal BETWEEN ? AND ? AND status = 'BERLANGSUNG'", [$dokterId, $mulai, $selesai])) {
            throw new GalatKabari(409, 'Dokter ini sedang praktik hari ini. Akhiri sesinya dahulu, atau mulai cuti dari besok.');
        }
    }

    /** Sesi pada rentang cuti yang masih punya pasien terdaftar. */
    public static function terdampak(int $dokterId, string $mulai, string $selesai): array
    {
        self::periksa($dokterId, $mulai, $selesai);

        return Kueri::semua("SELECT s.id, s.tanggal, s.jam_mulai, s.jam_selesai, COUNT(k.id) AS pasien FROM sesi s JOIN kunjungan k ON k.sesi_id = s.id AND k.status = 'TERDAFTAR'
            WHERE s.dokter_id = ? AND s.tanggal BETWEEN ? AND ? AND s.status NOT IN ('BATAL','SELESAI') GROUP BY s.id, s.tanggal, s.jam_mulai, s.jam_selesai ORDER BY s.tanggal, s.jam_mulai",
            [$dokterId, $mulai, $selesai]);
    }

    /** Mengembalikan ['sesi_batal', 'pasien', 'sesi_dihapus']. */
    public static function simpan(int $dokterId, string $mulai, string $selesai, string $keterangan, string $oleh): array
    {
        self::periksa($dokterId, $mulai, $selesai);
        DB::beginTransaction();
        try {
            $id = Kueri::jalankan('INSERT INTO cuti_dokter (dokter_id, mulai, selesai, keterangan, oleh, dibuat) VALUES (?, ?, ?, ?, ?, ?)',
                [$dokterId, $mulai, $selesai, mb_substr($keterangan, 0, 200) ?: null, $oleh, Waktu::sekarang()]);
            $hapus = Kueri::ubah("DELETE FROM sesi WHERE dokter_id = ? AND tanggal BETWEEN ? AND ? AND status NOT IN ('BATAL','SELESAI') AND NOT EXISTS (SELECT 1 FROM kunjungan k WHERE k.sesi_id = sesi.id)",
                [$dokterId, $mulai, $selesai]);
            // tutup dulu supaya tidak ada pendaftar baru selama pasien dikabari satu per satu
            Kueri::jalankan("UPDATE sesi SET tutup = 1 WHERE dokter_id = ? AND tanggal BETWEEN ? AND ? AND status NOT IN ('BATAL','SELESAI')", [$dokterId, $mulai, $selesai]);
            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }
        $batal = $pasien = 0;
        foreach (Kueri::semua("SELECT id FROM sesi WHERE dokter_id = ? AND tanggal BETWEEN ? AND ? AND status NOT IN ('BATAL','SELESAI') ORDER BY tanggal, jam_mulai", [$dokterId, $mulai, $selesai]) as $s) {
            $pasien += OperasionalPoli::ubahStatusSesi((int) $s['id'], 'BATAL', ['catatan' => 'Dokter cuti', 'cuti_id' => $id], 'CUTI', $oleh)['terdampak'];
            $batal++;
        }
        Audit::catat($oleh, 'CUTI_TAMBAH', 'dokter', $dokterId, ['mulai' => $mulai, 'selesai' => $selesai, 'sesi_batal' => $batal, 'pasien' => $pasien]);

        return ['sesi_batal' => $batal, 'pasien' => $pasien, 'sesi_dihapus' => $hapus];
    }

    /** Batalkan cuti: sesi kosong dibuat lagi dari jadwal mingguan. Sesi yang pasiennya sudah dikabari batal TIDAK dibuka lagi. Mengembalikan jumlahnya. */
    public static function hapus(int $id, string $oleh): int
    {
        $c = Kueri::satu('SELECT * FROM cuti_dokter WHERE id = ?', [$id]);
        if (! $c) {
            throw new GalatKabari(404, 'Data cuti tidak ditemukan.');
        }
        $today = Waktu::tanggal(Waktu::sekarang());
        Kueri::jalankan('DELETE FROM cuti_dokter WHERE id = ?', [$id]);
        Antrean::buatSesi($today, 15);
        Audit::catat($oleh, 'CUTI_HAPUS', 'dokter', (int) $c['dokter_id'], ['mulai' => $c['mulai'], 'selesai' => $c['selesai']]);

        return (int) Kueri::nilai("SELECT COUNT(*) FROM sesi WHERE dokter_id = ? AND tanggal BETWEEN ? AND ? AND status = 'BATAL'", [$c['dokter_id'], max($today, $c['mulai']), $c['selesai']]);
    }

    public static function rentang(string $mulai, string $selesai): string
    {
        return $mulai === $selesai ? Waktu::indo($mulai) : Waktu::indo($mulai).' – '.Waktu::indo($selesai);
    }
}
