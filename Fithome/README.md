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