<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Poli extends Model
{
    protected $table = 'poli';

    public $timestamps = false;

    protected $guarded = ['id'];

    public function dokter(): HasMany
    {
        return $this->hasMany(Dokter::class);
    }
}
