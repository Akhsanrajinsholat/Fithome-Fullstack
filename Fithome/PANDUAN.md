# PANDUAN PROYEK FITHOME

FitHome adalah aplikasi web kebugaran berbasis React, PHP, dan MySQL.

## 1. Fitur Utama
- Katalog gerakan latihan.
- Program workout.
- Stopwatch dan timer istirahat.
- Riwayat latihan.
- Kalkulator BMI dan kalori.
- Panduan nutrisi.
- Registrasi dan login.
- Manajemen profil.
- Panel admin.

## 2. Teknologi
Frontend:
- React 19
- React Router
- Vite
- Tailwind CSS
- Lucide React

Backend:
- PHP
- MySQL
- REST API
- PHP Session

## 3. Struktur Project
- Fithome/: frontend React.
- backend-fithome/: backend PHP.
- README.md: dokumentasi singkat project.

## 4. Persyaratan
- Node.js dan npm.
- PHP 8 atau lebih baru.
- MySQL atau MariaDB.
- Ekstensi PDO dan PDO MySQL aktif.

## 5. Konfigurasi Frontend
File konfigurasi frontend berada di Fithome/.env.

Isi variabel API:
VITE_PHP_API_URL=https://saibara.tail8d9ed.ts.net/fithome/api

Jangan unggah file .env ke repository publik.

## 6. Konfigurasi Backend

Konfigurasi database berada di:
backend-fithome/config/database.php

Sesuaikan koneksi database dengan MySQL lokal atau hosting.

Pastikan:
- Database sudah dibuat.
- Nama database sesuai.
- Username dan password benar.
- Ekstensi PDO MySQL aktif.
- Tabel database sudah tersedia.

## 7. Menjalankan Backend

Buka terminal di folder utama project, lalu jalankan:

C:\xampp\php\php.exe -S localhost:8000 -t backend-fithome

Backend dapat diakses melalui:
http://localhost:8000

## 8. Menjalankan Frontend

Buka terminal baru, lalu jalankan:

cd Fithome
npm install
npm run dev

Buka alamat frontend yang ditampilkan Vite, biasanya:
http://localhost:5173

## 9. Sistem Autentikasi

Autentikasi menggunakan PHP Session dan MySQL.

Alur autentikasi:
1. Pengguna melakukan registrasi.
2. Frontend mengirim data ke API PHP.
3. Backend memvalidasi dan menyimpan data pengguna.
4. Pengguna login menggunakan email dan password.
5. Backend memverifikasi password dan membuat session.
6. Frontend memeriksa status login melalui API.
7. Pengguna logout untuk mengakhiri session.

Password disimpan dalam bentuk hash, bukan teks biasa.

## 10. API Backend

Backend menyediakan API untuk:
- Autentikasi pengguna.
- Data profil dan pengguna.
- Katalog latihan.
- Program workout.
- Artikel.
- Statistik dashboard admin.

Endpoint API berada di:
backend-fithome/api/

## 11. Panel Admin

Panel admin digunakan untuk mengelola:
- Data pengguna.
- Hak akses admin.
- Data latihan.
- Program workout.
- Artikel.
- Statistik dashboard.

Akses admin harus divalidasi oleh backend.

## 12. Riwayat Workout

Riwayat workout disimpan menggunakan localStorage browser dan dikaitkan dengan ID pengguna.

Riwayat tersebut tidak otomatis tersinkronisasi antarperangkat.

## 13. Build Production

Masuk ke folder frontend:

cd Fithome
npm run build

Hasil build tersedia di:
Fithome/dist/

## 14. Deployment

Frontend:
- Deploy menggunakan Vercel.
- Atur Environment Variable VITE_PHP_API_URL di Vercel menjadi:
  https://saibara.tail8d9ed.ts.net/fithome/api
- Redeploy frontend setelah mengubah Environment Variables.
- Konfigurasi default production frontend juga mengarah ke backend server pribadi FitHome.

Backend:
- Gunakan hosting yang mendukung PHP.
- Sesuaikan konfigurasi database.
- Pastikan API dapat diakses frontend.

Database:
- Gunakan MySQL hosting.
- Sesuaikan kredensial database pada backend.

Pastikan CORS dan cookie session dikonfigurasi agar frontend dan backend production dapat berkomunikasi.

## 15. Keamanan

- Jangan unggah file .env ke repository publik.
- Simpan password menggunakan hashing.
- Validasi input di backend.
- Batasi endpoint admin berdasarkan hak akses.
- Gunakan HTTPS pada production.
- Jangan menaruh kredensial database di frontend.

## 16. Troubleshooting

Frontend tidak dapat mengakses backend:
- Periksa VITE_PHP_API_URL.
- Pastikan server PHP aktif.
- Periksa konfigurasi CORS.

Database tidak dapat terhubung:
- Periksa konfigurasi database.
- Pastikan MySQL aktif.
- Pastikan ekstensi PDO MySQL tersedia.

Login tidak bertahan setelah refresh:
- Periksa PHP Session.
- Periksa cookie dan credentials include.
- Periksa konfigurasi CORS.

## 17. Catatan

Dokumentasi ini mengikuti arsitektur React + PHP + MySQL.

