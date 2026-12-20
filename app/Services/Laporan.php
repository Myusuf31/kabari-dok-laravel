<?php

namespace App\Services;

use App\Support\Kueri;
use App\Support\Teks;
use App\Support\Waktu;

/**
 * Ringkasan perubahan jadwal, indikator keberhasilan, dan jejak audit.
 */
class Laporan
{
    public const SQL_EVENT = "SELECT e.*, d.nama AS dokter, p.nama AS poli, s.tanggal, s.jam_mulai FROM perubahan e
        JOIN sesi s ON s.id = e.sesi_id JOIN dokter d ON d.id = s.dokter_id JOIN poli p ON p.id = s.poli_id";

    public static function ringkasEvent(array $e): array {
        $c = Kueri::satu("SELECT COUNT(*) AS terdampak, COALESCE(SUM(terkirim IS NOT NULL), 0) AS terkirim,
            COALESCE(SUM(dibalas IS NOT NULL AND oleh IS NULL), 0) AS membalas, COALESCE(SUM(status = 'PERLU_DITELEPON'), 0) AS perlu_ditelepon,
            COALESCE(SUM(status = 'DITELEPON'), 0) AS ditelepon, COALESCE(SUM(status = 'GAGAL'), 0) AS gagal,
            AVG(terkirim - ?) AS rata, MAX(terkirim - ?) AS maks FROM notif WHERE event_id = ? AND tujuan_tipe = 'PASIEN'", [$e['dibuat'], $e['dibuat'], $e['id']]);
        $pl = json_decode($e['payload'] ?: '{}', true) ?: [];
        return ['id' => (int) $e['id'], 'jenis' => $e['jenis'], 'sumber' => $e['sumber'], 'dokter' => $e['dokter'], 'poli' => $e['poli'], 'tanggal' => $e['tanggal'],
            'tanggal_label' => Waktu::pendek($e['tanggal']), 'jam_mulai' => $e['jam_mulai'], 'delay' => $pl['delay'] ?? null, 'jam' => Waktu::jam((int) $e['dibuat']), 'hari' => Waktu::tanggal((int) $e['dibuat']),
            'terdampak' => (int) $c['terdampak'], 'terkirim' => (int) $c['terkirim'], 'membalas' => (int) $c['membalas'], 'perlu_ditelepon' => (int) $c['perlu_ditelepon'],
            'ditelepon' => (int) $c['ditelepon'], 'gagal' => (int) $c['gagal'],
            'detik_terkirim' => $c['rata'] === null ? null : round((float) $c['rata'] / 1000, 1), 'detik_terakhir' => $c['maks'] === null ? null : round((float) $c['maks'] / 1000, 1)];
    }

    public static function daftarEvent(int $sejakTs): array {
        return array_map(self::ringkasEvent(...), Kueri::semua(self::SQL_EVENT . " WHERE e.jenis IN ('BATAL','TERLAMBAT') AND e.dibuat >= ? ORDER BY e.id DESC", [$sejakTs]));
    }

    public static function detailEvent(int $id): ?array {
        $e = Kueri::satu(self::SQL_EVENT . ' WHERE e.id = ?', [$id]);
        if (!$e) return null;
        $rows = Kueri::semua("SELECT n.*, k.label, k.respons AS respons_kunjungan, k.status AS status_kunjungan, p.nama FROM notif n
            JOIN kunjungan k ON k.id = n.kunjungan_id JOIN pasien p ON p.id = k.pasien_id WHERE n.event_id = ? AND n.tujuan_tipe = 'PASIEN' ORDER BY k.nomor", [$id]);
        $f = fn($t) => $t ? Waktu::jam((int) $t) : null;
        $r = self::ringkasEvent($e);
        $r['pasien'] = array_map(fn($n) => ['id' => (int) $n['id'], 'label' => $n['label'], 'nama' => $n['nama'], 'wa' => Teks::samarkanWa($n['no_wa']), 'status' => $n['status'], 'respons' => $n['respons'],
            'status_kunjungan' => $n['status_kunjungan'], 'terkirim' => $f($n['terkirim']), 'dibaca' => $f($n['dibaca']), 'dibalas' => $f($n['dibalas']), 'batas' => $f($n['batas']),
            'catatan' => $n['catatan'], 'oleh' => $n['oleh']], $rows);
        return $r;
    }

    /** Indikator keberhasilan (target: <60 dtk, respons mandiri >=80%, kontak manual turun >=70%, WA+consent 100%). */
    /** Jumlah pasien terdaftar per tanggal praktik (tidak termasuk batal/dijadwal ulang), dipisah Umum dan BPJS. */
    public static function pasienPerHari(string $hariIni, int $mundur = 4, int $maju = 2): array {
        $dari = Waktu::tambahHari($hariIni, -$mundur); $sampai = Waktu::tambahHari($hariIni, $maju);
        $n = [];
        foreach (Kueri::semua("SELECT s.tanggal, SUM(k.jenis_bayar = 'BPJS') AS bpjs, COUNT(*) AS semua FROM kunjungan k JOIN sesi s ON s.id = k.sesi_id
            WHERE s.tanggal BETWEEN ? AND ? AND k.status NOT IN ('BATAL','DIJADWAL_ULANG') GROUP BY s.tanggal", [$dari, $sampai]) as $r) $n[$r['tanggal']] = $r;
        $hari = [];
        for ($i = -$mundur; $i <= $maju; $i++) {
            $t = Waktu::tambahHari($hariIni, $i); $bpjs = (int) ($n[$t]['bpjs'] ?? 0); $semua = (int) ($n[$t]['semua'] ?? 0);
            $hari[] = ['tanggal' => $t, 'hari' => Waktu::HARI[Waktu::hariKe($t)], 'label' => Waktu::pendek($t), 'hari_ini' => $i === 0, 'umum' => $semua - $bpjs, 'bpjs' => $bpjs];
        }
        return ['hari' => $hari];
    }

    public static function metrik(): array {
        $events = self::daftarEvent(0);
        $tot = ['terdampak' => 0, 'membalas' => 0, 'manual' => 0];
        foreach ($events as $e) { $tot['terdampak'] += $e['terdampak']; $tot['membalas'] += $e['membalas']; $tot['manual'] += $e['perlu_ditelepon'] + $e['ditelepon']; }
        $n = Kueri::satu("SELECT COUNT(*) AS n, COALESCE(SUM(n.terkirim - e.dibuat <= 60000), 0) AS cepat FROM notif n JOIN perubahan e ON e.id = n.event_id WHERE n.tujuan_tipe = 'PASIEN' AND n.terkirim IS NOT NULL");
        $c = Kueri::satu("SELECT COUNT(*) AS n, COALESCE(SUM(p.consent = 1 AND CHAR_LENGTH(p.no_wa) >= 10), 0) AS ok FROM kunjungan k JOIN pasien p ON p.id = k.pasien_id");
        $pct = fn($a, $b) => $b ? round($a / $b * 100, 1) : null;
        $bayar = Kueri::satu("SELECT COALESCE(SUM(jenis_bayar = 'BPJS'), 0) AS bpjs, COALESCE(SUM(jenis_bayar = 'UMUM'), 0) AS umum FROM kunjungan");
        return [
            'pasien_bpjs' => (int) $bayar['bpjs'], 'pasien_umum' => (int) $bayar['umum'], 'persen_bpjs' => $pct((int) $bayar['bpjs'], (int) $bayar['bpjs'] + (int) $bayar['umum']),
            'jumlah_perubahan' => count($events), 'pasien_terdampak' => $tot['terdampak'],
            'persen_notif_bawah_60_detik' => $pct((int) $n['cepat'], (int) $n['n']),
            'persen_respons_mandiri' => $pct($tot['membalas'], $tot['terdampak']),
            'penurunan_kontak_manual' => $tot['terdampak'] ? $pct($tot['terdampak'] - $tot['manual'], $tot['terdampak']) : null,
            'persen_pendaftar_wa_consent' => $pct((int) $c['ok'], (int) $c['n']),
            'rata_kontak_manual' => count($events) ? round($tot['manual'] / count($events), 1) : null,
            'events' => $events,
        ];
    }

    public static function audit(int $limit = 60): array {
        $rows = Kueri::semua('SELECT * FROM audit_log ORDER BY id DESC LIMIT ' . (int) $limit);
        foreach ($rows as &$a) { $a['jam'] = Waktu::jam((int) $a['at']); $a['tanggal'] = Waktu::tanggal((int) $a['at']); }
        return $rows;
    }
}
