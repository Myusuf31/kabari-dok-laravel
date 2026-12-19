<?php

namespace App\Services;

use App\Exceptions\GalatKabari;
use App\Models\User;
use App\Support\Kueri;
use App\Support\Waktu;

/**
 * Pesan internal antar-unit. Bukan untuk data medis pasien.
 */
class PesanUnit
{
    public const PERAN = ['SEMUA' => 'Semua unit', 'ADMISI' => 'Admisi / pendaftaran', 'PERAWAT_POLI' => 'Perawat poli (semua)', 'DOKTER' => 'Dokter (semua)', 'HUMAS' => 'Humas & marketing'];

    /** Kondisi SQL pesan yang boleh dilihat pengguna. */
    public static function lingkup(User $u): array {
        if (in_array($u['role'], ['ADMIN', 'ADMISI'], true)) return ['1=1', []];
        $w = "(p.tujuan = 'SEMUA' OR p.tujuan = ? OR p.dari_user = ?"; $par = [$u['role'], (int) $u['id']];
        if (!empty($u['poli_id'])) { $w .= " OR (p.tujuan = 'POLI' AND p.poli_id = ?)"; $par[] = (int) $u['poli_id']; }
        return [$w . ')', $par];
    }

    public static function daftar(User $u, int $limit = 60): array {
        [$w, $par] = self::lingkup($u);
        $rows = Kueri::semua("SELECT p.*, po.nama AS poli, (SELECT COUNT(*) FROM pesan_baca b WHERE b.pesan_id = p.id) AS dibaca_n,
                     (SELECT 1 FROM pesan_baca b WHERE b.pesan_id = p.id AND b.user_id = ?) AS sudah
                     FROM pesan_internal p LEFT JOIN poli po ON po.id = p.poli_id WHERE $w ORDER BY p.id DESC LIMIT " . (int) $limit, array_merge([(int) $u['id']], $par));
        return array_map(fn($r) => [
            'id' => (int) $r['id'], 'dari' => $r['dari_nama'], 'peran' => $r['dari_role'], 'sendiri' => (int) $r['dari_user'] === (int) $u['id'],
            'tujuan' => $r['tujuan'] === 'POLI' ? 'Poli ' . $r['poli'] : (self::PERAN[$r['tujuan']] ?? $r['tujuan']), 'penting' => (bool) $r['penting'],
            'isi' => $r['isi'], 'jam' => Waktu::jam((int) $r['dibuat']), 'tanggal' => Waktu::pendek(Waktu::tanggal((int) $r['dibuat'])),
            'baru' => !$r['sudah'] && (int) $r['dari_user'] !== (int) $u['id'], 'dibaca_n' => (int) $r['dibaca_n'],
        ], $rows);
    }

    public static function belum(User $u): int {
        [$w, $par] = self::lingkup($u);
        return (int) Kueri::nilai("SELECT COUNT(*) FROM pesan_internal p WHERE $w AND p.dari_user <> ? AND p.dibuat > ?
                          AND NOT EXISTS (SELECT 1 FROM pesan_baca b WHERE b.pesan_id = p.id AND b.user_id = ?)",
            array_merge($par, [(int) $u['id'], Waktu::sekarang() - 7 * 86400000, (int) $u['id']]));
    }

    public static function tandaiBaca(User $u): void {
        [$w, $par] = self::lingkup($u);
        Kueri::jalankan("INSERT IGNORE INTO pesan_baca (pesan_id, user_id, dibaca) SELECT p.id, ?, ? FROM pesan_internal p WHERE $w AND p.dari_user <> ?",
            array_merge([(int) $u['id'], Waktu::sekarang()], $par, [(int) $u['id']]));
    }

    public static function kirim(User $u, string $tujuan, ?int $poliId, string $isi, bool $penting): int {
        $isi = trim($isi);
        if (mb_strlen($isi) < 2) throw new GalatKabari(400, 'Tulis pesan terlebih dahulu.');
        if (mb_strlen($isi) > 1000) throw new GalatKabari(400, 'Pesan maksimal 1000 karakter.');
        if ($tujuan === 'POLI') {
            if (!$poliId || !Kueri::nilai('SELECT 1 FROM poli WHERE id = ?', [$poliId])) throw new GalatKabari(400, 'Pilih poli tujuan.');
        } elseif (!isset(self::PERAN[$tujuan])) throw new GalatKabari(400, 'Pilih tujuan pesan.');
        else $poliId = null;
        // dokter & perawat hanya boleh menulis ke poli sendiri, admisi, humas, atau semua unit
        if (in_array($u['role'], ['DOKTER', 'PERAWAT_POLI'], true) && $tujuan === 'POLI' && (int) $poliId !== (int) ($u['poli_id'] ?? 0)) throw new GalatKabari(403, 'Anda hanya dapat mengirim ke poli Anda sendiri.');
        $id = Kueri::jalankan('INSERT INTO pesan_internal (dari_user, dari_nama, dari_role, tujuan, poli_id, penting, isi, dibuat) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [(int) $u['id'], $u['nama'], $u['role'], $tujuan, $poliId, $penting ? 1 : 0, $isi, Waktu::sekarang()]);
        Audit::catat($u['username'], 'PESAN_INTERNAL', 'pesan', $id, ['tujuan' => $tujuan, 'poli' => $poliId, 'penting' => $penting]);
        return $id;
    }

    /** DEMO: beberapa pesan contoh antar-unit. */
    public static function isiContoh(): void {
        $us = array_column(Kueri::semua('SELECT id, username, nama, role, poli_id FROM users'), null, 'username');
        $pd = (int) Kueri::nilai("SELECT id FROM poli WHERE kode = 'PD'");
        $contoh = [
            ['admisi', 'SEMUA', null, 0, 'Selamat pagi. Hari ini loket BPJS dibuka pukul 06.30. Mohon poli siap menerima pasien pukul 07.30.', 180],
            ['perawat', 'ADMISI', null, 0, 'Poli Penyakit Dalam: tensimeter digital ruang 2 sedang diperbaiki, pemeriksaan memakai ruang 3.', 120],
            ['humas', 'SEMUA', null, 0, 'Info: minggu depan ada penyuluhan diabetes di lobi (Kamis 09.00). Mohon dibantu informasikan ke pasien Poli Penyakit Dalam.', 90],
            ['admisi', 'POLI', $pd, 1, 'Poli Penyakit Dalam: 2 pasien walk-in lansia (PD-019, PD-020) mohon didahulukan pemeriksaan tanda vitalnya.', 30],
        ];
        foreach ($contoh as [$un, $tj, $poli, $pent, $isi, $menitLalu]) {
            $x = $us[$un] ?? null; if (!$x) continue;
            Kueri::jalankan('INSERT INTO pesan_internal (dari_user, dari_nama, dari_role, tujuan, poli_id, penting, isi, dibuat) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [(int) $x['id'], $x['nama'], $x['role'], $tj, $poli, $pent, $isi, Waktu::sekarang() - $menitLalu * 60000]);
        }
    }
}
