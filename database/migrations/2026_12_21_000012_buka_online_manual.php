<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sesi', function (Blueprint $table) {
            // 1 = Admin/Admisi membuka lagi pendaftaran online walau sudah masuk batas 3 jam sebelum praktik
            $table->boolean('buka_online')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('sesi', fn (Blueprint $table) => $table->dropColumn('buka_online'));
    }
};
