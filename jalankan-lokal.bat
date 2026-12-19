@echo off
rem KABARI-DOK (Laravel) di laptop lewat XAMPP: http://localhost/kabari-dok
rem Nyalakan dulu Apache dan MySQL di XAMPP. Berkas ini menyalakan PHP 8.3 (port 9083) dan penjadwal pengingat WhatsApp.
rem Pengaturan Apache: C:\xampp\apache\conf\extra\kabari-dok.conf
title KABARI-DOK (jangan ditutup selama dipakai)
cd /d "%~dp0"
set PATH=C:\php83;%PATH%
set PHP_FCGI_CHILDREN=6
set PHP_FCGI_MAX_REQUESTS=0

netstat -ano | find "LISTENING" | find ":3306 " >nul
if errorlevel 1 goto xamppmati
netstat -ano | find "LISTENING" | find ":80 " >nul
if errorlevel 1 goto xamppmati
netstat -ano | find "LISTENING" | find ":9083 " >nul
if not errorlevel 1 goto sudah

start "" /b C:\php83\php-cgi.exe -d max_execution_time=120 -b 127.0.0.1:9083
echo Menyiapkan KABARI-DOK. Tunggu sampai browser terbuka sendiri, bisa sekitar 1 menit...
set /a coba=0
:tunggu
set /a coba+=1
curl.exe -s -f -m 120 -o nul http://localhost/kabari-dok/poli
if not errorlevel 1 goto siap
if %coba% geq 30 goto gagal
ping -n 3 127.0.0.1 >nul
goto tunggu

:gagal
echo Halaman belum bisa dibuka. Foto jendela ini, lalu cek Apache dan MySQL di XAMPP.
:siap
start "" http://localhost/kabari-dok
echo KABARI-DOK menyala di http://localhost/kabari-dok
echo Jangan tutup jendela ini selama dipakai.
php artisan schedule:work
goto :eof

:xamppmati
echo Apache atau MySQL belum menyala. Buka XAMPP, klik Start di baris Apache dan MySQL, lalu jalankan berkas ini lagi.
pause
goto :eof

:sudah
echo KABARI-DOK sudah menyala. Membuka http://localhost/kabari-dok
start "" http://localhost/kabari-dok
