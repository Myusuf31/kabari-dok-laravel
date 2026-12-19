<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('poli', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('kode', 8)->nullable();
            $table->string('nama', 80)->nullable();
            $table->string('kode_simrs', 30)->nullable();
            $table->unique('kode', 'kode');
        });

        Schema::create('dokter', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('nama', 160)->nullable();
            $table->string('slug', 80)->nullable();
            $table->string('spesialis', 120)->nullable();
            $table->integer('poli_id')->nullable();
            $table->string('no_wa', 20)->nullable();
            $table->double('avg_min')->default(10);
            $table->text('profil')->nullable();
            $table->tinyInteger('aktif')->default(1);
            $table->string('kode_simrs', 30)->nullable();
            $table->unique('no_wa', 'no_wa');
            $table->index('poli_id', 'poli_id');
            $table->foreign('poli_id', 'dokter_ibfk_1')->references('id')->on('poli');
        });

        Schema::create('jadwal', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('dokter_id')->nullable();
            $table->tinyInteger('hari')->nullable();
            $table->char('jam_mulai', 5)->nullable();
            $table->char('jam_selesai', 5)->nullable();
            $table->index('dokter_id', 'dokter_id');
            $table->foreign('dokter_id', 'jadwal_ibfk_1')->references('id')->on('dokter');
        });

        Schema::create('users', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('username', 40)->nullable();
            $table->string('password', 255)->nullable();
            $table->string('nama', 120)->nullable();
            $table->string('role', 16)->nullable();
            $table->integer('poli_id')->nullable();
            $table->integer('dokter_id')->nullable();
            $table->unique('username', 'username');
        });

        Schema::create('pengaturan', function (Blueprint $table) {
            $table->string('kunci', 40);
            $table->text('nilai')->nullable();
            $table->primary('kunci');
        });

        Schema::create('clock', function (Blueprint $table) {
            $table->integer('id');
            $table->bigInteger('offset_ms')->default(0);
            $table->primary('id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clock');
        Schema::dropIfExists('pengaturan');
        Schema::dropIfExists('users');
        Schema::dropIfExists('jadwal');
        Schema::dropIfExists('dokter');
        Schema::dropIfExists('poli');
    }
};
