<?php

namespace App\Http\Controllers\Staf;

use App\Exceptions\GalatKabari;
use App\Http\Controllers\Controller;
use App\Services\Audit;
use App\Support\Kueri;
use Illuminate\Http\Request;

/**
 * Ganti kata sandi sendiri.
 */
class AkunController extends Controller
{
    // Ganti kata sandi sendiri (semua peran)
    public function akun(Request $req)
    {
        $u = $req->user();
        $galat = null;
        if ($req->isMethod('post')) {
            try {
                $row = Kueri::satu('SELECT * FROM users WHERE id = ?', [$u['id']]);
                if (!$row || !password_verify((string) ($req->post('lama') ?? ''), $row['password'])) throw new GalatKabari(400, 'Kata sandi saat ini salah.');
                $baru = (string) ($req->post('baru') ?? '');
                if (strlen($baru) < 8) throw new GalatKabari(400, 'Kata sandi baru minimal 8 karakter.');
                if ($baru !== (string) ($req->post('ulang') ?? '')) throw new GalatKabari(400, 'Konfirmasi kata sandi tidak sama.');
                Kueri::jalankan('UPDATE users SET password = ? WHERE id = ?', [password_hash($baru, PASSWORD_DEFAULT), $u['id']]);
                Audit::catat($u['username'], 'SANDI_DIGANTI', 'users', $u['id']);
                session()->flash('flash', ['ok', 'Kata sandi diperbarui.']);
                return redirect(url('staf/akun'));
            } catch (GalatKabari $e) { $galat = $e->getMessage(); }
        }
        return view('staf.akun', compact('u', 'galat'));
    }
}
