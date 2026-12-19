# Panduan hosting KABARI-DOK (Laravel)

Alur: **ubah di laptop → commit → push → GitHub Actions mengunggah ke hosting**.
Contoh alamat: `https://app.kabari-dok.my.id`. Situs lama di `public_html` tidak tersentuh.

## A. Sekali saja: cPanel
1. **Subdomain**: *Domains* → buat `app.kabari-dok.my.id`, document root `kabari-dok-laravel/public` (di luar `public_html`).
2. **PHP**: pilih versi **8.3** untuk subdomain itu (*MultiPHP Manager* atau *Select PHP Version*). Ekstensi: pdo_mysql, mbstring, curl, openssl, fileinfo.
3. **Database**: *MySQL Databases* → buat database BARU dan user, beri *ALL PRIVILEGES*. Jangan pakai database situs lama.
4. **Isi data**: *phpMyAdmin* → pilih database baru → *Import* → `storage/app/hosting/kabari_laravel_hosting.sql`.
5. **.env**: *File Manager* → folder `kabari-dok-laravel` → unggah `storage/app/hosting/env-untuk-hosting.txt`, ganti namanya menjadi `.env`,
   lalu isi `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`. `APP_KEY` jangan diganti (data wajah dokter dienkripsi dengan kunci itu).
6. **FTP**: *FTP Accounts* → buat akun dengan Directory = `kabari-dok-laravel` (bukan `public_html`).

## B. Sekali saja: GitHub
1. Buat repositori **Private** bernama `kabari-dok-laravel`, tanpa README.
2. *Settings → Secrets and variables → Actions* → isi `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`.
3. Push dari laptop. Unggahan pertama lama karena seluruh pustaka ikut; berikutnya hanya berkas yang berubah.

## C. Setelah unggahan pertama selesai
1. **SSL**: *SSL/TLS Status* → *Run AutoSSL*.
2. **Cron** tiap menit (`* * * * *`), sesuaikan nama akun dan letak PHP 8.3:
   `cd /home/NAMA_AKUN/kabari-dok-laravel && /usr/local/bin/php artisan kabari:terjadwal >/dev/null 2>&1`
   Bila perintah tidak bisa dijalankan, pakai: `curl -s "https://app.kabari-dok.my.id/cron?key=ISI_CRON_KEY" >/dev/null`
   (cara ini tidak memasang migrasi database).
3. Masuk sebagai Superadmin, lalu **ganti sandi semua akun contoh**.
4. **WhatsApp** (salinan database sengaja dimulai pada mode simulasi):
   ubah webhook sesi WAHA ke `https://app.kabari-dok.my.id/api/wa_callback.php?key=...`, pilih mode simulasi di laptop,
   baru nyalakan WA asli di hosting. Jangan aktif di dua tempat: pesan bisa terkirim dua kali.

## D. Setiap revisi
`git add .` → `git commit -m "..."` → `git push`, lalu lihat tab **Actions** (centang hijau = tayang).

- Tabel/kolom baru (berkas `database/migrations`) dipasang otomatis oleh cron pada menit berikutnya. Cadangkan database dulu.
- **Data** laptop dan hosting terpisah setelah impor pertama. Push tidak menyalin data.
- `.env` dan foto yang diunggah lewat hosting tidak dihapus oleh deploy.
