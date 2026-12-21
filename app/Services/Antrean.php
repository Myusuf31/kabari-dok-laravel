<?php

namespace App\Services;

use App\Exceptions\GalatKabari;
use App\Support\Kueri;
use App\Support\Teks;
use App\Support\Waktu;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Logika inti antrean: FCFS gabungan online + loket, estimasi dinamis, ringkasan sesi.
 */
class Antrean
{
    public const LABEL_STATUS = [
        'TERJADWAL' => 'Sesuai jadwal', 'MENUNGGU_KONFIRMASI' => 'Menunggu konfirmasi dokter', 'TERKONFIRMASI' => 'Dokter konfirmasi hadir',
        'TERLAMBAT' => 'Dokter terlambat', 'BERLANGSUNG' => 'Sedang praktik', 'SELESAI' => 'Praktik selesai', 'BATAL' => 'Praktik dibatalkan',
    ];
    public const TUTUP_ONLINE_MENIT = 180;   // pendaftaran online tutup 3 jam sebelum jam mulai praktik (Admin/Admisi bisa membukanya lagi per sesi)
    public const PESAN_TUTUP_ONLINE = 'Pendaftaran online untuk sesi ini sudah ditutup (3 jam sebelum praktik). Silakan mendaftar langsung di loket pendaftaran rumah sakit, dan pantau aktivitas poli di halaman Pantau Poli.';
    public const MAKS_HARI_DAFTAR = 7;        // pasien boleh mendaftar untuk hari ini s.d. 7 hari ke depan
    public const AKTIF = "('TERDAFTAR','DILAYANI')";
    public const TERHITUNG = "('TERDAFTAR','DILAYANI','SELESAI','TIDAK_HADIR')";

    public static function kodeUnik(): string {
        $abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $k = '';
            for ($i = 0; $i < 6; $i++) $k .= $abc[random_int(0, strlen($abc) - 1)];
        } while (Kueri::nilai('SELECT 1 FROM kunjungan WHERE kode = ?', [$k]));
        return $k;
    }

    public static function sesiLengkap(int $id): ?array {
        return Kueri::satu('SELECT s.*, d.nama AS dokter, d.no_wa AS dokter_wa, d.avg_min, p.nama AS poli, p.kode AS poli_kode
                    FROM sesi s JOIN dokter d ON d.id = s.dokter_id JOIN poli p ON p.id = s.poli_id WHERE s.id = ?', [$id]);
    }

    // ---------- jadwal -> sesi (dipanggil saat seed dan tiap hari lewat kabari:terjadwal) ----------
    public static function buatSesi(string $dari, int $hari = 14): void {
        for ($i = 0; $i < $hari; $i++) {
            $tgl = Waktu::tambahHari($dari, $i);
            foreach (Kueri::semua('SELECT j.*, d.poli_id FROM jadwal j JOIN dokter d ON d.id = j.dokter_id WHERE d.aktif = 1 AND j.hari = ?
                    AND NOT EXISTS (SELECT 1 FROM cuti_dokter c WHERE c.dokter_id = d.id AND ? BETWEEN c.mulai AND c.selesai)', [Waktu::hariKe($tgl), $tgl]) as $j) {
                Kueri::jalankan('INSERT IGNORE INTO sesi (dokter_id, poli_id, tanggal, jam_mulai, jam_selesai) VALUES (?, ?, ?, ?, ?)',
                    [$j['dokter_id'], $j['poli_id'], $tgl, $j['jam_mulai'], $j['jam_selesai']]);
            }
        }
    }

    // ---------- estimasi jam dilayani (dinamis) ----------
    public static function mulaiEfektif(array $s): int {
        if ($s['status'] === 'BERLANGSUNG') return Waktu::sekarang();                    // sesi berjalan: hitung dari sekarang
        return Waktu::keMs($s['tanggal'], $s['jam_mulai']) + (int) $s['delay'] * 60000;
    }

    public static function hitungUlang(int $sesiId): void {
        $s = self::sesiLengkap($sesiId);
        if (!$s) return;
        $durasi = (int) round($s['avg_min'] * 60000);
        $t = self::mulaiEfektif($s);
        $antre = Kueri::semua("SELECT id FROM kunjungan WHERE sesi_id = ? AND status IN " . self::AKTIF . " ORDER BY (status = 'DILAYANI') DESC, nomor", [$sesiId]);
        foreach ($antre as $k) {
            Kueri::jalankan('UPDATE kunjungan SET estimasi = ? WHERE id = ?', [$t, $k['id']]);
            $t += $durasi;
        }
    }

    public static function estimasiPendaftarBaru(array $s): int {
        $n = (int) Kueri::nilai("SELECT COUNT(*) FROM kunjungan WHERE sesi_id = ? AND status IN " . self::AKTIF, [$s['id']]);
        return self::mulaiEfektif($s) + (int) round($n * $s['avg_min'] * 60000);
    }

    // ---------- pendaftaran (FCFS gabungan online + loket) ----------
    /** $profil (opsional): pasienId, no_rm, tgl_lahir, jk, alamat, jenis_pasien (LAMA|BARU). */
    public static function simpanPendaftaran(int $sesiId, string $nama, string $noWa, string $sumber, ?int $dibuat = null, string $jenis = 'UMUM', ?string $noBpjs = null, ?string $bpjsStatus = null,
                                bool $consent = true, ?string $refSimrs = null, array $profil = []): array {
        $s = self::sesiLengkap($sesiId);
        $noWa = Teks::normWa($noWa);
        // satu nomor WA bisa dipakai beberapa pasien, jadi dikenali dari: id (jadwal ulang) → nomor RM (pasien lama) → nomor WA + nama
        $tglLahir = $profil['tgl_lahir'] ?? null;
        if (!empty($profil['pasienId'])) $p = Kueri::satu('SELECT * FROM pasien WHERE id = ?', [$profil['pasienId']]);
        elseif (!empty($profil['no_rm'])) $p = Kueri::satu('SELECT * FROM pasien WHERE no_rm = ?', [$profil['no_rm']]);
        else $p = Kueri::satu('SELECT * FROM pasien WHERE no_wa = ? AND nama = ?' . ($tglLahir ? ' AND no_rm IS NULL AND (tgl_lahir IS NULL OR tgl_lahir = ?)' : '') . ' ORDER BY id LIMIT 1', $tglLahir ? [$noWa, $nama, $tglLahir] : [$noWa, $nama]);
        // $consent=false (mis. data dari SIMRS tanpa persetujuan WA): pasien baru disimpan tanpa persetujuan; persetujuan lama tidak dicabut
        if (!$p) $pid = Kueri::jalankan('INSERT INTO pasien (nama, no_wa, consent, consent_at) VALUES (?, ?, ?, ?)', [$nama, $noWa, $consent ? 1 : 0, $consent ? Waktu::sekarang() : null]);
        else { $pid = (int) $p['id']; if ($consent) Kueri::jalankan('UPDATE pasien SET nama = ?, no_wa = ?, consent = 1, consent_at = ? WHERE id = ?', [$nama, $noWa, Waktu::sekarang(), $pid]); }
        if ($tglLahir) Kueri::jalankan('UPDATE pasien SET no_rm = COALESCE(?, no_rm), tgl_lahir = ?, jk = ?, alamat = ? WHERE id = ?', [$profil['no_rm'] ?? null, $tglLahir, $profil['jk'] ?? null, $profil['alamat'] ?? null, $pid]);
        $nomor = (int) Kueri::nilai('SELECT COALESCE(MAX(nomor), 0) + 1 FROM kunjungan WHERE sesi_id = ?', [$sesiId]);
        $label = $s['poli_kode'] . '-' . str_pad((string) $nomor, 3, '0', STR_PAD_LEFT);
        $id = Kueri::jalankan("INSERT INTO kunjungan (kode, sesi_id, pasien_id, sumber, nomor, label, status, dibuat, jenis_bayar, no_bpjs, bpjs_status, ref_simrs, jenis_pasien) VALUES (?, ?, ?, ?, ?, ?, 'TERDAFTAR', ?, ?, ?, ?, ?, ?)",
            [self::kodeUnik(), $sesiId, $pid, $sumber, $nomor, $label, $dibuat ?? Waktu::sekarang(), $jenis, $noBpjs, $bpjsStatus, $refSimrs, $profil['jenis_pasien'] ?? null]);
        return Kueri::satu('SELECT * FROM kunjungan WHERE id = ?', [$id]);
    }

    /**
     * Pendaftaran lain milik pasien yang sama pada hari itu yang jam praktiknya bertabrakan (poli mana pun).
     * Pasien dikenali dari nomor RM, atau nama + tanggal lahir; bila tanggal lahir tidak diisi (loket), dari nama + nomor WA.
     */
    public static function bentrok(array $sesi, string $nama, string $noWa, array $profil, int $abaikan = 0): ?array {
        $cocok = ['p.nama = ? AND p.no_wa = ?']; $q = [$nama, Teks::normWa($noWa)];
        if (!empty($profil['tgl_lahir'])) { $cocok = ['p.nama = ? AND (p.tgl_lahir = ? OR (p.tgl_lahir IS NULL AND p.no_wa = ?))']; $q = [$nama, $profil['tgl_lahir'], Teks::normWa($noWa)]; }
        if (!empty($profil['no_rm'])) { $cocok[] = 'p.no_rm = ?'; $q[] = $profil['no_rm']; }
        if (!empty($profil['pasienId'])) { $cocok[] = 'p.id = ?'; $q[] = $profil['pasienId']; }
        return Kueri::satu("SELECT k.id, k.label, s.id AS sesi_id, s.jam_mulai, s.jam_selesai, d.nama AS dokter, po.nama AS poli
            FROM kunjungan k JOIN pasien p ON p.id = k.pasien_id JOIN sesi s ON s.id = k.sesi_id JOIN dokter d ON d.id = s.dokter_id JOIN poli po ON po.id = s.poli_id
            WHERE k.status IN " . self::AKTIF . " AND s.status NOT IN ('BATAL','SELESAI') AND s.tanggal = ? AND s.jam_mulai < ? AND s.jam_selesai > ? AND k.id <> ? AND ((" . implode(') OR (', $cocok) . ')) LIMIT 1',
            array_merge([$sesi['tanggal'], $sesi['jam_selesai'], $sesi['jam_mulai'], $abaikan], $q));
    }

    /** $a: sesiId, nama, noWa, consent, sumber (ONLINE|LOKET), aktor?, silent?, profil? (lihat simpanPendaftaran), nomorDariSimrs?, gantiKunjungan? (id lama saat jadwal ulang) */
    public static function daftar(array $a): array {
        $sesiId = (int) $a['sesiId'];
        $s = self::sesiLengkap($sesiId);
        if (!$s) throw new GalatKabari(404, 'Sesi praktik tidak ditemukan.');
        if (in_array($s['status'], ['BATAL', 'SELESAI'], true)) throw new GalatKabari(409, 'Sesi ini sudah tidak menerima pendaftaran.');
        if ($s['tutup']) throw new GalatKabari(409, 'Pendaftaran untuk sesi ini sudah ditutup.');
        if (Waktu::keMs($s['tanggal'], $s['jam_selesai']) < Waktu::sekarang()) throw new GalatKabari(409, 'Jam praktik sesi ini sudah lewat.');
        if ($s['tanggal'] > Waktu::tambahHari(Waktu::tanggal(Waktu::sekarang()), self::MAKS_HARI_DAFTAR)) throw new GalatKabari(409, 'Pendaftaran hanya bisa untuk ' . self::MAKS_HARI_DAFTAR . ' hari ke depan. Pilih tanggal yang lebih dekat.');
        // pindah jadwal karena praktik dibatalkan RS tetap boleh memilih sesi hari ini; pendaftaran loket tidak terkena batas ini
        if (($a['sumber'] ?? 'ONLINE') === 'ONLINE' && empty($a['gantiKunjungan']) && self::tutupOnline($s)) throw new GalatKabari(409, self::PESAN_TUTUP_ONLINE);
        $nama = trim((string) ($a['nama'] ?? ''));
        if (mb_strlen($nama) < 2) throw new GalatKabari(400, 'Isi nama pasien.');
        if (strlen(Teks::normWa($a['noWa'] ?? '')) < 10) throw new GalatKabari(400, 'Isi nomor WhatsApp yang aktif.');
        if (empty($a['consent'])) throw new GalatKabari(400, 'Pasien perlu menyetujui pemberitahuan lewat WhatsApp.');
        // jenis pasien: UMUM atau BPJS (kepesertaan dicek lewat adaptor Bpjs::cek: saat ini SIMULASI, bukan data BPJS)
        $jenis = strtoupper((string) ($a['jenisBayar'] ?? 'UMUM'));
        if (!in_array($jenis, ['UMUM', 'BPJS'], true)) throw new GalatKabari(400, 'Pilih jenis pasien: Umum atau BPJS.');
        $noBpjs = null; $bpjsStatus = null;
        if ($jenis === 'BPJS') {
            $cek = Bpjs::cek((string) ($a['noBpjs'] ?? ''));   // boleh NIK atau nomor kartu; yang disimpan hanya nomor kartu (NIK tidak disimpan)
            if ($cek['status'] !== 'AKTIF') throw new GalatKabari(409, $cek['label'] . '. Periksa NIK / nomor kartu, atau daftar sebagai pasien Umum / hubungi admisi.');
            $noBpjs = $cek['no_kartu'];
            $bpjsStatus = $cek['simulasi'] ? 'AKTIF_SIMULASI' : 'AKTIF';
        }

        // kunci per nama pasien: dua pendaftaran yang dikirim bersamaan ke poli berbeda tetap saling terlihat
        $kunci = 'kabari:' . md5(mb_strtolower($nama));
        if (!(int) Kueri::nilai('SELECT GET_LOCK(?, 10)', [$kunci])) throw new GalatKabari(503, 'Sistem sedang sibuk. Coba lagi sebentar.');
        DB::beginTransaction();
        try {
            $kini = Kueri::satu('SELECT status, tutup FROM sesi WHERE id = ? FOR UPDATE', [$sesiId]);        // kunci sesi: nomor antrean tidak ganda
            if (!$kini || $kini['tutup'] || in_array($kini['status'], ['BATAL', 'SELESAI'], true)) throw new GalatKabari(409, 'Sesi ini baru saja ditutup. Pilih jadwal lain.');
            if ($b = self::bentrok($s, $nama, $a['noWa'], $a['profil'] ?? [], (int) ($a['gantiKunjungan'] ?? 0))) {
                $waktu = Waktu::indo($s['tanggal']) . " pukul {$b['jam_mulai']}–{$b['jam_selesai']} WIB";
                // nama poli hanya untuk petugas: di halaman publik bisa membocorkan kunjungan orang lain
                throw new GalatKabari(409, ($a['sumber'] ?? 'ONLINE') === 'LOKET'
                    ? "Pasien ini sudah terdaftar di Poli {$b['poli']} ({$b['dokter']}, antrean {$b['label']}) pada $waktu. Pilih jam lain yang tidak bertabrakan."
                    : "Pasien ini sudah punya pendaftaran pada $waktu. Satu pasien tidak bisa mendaftar di dua poli pada jam yang sama. Pilih tanggal atau jam lain.");
            }
            $k = self::simpanPendaftaran($sesiId, $nama, $a['noWa'], $a['sumber'] ?? 'ONLINE', null, $jenis, $noBpjs, $bpjsStatus, true, null, $a['profil'] ?? []);
            self::hitungUlang($sesiId);
            $k = Kueri::satu('SELECT * FROM kunjungan WHERE id = ?', [$k['id']]);
            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        } finally {
            Kueri::nilai('SELECT RELEASE_LOCK(?)', [$kunci]);
        }
        $warning = $k['estimasi'] > Waktu::keMs($s['tanggal'], $s['jam_selesai']) ? 'Estimasi dilayani melewati jam praktik dokter.' : null;
        Audit::catat($a['aktor'] ?? 'PASIEN', 'BOOKING', 'kunjungan', (int) $k['id'], ['sumber' => $a['sumber'] ?? 'ONLINE', 'sesiId' => $sesiId]);
        if (empty($a['silent'])) {
            // mendaftar lewat formulir (bukan data contoh / jadwal ulang): nomor ini boleh menerima WA asli walau mode demo
            // kecuali nomornya tidak diketik pasien melainkan diambil dari data SIMRS contoh (nomor fiktif)
            if (empty($a['nomorDariSimrs'])) Kueri::jalankan('UPDATE pasien SET daftar_sungguhan = 1 WHERE id = ?', [$k['pasien_id']]);
            Notifikasi::kirim([
                'tujuan' => 'PASIEN', 'noWa' => Teks::normWa($a['noWa']), 'template' => 'BOOKING_OK', 'sesiId' => $sesiId, 'kunjunganId' => (int) $k['id'],
                'isi' => "Halo {$nama}, pendaftaran Anda berhasil.\n{$s['dokter']}, Poli {$s['poli']}\n" . Waktu::indo($s['tanggal']) .
                    ", praktik {$s['jam_mulai']}–{$s['jam_selesai']} WIB\nNomor antrean: {$k['label']}\nPerkiraan dilayani: ±" . Waktu::jam((int) $k['estimasi']) .
                    " WIB\n" . ($jenis === 'BPJS' ? 'Jenis pasien: BPJS Kesehatan (kartu ' . Bpjs::samarkan($noBpjs) . ")\nMohon bawa kartu BPJS/KIS dan identitas.\n" : "Jenis pasien: Umum\n") .
                    "Kode booking: {$k['kode']}\nPantau antrean: " . url('tiket?kode=' . $k['kode']),
            ]);
        }
        return ['kunjungan' => $k, 'warning' => $warning];
    }

    // ---------- ringkasan sesi (dipakai Pantau Poli, tiket, dashboard) ----------
    /** Sudah masuk batas 3 jam sebelum jam mulai praktik (terlepas dari dibuka manual atau tidak). */
    public static function dalamBatasOnline(array $s): bool {
        return Waktu::sekarang() >= Waktu::keMs($s['tanggal'], $s['jam_mulai']) - self::TUTUP_ONLINE_MENIT * 60000;
    }

    /** Pendaftaran online tertutup otomatis: dalam batas 3 jam dan belum dibuka manual oleh Admin/Admisi. */
    public static function tutupOnline(array $s): bool {
        return self::dalamBatasOnline($s) && empty($s['buka_online']);
    }

    public static function ringkasSesi(array $s): array {
        $c = Kueri::satu("SELECT
            COALESCE(SUM(status IN " . self::TERHITUNG . "), 0) AS terdaftar, COALESCE(SUM(status = 'SELESAI'), 0) AS dilayani,
            COALESCE(SUM(status IN " . self::AKTIF . "), 0) AS sisa,
            COALESCE(SUM(sumber = 'ONLINE' AND status IN " . self::TERHITUNG . "), 0) AS online,
            COALESCE(SUM(sumber = 'LOKET' AND status IN " . self::TERHITUNG . "), 0) AS loket,
            COALESCE(SUM(jenis_bayar = 'BPJS' AND status IN " . self::TERHITUNG . "), 0) AS bpjs,
            MAX(CASE WHEN status IN " . self::AKTIF . " THEN estimasi END) AS estimasi_terakhir
            FROM kunjungan WHERE sesi_id = ?", [$s['id']]);
        $belum = Waktu::sekarang() < Waktu::keMs($s['tanggal'], $s['jam_selesai']);
        $sedang = $s['sedang_dilayani'] ? $s['poli_kode'] . '-' . str_pad((string) $s['sedang_dilayani'], 3, '0', STR_PAD_LEFT) : null;
        $selesai = $c['estimasi_terakhir'] ? (int) $c['estimasi_terakhir'] + (int) round($s['avg_min'] * 60000) : null;
        return [
            'id' => (int) $s['id'], 'tanggal' => $s['tanggal'], 'jam_mulai' => $s['jam_mulai'], 'jam_selesai' => $s['jam_selesai'],
            'status' => $s['status'], 'label_status' => self::LABEL_STATUS[$s['status']], 'delay' => (int) $s['delay'], 'tutup' => (bool) $s['tutup'],
            // setelah jam praktik selesai tidak ada lagi yang perlu dibuka/ditutup
            'batas_online' => $belum && self::dalamBatasOnline($s), 'buka_online' => (bool) ($s['buka_online'] ?? false), 'tutup_online' => $belum && self::tutupOnline($s),
            'dokter_id' => (int) $s['dokter_id'], 'dokter' => $s['dokter'], 'poli_id' => (int) $s['poli_id'], 'poli' => $s['poli'],
            'poli_kode' => $s['poli_kode'], 'avg_min' => (float) $s['avg_min'], 'sedang' => $sedang,
            'terdaftar' => (int) $c['terdaftar'], 'dilayani' => (int) $c['dilayani'], 'sisa' => (int) $c['sisa'],
            'online' => (int) $c['online'], 'loket' => (int) $c['loket'], 'bpjs' => (int) $c['bpjs'],
            'perkiraan_selesai' => $selesai ? Waktu::jam($selesai) : null,
            'mulai_efektif' => Waktu::jam(self::mulaiEfektif($s)), 'eskalasi' => (bool) $s['eskalasi'],
        ];
    }

    public static function cariSesi(string $where, array $p = []): array {
        return array_map(self::ringkasSesi(...), Kueri::semua("SELECT s.*, d.nama AS dokter, d.avg_min, p.nama AS poli, p.kode AS poli_kode FROM sesi s
            JOIN dokter d ON d.id = s.dokter_id JOIN poli p ON p.id = s.poli_id WHERE $where ORDER BY p.id, s.jam_mulai", $p));
    }

    /** Versi publik untuk Pantau Poli: tanpa nama/no WA pasien, status internal disamarkan. */
    public static function sesiPublik(array $r): array {
        $st = $r['status'];
        $kelas = ['BATAL' => 'batal', 'TERLAMBAT' => 'telat', 'BERLANGSUNG' => 'jalan', 'SELESAI' => 'selesai'][$st] ?? 'ok';
        $label = in_array($st, ['MENUNGGU_KONFIRMASI', 'TERKONFIRMASI'], true) ? self::LABEL_STATUS['TERJADWAL'] : self::LABEL_STATUS[$st];
        return [
            'id' => $r['id'], 'poli_id' => $r['poli_id'], 'poli' => $r['poli'], 'poli_kode' => $r['poli_kode'], 'dokter' => $r['dokter'],
            'dokter_id' => $r['dokter_id'], 'jam_mulai' => $r['jam_mulai'], 'jam_selesai' => $r['jam_selesai'], 'status' => $st,
            'kelas' => $kelas, 'label' => $label, 'delay' => $r['delay'], 'tutup' => $r['tutup'], 'tutup_online' => $r['tutup_online'], 'sedang' => $r['sedang'],
            'terdaftar' => $r['terdaftar'], 'dilayani' => $r['dilayani'], 'sisa' => $r['sisa'],
            'perkiraan_selesai' => $r['perkiraan_selesai'], 'mulai_efektif' => $r['mulai_efektif'],
            'bisa_daftar' => !in_array($st, ['BATAL', 'SELESAI'], true) && !$r['tutup'] && !$r['tutup_online'],
            // tertutup hanya karena batas 3 jam: pasien diarahkan ke loket
            'daftar_loket' => !in_array($st, ['BATAL', 'SELESAI'], true) && !$r['tutup'] && $r['tutup_online'],
        ];
    }
}
