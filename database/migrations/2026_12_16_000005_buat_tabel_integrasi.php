<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('simrs_log', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('jenis', 24)->nullable();
            $table->text('ringkas')->nullable();
            $table->string('oleh', 60)->nullable();
            $table->string('hasil', 8)->nullable();
            $table->bigInteger('dibuat')->nullable();
            $table->index('dibuat', 'k_dibuat');
        });

        Schema::create('satusehat_log', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('lingkungan', 12)->nullable();
            $table->string('resource', 24)->nullable();
            $table->string('method', 6)->nullable();
            $table->integer('http')->nullable();
            $table->string('hasil', 6)->nullable();
            $table->text('ringkas')->nullable();
            $table->string('resource_id', 64)->nullable();
            $table->bigInteger('dibuat')->nullable();
            $table->index('dibuat', 'k_dibuat');
        });

        Schema::create('khz_poliklinik', function (Blueprint $table) {
            $table->string('kd_poli', 5);
            $table->string('nm_poli', 50)->nullable();
            $table->double('registrasi')->default(0);
            $table->enum('status', ['0', '1'])->default('1');
            $table->primary('kd_poli');
        });

        Schema::create('khz_dokter', function (Blueprint $table) {
            $table->string('kd_dokter', 20);
            $table->string('nm_dokter', 160)->nullable();
            $table->enum('jk', ['L', 'P'])->nullable();
            $table->string('no_telp', 20)->nullable();
            $table->enum('status', ['0', '1'])->default('1');
            $table->primary('kd_dokter');
        });

        Schema::create('khz_jadwal', function (Blueprint $table) {
            $table->string('kd_dokter', 20);
            $table->enum('hari_kerja', ['SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT', 'SABTU', 'AKHAD']);
            $table->time('jam_mulai');
            $table->time('jam_selesai')->nullable();
            $table->string('kd_poli', 5)->nullable();
            $table->integer('kuota')->default(0);
            $table->primary(['kd_dokter', 'hari_kerja', 'jam_mulai']);
        });

        Schema::create('khz_izin_dokter', function (Blueprint $table) {
            $table->integer('id', true);
            $table->date('tanggal')->nullable();
            $table->string('kd_dokter', 20)->nullable();
            $table->enum('jenis', ['BATAL', 'TERLAMBAT'])->nullable();
            $table->integer('menit')->default(0);
            $table->string('keterangan', 200)->nullable();
            $table->dateTime('dibuat')->nullable();
        });

        Schema::create('khz_pasien', function (Blueprint $table) {
            $table->string('no_rkm_medis', 15);
            $table->string('nm_pasien', 60)->nullable();
            $table->string('no_ktp', 20)->nullable();
            $table->string('no_tlp', 40)->nullable();
            $table->primary('no_rkm_medis');
        });

        Schema::create('khz_reg_periksa', function (Blueprint $table) {
            $table->string('no_rawat', 17);
            $table->string('no_reg', 8)->nullable();
            $table->date('tgl_registrasi')->nullable();
            $table->time('jam_reg')->nullable();
            $table->string('kd_dokter', 20)->nullable();
            $table->string('no_rkm_medis', 15)->nullable();
            $table->string('kd_poli', 5)->nullable();
            $table->string('stts', 20)->default('Belum');
            $table->string('status_lanjut', 10)->default('Ralan');
            $table->char('kd_pj', 3)->default('UMU');
            $table->tinyInteger('setuju_wa')->default(0);
            $table->primary('no_rawat');
            $table->index('tgl_registrasi', 'k_tgl');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('khz_reg_periksa');
        Schema::dropIfExists('khz_pasien');
        Schema::dropIfExists('khz_izin_dokter');
        Schema::dropIfExists('khz_jadwal');
        Schema::dropIfExists('khz_dokter');
        Schema::dropIfExists('khz_poliklinik');
        Schema::dropIfExists('satusehat_log');
        Schema::dropIfExists('simrs_log');
    }
};
