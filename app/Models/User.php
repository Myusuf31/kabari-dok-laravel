<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** Akun staf. Masuk memakai username, bukan email. */
class User extends Authenticatable
{
    public $timestamps = false;

    protected $fillable = ['username', 'password', 'nama', 'role', 'poli_id', 'dokter_id'];

    protected $hidden = ['password'];

    protected $rememberTokenName = '';

    protected function casts(): array
    {
        return ['password' => 'hashed', 'poli_id' => 'integer', 'dokter_id' => 'integer'];
    }

    public function poli(): BelongsTo
    {
        return $this->belongsTo(Poli::class);
    }

    public function dokter(): BelongsTo
    {
        return $this->belongsTo(Dokter::class);
    }
}
