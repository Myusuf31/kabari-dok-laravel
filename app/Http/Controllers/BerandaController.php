<?php

namespace App\Http\Controllers;

use App\Services\Publik;
use App\Support\Kueri;
use Illuminate\Http\Request;

/**
 * Halaman publik: beranda, direktori dokter, pantau poli, kesiapan integrasi.
 */
class BerandaController extends Controller
{
    public function beranda(Request $req)
    {
        // Ganti gambar hero dengan foto RS sendiri: simpan sebagai assets/img/hero.jpg (atau .webp/.png)
        $hero = url('assets/img/health/staff-10.webp');
        foreach (['jpg', 'jpeg', 'webp', 'png'] as $e) if (is_file(public_path() . '/assets/img/hero.' . $e)) { $hero = url('assets/img/hero.' . $e); break; }
        return view('publik.beranda', compact('hero'));
    }

    // Buat Janji = direktori dokter per klinik. ?poli=<id> (atau ?id=) memilih klinik di penyaring.
    public function poli(Request $req)
    {
        $awal = (string) (int) ($req->query('poli') ?? $req->query('id') ?? 0);
        return view('publik.poli', compact('awal'));
    }

    public function dokter(Request $req)
    {
        $d = Kueri::satu('SELECT d.*, p.nama AS poli, p.id AS poli_id FROM dokter d JOIN poli p ON p.id = d.poli_id WHERE d.id = ? AND d.aktif = 1', [(int) ($req->query('id') ?? 0)]);
        if (!$d) {
            return response()->view('publik.dokter-404', [], 404);
        }
        return view('publik.dokter', compact('d'));
    }

    public function pantau(Request $req)
    {
        $tv = !empty($req->query('tv'));
        $data = Publik::papan($req->query('tanggal') ?? null);
        return view('publik.pantau', compact('tv', 'data'));
    }

    public function integrasi(Request $req)
    {
        // Kesiapan Integrasi: status JUJUR tiap sambungan ke layanan luar (purwarupa TKT 3) dan apa yang dibutuhkan untuk produksi.
        // status SATUSEHAT dihitung dari log transaksi sungguhan (bukan klaim statis)
        $ssUji = (int) (Kueri::nilai("SELECT COUNT(*) FROM satusehat_log WHERE lingkungan = 'sandbox' AND resource = 'Encounter' AND method = 'POST' AND hasil = 'OK'") ?: 0);
        $ssToken = (int) (Kueri::nilai("SELECT COUNT(*) FROM satusehat_log WHERE resource = 'oauth2' AND hasil = 'OK'") ?: 0);
        $komponen = [
            ['WhatsApp (kabar jadwal & antrean)', 'simulasi', 'Simulasi',
                'Pesan, tombol balasan, status terkirim/dibaca, dan webhook berjalan penuh lewat adaptor yang bentuknya sama dengan WhatsApp Cloud API (lihat Simulator WA).',
                'Daftar akun WhatsApp Business Platform (Cloud API), setujui template pesan, lalu ganti adaptor kirim (satu fungsi). Webhook sudah siap.'],
            ['BPJS Kesehatan (pilihan pasien & cek kepesertaan)', 'simulasi', 'Simulasi',
                'Pilihan Umum/BPJS, cek kepesertaan lewat <b>NIK (16 digit) atau nomor kartu (13 digit)</b>, tampilan data peserta (jenis, hak kelas, faskes tingkat 1), isi nama otomatis, dan pencatatan jenis pasien sudah ada. NIK tidak disimpan. Hasil cek kepesertaan <b>disimulasikan dengan data contoh</b> dan <b>belum terhubung ke server BPJS Kesehatan</b>.',
                'Konektor sudah dirancang mengikuti layanan peserta BPJS untuk faskes (cari via NIK / nomor kartu). Perlu kerja sama fasilitas kesehatan dan kredensial resmi dari BPJS Kesehatan, lalu mengisi <code>Bpjs::cekLive()</code> dan mengubah <code>BPJS_MODE</code> menjadi <code>live</code>. Antrean ke aplikasi Mobile JKN juga mengikuti ketentuan BPJS.'],
            ['SATUSEHAT (Kemenkes)', $ssUji ? 'jalan' : 'siap', $ssUji ? 'Teruji di sandbox' : ($ssToken ? 'Tersambung ke sandbox' : 'Konektor siap'),
                'Konektor FHIR R4 sungguhan: ambil token, cari pasien &amp; nakes lewat NIK (ID IHS), daftarkan lokasi poli, dan kirim kunjungan rawat jalan (<code>Encounter</code>). '
                . ($ssUji ? "<b>{$ssUji} kunjungan sudah berhasil dikirim ke sandbox SATUSEHAT</b> (data dummy sandbox, bukan data pasien sungguhan). "
                    : ($ssToken ? 'Koneksi ke sandbox SATUSEHAT sudah berhasil; pengiriman kunjungan belum diuji. ' : 'Belum diuji ke sandbox. '))
                . 'Ekspor FHIR (Practitioner, Schedule, Slot, Appointment, Patient, Coverage) juga tersedia untuk admin.',
                'Ajukan akses production SATUSEHAT atas nama RS, petakan seluruh dokter (ID nakes) dan poli (Location), kumpulkan NIK pasien dengan persetujuan, lalu kirim kunjungan otomatis setiap pasien dilayani.'],
            ['SIMRS rumah sakit (lewat API)', 'siap', 'Adaptor API berjalan',
                'KABARI-DOK berdiri sendiri dan <b>mengambil data SIMRS lewat API</b> (hanya membaca): poli & dokter, jadwal mingguan, izin/perubahan praktik dokter, dan registrasi rawat jalan; perubahan jadwal dari SIMRS otomatis dikabarkan ke pasien. '
                . 'Adaptor ini <b>berjalan sungguhan</b>, diuji terhadap <b>SIMRS Khanza simulasi</b> (SIMRS tiruan berstruktur data Khanza, bukan SIMRS rumah sakit). Tersedia juga impor/ekspor CSV untuk SIMRS tanpa API.',
                'Arahkan adaptor ke API SIMRS vendor rumah sakit (alamat & token dari vendor), sesuaikan pemetaan data bila formatnya berbeda, dan sepakati akun API khusus baca. Penulisan balik ke SIMRS hanya lewat API resmi vendor.'],
            ['Antrean, jadwal, notifikasi, chat, testimoni', 'jalan', 'Berjalan',
                'Seluruh alur inti berjalan di sistem ini: pendaftaran FCFS, estimasi dinamis, perubahan jadwal, jadwal ulang mandiri, tindak lanjut telepon, metrik, dan jejak audit.', 'Tidak ada tambahan untuk fungsi dasar.'],
        ];
        $pil = ['jalan' => 'ok', 'simulasi' => 'telat', 'siap' => 'jalan', 'belum' => 'selesai'];
        return view('publik.integrasi', compact('komponen', 'pil'));
    }
}
