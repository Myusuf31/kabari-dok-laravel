<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wa_sim', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('wa_id', 60)->nullable();
            $table->string('phone', 20)->nullable();
            $table->char('arah', 3)->nullable();
            $table->text('teks')->nullable();
            $table->text('tombol')->nullable();
            $table->string('status', 16)->nullable();
            $table->integer('notif_id')->nullable();
            $table->bigInteger('at')->nullable();
            $table->index('phone', 'k_phone');
            $table->unique('wa_id', 'wa_id');
        });

        Schema::create('wa_gateway_log', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('arah', 4)->nullable();
            $table->string('phone', 24)->nullable();
            $table->integer('notif_id')->nullable();
            $table->integer('http')->nullable();
            $table->string('hasil', 6)->nullable();
            $table->text('ringkas')->nullable();
            $table->bigInteger('dibuat')->nullable();
            $table->index('dibuat', 'k_dibuat');
        });

        Schema::create('chat_thread', function (Blueprint $table) {
            $table->integer('id', true);
            $table->char('token', 32)->nullable();
            $table->string('nama', 80)->nullable();
            $table->string('kontak', 30)->nullable();
            $table->string('kategori', 16)->nullable();
            $table->string('status', 8)->default('OPEN');
            $table->char('ip_hash', 16)->nullable();
            $table->bigInteger('dibuat')->nullable();
            $table->bigInteger('terakhir')->nullable();
            $table->integer('belum_staf')->default(0);
            $table->integer('belum_pasien')->default(0);
            $table->index(['status', 'terakhir'], 'k_status');
            $table->unique('token', 'token');
        });

        Schema::create('chat_pesan', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('thread_id')->nullable();
            $table->string('dari', 8)->nullable();
            $table->string('oleh', 80)->nullable();
            $table->text('isi')->nullable();
            $table->bigInteger('dibuat')->nullable();
            $table->index(['thread_id', 'id'], 'k_thread');
            $table->foreign('thread_id', 'chat_pesan_ibfk_1')->references('id')->on('chat_thread')->cascadeOnDelete();
        });

        Schema::create('testimoni', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('kunjungan_id')->nullable();
            $table->string('nama', 80)->nullable();
            $table->string('poli', 80)->nullable();
            $table->tinyInteger('skor')->nullable();
            $table->text('komentar')->nullable();
            $table->string('status', 12)->default('MENUNGGU');
            $table->tinyInteger('contoh')->default(0);
            $table->bigInteger('dibuat')->nullable();
            $table->unique('kunjungan_id', 'kunjungan_id');
            $table->index(['status', 'dibuat'], 'k_status');
        });

        Schema::create('komplain', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('kode', 12)->nullable();
            $table->string('sumber', 12)->nullable();
            $table->integer('ref_id')->nullable();
            $table->integer('kunjungan_id')->nullable();
            $table->string('nama', 80)->nullable();
            $table->string('kontak', 20)->nullable();
            $table->string('poli', 80)->nullable();
            $table->string('kategori', 20)->nullable();
            $table->text('isi')->nullable();
            $table->tinyInteger('skor')->nullable();
            $table->string('prioritas', 8)->default('SEDANG');
            $table->string('status', 12)->default('BARU');
            $table->string('pic', 80)->nullable();
            $table->string('unit', 40)->nullable();
            $table->bigInteger('batas')->nullable();
            $table->text('resolusi')->nullable();
            $table->bigInteger('dibuat')->nullable();
            $table->bigInteger('ditangani')->nullable();
            $table->bigInteger('selesai')->nullable();
            $table->tinyInteger('contoh')->default(0);
            $table->unique('kode', 'kode');
            $table->index('dibuat', 'k_dibuat');
            $table->index(['status', 'batas'], 'k_status');
        });

        Schema::create('komplain_log', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('komplain_id')->nullable();
            $table->string('oleh', 80)->nullable();
            $table->string('aksi', 20)->nullable();
            $table->text('catatan')->nullable();
            $table->bigInteger('dibuat')->nullable();
            $table->index(['komplain_id', 'id'], 'k_k');
        });

        Schema::create('pesan_internal', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('dari_user')->nullable();
            $table->string('dari_nama', 120)->nullable();
            $table->string('dari_role', 16)->nullable();
            $table->string('tujuan', 16)->nullable();
            $table->integer('poli_id')->nullable();
            $table->tinyInteger('penting')->default(0);
            $table->text('isi')->nullable();
            $table->bigInteger('dibuat')->nullable();
            $table->index('dibuat', 'k_dibuat');
        });

        Schema::create('pesan_baca', function (Blueprint $table) {
            $table->integer('pesan_id');
            $table->integer('user_id');
            $table->bigInteger('dibaca')->nullable();
            $table->primary(['pesan_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesan_baca');
        Schema::dropIfExists('pesan_internal');
        Schema::dropIfExists('komplain_log');
        Schema::dropIfExists('komplain');
        Schema::dropIfExists('testimoni');
        Schema::dropIfExists('chat_pesan');
        Schema::dropIfExists('chat_thread');
        Schema::dropIfExists('wa_gateway_log');
        Schema::dropIfExists('wa_sim');
    }
};
