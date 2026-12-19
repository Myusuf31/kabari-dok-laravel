<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DataDemo;
use App\Services\Notifikasi;
use App\Services\WhatsApp;
use App\Support\Kueri;
use App\Support\Waktu;
use Illuminate\Http\Request;

/**
 * API simulator WhatsApp (khusus DEMO_MODE). Webhook berbentuk mirip WhatsApp Cloud API:
 *   POST ?r=webhook {type:"status"|"button_reply"|"text", ...}   GET ?r=contacts   GET ?r=chat&phone=...   POST ?r=read {phone}
 */
class WaSimulatorController extends Controller
{
    public function __invoke(Request $req)
    {
        Notifikasi::tandaiDiterima();
        $in = $this->isi($req);

        return match ($req->query('r')) {
            'contacts' => $this->json($this->kontak()),
            'chat' => $this->json(['msgs' => $this->pesan(preg_replace('/\D/', '', (string) $req->query('phone', '')))]),
            'read' => $this->baca(preg_replace('/\D/', '', (string) ($in['phone'] ?? ''))),
            'webhook' => $this->webhook($in),
            default => $this->json(['error' => 'Endpoint tidak dikenal.'], 404),
        };
    }

    private function kontak(): array
    {
        $belum = array_map('intval', array_column(Kueri::semua("SELECT phone, SUM(arah = 'OUT' AND status <> 'DIBACA') AS c FROM wa_sim GROUP BY phone"), 'c', 'phone'));
        $dokter = Kueri::semua('SELECT d.id, d.nama, d.slug, d.no_wa, p.nama AS poli FROM dokter d JOIN poli p ON p.id = d.poli_id ORDER BY p.id, d.id');
        foreach ($dokter as &$d) {
            $d['belum'] = $belum[$d['no_wa']] ?? 0;
            $d['utama'] = $d['slug'] === DataDemo::DOKTER_DEMO_SLUG;
        }
        unset($d);
        $pasien = Kueri::semua('SELECT w.phone AS no_wa, MAX(p.nama) AS nama, MAX(w.at) AS terakhir FROM wa_sim w LEFT JOIN pasien p ON p.no_wa = w.phone
            WHERE w.phone NOT IN (SELECT no_wa FROM dokter) GROUP BY w.phone ORDER BY terakhir DESC LIMIT 80');
        foreach ($pasien as &$p) {
            $p['belum'] = $belum[$p['no_wa']] ?? 0;
            $p['jam'] = Waktu::jam((int) $p['terakhir']);
        }

        return ['dokter' => $dokter, 'pasien' => $pasien];
    }

    private function pesan(string $phone): array
    {
        $rows = Kueri::semua('SELECT w.*, n.respons FROM wa_sim w LEFT JOIN notif n ON n.id = w.notif_id WHERE w.phone = ? ORDER BY w.at, w.id', [$phone]);

        return array_map(fn ($w) => [
            'id' => (int) $w['id'], 'wa_id' => $w['wa_id'], 'arah' => $w['arah'], 'teks' => $w['teks'], 'tombol' => json_decode($w['tombol'] ?: '[]', true),
            'status' => $w['status'], 'dijawab' => $w['arah'] === 'OUT' && ! empty($w['respons']), 'jawaban' => $w['respons'],
            'jam' => Waktu::jam((int) $w['at']), 'tanggal' => Waktu::tanggal((int) $w['at']),
        ], $rows);
    }

    private function baca(string $phone)
    {
        foreach (Kueri::semua("SELECT wa_id FROM wa_sim WHERE phone = ? AND arah = 'OUT' AND status <> 'DIBACA'", [$phone]) as $w) {
            WhatsApp::terimaStatus($w['wa_id'], 'read');
        }

        return $this->json(['ok' => true]);
    }

    private function webhook(array $in)
    {
        switch ($in['type'] ?? '') {
            case 'status':
                WhatsApp::terimaStatus((string) ($in['messageId'] ?? ''), (string) ($in['status'] ?? ''));

                return $this->json(['ok' => true]);
            case 'button_reply':
                WhatsApp::terimaTombol((string) ($in['fromNoWa'] ?? ''), (string) ($in['replyToMessageId'] ?? ''), (string) ($in['buttonId'] ?? ''));

                return $this->json(['ok' => true]);
            case 'text':
                return $this->json(['ok' => true] + WhatsApp::terimaTeks((string) ($in['fromNoWa'] ?? ''), (string) ($in['text'] ?? '')));
        }

        return $this->json(['error' => 'Jenis webhook tidak dikenal.'], 400);
    }
}
