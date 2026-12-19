# Panduan hosting KABARI-DOK (Laravel) di kabari-dok.my.id

Alur: **ubah di laptop → commit → push → GitHub Actions mengunggah ke hosting**.
Laravel dipasang di `public_html/kabari-dok-laravel`, berdampingan dengan situs lama. Situs lama tetap tayang sampai langkah D.

## A. cPanel
1. **Cadangan**: *phpMyAdmin* → database situs lama → *Export*. Jangan hapus database atau berkas lama.
2. **PHP**: pilih versi **8.3** untuk `kabari-dok.my.id`, lalu pastikan situs lama masih terbuka.
   Ekstensi: pdo_mysql, mbstring, curl, openssl, fileinfo.
3. **Database**: *MySQL Databases* → buat database BARU dan user, beri *ALL PRIVILEGES*.
4. **Isi data**: *phpMyAdmin* → pilih database baru → *Import* → `storage/app/hosting/kabari_laravel_hosting.sql`.
5. **FTP**: *FTP Accounts* → buat akun dengan Directory = `public_html/kabari-dok-laravel`.

## B. GitHub
1. Buat repositori **Private** bernama `kabari-dok-laravel`, tanpa README.
2. *Settings → Secrets and variables → Actions* → isi `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD` (akun FTP dari A.5).
3. Push dari laptop. Unggahan pertama lama karena seluruh pustaka ikut; berikutnya hanya berkas yang berubah.

## C. Setelah tab Actions centang hijau: pasang .env dan periksa
1. *File Manager* → `public_html/kabari-dok-laravel` → pastikan berkas `.htaccess` ada (*Settings → Show Hidden Files*).
2. Unggah `storage/app/hosting/env-untuk-hosting.txt` ke folder itu, ganti namanya menjadi `.env`,
   lalu isi `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`. `APP_KEY` jangan diganti (data wajah dokter dienkripsi dengan kunci itu).
3. Buka `https://kabari-dok.my.id/kabari-dok-laravel/.env`: harus **403/404**. Bila isinya terlihat, hapus `.env` saat itu juga.
4. Pratinjau: `https://kabari-dok.my.id/kabari-dok-laravel/public/`. Masuk sebagai Superadmin dan **ganti sandi semua akun contoh**.

## D. Alihkan situs
1. *File Manager* → `public_html/.htaccess` (buat bila belum ada). Salin dulu isinya sebagai cadangan.
2. Tempel isi `storage/app/hosting/pengalih-htaccess.txt` di baris **paling atas**; isi yang lama jangan dihapus. Simpan.
3. Buka `https://kabari-dok.my.id`. **Kembali ke situs lama**: hapus blok tadi dari `.htaccess`.
4. **Cron**: hapus cron situs lama, lalu buat cron tiap menit (`* * * * *`), sesuaikan nama akun dan letak PHP 8.3:
   `cd /home/NAMA_AKUN/public_html/kabari-dok-laravel && /usr/local/bin/php artisan kabari:terjadwal >/dev/null 2>&1`
   Bila perintah tidak bisa dijalankan: `curl -s "https://kabari-dok.my.id/cron?key=ISI_CRON_KEY" >/dev/null`
   (cara ini tidak memasang migrasi database).
5. **WhatsApp**: alamat webhook WAHA tidak berubah. Pilih mode simulasi di laptop, baru nyalakan WA asli di hosting
   (salinan database dimulai pada mode simulasi). Jangan aktif di dua tempat: pesan bisa terkirim dua kali.
6. Jangan push lagi dari proyek lama (`rumahsakit`).

## E. Setiap revisi
`git add .` → `git commit -m "..."` → `git push`, lalu lihat tab **Actions** (centang hijau = tayang).

- Tabel/kolom baru (berkas `database/migrations`) dipasang otomatis oleh cron pada menit berikutnya. Cadangkan database dulu.
- **Data** laptop dan hosting terpisah setelah impor pertama. Push tidak menyalin data.
- `.env` dan foto yang diunggah lewat hosting tidak dihapus oleh deploy.
