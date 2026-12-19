<?php

namespace App\Exceptions;

use Illuminate\Http\Request;
use RuntimeException;

/**
 * Galat yang pesannya aman ditampilkan ke pengguna (mis. "Sesi praktik tidak ditemukan.") beserta kode HTTP-nya.
 */
class GalatKabari extends RuntimeException
{
    public function __construct(public int $status, string $pesan)
    {
        parent::__construct($pesan);
    }

    public function report(): bool
    {
        return true;        // galat wajar dari pengguna: tidak perlu masuk log
    }

    public function render(Request $request)
    {
        if ($request->is('api/*')) {
            return response()->json(['error' => $this->getMessage()], $this->status);
        }
        abort($this->status, $this->getMessage());
    }
}
