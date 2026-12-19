<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Dokter extends Model
{
    protected $table = 'dokter';

    public $timestamps = false;

    protected $guarded = ['id'];

    public function poli(): BelongsTo
    {
        return $this->belongsTo(Poli::class);
    }
}
