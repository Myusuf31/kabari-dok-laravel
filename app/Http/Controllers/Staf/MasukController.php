<?php

namespace App\Http\Controllers\Staf;

use App\Exceptions\GalatKabari;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Akses;
use App\Services\Audit;
use App\Services\Wajah;
use App\Support\Kueri;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Masuk dan keluar staf. Setelah 8 kegagalan dari satu alamat IP dalam 10 menit, percobaan ditolak sementara.
 */
class MasukController extends Controller
{
    private const MAKS_GAGAL = 8;

    public function form(Request $req)
    {
        if ($u = $req->user()) {
            return redirect(url(Akses::beranda($u->role)));
        }

        return view('staf.login', ['galat' => null, 'next' => (string) $req->query('next', '')]);
    }

    public function masuk(Request $req)
    {
        $next = (string) $req->post('next', '');
        $galat = 'Nama pengguna atau kata sandi salah.';
        try {
            if ($u = $this->coba($req, (string) $req->post('username', ''), (string) $req->post('password', ''))) {
                // hanya izinkan kembali ke halaman staf di situs ini
                $aman = str_starts_with($next, $req->getBaseUrl().'/staf/') && ! str_contains($next, '//') && ! str_contains($next, '\\');

                return redirect($aman ? $next : url(Akses::beranda($u->role)));
            }
        } catch (GalatKabari $e) {
            $galat = $e->getMessage();
        }

        return view('staf.login', compact('galat', 'next'));
    }

    public function keluar(Request $req)
    {
        if ($u = $req->user()) {
            Audit::catat($u->username, 'LOGOUT', 'users', $u->id);
        }
        Auth::logout();
        $req->session()->invalidate();
        $req->session()->regenerateToken();

        return redirect(url('staf/login'));
    }

    /** Halaman masuk dokter (dituju tautan di WhatsApp). Sudah masuk → langsung ke dashboard. */
    public function formDokter(Request $req)
    {
        if ($u = $req->user()) {
            return redirect(url(Akses::beranda($u->role)));
        }

        return view('staf.masuk-dokter');
    }

    public function masukWajah(Request $req)
    {
        try {
            $this->batasiPercobaan($req);
            $dokterId = Wajah::kenali($req->input('ciri'));
            $u = $dokterId ? User::where('role', 'DOKTER')->where('dokter_id', $dokterId)->orderBy('id')->first() : null;
            if (! $u) {
                $this->catatGagal($req, '(wajah)');
                throw new GalatKabari(401, 'Wajah belum dikenali. Coba lagi dengan cahaya lebih terang, atau gunakan kata sandi.');
            }
            $this->selesaiMasuk($req, $u, 'wajah');

            return response()->json(['ok' => true, 'nama' => $u->nama, 'tujuan' => url(Akses::beranda($u->role))]);
        } catch (GalatKabari $e) {
            return response()->json(['error' => $e->getMessage()], $e->status);
        }
    }

    /** Memakai jam nyata, bukan jam demo. Berlaku bersama untuk sandi dan wajah. */
    private function batasiPercobaan(Request $req): void
    {
        $gagal = (int) Kueri::nilai("SELECT COUNT(*) FROM audit_log WHERE aksi = 'LOGIN_GAGAL' AND aktor = ? AND at > ?", ['IP:'.$req->ip(), (int) (microtime(true) * 1000) - 600000]);
        if ($gagal >= self::MAKS_GAGAL) {
            throw new GalatKabari(429, 'Terlalu banyak percobaan. Coba lagi dalam beberapa menit.');
        }
    }

    private function catatGagal(Request $req, string $username): void
    {
        Kueri::jalankan('INSERT INTO audit_log (aktor, aksi, entitas, entitas_id, data, at) VALUES (?, ?, ?, ?, ?, ?)',
            ['IP:'.$req->ip(), 'LOGIN_GAGAL', 'users', null, json_encode(['username' => mb_substr($username, 0, 40)]), (int) (microtime(true) * 1000)]);
    }

    private function selesaiMasuk(Request $req, User $u, string $cara): void
    {
        Auth::login($u);
        $req->session()->regenerate();
        session(['masuk_pada' => time()]);
        Audit::catat($u->username, 'LOGIN', 'users', $u->id, ['cara' => $cara]);
    }

    private function coba(Request $req, string $username, string $sandi): ?User
    {
        $this->batasiPercobaan($req);
        $u = User::where('username', trim($username))->first();
        if (! $u || ! Hash::check($sandi, $u->password)) {
            $this->catatGagal($req, $username);

            return null;
        }
        $this->selesaiMasuk($req, $u, 'sandi');

        return $u;
    }
}
