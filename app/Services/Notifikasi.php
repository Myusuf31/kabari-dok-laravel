<?php

namespace App\Services;

use App\Support\Kueri;
use App\Support\Teks;
use App\Support\Waktu;
use Throwable;

/**
 * Kotak keluar notifikasi (tabel notif), simulator WhatsApp, dan pemberitahuan staf.
 */
class Notifikasi
{
    public static function keStaf(string $role, ?int $poliId, string $jenis, string $pesan, $ref = null): void {
        Kueri::jalankan('INSERT INTO alert_staf (role, poli_id, jenis, pesan, ref, dibuat) VALUES (?, ?, ?, ?, ?, ?)',
            [$role, $poliId, $jenis, $pesan, $ref === null ? null : (string) $ref, Waktu::sekarang()]);
    }

    /** $n: tujuan (PASIEN|DOKTER), noWa, template, isi, tombol?, eventId?, sesiId?, kunjunganId?, batas? */
    public static function kirim(array $n): int {
        $tombol = json_encode($n['tombol'] ?? [], JSON_UNESCAPED_UNICODE);
        $id = Kueri::jalankan("INSERT INTO notif (event_id, sesi_id, kunjungan_id, tujuan_tipe, no_wa, template, isi, tombol, status, dibuat, batas)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'ANTRE', ?, ?)",
            [$n['eventId'] ?? null, $n['sesiId'] ?? null, $n['kunjunganId'] ?? null, $n['tujuan'], $n['noWa'], $n['template'], $n['isi'], $tombol, Waktu::sekarang(), $n['batas'] ?? null]);
        self::proses($id);
        return $id;
    }

    public static function proses(int $id): void {
        $n = Kueri::satu('SELECT * FROM notif WHERE id = ?', [$id]);
        try {
            $waId = self::kirimWa($n['no_wa'], $n['isi'], $n['tombol'], $id, (string) $n['tujuan_tipe']);                 // adapter: simulasi (nanti Cloud API)
            Kueri::jalankan("UPDATE notif SET wa_id = ?, status = 'TERKIRIM', terkirim = ? WHERE id = ?", [$waId, Waktu::sekarang(), $id]);
        } catch (Throwable $e) {
            Kueri::jalankan("UPDATE notif SET status = 'GAGAL', gagal = ? WHERE id = ?", [Waktu::sekarang(), $id]);
            self::keStaf('ADMISI', null, 'GAGAL_KIRIM', 'Pesan ke ' . Teks::samarkanWa($n['no_wa']) . ' gagal terkirim.', $n['event_id']);
        }
    }

    public static function kirimWa(string $phone, string $teks, string $tombolJson, int $notifId, string $tujuan = ''): string {
        $waId = 'sim_' . bin2hex(random_bytes(8));
        Kueri::jalankan("INSERT INTO wa_sim (wa_id, phone, arah, teks, tombol, status, notif_id, at) VALUES (?, ?, 'OUT', ?, ?, 'TERKIRIM', ?, ?)",
            [$waId, $phone, $teks, $tombolJson, $notifId, Waktu::sekarang()]);
        // saluran WA asli (gateway tim) — tidak pernah menggagalkan pengiriman; simulator tetap jadi cadangan
        try { WaGateway::teruskan($phone, $teks, $tombolJson, $notifId, $tujuan); } catch (Throwable $e) { report($e); }
        return $waId;
    }

    /** Simulasi "terkirim -> diterima": tanpa proses latar, dinaikkan saat ada yang membuka/polling. */
    public static function tandaiDiterima(): void {
        $batas = Waktu::sekarang() - config('kabari.sim_delivery_ms');
        Kueri::jalankan("UPDATE notif SET status = 'DITERIMA', diterima = ? WHERE status = 'TERKIRIM' AND terkirim <= ?", [Waktu::sekarang(), $batas]);
        Kueri::jalankan("UPDATE wa_sim SET status = 'DITERIMA' WHERE arah = 'OUT' AND status = 'TERKIRIM' AND at <= ?", [$batas]);
    }
}
