<?php

namespace App\Services;

use App\Support\DataDokter;
use App\Support\Kueri;
use App\Support\Waktu;
use Illuminate\Support\Facades\DB;

/**
 * Data awal & data contoh untuk demo. isi() mengosongkan semua data transaksi.
 */
class DataDemo
{
    public const DOKTER_DEMO_SLUG = 'iin-novita-nurhidayati-mahmuda';
    // dokter yang antreannya diisi 18 pasien untuk skenario demo
    public const DURASI_LAYAN = ['PS' => 30, 'GG' => 20, 'JW' => 20, 'RD' => 15];

    public static function isi(): array {
        DB::statement('SET FOREIGN_KEY_CHECKS = 0');
        foreach (['komplain_log', 'komplain', 'pesan_baca', 'pesan_internal', 'simrs_log', 'audit_log', 'wa_sim', 'alert_staf', 'reschedule_token', 'notif', 'perubahan', 'testimoni', 'chat_pesan', 'chat_thread', 'kunjungan', 'pasien', 'sesi', 'cuti_dokter', 'wajah_dokter', 'jadwal', 'users', 'dokter', 'poli', 'clock'] as $t) {
            DB::statement("TRUNCATE TABLE $t");
        }
        DB::statement('SET FOREIGN_KEY_CHECKS = 1');
        Waktu::geser(true);
        Kueri::jalankan('INSERT INTO clock (id, offset_ms) VALUES (1, 0)');
        Waktu::geser(true);

        $poliId = [];
        foreach (DataDokter::KLINIK as $kode => [$nama]) $poliId[$kode] = Kueri::jalankan('INSERT INTO poli (kode, nama) VALUES (?, ?)', [$kode, $nama]);

        $demoId = null; $idDokter = [];
        foreach (DataDokter::DOKTER as $i => [$nama, $kode, $blok]) {
            $slug = DataDokter::slug($nama);
            // kode_simrs di sini adalah kode CONTOH (DR001...) agar impor/ekspor bisa diperagakan; ganti dengan kode asli dari SIMRS RS
            $id = Kueri::jalankan('INSERT INTO dokter (nama, slug, spesialis, poli_id, no_wa, avg_min, kode_simrs) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$nama, $slug, DataDokter::KLINIK[$kode][1], $poliId[$kode], '62811000000' . str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT), self::DURASI_LAYAN[$kode] ?? 10, 'DR' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT)]);
            if ($slug === self::DOKTER_DEMO_SLUG) $demoId = $id;
            $idDokter[$slug] = $id;
            foreach ($blok as [$hariList, $jam]) {
                [$mulai, $selesai] = explode('-', $jam);
                foreach ($hariList as $h) Kueri::jalankan('INSERT INTO jadwal (dokter_id, hari, jam_mulai, jam_selesai) VALUES (?, ?, ?, ?)', [$id, $h, $mulai, $selesai]);
            }
        }

        $users = [
            ['admin', 'admin123', 'Administrator', 'ADMIN', null, null],
            ['admisi', 'admisi123', 'Petugas Admisi', 'ADMISI', null, null],
            ['perawat', 'perawat123', 'Perawat Klinik Penyakit Dalam', 'PERAWAT_POLI', $poliId['PD'], null],
            // tiga dokter percobaan
            ['dokter_a', 'dokter123', 'dr. Medita Prasetyo, SpA', 'DOKTER', (int) Kueri::nilai("SELECT poli_id FROM dokter WHERE slug = 'medita-prasetyo'"), $idDokter['medita-prasetyo'] ?? null],
            ['dokter_b', 'dokter123', 'dr. Iin Novita Nurhidayati Mahmuda', 'DOKTER', $poliId['PD'], $demoId],
            ['dokter_c', 'dokter123', 'dr. Aji Prabowo, SpB', 'DOKTER', $poliId['BD'], $idDokter['aji-prabowo'] ?? null],
            ['humas', 'humas123', 'Humas & Marketing', 'HUMAS', null, null],
        ];
        foreach ($users as [$u, $p, $n, $r, $pl, $d]) {
            Kueri::jalankan('INSERT INTO users (username, password, nama, role, poli_id, dokter_id) VALUES (?, ?, ?, ?, ?, ?)', [$u, password_hash($p, PASSWORD_DEFAULT), $n, $r, $pl, $d]);
        }

        $today = Waktu::tanggal(Waktu::sekarang());
        Antrean::buatSesi(Waktu::tambahHari($today, -1), 15);

        // pasien contoh untuk sesi 3 hari ke depan (hari ini bila ada praktik)
        $depan = ['Siti', 'Budi', 'Agus', 'Dewi', 'Rizki', 'Nur', 'Eko', 'Fitri', 'Joko', 'Ani', 'Hadi', 'Lina', 'Wahyu', 'Putri',
            'Dian', 'Yanto', 'Sri', 'Andi', 'Ratna', 'Bayu', 'Indah', 'Teguh', 'Wulan', 'Arif', 'Mega', 'Rahmat', 'Tika', 'Slamet'];
        $belakang = ['Rahayu', 'Santoso', 'Saputra', 'Lestari', 'Pratama', 'Hasanah', 'Wibowo', 'Utami', 'Susanto', 'Kurniawan', 'Handayani', 'Setiawan'];
        $rnd = 7;
        $rand = function (int $n) use (&$rnd) { $rnd = ($rnd * 9301 + 49297) % 233280; return (int) floor(($rnd / 233280) * $n); };
        $pc = 0;
        $sesiList = Kueri::semua('SELECT * FROM sesi WHERE tanggal >= ? AND tanggal <= ? ORDER BY tanggal, jam_mulai, dokter_id', [$today, Waktu::tambahHari($today, 2)]);
        $demoSudah = false;
        DB::beginTransaction();
        foreach ($sesiList as $s) {
            $demo = (int) $s['dokter_id'] === $demoId;
            if ($demo) { $n = $demoSudah ? 8 : 18; $demoSudah = true; }       // sesi pertama dokter demo = 18 pasien (12 online, 6 loket)
            else $n = 3 + $rand(7);
            $dMulai = Waktu::keMs($s['tanggal'], $s['jam_mulai']);
            for ($i = 0; $i < $n; $i++) {
                $pc++;
                $nama = $depan[$pc % count($depan)] . ' ' . $belakang[($pc * 7) % count($belakang)];
                $wa = '628570000' . str_pad((string) $pc, 4, '0', STR_PAD_LEFT);
                $sumber = $demo ? ($i % 3 === 2 ? 'LOKET' : 'ONLINE') : ($rand(4) === 0 ? 'LOKET' : 'ONLINE');
                // sekitar 40% pasien contoh berstatus BPJS dengan nomor kartu CONTOH (bukan kartu nyata; berawalan 0002 agar lolos simulasi)
                $bpjs = $pc % 5 < 2;
                Antrean::simpanPendaftaran((int) $s['id'], $nama, $wa, $sumber, $dMulai - 20 * 3600000 + $i * 600000,
                    $bpjs ? 'BPJS' : 'UMUM', $bpjs ? '0002' . str_pad((string) (700000 + $pc), 9, '0', STR_PAD_LEFT) : null, $bpjs ? 'AKTIF_SIMULASI' : null);
            }
            Antrean::hitungUlang((int) $s['id']);
        }
        DB::commit();

        // Contoh tampilan testimoni (contoh=1). BUKAN ulasan asli: hanya tampil saat DEMO_MODE=true dan diberi keterangan.
        $contoh = [
            ['Ibu S.', 'Anak', 5, 'Anak saya dilayani tepat waktu. Saat dokter terlambat, kabar langsung masuk ke WhatsApp jadi kami tidak menunggu lama di rumah sakit.'],
            ['Bapak H.', 'Penyakit Dalam', 5, 'Bisa pantau nomor antrean dari rumah. Datang saat giliran sudah dekat, tidak perlu antre berjam-jam.'],
            ['Ibu R.', 'Kandungan', 4, 'Pendaftaran online mudah dan jelas perkiraan jamnya. Petugas admisi juga ramah ketika saya bertanya lewat telepon.'],
            ['Bapak A.', 'Jantung', 5, 'Jadwal dokter mudah dicari, lengkap dengan hari dan jam praktik. Sangat membantu untuk merencanakan kontrol.'],
        ];
        foreach ($contoh as $i => [$nm, $pl, $sk, $kom]) {
            Kueri::jalankan("INSERT INTO testimoni (kunjungan_id, nama, poli, skor, komentar, status, contoh, dibuat) VALUES (NULL, ?, ?, ?, ?, 'TAMPIL', 1, ?)", [$nm, $pl, $sk, $kom, Waktu::sekarang() - ($i + 1) * 86400000]);
        }
        // riwayat CONTOH 8 minggu untuk indikator mutu (hanya mode demo; produksi memakai data nyata saja)
        $mutu = 0;
        if (config('kabari.demo_mode')) { $mutu = IndikatorMutu::isiContoh(); } else Kueri::jalankan('DELETE FROM mutu_contoh');
        // SIMRS Khanza SIMULASI ikut diisi ulang; status sinkron dikosongkan supaya registrasi contoh masuk lagi pada sinkron berikutnya
        Kueri::jalankan("DELETE FROM pengaturan WHERE kunci IN ('SIMRS_IZIN_TERAKHIR', 'SIMRS_SYNC_HASIL', 'SIMRS_SYNC_TERAKHIR')");
        $khz = null;
        if (config('kabari.demo_mode')) { $khz = KhanzaSimulasi::isi(); }
        // komplain & pesan antar-unit CONTOH (berlabel) agar Dashboard Humas dan Pesan Unit bisa diperagakan
        if (config('kabari.demo_mode')) { Komplain::isiContoh(); PesanUnit::isiContoh(); }
        return ['today' => $today, 'dokter' => count(DataDokter::DOKTER), 'klinik' => count(DataDokter::KLINIK), 'sesi' => count($sesiList), 'pasien' => $pc, 'riwayat_mutu_contoh' => $mutu, 'simrs_simulasi' => $khz];
    }
}
