<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cuti_dokter', function (Blueprint $table) {
            $table->bigInteger('diingatkan')->nullable();          // kapan WA pengingat H-3 dikirim ke dokter
        });
    }

    public function down(): void
    {
        Schema::table('cuti_dokter', fn (Blueprint $table) => $table->dropColumn('diingatkan'));
    }
};
