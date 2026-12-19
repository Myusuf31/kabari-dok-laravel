<?php

namespace App\Services;

use App\Exceptions\GalatKabari;
use App\Models\User;
use App\Support\Kueri;
use App\Support\Teks;
use App\Support\Waktu;

/**
 * Panel "Konfirmasi Dokter" untuk admisi. Sistem yang mengingatkan dokter; admisi hanya menangani yang macet.
 */
class KonfirmasiDokter
{
    public const URUT = ['MACET' => 0, 'MENUNGGU' => 1, 'BELUM' => 2, 'TERLAMBAT' => 3, 'BATAL' => 4, 'HADIR' => 5];

    /** Kategori konfirmasi satu sesi. */
    public static function kategori(array $s): string {
        switch ($s['status']) {
            case 'BATAL': return 'BATAL';
            case 'TERLAMBAT': return 'TERLAMBAT';
            case 'TERKONFIRMASI': case 'BERLANGSUNG': case 'SELESAI': return 'HADIR';
            case 'MENUNGGU_KONFIRMASI': return (int) $s['eskalasi'] ? 'MACET' : 'MENUNGGU';
            default: return 'BELUM';
        }
    }

    public static function sumber(string $sumber, string $oleh): string {
        if ($sumber === 'WA_DOKTER') return 'dijawab dokter lewat WhatsApp';
        if ($sumber === 'TELEPON_ADMISI') return 'via telepon, dicatat ' . $oleh;
        if ($sumber === 'DASHBOARD_DOKTER') return 'lewat dashboard dokter';
        return 'dicatat ' . $oleh;
    }

    /** Data panel untuk satu tanggal. */
    public static function data(string $tanggal): array {
        $rows = Kueri::semua("SELECT s.*, d.nama AS dokter, d.no_wa AS dokter_wa, p.nama AS poli, p.kode AS poli_kode,
                (SELECT COUNT(*) FROM kunjungan k WHERE k.sesi_id = s.id AND k.status = 'TERDAFTAR') AS pasien
            FROM sesi s JOIN dokter d ON d.id = s.dokter_id JOIN poli p ON p.id = s.poli_id
            WHERE s.tanggal = ? ORDER BY s.jam_mulai, d.nama", [$tanggal]);
        $now = Waktu::sekarang();
        $out = [];
        $sum = ['total' => 0, 'sudah' => 0, 'menunggu' => 0, 'macet' => 0, 'belum' => 0];
        foreach ($rows as $s) {
            $id = (int) $s['id'];
            $kat = self::kategori($s);
            $wa = Kueri::satu("SELECT dibuat, status, dibaca, dibalas FROM notif WHERE sesi_id = ? AND tujuan_tipe = 'DOKTER' AND template LIKE 'DOKTER_KONFIRMASI_%' ORDER BY id DESC LIMIT 1", [$id]);
            $jawab = Kueri::satu("SELECT jenis, sumber, oleh, payload, dibuat FROM perubahan WHERE sesi_id = ? AND jenis IN ('KONFIRMASI_HADIR','TERLAMBAT','BATAL') ORDER BY id DESC LIMIT 1", [$id]);
            $tel = Kueri::semua("SELECT data, at FROM audit_log WHERE aksi = 'TELEPON_DOKTER' AND entitas = 'sesi' AND entitas_id = ? ORDER BY id DESC LIMIT 5", [$id]);
            $riwayat = [];
            if ($wa) $riwayat[] = ['jam' => Waktu::jam((int) $wa['dibuat']), 'teks' => 'WA konfirmasi dikirim' . ($wa['dibaca'] ? ', dibaca ' . Waktu::jam((int) $wa['dibaca']) : '')];
            foreach (array_reverse($tel) as $t) {
                $d = json_decode($t['data'] ?: '{}', true) ?: [];
                $riwayat[] = ['jam' => Waktu::jam((int) $t['at']), 'teks' => 'Ditelepon ' . ($d['oleh'] ?? '') . ': ' . ($d['hasil_label'] ?? '') . (!empty($d['catatan']) ? ' — "' . $d['catatan'] . '"' : '')];
            }
            $ket = null;
            if ($jawab && in_array($kat, ['HADIR', 'TERLAMBAT', 'BATAL'], true)) {
                $ket = self::sumber((string) $jawab['sumber'], (string) $jawab['oleh']) . ' · ' . Waktu::jam((int) $jawab['dibuat']);
            }
            $sisa = ($kat === 'MENUNGGU' && $s['konfirmasi_deadline']) ? max(0, (int) round(((int) $s['konfirmasi_deadline'] - $now) / 60000)) : null;
            $out[] = [
                'id' => $id, 'dokter' => $s['dokter'], 'poli' => $s['poli'], 'poli_id' => (int) $s['poli_id'], 'poli_kode' => $s['poli_kode'], 'jam_mulai' => $s['jam_mulai'], 'jam_selesai' => $s['jam_selesai'],
                'pasien' => (int) $s['pasien'], 'kategori' => $kat, 'delay' => (int) $s['delay'], 'keterangan' => $ket,
                'batas' => $s['konfirmasi_deadline'] ? Waktu::jam((int) $s['konfirmasi_deadline']) : null, 'sisa_menit' => $sisa,
                'wa_dikirim' => $wa ? Waktu::jam((int) $wa['dibuat']) : null, 'telepon' => count($tel),
                'tel' => $s['dokter_wa'] ? '+' . ltrim((string) $s['dokter_wa'], '+') : null, 'wa_mask' => $s['dokter_wa'] ? Teks::samarkanWa((string) $s['dokter_wa']) : null,
                'bisa_kirim' => in_array($kat, ['BELUM', 'MENUNGGU', 'MACET'], true), 'riwayat' => $riwayat,
            ];
            $sum['total']++;
            if (in_array($kat, ['HADIR', 'TERLAMBAT', 'BATAL'], true)) $sum['sudah']++;
            elseif ($kat === 'MACET') $sum['macet']++;
            elseif ($kat === 'MENUNGGU') $sum['menunggu']++;
            else $sum['belum']++;
        }
        usort($out, fn($a, $b) => [self::URUT[$a['kategori']], $a['jam_mulai']] <=> [self::URUT[$b['kategori']], $b['jam_mulai']]);
        return ['tanggal' => $tanggal, 'label' => Waktu::indo($tanggal), 'ringkas' => $sum, 'sesi' => $out];
    }

    /** Kirim (ulang) WA konfirmasi. $sesiId null = semua sesi tanggal itu yang belum dikirim. Mengembalikan jumlah terkirim. */
    public static function kirim(string $tanggal, ?int $sesiId, string $aktor): int {
        $jenis = $tanggal > Waktu::tanggal(Waktu::sekarang()) ? 'H1' : 'PAGI';
        if ($sesiId) {
            $s = Kueri::satu('SELECT * FROM sesi WHERE id = ? AND tanggal = ?', [$sesiId, $tanggal]);
            if (!$s) throw new GalatKabari(404, 'Sesi tidak ditemukan.');
            if (!in_array(self::kategori($s), ['BELUM', 'MENUNGGU', 'MACET'], true)) throw new GalatKabari(409, 'Dokter ini sudah memberi jawaban.');
            $ids = [$sesiId];
        } else {
            $ids = array_map('intval', array_column(Kueri::semua("SELECT id FROM sesi WHERE tanggal = ? AND status = 'TERJADWAL'", [$tanggal]), 'id'));
        }
        if ($sesiId) Pengingat::kirimKonfirmasiDokter($sesiId, $jenis);
        else WaGateway::kirimMassal($ids, fn(int $id) => Pengingat::kirimKonfirmasiDokter($id, $jenis));
        Audit::catat($aktor, 'KONFIRMASI_DOKTER_DIKIRIM', 'sesi', $sesiId, ['tanggal' => $tanggal, 'jumlah' => count($ids)]);
        return count($ids);
    }

    /** Catat hasil telepon ke dokter. HADIR/TERLAMBAT/BATAL berlaku seperti jawaban dokter; TIDAK_TERHUBUNG hanya dicatat. */
    public static function telepon(int $sesiId, string $hasil, int $delay, string $catatan, User $u): string {
        $s = Antrean::sesiLengkap($sesiId);
        if (!$s) throw new GalatKabari(404, 'Sesi tidak ditemukan.');
        if (!in_array(self::kategori($s), ['BELUM', 'MENUNGGU', 'MACET'], true)) throw new GalatKabari(409, 'Dokter ini sudah memberi jawaban. Ubah status lewat Ringkasan bila perlu.');
        $label = ['HADIR' => 'Hadir', 'TERLAMBAT' => 'Terlambat', 'BATAL' => 'Batal praktik', 'TIDAK_TERHUBUNG' => 'Tidak terhubung'][$hasil] ?? null;
        if (!$label) throw new GalatKabari(400, 'Pilih hasil telepon.');
        $catatan = mb_substr(trim($catatan), 0, 200);
        if ($hasil === 'TERLAMBAT') { $delay = max(5, min(240, $delay)); $label .= " ±{$delay} menit"; }
        Audit::catat($u['username'], 'TELEPON_DOKTER', 'sesi', $sesiId, ['hasil' => $hasil, 'hasil_label' => $label, 'catatan' => $catatan, 'oleh' => $u['nama']]);
        if ($hasil === 'TIDAK_TERHUBUNG') return 'Tercatat: dokter belum bisa dihubungi. Coba lagi atau hubungi kepala instalasi.';
        $jenis = ['HADIR' => 'KONFIRMASI_HADIR', 'TERLAMBAT' => 'TERLAMBAT', 'BATAL' => 'BATAL'][$hasil];
        $r = OperasionalPoli::ubahStatusSesi($sesiId, $jenis, ['delay' => $delay, 'catatan' => $catatan, 'via' => 'telepon'], 'TELEPON_ADMISI', $u['username']);
        Kueri::jalankan('UPDATE sesi SET eskalasi = 0 WHERE id = ?', [$sesiId]);
        return $r['pesan'];
    }
}
