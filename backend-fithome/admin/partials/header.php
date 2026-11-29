<?php
if (!ob_get_level()) {
    ob_start();
}
require_once __DIR__ . '/../../config/security.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth_middleware.php';

initSecureSession();

// Cek apakah admin sudah login
$currentUser = requireWebAdmin();

// Izinkan ditampilkan di dalam iframe web React localhost:5173
header_remove("X-Frame-Options");
header("Content-Security-Policy: frame-ancestors 'self' http://localhost:5173 http://localhost:* http://127.0.0.1:*");

$currentPage = basename($_SERVER['PHP_SELF']);
$dbStatus = checkDbConnection();
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Admin Panel' ?> — FitHome</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#f0fdf4',
                            500: '#22c55e',
                            600: '#16a34a',
                            700: '#15803d',
                        },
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
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        /* Custom scrollbar */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #0f172a; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #475569; }
    </style>
</head>
<body class="bg-dark-950 text-slate-100 min-h-screen flex flex-col font-sans antialiased">

<div class="flex flex-1 min-h-screen">
    <!-- SIDEBAR -->
    <aside class="w-64 bg-dark-900 border-r border-slate-800 flex flex-col justify-between shrink-0">
        <div>
            <!-- BRAND / LOGO -->
            <div class="p-5 border-b border-slate-800 flex items-center justify-between">
                <a href="index.php" class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-emerald-500 to-teal-400 flex items-center justify-center font-black text-black text-lg shadow-lg shadow-emerald-500/20">
                        FH
                    </div>
                    <div>
                        <span class="font-extrabold text-lg tracking-tight text-white">FitHome</span>
                        <span class="block text-[10px] uppercase font-bold text-emerald-400 tracking-wider">Admin Panel</span>
                    </div>
                </a>
            </div>

            <!-- STATUS BADGE -->
            <div class="px-5 py-3 border-b border-slate-800/60 bg-dark-950/40 text-xs">
                <div class="flex items-center justify-between text-slate-400">
                    <span class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full <?= $dbStatus['connected'] ? 'bg-emerald-400 animate-pulse' : 'bg-red-400' ?>"></span>
                        DB: <?= strtoupper($dbStatus['driver']) ?>
                    </span>
                    <span class="text-[11px] font-mono text-slate-500 truncate max-w-[100px]" title="<?= htmlspecialchars($dbStatus['database']) ?>">
                        <?= htmlspecialchars(basename($dbStatus['database'])) ?>
                    </span>
                </div>
            </div>

            <!-- NAV LINKS -->
            <nav class="p-3 space-y-1 text-sm font-medium">
                <a href="index.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-all <?= $currentPage === 'index.php' ? 'bg-emerald-500/10 text-emerald-400 font-semibold border-l-2 border-emerald-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' ?>">
                    <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                    Dashboard
                </a>

                <div class="pt-3 pb-1.5 px-3 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    Manajemen Konten
                </div>

                <a href="exercises.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-all <?= $currentPage === 'exercises.php' ? 'bg-emerald-500/10 text-emerald-400 font-semibold border-l-2 border-emerald-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' ?>">
                    <i data-lucide="dumbbell" class="w-4 h-4"></i>
                    Latihan (Exercises)
                </a>

                <a href="programs.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-all <?= $currentPage === 'programs.php' ? 'bg-emerald-500/10 text-emerald-400 font-semibold border-l-2 border-emerald-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' ?>">
                    <i data-lucide="calendar" class="w-4 h-4"></i>
                    Program Workout
                </a>

                <a href="articles.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-all <?= $currentPage === 'articles.php' ? 'bg-emerald-500/10 text-emerald-400 font-semibold border-l-2 border-emerald-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' ?>">
                    <i data-lucide="newspaper" class="w-4 h-4"></i>
                    Artikel Nutrisi
                </a>

                <div class="pt-3 pb-1.5 px-3 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    Pengguna & Sistem
                </div>

                <a href="users.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-all <?= $currentPage === 'users.php' ? 'bg-emerald-500/10 text-emerald-400 font-semibold border-l-2 border-emerald-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' ?>">
                    <i data-lucide="users" class="w-4 h-4"></i>
                    Pengguna (Users)
                </a>

                <a href="../" target="_blank" class="flex items-center justify-between px-3.5 py-2.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800/60 transition-all">
                    <span class="flex items-center gap-3">
                        <i data-lucide="book-open" class="w-4 h-4"></i>
                        Dokumentasi API
                    </span>
                    <i data-lucide="external-link" class="w-3.5 h-3.5 text-slate-500"></i>
                </a>
            </nav>
        </div>

        <!-- USER PROFILE IN SIDEBAR -->
        <div class="p-4 border-t border-slate-800 bg-dark-900/80">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-full bg-emerald-600/30 text-emerald-400 border border-emerald-500/30 flex items-center justify-center font-bold text-xs shrink-0">
                        <?= strtoupper(substr($currentUser['name'] ?? 'A', 0, 1)) ?>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-white truncate"><?= htmlspecialchars($currentUser['name'] ?? 'Admin') ?></p>
                        <p class="text-[10px] text-slate-400 truncate"><?= htmlspecialchars($currentUser['email'] ?? '') ?></p>
                    </div>
                </div>
                <a href="logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar dari Panel Admin FitHome?');" title="Logout" class="p-1.5 text-slate-400 hover:text-red-400 hover:bg-red-500/10 rounded-lg transition">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                </a>
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT WRAPPER -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- TOPBAR -->
        <header class="h-16 bg-dark-900/80 backdrop-blur border-b border-slate-800 px-6 flex items-center justify-between sticky top-0 z-30">
            <div class="flex items-center gap-3">
                <h1 class="text-lg font-bold text-white"><?= $pageTitle ?? 'Dashboard' ?></h1>
            </div>
            <div class="flex items-center gap-3">
                <a href="../setup.php" class="text-xs bg-slate-800 hover:bg-slate-700 text-slate-300 px-3 py-1.5 rounded-lg border border-slate-700 flex items-center gap-1.5 transition">
                    <i data-lucide="database" class="w-3.5 h-3.5 text-emerald-400"></i>
                    Reset / Seeder
                </a>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                    Admin Active
                </span>
            </div>
        </header>

        <!-- PAGE CONTENT CONTAINER -->
        <main class="flex-1 p-6 md:p-8 bg-dark-950 overflow-y-auto">
            <!-- Flash Message Alert -->
            <?php if (isset($_SESSION['flash_success'])): ?>
                <div class="mb-6 p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 flex items-center gap-3">
                    <i data-lucide="check-circle" class="w-5 h-5 shrink-0"></i>
                    <span><?= htmlspecialchars($_SESSION['flash_success']) ?></span>
                </div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['flash_error'])): ?>
                <div class="mb-6 p-4 rounded-xl bg-red-500/10 border border-red-500/30 text-red-400 flex items-center gap-3">
                    <i data-lucide="alert-circle" class="w-5 h-5 shrink-0"></i>
                    <span><?= htmlspecialchars($_SESSION['flash_error']) ?></span>
                </div>
                <?php unset($_SESSION['flash_error']); ?>
            <?php endif; ?>
