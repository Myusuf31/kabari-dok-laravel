<?php

namespace App\Http\Controllers\Staf;

use App\Exceptions\GalatKabari;
use App\Http\Controllers\Controller;
use App\Services\Akses;
use App\Services\Audit;
use App\Support\Kueri;
use Illuminate\Http\Request;

/**
 * Kelola akun staf (Admin).
 */
class KelolaAkunController extends Controller
{
    public function kelolaAkun(Request $req)
    {
        $u = $req->user();
        $polis = Kueri::semua('SELECT id, nama FROM poli ORDER BY id');
        $dokters = Kueri::semua('SELECT id, nama FROM dokter WHERE aktif = 1 ORDER BY nama');
        $id = (int) ($req->input('id', 0));
        $tambah = $req->has('baru') || (($req->post('aksi') ?? '') === 'simpan' && !$id);
        $edit = $id ? Kueri::satu('SELECT * FROM users WHERE id = ?', [$id]) : null;
        $galat = null;
        $f = $edit ?: ['username' => '', 'nama' => '', 'role' => 'ADMISI', 'poli_id' => null, 'dokter_id' => null];
        if ($req->isMethod('post')) {
            try {
                $aksi = (string) ($req->post('aksi') ?? '');
                if ($aksi === 'hapus') {
                    $t = Kueri::satu('SELECT * FROM users WHERE id = ?', [$id]);
                    if (!$t) throw new GalatKabari(404, 'Akun tidak ditemukan.');
                    if ((int) $t['id'] === (int) $u['id']) throw new GalatKabari(409, 'Anda tidak bisa menghapus akun yang sedang dipakai.');
                    if ($t['role'] === 'ADMIN' && (int) Kueri::nilai("SELECT COUNT(*) FROM users WHERE role = 'ADMIN'") <= 1) throw new GalatKabari(409, 'Harus tersisa minimal satu akun Admin.');
                    Kueri::jalankan('DELETE FROM users WHERE id = ?', [$id]);
                    Audit::catat($u['username'], 'AKUN_HAPUS', 'users', $id, ['username' => $t['username']]);
                    session()->flash('flash', ['ok', 'Akun ' . $t['username'] . ' dihapus.']);
                    return redirect(url('staf/kelola_akun'));
                }
                $f = ['username' => strtolower(trim((string) ($req->post('username') ?? ''))), 'nama' => trim((string) ($req->post('nama') ?? '')), 'role' => (string) ($req->post('role') ?? ''),
                    'poli_id' => (int) ($req->post('poli_id') ?? 0) ?: null, 'dokter_id' => (int) ($req->post('dokter_id') ?? 0) ?: null];
                $sandi = (string) ($req->post('password') ?? '');
                if (!preg_match('/^[a-z0-9._-]{3,40}$/', $f['username'])) throw new GalatKabari(400, 'Nama pengguna 3–40 karakter: huruf kecil, angka, titik, minus, garis bawah.');
                if (mb_strlen($f['nama']) < 3 || mb_strlen($f['nama']) > 120) throw new GalatKabari(400, 'Nama 3–120 karakter.');
                if (!isset(Akses::NAMA_PERAN[$f['role']])) throw new GalatKabari(400, 'Pilih peran.');
                if ($f['role'] === 'PERAWAT_POLI') { if (!$f['poli_id'] || !Kueri::nilai('SELECT 1 FROM poli WHERE id = ?', [$f['poli_id']])) throw new GalatKabari(400, 'Perawat poli harus dikaitkan dengan satu klinik.'); } else $f['poli_id'] = $f['role'] === 'DOKTER' ? $f['poli_id'] : null;
                if ($f['role'] === 'DOKTER') { if (!$f['dokter_id'] || !Kueri::nilai('SELECT 1 FROM dokter WHERE id = ?', [$f['dokter_id']])) throw new GalatKabari(400, 'Akun dokter harus dikaitkan dengan satu dokter.'); $f['poli_id'] = (int) Kueri::nilai('SELECT poli_id FROM dokter WHERE id = ?', [$f['dokter_id']]); } else $f['dokter_id'] = null;
                if (Kueri::nilai('SELECT 1 FROM users WHERE username = ? AND id <> ?', [$f['username'], $id])) throw new GalatKabari(400, 'Nama pengguna itu sudah dipakai.');
                if (!$id && strlen($sandi) < 8) throw new GalatKabari(400, 'Kata sandi minimal 8 karakter.');
                if ($id && $sandi !== '' && strlen($sandi) < 8) throw new GalatKabari(400, 'Kata sandi baru minimal 8 karakter (kosongkan bila tidak diganti).');
                if ($id && $edit['role'] === 'ADMIN' && $f['role'] !== 'ADMIN' && (int) Kueri::nilai("SELECT COUNT(*) FROM users WHERE role = 'ADMIN'") <= 1) throw new GalatKabari(409, 'Harus tersisa minimal satu akun Admin.');
                if ($id) {
                    Kueri::jalankan('UPDATE users SET username = ?, nama = ?, role = ?, poli_id = ?, dokter_id = ? WHERE id = ?', [$f['username'], $f['nama'], $f['role'], $f['poli_id'], $f['dokter_id'], $id]);
                    if ($sandi !== '') Kueri::jalankan('UPDATE users SET password = ? WHERE id = ?', [password_hash($sandi, PASSWORD_DEFAULT), $id]);
                } else {
                    $id = Kueri::jalankan('INSERT INTO users (username, password, nama, role, poli_id, dokter_id) VALUES (?, ?, ?, ?, ?, ?)', [$f['username'], password_hash($sandi, PASSWORD_DEFAULT), $f['nama'], $f['role'], $f['poli_id'], $f['dokter_id']]);
                }
                Audit::catat($u['username'], $edit ? 'AKUN_UBAH' : 'AKUN_TAMBAH', 'users', $id, ['username' => $f['username'], 'role' => $f['role'], 'sandi_diganti' => $sandi !== '']);
                session()->flash('flash', ['ok', 'Akun ' . $f['username'] . ' disimpan.']);
                return redirect(url('staf/kelola_akun'));
            } catch (GalatKabari $e) { $galat = $e->getMessage(); $tambah = !$id; }
        }
        $form = $tambah || $edit;
        $users = Kueri::semua('SELECT u.*, p.nama AS poli, d.nama AS dokter, EXISTS (SELECT 1 FROM wajah_dokter w WHERE w.dokter_id = u.dokter_id) AS wajah FROM users u LEFT JOIN poli p ON p.id = u.poli_id LEFT JOIN dokter d ON d.id = u.dokter_id ORDER BY FIELD(u.role, "ADMIN", "ADMISI", "PERAWAT_POLI", "DOKTER", "HUMAS"), u.username');
        return view('staf.kelola-akun', compact('form', 'galat', 'id', 'edit', 'f', 'polis', 'dokters', 'users', 'u'));
    }
}
