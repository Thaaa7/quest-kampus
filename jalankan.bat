@echo off
setlocal EnableExtensions
title Lapor Fasilitas Kampus (PHP native)
cd /d "%~dp0"

rem ==================================================================
rem  Siapkan lalu jalankan aplikasi (Windows + Laragon).
rem  Klik dua kali file ini. Aman dijalankan berulang kali.
rem ==================================================================

rem Butuh PHP 8.1 atau lebih baru. Bila folder di bawah tidak ada, dipakai PHP 8.x terakhir di Laragon.
set "PHP_DIR=C:\laragon\bin\php\php-8.4.27-1-Win32-vs17-x64"
if not exist "%PHP_DIR%\php.exe" for /d %%D in ("C:\laragon\bin\php\php-8*") do set "PHP_DIR=%%D"
set "PHP_EXE=%PHP_DIR%\php.exe"

set "COMPOSER_PHAR=C:\laragon\bin\composer\composer.phar"
if exist "%~dp0composer.phar" set "COMPOSER_PHAR=%~dp0composer.phar"

echo.
echo [1/4] Memeriksa PHP...
if not exist "%PHP_EXE%" (
    echo [GAGAL] PHP tidak ditemukan di: %PHP_DIR%
    echo         Buka file ini dengan Notepad dan ubah baris PHP_DIR ke folder PHP 8.x di Laragon.
    goto :fail
)

rem php.ini khusus proyek supaya ekstensi yang dibutuhkan pasti aktif.
if not exist "storage\php" mkdir "storage\php"
(
    echo extension_dir="%PHP_DIR%\ext"
    echo extension=fileinfo
    echo extension=gd
    echo extension=mbstring
    echo extension=openssl
    echo extension=pdo_mysql
    echo extension=zip
    echo memory_limit=512M
    echo upload_max_filesize=10M
    echo post_max_size=12M
    echo max_execution_time=120
    echo date.timezone=Asia/Makassar
) > "storage\php\php.ini"
set "PHPRC=%~dp0storage\php"

"%PHP_EXE%" -r "echo '        PHP ', PHP_VERSION, PHP_EOL; foreach (['mbstring','fileinfo','pdo_mysql','dom'] as $e) { if (!extension_loaded($e)) { echo '[GAGAL] Ekstensi PHP belum aktif: ', $e, PHP_EOL; exit(1); } } if (version_compare(PHP_VERSION, '8.1.0', '<')) { echo '[GAGAL] Butuh PHP 8.1 atau lebih baru.', PHP_EOL; exit(1); }"
if errorlevel 1 goto :fail

echo.
echo [2/4] Memasang library PDF dan QR (sekali saja, butuh internet)...
if exist "vendor\autoload.php" (
    echo         Sudah terpasang, dilewati.
) else (
    if not exist "%COMPOSER_PHAR%" (
        echo [GAGAL] composer.phar tidak ditemukan di %COMPOSER_PHAR%
        echo         Unduh dari https://getcomposer.org/download/ lalu taruh composer.phar di folder ini.
        goto :fail
    )
    "%PHP_EXE%" "%COMPOSER_PHAR%" install --no-interaction --prefer-dist
)
if not exist "vendor\autoload.php" goto :fail

echo.
echo [3/4] Menyiapkan database...
"%PHP_EXE%" database\setup.php
if errorlevel 1 (
    echo.
    echo [GAGAL] Tidak bisa menyiapkan database.
    echo         - Pastikan Laragon sudah Start All, MySQL harus berjalan.
    echo         - Kalau MySQL-mu memakai password, isi bagian 'db' di config\config.php.
    goto :fail
)

echo.
echo [4/4] Menjalankan aplikasi di http://127.0.0.1:8000
echo         Akun demo: mahasiswa 2210001, teknisi TKN001, admin ADM001
echo         Kata sandi semua akun demo: laporfasilitas
echo         Tutup jendela ini untuk menghentikan aplikasi.
echo.
start "" /b cmd /c "ping -n 4 127.0.0.1 >nul & explorer http://127.0.0.1:8000"
"%PHP_EXE%" -S 127.0.0.1:8000 -t public server.php
goto :eof

:fail
echo.
echo Proses berhenti. Baca pesan di atas, perbaiki, lalu jalankan file ini lagi.
pause
exit /b 1
