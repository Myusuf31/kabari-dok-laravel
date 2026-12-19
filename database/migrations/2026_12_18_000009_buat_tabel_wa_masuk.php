<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Id pesan WA asli yang sudah diproses, supaya satu balasan tidak diproses dua kali. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wa_masuk', function (Blueprint $table) {
            $table->string('pesan_id', 190)->primary();
            $table->bigInteger('dibuat');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wa_masuk');
    }
};
