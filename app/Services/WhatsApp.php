<?php

namespace App\Services;

use App\Exceptions\GalatKabari;
use App\Support\Kueri;
use App\Support\Teks;
use App\Support\Waktu;

/**
 * Pesan masuk WhatsApp: status, balasan tombol, dan balasan teks bebas dari dokter maupun pasien.
 */
class WhatsApp
{
    public const STATUS_URUT = ['ANTRE' => 0, 'TERKIRIM' => 1, 'DITERIMA' => 2, 'DIBACA' => 3];

    // ---------- webhook ----------
    public static function terimaStatus(string $waId, string $status): void {
        $map = ['delivered' => ['DITERIMA', 'diterima'], 'read' => ['DIBACA', 'dibaca']];
        if (!isset($map[$status])) return;
        [$st, $kol] = $map[$status];
        $w = Kueri::satu("SELECT * FROM wa_sim WHERE wa_id = ? AND arah = 'OUT'", [$waId]);
        if ($w && (self::STATUS_URUT[$w['status']] ?? 0) < self::STATUS_URUT[$st]) Kueri::jalankan('UPDATE wa_sim SET status = ? WHERE id = ?', [$st, $w['id']]);
        $n = Kueri::satu('SELECT * FROM notif WHERE wa_id = ?', [$waId]);
        if (!$n) return;
        if (!$n[$kol]) Kueri::jalankan("UPDATE notif SET $kol = ? WHERE id = ?", [Waktu::sekarang(), $n['id']]);
        if ($st === 'DIBACA' && !$n['diterima']) Kueri::jalankan('UPDATE notif SET diterima = ? WHERE id = ?', [Waktu::sekarang(), $n['id']]);
        if (isset(self::STATUS_URUT[$n['status']]) && self::STATUS_URUT[$st] > self::STATUS_URUT[$n['status']]) Kueri::jalankan('UPDATE notif SET status = ? WHERE id = ?', [$st, $n['id']]);
    }

    /** Balasan tombol dari pengguna WhatsApp (simulator sekarang, Cloud API nanti). */
    public static function terimaTombol(string $fromWa, string $replyToWaId, string $buttonId, bool $catatMasuk = true): void {
        $n = Kueri::satu('SELECT * FROM notif WHERE wa_id = ?', [$replyToWaId]);
        if (!$n) throw new GalatKabari(404, 'Pesan asal tidak ditemukan.');
        if (Teks::normWa($fromWa) !== $n['no_wa']) throw new GalatKabari(403, 'Nomor pengirim tidak cocok dengan tujuan pesan.');
        if ($n['respons']) throw new GalatKabari(409, 'Pesan ini sudah dijawab.');
        $tombol = json_decode($n['tombol'] ?: '[]', true) ?: [];
        $dipilih = null;
        foreach ($tombol as $t) if ($t['id'] === $buttonId) $dipilih = $t;
        if (!$dipilih) throw new GalatKabari(400, 'Pilihan tidak valid untuk pesan ini.');
        if ($catatMasuk) Kueri::jalankan("INSERT INTO wa_sim (wa_id, phone, arah, teks, tombol, status, notif_id, at) VALUES (?, ?, 'IN', ?, '[]', 'DIBACA', ?, ?)",
            ['in_' . bin2hex(random_bytes(8)), $n['no_wa'], $dipilih['label'], $n['id'], Waktu::sekarang()]);
        // "Lainnya": hemat pesan — tidak ada balasan sistem; pertanyaan tetap terbuka dan menunggu dokter menulis angka menit
        // (petunjuk & contoh sudah ada di pesan pertanyaan). Teks berikutnya dibaca oleh webhook_text().
        if ($buttonId === 'DELAY_LAIN') { Audit::catat('WA:' . $n['no_wa'], 'WA_BALAS', 'notif', (int) $n['id'], ['buttonId' => $buttonId]); return; }
        Kueri::jalankan("UPDATE notif SET status = 'DIBALAS', dibalas = ?, respons = ? WHERE id = ?", [Waktu::sekarang(), $buttonId, $n['id']]);
        Audit::catat('WA:' . $n['no_wa'], 'WA_BALAS', 'notif', (int) $n['id'], ['buttonId' => $buttonId]);
        if ($n['tujuan_tipe'] === 'DOKTER') self::balasanDokter($n, $buttonId);
        else self::balasanPasien($n, $buttonId);
    }

    // ---------- balasan teks bebas dari dokter (untuk menit terlambat & gateway WA tanpa tombol) ----------
    /** Baca jumlah menit dari teks: "40", "45 menit", "1 jam 15", "1,5 jam", "setengah jam", "sejam". null bila tidak ada angka. */
    public static function bacaMenit(string $t): ?int {
        $t = mb_strtolower($t);
        $t = str_replace(['setengah jam', 'stgh jam', '½ jam'], '30 menit', $t);
        $t = preg_replace('/\b(sejam|satu jam)\b/u', '1 jam', $t);
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(?:jam|j)\b/u', $t, $m)) {             // "1 jam", "1,5 jam", "1 jam 15", "1 jam lebih 10 menit"
            $total = (int) round((float) str_replace(',', '.', $m[1]) * 60);
            $sisa = substr($t, strpos($t, $m[0]) + strlen($m[0]));
            if (preg_match('/^\s*(?:lebih|lewat|\+|dan)?\s*(\d+)/u', $sisa, $m2)) $total += (int) $m2[1];
            return $total;
        }
        if (preg_match('/(\d+)\s*-?\s*(?:an)?\s*(?:menit|mnt|min|m)\b/u', $t, $m)) return (int) $m[1];   // "45 menit", "45mnt", "20an menit"
        if (preg_match_all('/\d+/', $t, $m) && count($m[0]) === 1) return (int) $m[0][0];  // "40"
        return null;
    }

    /** Tafsirkan teks balasan dokter → HADIR | TERLAMBAT | BATAL | DELAY_<menit> | null (tidak dikenali). */
    public static function bacaBalasanDokter(string $teks, bool $tanyaMenit): ?string {
        $t = mb_strtolower(trim($teks));
        if ($t === '') return null;
        $tidak = '/\b(tidak|tdk|gak|ga|nggak|enggak|ngga|g)\s*(bisa\s*|jadi\s*)?(hadir|praktik|praktek|datang|masuk)\b/u';
        if (preg_match('/\b(batal|cancel|libur|cuti|izin|ijin)\b/u', $t) || preg_match($tidak, $t)) return 'BATAL';
        if ($tanyaMenit) {
            // balasan bernomor dari WA asli (gateway tanpa tombol): 1/2/3 = 15/30/60 menit, 4 = Lainnya. Angka 1–4 tidak mungkin berarti menit (min. 5).
            if (in_array($t, ['1', '2', '3'], true)) return 'DELAY_' . ['1' => 15, '2' => 30, '3' => 60][$t];
            if ($t === '4' || preg_match('/\blainnya\b/u', $t)) return 'DELAY_LAIN';
        }
        $menit = self::bacaMenit($t);
        if ($tanyaMenit) {
            if ($menit !== null) return 'DELAY_' . $menit;
            if (preg_match('/\b(tepat waktu|on ?time|hadir|tidak jadi telat)\b/u', $t)) return 'HADIR';
            return null;
        }
        if (preg_match('/\b(telat|terlambat|lambat|molor|mundur)\b/u', $t)) return $menit !== null ? 'DELAY_' . $menit : 'TERLAMBAT';
        if (in_array($t, ['1', '2', '3'], true)) return ['1' => 'HADIR', '2' => 'TERLAMBAT', '3' => 'BATAL'][$t];
        if (preg_match('/\b(hadir|ya|iya|yes|ok|oke|okay|siap|on ?time|tepat waktu|datang)\b/u', $t)) return 'HADIR';
        if ($menit !== null && $menit >= 5) return 'DELAY_' . $menit;
        return null;
    }

    /**
     * Pesan teks masuk (simulator sekarang; gateway WA nanti). Dokter: dicocokkan ke pertanyaan terakhir yang belum dijawab
     * (konfirmasi praktik atau pertanyaan menit terlambat). Pesan dari nomor lain hanya dicatat.
     */
    public static function terimaTeks(string $fromWa, string $teks): array {
        $wa = Teks::normWa($fromWa);
        $teks = mb_substr(trim($teks), 0, 500);
        if ($teks === '') throw new GalatKabari(400, 'Pesan kosong.');
        $n = Kueri::satu("SELECT * FROM notif WHERE no_wa = ? AND tujuan_tipe = 'DOKTER' AND respons IS NULL
                  AND template IN ('DOKTER_TANYA_DELAY', 'DOKTER_KONFIRMASI_H1', 'DOKTER_KONFIRMASI_PAGI', 'DOKTER_PENGINGAT_1JAM') AND tombol <> '[]' ORDER BY id DESC LIMIT 1", [$wa]);
        Kueri::jalankan("INSERT INTO wa_sim (wa_id, phone, arah, teks, tombol, status, notif_id, at) VALUES (?, ?, 'IN', ?, '[]', 'DIBACA', ?, ?)",
            ['in_' . bin2hex(random_bytes(8)), $wa, $teks, $n['id'] ?? null, Waktu::sekarang()]);
        $dokter = Kueri::satu('SELECT id FROM dokter WHERE no_wa = ?', [$wa]);
        if (!$dokter) return self::balasanTeksPasien($wa, $teks);
        $info = fn(string $isi) => Notifikasi::kirim(['tujuan' => 'DOKTER', 'noWa' => $wa, 'template' => 'DOKTER_INFO', 'sesiId' => $n['sesi_id'] ?? null, 'isi' => $isi]);
        if (!$n) { $info('Terima kasih. Saat ini tidak ada pertanyaan yang menunggu jawaban Anda. Untuk hal lain silakan hubungi admisi.'); return ['dikenali' => false]; }
        $tanyaMenit = $n['template'] === 'DOKTER_TANYA_DELAY';
        $hasil = self::bacaBalasanDokter($teks, $tanyaMenit);
        if ($hasil === 'DELAY_LAIN') {      // via teks (WA asli tanpa tombol) perlu satu petunjuk singkat; di simulator tombol Lainnya tidak memicu pesan
            $info('Silakan tulis perkiraan keterlambatan dalam angka menit saja (5–240), contoh: 40.');
            return ['dikenali' => true, 'hasil' => 'DELAY_LAIN'];
        }
        if ($hasil && strpos($hasil, 'DELAY_') === 0) {
            $d = (int) substr($hasil, 6);
            if ($d < 5 || $d > 240) { $info("Keterlambatan {$d} menit di luar batas (5–240 menit). Mohon tulis ulang dalam angka menit, contoh: 40. Bila tidak bisa praktik, balas \"batal\"."); return ['dikenali' => false]; }
        }
        if (!$hasil) {
            $info($tanyaMenit ? 'Maaf, jumlah menit belum terbaca. Mohon tulis dalam angka menit saja, contoh: 40 (artinya terlambat 40 menit).'
                : "Maaf, balasan belum dikenali. Balas: \"hadir\", \"telat 30 menit\", atau \"batal\" (atau 1 = Hadir, 2 = Terlambat, 3 = Batal).");
            return ['dikenali' => false];
        }
        Kueri::jalankan("UPDATE notif SET status = 'DIBALAS', dibalas = ?, respons = ? WHERE id = ?", [Waktu::sekarang(), $hasil, $n['id']]);
        Audit::catat('WA:' . $wa, 'WA_BALAS_TEKS', 'notif', (int) $n['id'], ['teks' => $teks, 'dibaca_sebagai' => $hasil]);
        self::balasanDokter($n, $hasil);
        return ['dikenali' => true, 'hasil' => $hasil];
    }

    /**
     * Balasan teks dari PASIEN (WA asli tanpa tombol): cocokkan ke pesan terakhir yang punya pilihan & belum dijawab.
     * Diterima: nomor pilihan ("1", "2") atau kata pada label ("tetap datang", "jadwal lain", "batal"). Pesan masuk sudah dicatat pemanggil.
     */
    public static function balasanTeksPasien(string $wa, string $teks): array {
        $n = Kueri::satu("SELECT * FROM notif WHERE no_wa = ? AND tujuan_tipe = 'PASIEN' AND respons IS NULL AND tombol IS NOT NULL AND tombol <> '[]' AND wa_id IS NOT NULL ORDER BY id DESC LIMIT 1", [$wa]);
        if (!$n) return ['dikenali' => false];          // obrolan bebas tanpa pertanyaan terbuka: cukup dicatat (arahkan ke Chat di situs)
        $tombol = json_decode($n['tombol'], true) ?: [];
        $t = mb_strtolower(trim($teks)); $pilih = null;
        if (preg_match('/^\d+$/', $t) && isset($tombol[(int) $t - 1])) $pilih = $tombol[(int) $t - 1]['id'];
        if (!$pilih) foreach ($tombol as $b) {
            $l = mb_strtolower($b['label']);
            if ($t === $l || (mb_strlen($t) >= 4 && mb_strpos($l, $t) !== false) || mb_strpos($t, $l) !== false) { $pilih = $b['id']; break; }
        }
        if (!$pilih) {
            $daftar = []; foreach ($tombol as $i => $b) $daftar[] = ($i + 1) . '. ' . $b['label'];
            Notifikasi::kirim(['tujuan' => 'PASIEN', 'noWa' => $wa, 'template' => 'INFO', 'sesiId' => $n['sesi_id'], 'kunjunganId' => $n['kunjungan_id'],
                'isi' => "Maaf, balasan belum dikenali. Balas dengan angka pilihan:\n" . implode("\n", $daftar)]);
            return ['dikenali' => false];
        }
        self::terimaTombol($wa, (string) $n['wa_id'], $pilih, false);
        return ['dikenali' => true, 'hasil' => $pilih];
    }

    public static function balasanDokter(array $n, string $buttonId): void {
        $s = Antrean::sesiLengkap((int) $n['sesi_id']);
        $aktor = 'WA:' . $n['no_wa'];
        $menu = "\n\nMenu dokter dapat diakses di: " . url('masuk-dokter');          // mengikuti APP_URL: otomatis menjadi alamat hosting setelah diunggah
        // pertanyaan lama untuk sesi yang sama dianggap selesai, supaya pesan berikutnya (mis. "ok makasih") tidak terbaca sebagai jawaban baru
        Kueri::jalankan("UPDATE notif SET respons = 'DIGANTI' WHERE sesi_id = ? AND tujuan_tipe = 'DOKTER' AND respons IS NULL AND tombol <> '[]' AND id < ?", [(int) $s['id'], (int) $n['id']]);
        $balas = fn(string $isi, array $tombol = [], string $tpl = 'DOKTER_INFO') => Notifikasi::kirim(['tujuan' => 'DOKTER', 'noWa' => $n['no_wa'], 'template' => $tpl, 'sesiId' => (int) $s['id'], 'isi' => $isi, 'tombol' => $tombol]);
        if ($buttonId === 'TERLAMBAT') {
            // Catatan Cloud API: tombol balasan maks. 3; untuk 4 pilihan nanti dikirim sebagai "list message".
            $balas("Perkiraan keterlambatan Anda?\nPilih 15, 30, atau 60 menit.\nBila berbeda, pilih *Lainnya* lalu langsung tulis *angka menit* (5–240).\nContoh: 40 → terlambat 40 menit; 75 → 1 jam 15 menit.",
                [['id' => 'DELAY_15', 'label' => '15 menit'], ['id' => 'DELAY_30', 'label' => '30 menit'], ['id' => 'DELAY_60', 'label' => '60 menit'],
                 ['id' => 'DELAY_LAIN', 'label' => 'Lainnya (tulis angka menit, cth: 40)']], 'DOKTER_TANYA_DELAY');
            return;
        }
        try {
            if ($buttonId === 'HADIR') {
                OperasionalPoli::ubahStatusSesi((int) $s['id'], 'KONFIRMASI_HADIR', [], 'WA_DOKTER', $aktor);
                $balas('Terima kasih, kehadiran Anda tercatat. Admisi dan pasien sudah mendapat informasi.' . $menu);
            } elseif (strpos($buttonId, 'DELAY_') === 0) {
                $d = (int) substr($buttonId, 6);
                $r = OperasionalPoli::ubahStatusSesi((int) $s['id'], 'TERLAMBAT', ['delay' => $d], 'WA_DOKTER', $aktor);
                $balas("Tercatat terlambat ±{$d} menit. {$r['terdampak']} pasien sedang diberi tahu." . $menu);
            } elseif ($buttonId === 'BATAL') {
                $r = OperasionalPoli::ubahStatusSesi((int) $s['id'], 'BATAL', [], 'WA_DOKTER', $aktor);
                $balas("Praktik dibatalkan. {$r['terdampak']} pasien sedang diberi tahu dan diarahkan memilih jadwal pengganti." . $menu);
            }
        } catch (GalatKabari $e) {
            $balas('Status tidak dapat diubah: ' . $e->getMessage());
        }
    }

    // ---------- respons pasien ----------
    public static function balasanPasien(array $n, string $buttonId): void {
        $k = Kueri::satu('SELECT k.*, p.nama FROM kunjungan k JOIN pasien p ON p.id = k.pasien_id WHERE k.id = ?', [$n['kunjungan_id']]);
        if ($k) self::terapkanResponsPasien($k, $buttonId, 'WA:' . $n['no_wa']);
    }

    public static function terapkanResponsPasien(array $k, string $hasil, string $aktor): void {
        $s = Antrean::sesiLengkap((int) $k['sesi_id']);
        $wa = (string) Kueri::nilai('SELECT no_wa FROM pasien WHERE id = ?', [$k['pasien_id']]);
        if ($hasil === 'TETAP_DATANG') {
            Kueri::jalankan("UPDATE kunjungan SET respons = 'TETAP_DATANG' WHERE id = ?", [$k['id']]);
            $kk = Kueri::satu('SELECT * FROM kunjungan WHERE id = ?', [$k['id']]);
            Notifikasi::kirim(['tujuan' => 'PASIEN', 'noWa' => $wa, 'template' => 'KONFIRMASI_TETAP', 'sesiId' => (int) $s['id'], 'kunjunganId' => (int) $k['id'],
                'isi' => 'Terima kasih. Kami tunggu kedatangan Anda sekitar pukul ' . Waktu::jam((int) $kk['estimasi']) . " WIB, nomor antrean {$k['label']}."]);
        } elseif ($hasil === 'RESCHEDULE') {
            Kueri::jalankan("UPDATE kunjungan SET respons = 'RESCHEDULE' WHERE id = ?", [$k['id']]);
            $t = JadwalUlang::buatToken((int) $k['id']);
            Notifikasi::kirim(['tujuan' => 'PASIEN', 'noWa' => $wa, 'template' => 'LINK_RESCHEDULE', 'sesiId' => (int) $s['id'], 'kunjunganId' => (int) $k['id'],
                'isi' => 'Silakan pilih jadwal pengganti melalui tautan berikut (berlaku ' . config('kabari.token_ttl_h') . " jam):\n" . url('reschedule?token=' . $t)]);
        } elseif ($hasil === 'BATAL') {
            Kueri::jalankan("UPDATE kunjungan SET respons = 'BATAL', status = 'BATAL' WHERE id = ?", [$k['id']]);
            Antrean::hitungUlang((int) $k['sesi_id']);
            Notifikasi::kirim(['tujuan' => 'PASIEN', 'noWa' => $wa, 'template' => 'BATAL_OK', 'sesiId' => (int) $s['id'], 'kunjunganId' => (int) $k['id'],
                'isi' => 'Kunjungan Anda telah dibatalkan. Terima kasih atas konfirmasinya.']);
        } else {
            throw new GalatKabari(400, 'Pilihan tidak dikenal.');
        }
        Audit::catat($aktor, 'RESPONS_' . $hasil, 'kunjungan', (int) $k['id']);
    }

    // ---------- tindak lanjut telepon (admisi) ----------
    public static function tindakLanjut(int $notifId, string $hasil, string $catatan, string $namaStaf, string $aktor): void {
        $n = Kueri::satu('SELECT * FROM notif WHERE id = ?', [$notifId]);
        if (!$n) throw new GalatKabari(404, 'Notifikasi tidak ditemukan.');
        if (!in_array($hasil, ['TETAP_DATANG', 'RESCHEDULE', 'BATAL', 'TIDAK_TERHUBUNG'], true)) throw new GalatKabari(400, 'Hasil telepon tidak valid.');
        Kueri::jalankan("UPDATE notif SET status = 'DITELEPON', catatan = ?, oleh = ?, respons = COALESCE(respons, ?) WHERE id = ?", [mb_substr($catatan, 0, 300), $namaStaf, $hasil, $notifId]);
        $k = Kueri::satu('SELECT * FROM kunjungan WHERE id = ?', [$n['kunjungan_id']]);
        if ($k && in_array($hasil, ['TETAP_DATANG', 'RESCHEDULE', 'BATAL'], true)) self::terapkanResponsPasien($k, $hasil, $aktor);
        elseif ($k) Kueri::jalankan("UPDATE kunjungan SET respons = 'TANPA_RESPONS' WHERE id = ?", [$k['id']]);
        Audit::catat($aktor, 'TINDAK_LANJUT_TELEPON', 'notif', $notifId, ['hasil' => $hasil]);
    }
}
