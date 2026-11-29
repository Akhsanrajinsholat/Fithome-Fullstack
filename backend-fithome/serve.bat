@echo off
title FitHome PHP Server
cd /d "%~dp0"

echo ===================================================
echo   Menjalankan Server FitHome Backend
echo ===================================================

if exist "C:\xampp\php\php.exe" (
    echo Menggunakan PHP XAMPP (C:\xampp\php\php.exe)...
    echo Server aktif di: http://localhost:8000
    echo Buka Panel Admin: http://localhost:8000/admin/
    echo Tekan Ctrl+C untuk menghentikan server.
    echo ---------------------------------------------------
    "C:\xampp\php\php.exe" -S localhost:8000
) else (
    echo Menggunakan PHP System dengan php.ini kustom...
    echo Server aktif di: http://localhost:8000
    echo Buka Panel Admin: http://localhost:8000/admin/
    echo Tekan Ctrl+C untuk menghentikan server.
    echo ---------------------------------------------------
    php -c "%~dp0php.ini" -S localhost:8000
)
pause

