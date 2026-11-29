# FitHome

FitHome adalah aplikasi web kebugaran untuk membantu pengguna menjelajahi gerakan latihan, mengikuti program workout, mencatat sesi latihan, dan memantau profil.

Dibangun menggunakan React, Vite, PHP, dan MySQL.

## Fitur
- Katalog gerakan latihan dan panduan teknik.
- Program workout, stopwatch, dan timer istirahat.
- Riwayat sesi workout.
- Kalkulator BMI dan kalori.
- Halaman nutrisi.
- Registrasi dan login menggunakan PHP dan MySQL.
- Manajemen profil pengguna.
- Panel admin untuk mengelola pengguna, latihan, program, dan artikel.

## Teknologi
- Frontend: React 19, React Router, Vite, Tailwind CSS, Lucide React.
- Backend: PHP, MySQL, REST API, PHP Session.

## Struktur Project
- Fithome/: Frontend React.
- backend-fithome/: Backend PHP.

## Menjalankan Project

### Backend
Jalankan dari folder utama:
C:\xampp\php\php.exe -S localhost:8000 -t backend-fithome

### Frontend
Buka terminal baru:
cd Fithome
npm install
npm run dev

Pastikan file .env frontend berisi:
VITE_PHP_API_URL=http://localhost:8000/api

## Build Production
Jalankan dari folder Fithome:
npm run build

## Deployment
- Frontend dapat di-deploy ke Vercel.
- Backend PHP harus menggunakan hosting yang mendukung PHP.
- Database menggunakan MySQL hosting.
- Atur VITE_PHP_API_URL di Vercel ke URL backend production.
- Jangan gunakan localhost untuk deployment production.

## Catatan
- Jangan unggah file .env ke repository publik.
- Sesuaikan konfigurasi database dengan lingkungan hosting.
