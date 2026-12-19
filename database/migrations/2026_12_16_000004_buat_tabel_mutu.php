<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutu_contoh', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('dokter_id')->nullable();
            $table->integer('poli_id')->nullable();
            $table->date('tanggal')->nullable();
            $table->char('jam_mulai', 5)->nullable();
            $table->integer('pasien')->default(0);
            $table->tinyInteger('dikirimi')->default(1);
            $table->tinyInteger('dijawab_sendiri')->default(1);
            $table->integer('menit_respons')->nullable();
            $table->tinyInteger('lupa')->default(0);
            $table->tinyInteger('terlambat')->default(0);
            $table->integer('delay')->default(0);
            $table->tinyInteger('batal')->default(0);
            $table->tinyInteger('batal_mendadak')->default(0);
            $table->index('dokter_id', 'k_dokter');
            $table->index('tanggal', 'k_tgl');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutu_contoh');
    }
};
