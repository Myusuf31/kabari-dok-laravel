<?php

use App\Services\KhanzaSimulasi;
use App\Support\Kueri;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pendaftaran membedakan pasien lama (nomor rekam medis + tanggal lahir) dan pasien baru.
 * Satu nomor WA boleh dipakai beberapa pasien (mis. orang tua mendaftarkan anak), jadi no_wa tidak lagi unik.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pasien', function (Blueprint $table) {
            $table->string('no_rm', 15)->nullable();
            $table->date('tgl_lahir')->nullable();
            $table->char('jk', 1)->nullable();
            $table->string('alamat', 200)->nullable();
            $table->unique('no_rm', 'pasien_no_rm');
            $table->dropUnique('no_wa');
            $table->index('no_wa', 'pasien_no_wa');
        });
        Schema::table('kunjungan', fn (Blueprint $table) => $table->string('jenis_pasien', 4)->nullable());   // LAMA | BARU
        // nama kolom mengikuti tabel pasien SIMRS Khanza
        Schema::table('khz_pasien', function (Blueprint $table) {
            $table->date('tgl_lahir')->nullable();
            $table->char('jk', 1)->nullable();
            $table->string('alamat', 200)->nullable();
            $table->char('kd_pj', 3)->nullable();
            $table->string('no_peserta', 25)->nullable();
        });
        if (config('kabari.demo_mode')) {
            foreach (['khz_reg_periksa', 'khz_pasien'] as $t) {
                Kueri::jalankan("UPDATE $t SET no_rkm_medis = LPAD(no_rkm_medis, 7, '0') WHERE CHAR_LENGTH(no_rkm_medis) < 7");
            }
            KhanzaSimulasi::isiPasienLama();
        }
    }

    public function down(): void
    {
        Schema::table('khz_pasien', fn (Blueprint $table) => $table->dropColumn(['tgl_lahir', 'jk', 'alamat', 'kd_pj', 'no_peserta']));
        Schema::table('kunjungan', fn (Blueprint $table) => $table->dropColumn('jenis_pasien'));
        Schema::table('pasien', function (Blueprint $table) {
            $table->dropUnique('pasien_no_rm');
            $table->dropColumn(['no_rm', 'tgl_lahir', 'jk', 'alamat']);
        });
    }
};
