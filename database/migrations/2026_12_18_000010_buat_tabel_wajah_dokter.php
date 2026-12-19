<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wajah_dokter', function (Blueprint $table) {
            $table->integer('dokter_id')->primary();
            $table->longText('ciri');                    // deretan angka ciri wajah, terenkripsi APP_KEY; foto tidak pernah disimpan
            $table->string('oleh', 60)->nullable();
            $table->bigInteger('dibuat')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wajah_dokter');
    }
};
