<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cuti_dokter', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('dokter_id');
            $table->date('mulai');
            $table->date('selesai');
            $table->string('keterangan', 200)->nullable();      // catatan internal, tidak ditampilkan ke publik
            $table->string('oleh', 60)->nullable();
            $table->bigInteger('dibuat')->nullable();
            $table->index(['dokter_id', 'mulai', 'selesai'], 'cuti_rentang');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cuti_dokter');
    }
};
