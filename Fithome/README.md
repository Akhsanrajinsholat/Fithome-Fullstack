# FitHome

FitHome adalah aplikasi web kebugaran untuk membantu pengguna menjelajahi gerakan latihan, mengikuti program workout, mencatat sesi latihan, dan memantau profil.

Dibangun menggunakan React, Vite, PHP, dan MySQL.

## Fitur

- Katalog gerakan latihan dan panduan teknik.
- Program workout dengan pelacakan set, stopwatch, dan timer istirahat.
- Riwayat sesi workout.
- Kalkulator BMI dan kalori.
- Halaman nutrisi.
- Registrasi dan login menggunakan PHP dan MySQL.
- Manajemen profil pengguna.
- Panel admin untuk mengelola pengguna, latihan, program, dan artikel.

## Teknologi

### Frontend
- React 19
- React Router
- Vite
- Tailwind CSS
- Lucide React

### Backend
- PHP
- MySQL
- REST API
- PHP Session untuk autentikasi

## Struktur Project

```text
fithome-fullstack/
├── Fithome/          # Frontend React
│   ├── src/
│   ├── public/
│   ├── .env
│   └── package.json
│
└── backend-fithome/  # Backend PHP
    ├── api/
    ├── config/
    └── uploads/

## Konfigurasi Backend Production

Frontend production menggunakan backend FitHome pada server Saibara.

```env
VITE_PHP_API_URL=https://saibara.tail8d9ed.ts.net/fithome/api/
```

Nilai tersebut juga tersedia pada `.env.production`. URL API dipusatkan di `src/config/api.js`.

Tombol Dashboard Admin pada navigasi frontend membuka langsung:

`https://saibara.tail8d9ed.ts.net/fithome/admin/index.php`

Akses halaman Admin tetap mengikuti autentikasi/session yang dikelola backend PHP. Mengarahkan browser ke URL Admin tidak dengan sendirinya membuat session PHP; pengguna harus sudah memiliki session backend yang valid.

