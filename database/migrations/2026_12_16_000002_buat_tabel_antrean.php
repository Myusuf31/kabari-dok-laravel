<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pasien', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('nama', 120)->nullable();
            $table->string('no_wa', 20)->nullable();
            $table->tinyInteger('consent')->nullable();
            $table->bigInteger('consent_at')->nullable();
            $table->unique('no_wa', 'no_wa');
        });

        Schema::create('sesi', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('dokter_id')->nullable();
            $table->integer('poli_id')->nullable();
            $table->date('tanggal')->nullable();
            $table->char('jam_mulai', 5)->nullable();
            $table->char('jam_selesai', 5)->nullable();
            $table->string('status', 24)->default('TERJADWAL');
            $table->integer('delay')->default(0);
            $table->tinyInteger('tutup')->default(0);
            $table->bigInteger('konfirmasi_deadline')->nullable();
            $table->tinyInteger('eskalasi')->default(0);
            $table->integer('sedang_dilayani')->nullable();
            $table->index(['tanggal', 'poli_id'], 'k_tgl');
            $table->unique(['dokter_id', 'tanggal', 'jam_mulai'], 'u_sesi');
            $table->foreign('dokter_id', 'sesi_ibfk_1')->references('id')->on('dokter');
        });

        Schema::create('kunjungan', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('kode', 8)->nullable();
            $table->integer('sesi_id')->nullable();
            $table->integer('pasien_id')->nullable();
            $table->string('sumber', 10)->nullable();
            $table->integer('nomor')->nullable();
            $table->string('label', 12)->nullable();
            $table->string('status', 16)->default('TERDAFTAR');
            $table->bigInteger('estimasi')->nullable();
            $table->string('respons', 16)->nullable();
            $table->bigInteger('mulai')->nullable();
            $table->bigInteger('selesai')->nullable();
            $table->integer('pindah_ke')->nullable();
            $table->bigInteger('dibuat')->nullable();
            $table->string('jenis_bayar', 8)->default('UMUM');
            $table->string('no_bpjs', 20)->nullable();
            $table->string('bpjs_status', 24)->nullable();
            $table->string('ref_simrs', 30)->nullable();
            $table->unique('kode', 'kode');
            $table->index(['sesi_id', 'status'], 'k_status');
            $table->index('pasien_id', 'pasien_id');
            $table->unique(['sesi_id', 'nomor'], 'u_antre');
            $table->unique('ref_simrs', 'u_ref_simrs');
            $table->foreign('sesi_id', 'kunjungan_ibfk_1')->references('id')->on('sesi');
            $table->foreign('pasien_id', 'kunjungan_ibfk_2')->references('id')->on('pasien');
        });

        Schema::create('perubahan', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('sesi_id')->nullable();
            $table->string('jenis', 24)->nullable();
            $table->string('sumber', 24)->nullable();
            $table->string('oleh', 60)->nullable();
            $table->text('payload')->nullable();
            $table->bigInteger('dibuat')->nullable();
        });

        Schema::create('notif', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('event_id')->nullable();
            $table->integer('sesi_id')->nullable();
            $table->integer('kunjungan_id')->nullable();
            $table->string('tujuan_tipe', 8)->nullable();
            $table->string('no_wa', 20)->nullable();
            $table->string('template', 40)->nullable();
            $table->text('isi')->nullable();
            $table->text('tombol')->nullable();
            $table->string('wa_id', 60)->nullable();
            $table->string('status', 16)->default('ANTRE');
            $table->bigInteger('dibuat')->nullable();
            $table->bigInteger('terkirim')->nullable();
            $table->bigInteger('diterima')->nullable();
            $table->bigInteger('dibaca')->nullable();
            $table->bigInteger('dibalas')->nullable();
            $table->bigInteger('gagal')->nullable();
            $table->string('respons', 24)->nullable();
            $table->bigInteger('batas')->nullable();
            $table->text('catatan')->nullable();
            $table->string('oleh', 60)->nullable();
            $table->index('event_id', 'k_event');
            $table->index(['status', 'batas'], 'k_status');
            $table->index('wa_id', 'k_wa');
        });

        Schema::create('reschedule_token', function (Blueprint $table) {
            $table->char('token', 32);
            $table->integer('kunjungan_id')->nullable();
            $table->bigInteger('exp')->nullable();
            $table->bigInteger('dipakai')->nullable();
            $table->primary('token');
        });

        Schema::create('alert_staf', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('role', 16)->nullable();
            $table->integer('poli_id')->nullable();
            $table->string('jenis', 24)->nullable();
            $table->text('pesan')->nullable();
            $table->string('ref', 40)->nullable();
            $table->tinyInteger('dibaca')->default(0);
            $table->bigInteger('dibuat')->nullable();
        });

        Schema::create('audit_log', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('aktor', 60)->nullable();
            $table->string('aksi', 40)->nullable();
            $table->string('entitas', 20)->nullable();
            $table->integer('entitas_id')->nullable();
            $table->text('data')->nullable();
            $table->bigInteger('at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_log');
        Schema::dropIfExists('alert_staf');
        Schema::dropIfExists('reschedule_token');
        Schema::dropIfExists('notif');
        Schema::dropIfExists('perubahan');
        Schema::dropIfExists('kunjungan');
        Schema::dropIfExists('sesi');
        Schema::dropIfExists('pasien');
    }
};
