@echo off
title Absensi Siswa - Laravel Server
cd /d "%~dp0"

rem === Pengaturan server ===
set HOST=127.0.0.1
set PORT=8000

where php >nul 2>&1
if errorlevel 1 (
    echo [ERROR] PHP tidak ditemukan di PATH.
    echo Tambahkan folder bin/php Laragon ke PATH sistem, lalu jalankan ulang.
    if not "%~1"=="silent" pause
    exit /b 1
)

rem Periksa MySQL (aplikasi ini memakai DB mysql lewat Laragon)
netstat -an | findstr /C:"127.0.0.1:3306" >nul
if errorlevel 1 set DB_WARN=1

if "%~1"=="silent" (
    echo. >> server.log
    echo [%date% %time%] Menjalankan server di http://%HOST%:%PORT% >> server.log
    if defined DB_WARN echo [PERINGATAN] MySQL belum jalan - jalankan Laragon agar database bisa diakses. >> server.log
    php artisan serve --host=%HOST% --port=%PORT% >> server.log 2>&1
) else (
    echo ================================================
    echo  Absensi Siswa - Laravel Development Server
    echo ================================================
    echo.
    echo Server  : http://%HOST%:%PORT%
    echo Folder  : %cd%
    echo.
    if defined DB_WARN echo [PERINGATAN] MySQL belum jalan - jalankan Laragon agar database bisa diakses.
    echo Tekan CTRL+C untuk menghentikan server.
    echo.
    php artisan serve --host=%HOST% --port=%PORT%
)
