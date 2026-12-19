<?php

namespace App\Services;

use App\Support\Kueri;
use App\Support\Waktu;

/**
 * Ekspor FHIR R4 (hanya baca, khusus admin).
 */
class Fhir
{
    // ---------- FHIR R4 (bukti kesiapan SATUSEHAT; belum dikirim) ----------
    public const STATUS_APPOINTMENT = ['TERDAFTAR' => 'booked', 'DILAYANI' => 'arrived', 'SELESAI' => 'fulfilled', 'BATAL' => 'cancelled', 'DIJADWAL_ULANG' => 'cancelled', 'TIDAK_HADIR' => 'noshow'];

    public static function iso(int $ts): string { return gmdate('Y-m-d\TH:i:s\Z', intdiv($ts, 1000)); }

    public static function practitioner(int $id): ?array {
        $d = Kueri::satu('SELECT * FROM dokter WHERE id = ?', [$id]);
        return $d ? ['resourceType' => 'Practitioner', 'id' => (string) $d['id'], 'active' => true, 'name' => [['use' => 'official', 'text' => $d['nama']]], 'qualification' => [['code' => ['text' => $d['spesialis']]]]] : null;
    }

    public static function schedule(string $tgl): array {
        $rows = Antrean::cariSesi('s.tanggal = ?', [$tgl]);
        return ['resourceType' => 'Bundle', 'type' => 'searchset', 'total' => count($rows), 'entry' => array_map(fn($s) => ['resource' => [
            'resourceType' => 'Schedule', 'id' => 'sesi-' . $s['id'], 'active' => !in_array($s['status'], ['BATAL', 'SELESAI'], true),
            'actor' => [['reference' => 'Practitioner/' . $s['dokter_id'], 'display' => $s['dokter']], ['reference' => 'Location/poli-' . $s['poli_id'], 'display' => 'Poli ' . $s['poli']]],
            'planningHorizon' => ['start' => self::iso(Waktu::keMs($s['tanggal'], $s['jam_mulai'])), 'end' => self::iso(Waktu::keMs($s['tanggal'], $s['jam_selesai']))]]], $rows)];
    }

    public static function slot(string $tgl): array {
        $rows = Antrean::cariSesi('s.tanggal = ?', [$tgl]);
        return ['resourceType' => 'Bundle', 'type' => 'searchset', 'total' => count($rows), 'entry' => array_map(fn($s) => ['resource' => [
            'resourceType' => 'Slot', 'id' => (string) $s['id'], 'schedule' => ['reference' => 'Schedule/sesi-' . $s['id']],
            'status' => $s['status'] === 'BATAL' ? 'busy-unavailable' : ($s['tutup'] ? 'busy' : 'free'),
            'start' => self::iso(Waktu::keMs($s['tanggal'], $s['jam_mulai']) + $s['delay'] * 60000), 'end' => self::iso(Waktu::keMs($s['tanggal'], $s['jam_selesai'])), 'comment' => $s['label_status']]], $rows)];
    }

    public static function appointment(string $kode): ?array {
        $k = Kueri::satu('SELECT k.*, p.nama FROM kunjungan k JOIN pasien p ON p.id = k.pasien_id WHERE k.kode = ?', [strtoupper($kode)]);
        if (!$k) return null;
        $s = Antrean::sesiLengkap((int) $k['sesi_id']);
        $r = ['resourceType' => 'Appointment', 'id' => $k['kode'], 'status' => self::STATUS_APPOINTMENT[$k['status']] ?? 'booked', 'serviceType' => [['text' => 'Poli ' . $s['poli']]],
            'slot' => [['reference' => 'Slot/' . $s['id']]],
            'participant' => [['actor' => ['reference' => 'Patient/' . $k['pasien_id'], 'display' => $k['nama']], 'status' => 'accepted'],
                ['actor' => ['reference' => 'Practitioner/' . $s['dokter_id'], 'display' => $s['dokter']], 'status' => $s['status'] === 'BATAL' ? 'declined' : 'accepted']]];
        if ($k['estimasi']) $r['start'] = self::iso((int) $k['estimasi']);
        return $r;
    }

    /** Coverage (jaminan) — hanya untuk kunjungan BPJS. Nomor kartu pada purwarupa adalah data CONTOH/simulasi. */
    public static function coverage(string $kode): ?array {
        $k = Kueri::satu("SELECT k.*, p.nama FROM kunjungan k JOIN pasien p ON p.id = k.pasien_id WHERE k.kode = ? AND k.jenis_bayar = 'BPJS'", [strtoupper($kode)]);
        if (!$k) return null;
        $sim = substr((string) $k['bpjs_status'], -8) === 'SIMULASI';
        $r = ['resourceType' => 'Coverage', 'id' => 'bpjs-' . $k['kode'], 'status' => 'active', 'type' => ['text' => 'BPJS Kesehatan (JKN-KIS)'],
            'subscriberId' => $k['no_bpjs'], 'beneficiary' => ['reference' => 'Patient/' . $k['pasien_id'], 'display' => $k['nama']],
            'payor' => [['display' => 'BPJS Kesehatan']]];
        if ($sim) { $r['meta'] = ['tag' => [['system' => 'https://kabari-dok.local/status', 'code' => 'SIMULASI', 'display' => 'Data simulasi — belum diverifikasi ke BPJS Kesehatan']]]; }
        return $r;
    }

    public static function patient(int $id): ?array {
        $p = Kueri::satu('SELECT * FROM pasien WHERE id = ?', [$id]);
        return $p ? ['resourceType' => 'Patient', 'id' => (string) $p['id'], 'active' => true, 'name' => [['text' => $p['nama']]], 'telecom' => [['system' => 'phone', 'value' => '+' . $p['no_wa']]]] : null;
    }
}
