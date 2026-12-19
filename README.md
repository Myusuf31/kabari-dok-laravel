# KABARI-DOK (Laravel 12)

Info praktik dokter & kabar otomatis ke pasien lewat WhatsApp, RS AR Fachrudin UMS. Hasil pindahan dari versi PHP biasa
(`C:\xampp\htdocs\rumahsakit`) dengan fitur, tampilan, dan alamat yang sama.

## Menjalankan di laptop
1. Nyalakan Apache dan MySQL di XAMPP.
2. Klik dua kali `jalankan-lokal.bat`, lalu buka http://localhost/kabari-dok (pengaturan Apache: `C:\xampp\apache\conf\extra\kabari-dok.conf`).

Pertama kali di komputer lain (butuh PHP 8.2+ dan Composer): `composer install`, salin `.env.example` ke `.env` lalu isi,
`php artisan key:generate`, buat database `kabari_laravel`, `php artisan migrate`, `php artisan kabari:reset-demo --force`.

## Letak berkas
| Bagian | Letak |
| --- | --- |
| Alamat halaman & API | `routes/web.php` (halaman, API staf), `routes/api.php` (API pasien, callback WA) |
| Tampilan | `resources/views` (`publik`, `staf`, `demo`, `khanza`, `layouts`) |
| Aturan utama (antrean, notifikasi, WA, SIMRS, SATUSEHAT, dll.) | `app/Services` |
| Penerima permintaan | `app/Http/Controllers` |
| Tabel | `database/migrations` |
| CSS/JS/gambar | `public/assets` |
| Data dokter & klinik awal | `app/Support/DataDokter.php` |
| Kunci & pengaturan rahasia | `.env` (jangan pernah masuk Git atau dibagikan) |

## Perintah
- `php artisan kabari:reset-demo`: hapus semua data, isi ulang data contoh.
- `php artisan kabari:terjadwal`: jalankan proses per menit satu kali (pengingat, konfirmasi, batas waktu).
- Hosting dan deploy otomatis dari GitHub: lihat `DEPLOY.md`. Document root harus folder `public/`.

## Catatan
- Cek BPJS dan SIMRS Khanza masih SIMULASI dan diberi label demikian di halaman.
- Callback WAHA: `/api/wa_callback.php?key=...` (sama seperti versi lama).
- Saat produksi: `APP_ENV=production`, `APP_DEBUG=false`, `DEMO_MODE=false`, `TAMPIL_AKUN_DEMO=false`.
