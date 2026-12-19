<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Penanda pasien yang mendaftar lewat formulir (online/loket), bukan pasien contoh. Dipakai pengaman WA asli pada mode demo. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pasien', fn (Blueprint $table) => $table->tinyInteger('daftar_sungguhan')->default(0));
    }

    public function down(): void
    {
        Schema::table('pasien', fn (Blueprint $table) => $table->dropColumn('daftar_sungguhan'));
    }
};
