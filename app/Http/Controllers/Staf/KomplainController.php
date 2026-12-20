<?php

namespace App\Http\Controllers\Staf;

use App\Exceptions\GalatKabari;
use App\Http\Controllers\Controller;
use App\Services\Audit;
use App\Services\Komplain;
use App\Support\Kueri;
use App\Support\Periode;
use App\Support\Waktu;
use Illuminate\Http\Request;

/**
 * Tiket komplain (Humas, Admisi, Admin).
 */
class KomplainController extends Controller
{
    // Tiket komplain: daftar, catat baru, detail + tindak lanjut (status, PIC, unit, catatan, WA ke pasien, penyelesaian).
    public function komplain(Request $req)
    {
        $u = $req->user();
        $id = (int) ($req->query('id') ?? 0);
        $galat = null;
        if ($req->isMethod('post')) {
            try {
                $a = (string) ($req->post('aksi') ?? '');
                if ($a === 'baru') {
                    $nid = Komplain::buat(['sumber' => (string) ($req->post('sumber') ?? 'LANGSUNG'), 'nama' => (string) ($req->post('nama') ?? ''), 'isi' => (string) ($req->post('isi') ?? ''),
                        'kontak' => (string) ($req->post('kontak') ?? ''), 'poli' => (string) ($req->post('poli') ?? '') ?: null, 'kategori' => (string) ($req->post('kategori') ?? ''),
                        'prioritas' => (string) ($req->post('prioritas') ?? 'SEDANG'), 'oleh' => $u['nama']]);
                    if (mb_strlen(trim((string) ($req->post('nama') ?? ''))) < 2) Kueri::jalankan("UPDATE komplain SET nama = 'Anonim' WHERE id = ?", [$nid]);
                    Audit::catat($u['username'], 'KOMPLAIN_BARU', 'komplain', $nid);
                    session()->flash('flash', ['ok', 'Tiket komplain dibuat.']);
                    return redirect(url('staf/komplain?id=' . $nid));
                } elseif ($a === 'ubah') {
                    $pesan = Komplain::ubah($id, $req->post(), $u);
                    session()->flash('flash', ['ok', $pesan]);
                    return redirect(url('staf/komplain?id=' . $id));
                } else throw new GalatKabari(400, 'Aksi tidak dikenal.');
            } catch (GalatKabari $e) { $galat = $e->getMessage(); }
        }
        $poliList = array_column(Kueri::semua('SELECT nama FROM poli ORDER BY id'), 'nama');
        $pilihan = fn(array $opsi, ?string $sel) => implode('', array_map(fn($k, $v) => '<option value="' . e($k) . '"' . ((string) $sel === (string) $k ? ' selected' : '') . '>' . e($v) . '</option>', array_keys($opsi), $opsi));
        $tglJam = fn(?int $ms) => $ms ? Waktu::pendek(Waktu::tanggal($ms)) . ' ' . Waktu::jam($ms) : '—';
        if ($id) {
            $k = Kueri::satu('SELECT * FROM komplain WHERE id = ?', [$id]);
            if (!$k) return response()->view('staf.komplain-404', [], 404);
            $log = Kueri::semua('SELECT * FROM komplain_log WHERE komplain_id = ? ORDER BY id', [$id]);
            return view('staf.komplain-detail', compact('k', 'log', 'tglJam', 'galat', 'pilihan', 'u'));
        }
        $f = in_array($req->query('f'), ['terbuka', 'selesai', 'semua'], true) ? $req->query('f') : 'terbuka';
        $w = ['terbuka' => "status <> 'SELESAI'", 'selesai' => "status = 'SELESAI'", 'semua' => '1=1'][$f];
        $periode = Periode::baca($req->query(), true);
        $prm = $periode->ms();
        $w .= ' AND dibuat >= ? AND dibuat < ?';
        $q = mb_substr(trim((string) $req->query('q', '')), 0, 80);
        if ($q !== '') { [$wq, $pq] = Komplain::syaratCari($q); $w .= " AND $wq"; array_push($prm, ...$pq); }
        $kat = array_key_exists((string) $req->query('kategori', ''), Komplain::KATEGORI) ? (string) $req->query('kategori') : '';
        if ($kat !== '') { $w .= ' AND kategori = ?'; $prm[] = $kat; }
        $list = Kueri::semua("SELECT * FROM komplain WHERE $w ORDER BY (status = 'BARU' AND batas < ?) DESC, (status = 'SELESAI'), FIELD(prioritas,'TINGGI','SEDANG','RENDAH'), dibuat DESC LIMIT 200", [...$prm, Waktu::sekarang()]);
        $n = Kueri::satu("SELECT COALESCE(SUM(status = 'BARU'), 0) AS baru, COALESCE(SUM(status = 'DITANGANI'), 0) AS tangani, COALESCE(SUM(status = 'BARU' AND batas < ?), 0) AS lewat FROM komplain", [Waktu::sekarang()]);
        return view('staf.komplain', compact('f', 'periode', 'q', 'kat', 'list', 'n', 'tglJam', 'galat', 'pilihan', 'poliList'));
    }
}
