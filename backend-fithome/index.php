<?php
/**
 * FitHome Backend - Welcome & Interactive API Documentation
 */

require_once __DIR__ . '/config/database.php';
$dbStatus = checkDbConnection();
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitHome Backend & REST API</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        dark: {
                            800: '#1e293b',
                            850: '#172033',
                            900: '#0f172a',
                            950: '#020617',
                        }
                    }
                }
            }
        }
    </script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-dark-950 text-slate-100 min-h-screen font-sans antialiased">

<!-- NAVBAR -->
<nav class="border-b border-slate-800 bg-dark-900/80 backdrop-blur sticky top-0 z-30 px-6 py-4">
    <div class="max-w-6xl mx-auto flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-emerald-500 to-teal-400 flex items-center justify-center font-black text-black text-lg shadow-lg shadow-emerald-500/20">
                FH
            </div>
            <div>
                <span class="font-extrabold text-base tracking-tight text-white">FitHome Backend API</span>
                <span class="block text-[10px] uppercase font-bold text-emerald-400 tracking-wider">PHP &bull; MySQL / SQLite</span>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <a href="setup.php" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold flex items-center gap-1.5 transition">
                <i data-lucide="database" class="w-3.5 h-3.5 text-emerald-400"></i> Setup DB
            </a>
            <a href="admin/" class="px-4 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-black text-xs font-bold shadow-lg shadow-emerald-500/20 flex items-center gap-1.5 transition">
                <i data-lucide="layout-dashboard" class="w-3.5 h-3.5"></i> Panel Admin &rarr;
            </a>
        </div>
    </div>
</nav>

<!-- HERO -->
<div class="max-w-6xl mx-auto px-6 py-12">
    <div class="bg-gradient-to-b from-dark-900 to-dark-900/60 border border-slate-800 rounded-3xl p-8 md:p-12 shadow-2xl relative overflow-hidden mb-12">
        <div class="max-w-2xl relative z-10">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 mb-4">
                <span class="w-2 h-2 rounded-full <?= $dbStatus['connected'] ? 'bg-emerald-400 animate-pulse' : 'bg-red-400' ?>"></span>
                Status Database: <?= $dbStatus['connected'] ? 'Online (' . strtoupper($dbStatus['driver']) . ')' : 'Offline / Perlu Setup' ?>
            </span>
            <h1 class="text-3xl md:text-4xl font-black text-white tracking-tight mb-3">
                FitHome Backend Engine
            </h1>
            <p class="text-sm md:text-base text-slate-300 leading-relaxed mb-6">
                Backend modular berbasis PHP native dengan dukungan database MySQL/SQLite. Menyediakan RESTful JSON API lengkap untuk integrasi dengan frontend React, serta Panel Admin berbasis web untuk operasi CRUD seluruh konten (Latihan, Program, Artikel, Pengguna).
            </p>
            <div class="flex flex-wrap items-center gap-3">
                <a href="admin/" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 text-black font-bold text-xs shadow-lg shadow-emerald-500/25 flex items-center gap-2 hover:scale-[1.02] transition">
                    <i data-lucide="shield" class="w-4 h-4"></i> Buka Panel Admin FitHome
                </a>
                <a href="#endpoints" class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-semibold text-xs border border-slate-700 flex items-center gap-2 transition">
                    <i data-lucide="code" class="w-4 h-4"></i> Lihat Daftar Endpoint API
                </a>
                <a href="setup.php" class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-slate-400 hover:text-white font-semibold text-xs border border-slate-800 flex items-center gap-2 transition">
                    <i data-lucide="refresh-cw" class="w-4 h-4 text-emerald-400"></i> Reset & Seeder Data
                </a>
            </div>
        </div>
    </div>

    <!-- FITUR UTAMA -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
        <div class="bg-dark-900 border border-slate-800 rounded-2xl p-6">
            <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center mb-4">
                <i data-lucide="cpu" class="w-5 h-5"></i>
            </div>
            <h3 class="font-bold text-white text-base mb-1">RESTful JSON API</h3>
            <p class="text-xs text-slate-400 leading-relaxed">
                Menyediakan respons JSON terstandarisasi lengkap dengan header CORS, sehingga siap dihubungkan langsung ke frontend React (Vite).
            </p>
        </div>

        <div class="bg-dark-900 border border-slate-800 rounded-2xl p-6">
            <div class="w-10 h-10 rounded-xl bg-blue-500/10 text-blue-400 flex items-center justify-center mb-4">
                <i data-lucide="layout-grid" class="w-5 h-5"></i>
            </div>
            <h3 class="font-bold text-white text-base mb-1">Panel Admin Visual</h3>
            <p class="text-xs text-slate-400 leading-relaxed">
                Antarmuka modern berbasis Tailwind CSS untuk mengelola CRUD Latihan, Program Workout, Artikel Nutrisi, dan Peran Pengguna.
            </p>
        </div>

        <div class="bg-dark-900 border border-slate-800 rounded-2xl p-6">
            <div class="w-10 h-10 rounded-xl bg-purple-500/10 text-purple-400 flex items-center justify-center mb-4">
                <i data-lucide="layers" class="w-5 h-5"></i>
            </div>
            <h3 class="font-bold text-white text-base mb-1">Dual Driver Database</h3>
            <p class="text-xs text-slate-400 leading-relaxed">
                Dukungan MySQL (default XAMPP) dan SQLite portabel tanpa perlu konfigurasi rumit, lengkap dengan file SQL dan seeder data awal.
            </p>
        </div>
    </div>

    <!-- API ENDPOINTS DOCUMENTATION -->
    <div id="endpoints" class="space-y-6">
        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
            <div>
                <h2 class="text-xl font-black text-white">Daftar Endpoint REST API</h2>
                <p class="text-xs text-slate-400">Endpoint dapat diuji langsung dari browser atau menggunakan Postman / Fetch.</p>
            </div>
        </div>

        <!-- 1. AUTH -->
        <div class="bg-dark-900 border border-slate-800 rounded-2xl p-6">
            <h3 class="text-sm font-bold uppercase tracking-wider text-emerald-400 mb-4 flex items-center gap-2">
                <i data-lucide="key" class="w-4 h-4"></i> Autentikasi Pengguna (/api/auth)
            </h3>
            <div class="space-y-3 font-mono text-xs">
                <div class="flex items-center justify-between p-3 rounded-xl bg-dark-950 border border-slate-800/80">
                    <div class="flex items-center gap-3">
                        <span class="px-2 py-0.5 rounded bg-blue-500/10 text-blue-400 font-bold">POST</span>
                        <span class="text-slate-200">/api/auth/login.php</span>
                    </div>
                    <span class="text-slate-400 text-[11px] font-sans">Login email & password, mengembalikan user & token</span>
                </div>

                <div class="flex items-center justify-between p-3 rounded-xl bg-dark-950 border border-slate-800/80">
                    <div class="flex items-center gap-3">
                        <span class="px-2 py-0.5 rounded bg-blue-500/10 text-blue-400 font-bold">POST</span>
                        <span class="text-slate-200">/api/auth/register.php</span>
                    </div>
                    <span class="text-slate-400 text-[11px] font-sans">Registrasi pengguna baru (name, email, password)</span>
                </div>

                <div class="flex items-center justify-between p-3 rounded-xl bg-dark-950 border border-slate-800/80">
                    <div class="flex items-center gap-3">
                        <span class="px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 font-bold">GET</span>
                        <span class="text-slate-200">/api/auth/me.php</span>
                    </div>
                    <a href="api/auth/me.php" target="_blank" class="text-emerald-400 text-[11px] font-sans hover:underline">Tes Endpoint &rarr;</a>
                </div>

                <div class="flex items-center justify-between p-3 rounded-xl bg-dark-950 border border-slate-800/80">
                    <div class="flex items-center gap-3">
                        <span class="px-2 py-0.5 rounded bg-rose-500/10 text-rose-400 font-bold">POST/GET</span>
                        <span class="text-slate-200">/api/auth/logout.php</span>
                    </div>
                    <span class="text-slate-400 text-[11px] font-sans">Logout & hapus session pengguna</span>
                </div>
            </div>
        </div>

        <!-- 2. EXERCISES -->
        <div class="bg-dark-900 border border-slate-800 rounded-2xl p-6">
            <h3 class="text-sm font-bold uppercase tracking-wider text-emerald-400 mb-4 flex items-center gap-2">
                <i data-lucide="dumbbell" class="w-4 h-4"></i> Latihan (Exercises) (/api/exercises)
            </h3>
            <div class="space-y-3 font-mono text-xs">
                <div class="flex items-center justify-between p-3 rounded-xl bg-dark-950 border border-slate-800/80">
                    <div class="flex items-center gap-3">
                        <span class="px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 font-bold">GET</span>
                        <span class="text-slate-200">/api/exercises/index.php</span>
                    </div>
                    <a href="api/exercises/index.php" target="_blank" class="text-emerald-400 text-[11px] font-sans hover:underline">Tes Endpoint &rarr;</a>
                </div>

                <div class="flex items-center justify-between p-3 rounded-xl bg-dark-950 border border-slate-800/80">
                    <div class="flex items-center gap-3">
                        <span class="px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 font-bold">GET</span>
                        <span class="text-slate-200">/api/exercises/detail.php?slug=push-up</span>
                    </div>
                    <a href="api/exercises/detail.php?slug=push-up" target="_blank" class="text-emerald-400 text-[11px] font-sans hover:underline">Tes Endpoint &rarr;</a>
                </div>

                <div class="flex items-center justify-between p-3 rounded-xl bg-dark-950 border border-slate-800/80">
                    <div class="flex items-center gap-3">
                        <span class="px-2 py-0.5 rounded bg-blue-500/10 text-blue-400 font-bold">POST</span>
                        <span class="text-slate-200">/api/exercises/index.php</span>
                    </div>
                    <span class="text-slate-400 text-[11px] font-sans">Tambah latihan baru (Khusus Admin)</span>
                </div>

                <div class="flex items-center justify-between p-3 rounded-xl bg-dark-950 border border-slate-800/80">
                    <div class="flex items-center gap-3">
                        <span class="px-2 py-0.5 rounded bg-amber-500/10 text-amber-400 font-bold">PUT</span>
                        <span class="text-slate-200">/api/exercises/detail.php?id={id}</span>
                    </div>
                    <span class="text-slate-400 text-[11px] font-sans">Update data latihan (Khusus Admin)</span>
                </div>

                <div class="flex items-center justify-between p-3 rounded-xl bg-dark-950 border border-slate-800/80">
                    <div class="flex items-center gap-3">
                        <span class="px-2 py-0.5 rounded bg-rose-500/10 text-rose-400 font-bold">DELETE</span>
                        <span class="text-slate-200">/api/exercises/detail.php?id={id}</span>
                    </div>
                    <span class="text-slate-400 text-[11px] font-sans">Hapus latihan (Khusus Admin)</span>
                </div>
            </div>
        </div>

        <!-- 3. PROGRAMS -->
        <div class="bg-dark-900 border border-slate-800 rounded-2xl p-6">
            <h3 class="text-sm font-bold uppercase tracking-wider text-blue-400 mb-4 flex items-center gap-2">
                <i data-lucide="calendar" class="w-4 h-4"></i> Program Workout (/api/programs)
            </h3>
            <div class="space-y-3 font-mono text-xs">
                <div class="flex items-center justify-between p-3 rounded-xl bg-dark-950 border border-slate-800/80">
                    <div class="flex items-center gap-3">
                        <span class="px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 font-bold">GET</span>
                        <span class="text-slate-200">/api/programs/index.php</span>
                    </div>
                    <a href="api/programs/index.php" target="_blank" class="text-blue-400 text-[11px] font-sans hover:underline">Tes Endpoint &rarr;</a>
                </div>

                <div class="flex items-center justify-between p-3 rounded-xl bg-dark-950 border border-slate-800/80">
                    <div class="flex items-center gap-3">
                        <span class="px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 font-bold">GET</span>
                        <span class="text-slate-200">/api/programs/detail.php?id=full-body-starter</span>
                    </div>
                    <a href="api/programs/detail.php?id=full-body-starter" target="_blank" class="text-blue-400 text-[11px] font-sans hover:underline">Tes Endpoint &rarr;</a>
                </div>

                <div class="flex items-center justify-between p-3 rounded-xl bg-dark-950 border border-slate-800/80">
                    <div class="flex items-center gap-3">
                        <span class="px-2 py-0.5 rounded bg-blue-500/10 text-blue-400 font-bold">POST</span>
                        <span class="text-slate-200">/api/programs/index.php</span>
                    </div>
                    <span class="text-slate-400 text-[11px] font-sans">Tambah program baru (Khusus Admin)</span>
                </div>
            </div>
        </div>

        <!-- 4. ARTICLES -->
        <div class="bg-dark-900 border border-slate-800 rounded-2xl p-6">
            <h3 class="text-sm font-bold uppercase tracking-wider text-purple-400 mb-4 flex items-center gap-2">
                <i data-lucide="newspaper" class="w-4 h-4"></i> Artikel Edukasi (/api/articles)
            </h3>
            <div class="space-y-3 font-mono text-xs">
                <div class="flex items-center justify-between p-3 rounded-xl bg-dark-950 border border-slate-800/80">
                    <div class="flex items-center gap-3">
                        <span class="px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 font-bold">GET</span>
                        <span class="text-slate-200">/api/articles/index.php</span>
                    </div>
                    <a href="api/articles/index.php" target="_blank" class="text-purple-400 text-[11px] font-sans hover:underline">Tes Endpoint &rarr;</a>
                </div>

                <div class="flex items-center justify-between p-3 rounded-xl bg-dark-950 border border-slate-800/80">
                    <div class="flex items-center gap-3">
                        <span class="px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 font-bold">GET</span>
                        <span class="text-slate-200">/api/articles/detail.php?slug=protein-dan-pembentukan-otot</span>
                    </div>
                    <a href="api/articles/detail.php?slug=protein-dan-pembentukan-otot" target="_blank" class="text-purple-400 text-[11px] font-sans hover:underline">Tes Endpoint &rarr;</a>
                </div>
            </div>
        </div>

        <!-- 5. STATS -->
        <div class="bg-dark-900 border border-slate-800 rounded-2xl p-6">
            <h3 class="text-sm font-bold uppercase tracking-wider text-amber-400 mb-4 flex items-center gap-2">
                <i data-lucide="bar-chart-2" class="w-4 h-4"></i> Statistik Dashboard (/api/stats.php)
            </h3>
            <div class="flex items-center justify-between p-3 rounded-xl bg-dark-950 border border-slate-800/80 font-mono text-xs">
                <div class="flex items-center gap-3">
                    <span class="px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 font-bold">GET</span>
                    <span class="text-slate-200">/api/stats.php</span>
                </div>
                <a href="api/stats.php" target="_blank" class="text-amber-400 text-[11px] font-sans hover:underline">Tes Endpoint &rarr;</a>
            </div>
        </div>
    </div>
</div>

<footer class="border-t border-slate-800 bg-dark-900/60 py-6 text-center text-xs text-slate-500">
    FitHome &bull; Proyek Tugas Akhir Pemrograman Web
</footer>

<script>lucide.createIcons();</script>
</body>
</html>
