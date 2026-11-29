# 🏋️ FitHome Backend & REST API (PHP + MySQL)

Backend mandiri untuk proyek **FitHome** (Tugas Akhir Pemrograman Web), dibangun menggunakan **PHP Native** modular dan basis data **MySQL** (kompatibel penuh dengan **XAMPP**) serta opsi **SQLite**. Backend ini menyediakan:

1. **RESTful JSON API**: Endpoints CRUD lengkap dengan dukungan header CORS untuk dihubungkan ke frontend React (Vite).
2. **Web Admin Panel**: Antarmuka visual responsif berbasis Tailwind CSS untuk mengelola konten langsung dari browser.
3. **Migrasi & Seeder Otomatis**: Dilengkapi dataset awal (16 gerakan latihan, 3 program workout lengkap dengan jadwal, 6 artikel nutrisi, dan 2 akun pengguna default).

---

## 📁 Struktur Folder `backend-fithome`

```
backend-fithome/
├── config/
│   ├── database.php          # Koneksi PDO (MySQL default XAMPP, fallback SQLite)
│   ├── cors.php              # Header CORS & helper respons JSON
│   └── auth_middleware.php   # Middleware autentikasi Session & Bearer Token
├── api/                      # REST API Endpoints (JSON)
│   ├── auth/
│   │   ├── login.php         # POST login user / admin
│   │   ├── register.php      # POST registrasi user baru
│   │   ├── me.php            # GET info user saat ini
│   │   └── logout.php        # POST/GET logout session
│   ├── exercises/
│   │   ├── index.php         # GET daftar latihan (filter/search) & POST tambah latihan
│   │   └── detail.php        # GET detail, PUT update, DELETE latihan
│   ├── programs/
│   │   ├── index.php         # GET daftar program workout & POST tambah program
│   │   └── detail.php        # GET detail, PUT update, DELETE program
│   ├── articles/
│   │   ├── index.php         # GET daftar artikel nutrisi & POST tambah artikel
│   │   └── detail.php        # GET detail, PUT update, DELETE artikel
│   ├── users/
│   │   ├── index.php         # GET daftar pengguna & POST tambah pengguna (Khusus Admin)
│   │   └── detail.php        # GET detail, PUT ubah role, DELETE pengguna (Khusus Admin)
│   └── stats.php             # GET statistik ringkasan dashboard
├── admin/                    # Web-Based Visual Admin Panel (PHP + Tailwind CSS)
│   ├── index.php             # Dashboard ringkasan & kartu statistik
│   ├── login.php             # Halaman login administrator
│   ├── logout.php            # Handler logout admin
│   ├── exercises.php         # CRUD Latihan (Tabel, Tambah, Edit, Hapus, Filter Otot)
│   ├── programs.php          # CRUD Program Workout (Tabel, Tambah, Edit, Hapus)
│   ├── articles.php          # CRUD Artikel Nutrisi (Tabel, Tambah, Edit, Hapus)
│   ├── users.php             # CRUD Pengguna & Peran Admin
│   └── partials/
│       ├── header.php        # Layout Navbar & Sidebar Admin
│       └── footer.php        # Layout Footer & Script
├── database/
│   ├── schema.sql            # Skema DDL tabel dan data awal untuk MySQL / phpMyAdmin
│   ├── seed.php              # Script migrasi & seeder PHP otomatis
│   └── fithome.sqlite        # Database SQLite (portable fallback)
├── seed_data.json            # Dataset acuan konten FitHome
├── index.php                 # Halaman utama & Dokumentasi API Interaktif
├── setup.php                 # Web Installer 1-Click untuk inisialisasi database
└── README.md                 # Dokumentasi ini
```

---

## ⚙️ Persyaratan Sistem

- **PHP**: Versi 8.0 atau lebih baru (ekstensi `pdo`, `pdo_mysql`, `pdo_sqlite` aktif).
- **Web Server**: XAMPP (Apache + MySQL) atau PHP Built-in Server.

---

## 🚀 Cara Menjalankan Backend

### Opsi A: Menggunakan PHP Built-in Server (Paling Cepat)

Buka terminal di folder `backend-fithome`:

```powershell
cd "c:\pemweb tugas akhir\Fithome\backend-fithome"
php -S localhost:8000
```

Buka di browser:
- Dokumentasi API & Halaman Utama: `http://localhost:8000`
- Web Setup Database: `http://localhost:8000/setup.php`
- Web Panel Admin: `http://localhost:8000/admin/`

---

### Opsi B: Menggunakan XAMPP (Apache + MySQL)

1. Buka **XAMPP Control Panel**, lalu klik **Start** pada modul **Apache** dan **MySQL**.
2. Salin folder `backend-fithome` ke direktori `htdocs` XAMPP (misal `C:\xampp\htdocs\backend-fithome`) atau buat symlink/virtual host.
3. Buka browser pada alamat:
   - `http://localhost/backend-fithome/`

---

## 🗄️ Inisialisasi Database

Anda dapat menginisialisasi database melalui salah satu dari 3 cara berikut:

### 1. Menggunakan Web Setup (1-Klik via Browser)
Buka `http://localhost:8000/setup.php` (atau `http://localhost/backend-fithome/setup.php`), lalu klik tombol **"Jalankan Migrasi & Seeder Sekarang"**.

### 2. Menggunakan CLI Terminal
Jalankan perintah:
```powershell
php database/seed.php
```

### 3. Menggunakan phpMyAdmin
1. Buka `http://localhost/phpmyadmin`.
2. Klik tab **Import**.
3. Pilih file `database/schema.sql`, lalu klik **Import**.

---

## 🔑 Akun Default (Seeder)

| Peran | Email | Password | Hak Akses |
|---|---|---|---|
| **Administrator** | `admin@fithome.id` | `admin123` | Akses penuh Panel Admin & API CRUD |
| **User Biasa** | `user@fithome.id` | `user123` | Akses baca & profil user |

---

## 📡 Daftar Endpoint REST API

Semua respons API menggunakan format JSON terstandarisasi:
```json
{
  "status": "success",
  "code": 200,
  "message": "...",
  "data": { ... }
}
```

### 1. Autentikasi (`/api/auth`)
- `POST /api/auth/login.php` — Login akun (`email`, `password`)
- `POST /api/auth/register.php` — Registrasi akun (`name`, `email`, `password`)
- `GET /api/auth/me.php` — Informasi user yang sedang login
- `POST/GET /api/auth/logout.php` — Logout session

### 2. Latihan (Exercises) (`/api/exercises`)
- `GET /api/exercises/index.php` — Ambil semua latihan (dukung query `?muscle_group=chest&difficulty=beginner&search=push`)
- `GET /api/exercises/detail.php?id={id}` atau `?slug={slug}` — Ambil 1 latihan lengkap
- `POST /api/exercises/index.php` — Tambah latihan baru *(Khusus Admin)*
- `PUT /api/exercises/detail.php?id={id}` — Update data latihan *(Khusus Admin)*
- `DELETE /api/exercises/detail.php?id={id}` — Hapus latihan *(Khusus Admin)*

### 3. Program Workout (`/api/programs`)
- `GET /api/programs/index.php` — Ambil semua program latihan
- `GET /api/programs/detail.php?id={id}` atau `?slug={slug}` — Detail program beserta jadwal harian
- `POST /api/programs/index.php` — Tambah program latihan *(Khusus Admin)*
- `PUT /api/programs/detail.php?id={id}` — Update program latihan *(Khusus Admin)*
- `DELETE /api/programs/detail.php?id={id}` — Hapus program latihan *(Khusus Admin)*

### 4. Artikel Edukasi & Nutrisi (`/api/articles`)
- `GET /api/articles/index.php` — Ambil semua artikel (dukung query `?category=protein&search=...`)
- `GET /api/articles/detail.php?id={id}` atau `?slug={slug}` — Detail artikel lengkap beserta konten paragraf
- `POST /api/articles/index.php` — Tambah artikel baru *(Khusus Admin)*
- `PUT /api/articles/detail.php?id={id}` — Update artikel *(Khusus Admin)*
- `DELETE /api/articles/detail.php?id={id}` — Hapus artikel *(Khusus Admin)*

### 5. Manajemen Pengguna (`/api/users`) *(Khusus Admin)*
- `GET /api/users/index.php` — Ambil semua daftar pengguna
- `GET /api/users/detail.php?id={id}` — Detail pengguna
- `POST /api/users/index.php` — Tambah pengguna baru
- `PUT /api/users/detail.php?id={id}` — Ubah nama/role/password
- `DELETE /api/users/detail.php?id={id}` — Hapus pengguna

### 6. Statistik Dashboard (`/api/stats.php`)
- `GET /api/stats.php` — Menghasilkan total count exercises, programs, articles, users, dan admins.

---

## 🖥️ Panel Admin Visual

Akses panel admin di `/admin/`:
- **Dashboard**: Statistik visual jumlah latihan, program, artikel, pengguna, dan status koneksi database.
- **CRUD Latihan**: Tabel lengkap dengan gambar thumbnail, form tambah latihan baru, modal edit, dan hapus.
- **CRUD Program**: Kartu program terstruktur mingguan, editor program, dan hapus.
- **CRUD Artikel**: Editor artikel edukasi dengan kategori dan estimasi waktu baca.
- **CRUD Pengguna**: Pengelolaan hak akses peran (Admin / Member) dan penambahan akun.
