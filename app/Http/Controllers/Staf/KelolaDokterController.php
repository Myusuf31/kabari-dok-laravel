<?php

namespace App\Http\Controllers\Staf;

use App\Exceptions\GalatKabari;
use App\Http\Controllers\Controller;
use App\Services\Audit;
use App\Services\CutiDokter;
use App\Services\KelolaDokter;
use App\Services\Publik;
use App\Support\Kueri;
use App\Support\Teks;
use App\Support\Waktu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Kelola dokter, jadwal mingguan, dan foto (Admin).
 */
class KelolaDokterController extends Controller
{
    public function daftar(Request $req)
    {
        $u = $req->user();
        $dokter = Kueri::semua('SELECT d.*, p.nama AS poli FROM dokter d JOIN poli p ON p.id = d.poli_id ORDER BY d.aktif DESC, p.id, d.id');
        $hari = [];
        foreach (Kueri::semua('SELECT dokter_id, hari FROM jadwal GROUP BY dokter_id, hari') as $j) $hari[(int) $j['dokter_id']][(int) $j['hari']] = true;
        $cuti = [];
        foreach (CutiDokter::daftar() as $c) $cuti[(int) $c['dokter_id']] ??= CutiDokter::rentang($c['mulai'], $c['selesai']);
        return view('staf.kelola-dokter', compact('dokter', 'hari', 'cuti', 'u'));
    }

    public function form(Request $req)
    {
        $u = $req->user();
        $id = (int) ($req->input('id', 0));
        $d = $id ? Kueri::satu('SELECT * FROM dokter WHERE id = ?', [$id]) : null;
        if ($id && !$d) { session()->flash('flash', ['err', 'Dokter tidak ditemukan.']); return redirect(url('staf/kelola_dokter')); }
        $polis = Kueri::semua('SELECT id, nama FROM poli ORDER BY id');
        $galat = null;
        $jadwalTeks = [];
        if ($d) foreach (Publik::jadwalMingguan((int) $d['id']) as $h => $r) $jadwalTeks[$h] = str_replace('–', '-', implode(', ', $r));
        $f = $d ?: ['nama' => '', 'poli_id' => $polis[0]['id'] ?? 0, 'spesialis' => '', 'no_wa' => '', 'avg_min' => 10, 'profil' => '', 'aktif' => 1, 'slug' => '', 'kode_simrs' => ''];
        if ($req->isMethod('post')) {
            $f = ['nama' => trim((string) ($req->post('nama') ?? '')), 'poli_id' => (int) ($req->post('poli_id') ?? 0), 'spesialis' => trim((string) ($req->post('spesialis') ?? '')), 'no_wa' => trim((string) ($req->post('no_wa') ?? '')),
                'avg_min' => (float) str_replace(',', '.', (string) ($req->post('avg_min') ?? '10')), 'profil' => trim((string) ($req->post('profil') ?? '')), 'aktif' => !empty($req->post('aktif')) ? 1 : 0, 'slug' => $d['slug'] ?? '',
                'kode_simrs' => trim((string) ($req->post('kode_simrs') ?? ''))];
            $jadwalTeks = [];
            foreach (KelolaDokter::URUT_HARI as $h) $jadwalTeks[$h] = (string) ($req->input('jam')[$h] ?? '');
            try {
                if (mb_strlen($f['nama']) < 3 || mb_strlen($f['nama']) > 160) throw new GalatKabari(400, 'Nama dokter 3–160 karakter.');
                if (!Kueri::nilai('SELECT 1 FROM poli WHERE id = ?', [$f['poli_id']])) throw new GalatKabari(400, 'Pilih klinik.');
                if ($f['spesialis'] === '') $f['spesialis'] = (string) Kueri::nilai('SELECT nama FROM poli WHERE id = ?', [$f['poli_id']]);
                $wa = Teks::normWa($f['no_wa']);
                if (strlen($wa) < 10 || strlen($wa) > 15) throw new GalatKabari(400, 'Nomor WhatsApp dokter tidak valid (contoh 081234567890).');
                if (Kueri::nilai('SELECT 1 FROM dokter WHERE no_wa = ? AND id <> ?', [$wa, $id])) throw new GalatKabari(400, 'Nomor WhatsApp itu sudah dipakai dokter lain.');
                if ($f['avg_min'] < 3 || $f['avg_min'] > 120) throw new GalatKabari(400, 'Lama layanan per pasien 3–120 menit.');
                if (mb_strlen($f['profil']) > 1500) throw new GalatKabari(400, 'Profil maksimal 1500 karakter.');
                if (mb_strlen($f['kode_simrs']) > 30) throw new GalatKabari(400, 'Kode SIMRS maksimal 30 karakter.');
                if ($f['kode_simrs'] !== '' && Kueri::nilai('SELECT 1 FROM dokter WHERE kode_simrs = ? AND id <> ?', [$f['kode_simrs'], $id])) throw new GalatKabari(400, 'Kode SIMRS itu sudah dipakai dokter lain.');
                foreach (KelolaDokter::URUT_HARI as $h) KelolaDokter::bacaJam($jadwalTeks[$h], Waktu::HARI[$h]);          // validasi sebelum menyimpan apa pun
                $slug = $d['slug'] ?? KelolaDokter::slugUnik($f['nama']);
                $foto = $req->file('foto');
                DB::beginTransaction();
                try {
                    if ($d) { Kueri::jalankan('UPDATE dokter SET nama = ?, poli_id = ?, spesialis = ?, no_wa = ?, avg_min = ?, profil = ?, aktif = ?, kode_simrs = ? WHERE id = ?',
                        [$f['nama'], $f['poli_id'], $f['spesialis'], $wa, $f['avg_min'], $f['profil'] ?: null, $f['aktif'], $f['kode_simrs'] ?: null, $id]); }
                    else { $id = Kueri::jalankan('INSERT INTO dokter (nama, slug, spesialis, poli_id, no_wa, avg_min, profil, aktif, kode_simrs) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                        [$f['nama'], $slug, $f['spesialis'], $f['poli_id'], $wa, $f['avg_min'], $f['profil'] ?: null, $f['aktif'], $f['kode_simrs'] ?: null]); }
                    Kueri::jalankan('UPDATE sesi SET poli_id = ? WHERE dokter_id = ? AND tanggal >= ?', [$f['poli_id'], $id, Waktu::tanggal(Waktu::sekarang())]);
                    KelolaDokter::simpanJadwal($id, $jadwalTeks);
                    DB::commit();
                } catch (Throwable $e) { if (DB::transactionLevel() > 0) DB::rollBack(); throw $e; }
                if (!empty($req->post('hapus_foto'))) KelolaDokter::hapusGambar('dokter', $slug);
                KelolaDokter::simpanGambar($foto, 'dokter', $slug);
                $s = KelolaDokter::sinkronSesi($id);
                Audit::catat($u['username'], $d ? 'DOKTER_UBAH' : 'DOKTER_TAMBAH', 'dokter', $id, ['nama' => $f['nama']]);
                $pesan = ($d ? 'Data dokter diperbarui.' : 'Dokter ditambahkan.') . " Sesi mendatang diselaraskan ({$s['dihapus']} sesi kosong dihapus).";
                if ($s['berpasien_tidak_cocok']) $pesan .= " Perhatian: {$s['berpasien_tidak_cocok']} sesi berpasien tidak lagi sesuai jadwal baru — batalkan/ubah manual dari Ringkasan agar pasien dikabari.";
                session()->flash('flash', ['ok', $pesan]);
                return redirect(url('staf/kelola_dokter'));
            } catch (GalatKabari $e) { $galat = $e->getMessage(); }
        }
        $fotoUrl = $d ? Publik::fotoUrl($d) : null;
        return view('staf.kelola-dokter-form', compact('d', 'galat', 'id', 'f', 'polis', 'fotoUrl', 'jadwalTeks', 'u'));
    }
}
