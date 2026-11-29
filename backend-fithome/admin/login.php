<?php
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';

initSecureSession();

// Jika sudah login sebagai admin, langsung arahkan ke index.php
if (!empty($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'admin') {
    header('Location: index.php');
    exit();
}

$error = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    // 1. Validasi CSRF Token
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($csrfToken)) {
        $error = 'Sesi formulir telah kedaluwarsa atau tidak valid. Silakan muat ulang halaman.';
    } else {
        // 2. Sanitasi & Validasi Input
        // Rule F: trim() hanya pada email, bukan password. Password diproses persis seperti input pengguna.
        $email = trim($_POST['email'] ?? '');
        $password = (string)($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $error = 'Email dan kata sandi wajib diisi.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Format email yang dimasukkan tidak valid.';
        } else {
            try {
                $pdo = getDbConnection();
                $clientIp = getClientIp();

                // 3. Brute Force Protection (Rate Limiting)
                // Maksimal 5 percobaan gagal dalam 15 menit berdasarkan IP & Email
                $rateLimit = checkLoginRateLimit($pdo, $email, $clientIp);

                if (!$rateLimit['allowed']) {
                    $error = $rateLimit['message'];
                } else {
                    // 4. Cari pengguna di database menggunakan Prepared Statement
                    $stmt = $pdo->prepare("SELECT id, name, email, password, role, avatar FROM users WHERE LOWER(email) = LOWER(:email)");
                    $stmt->execute([':email' => $email]);
                    $user = $stmt->fetch();

                    // Pencegahan Timing Attack: lakukan dummy hash verification jika user tidak ditemukan
                    $dummyHash = '$2y$10$cf8o9p5Q1A6mH2K7eL9n0OGVwR1tZ8yX2uJ5mK0oP3qS6vB9yD1e.';
                    $passwordValid = false;

                    if ($user && !empty($user['password'])) {
                        $passwordValid = password_verify($password, $user['password']);
                    } else {
                        password_verify($password, $dummyHash);
                    }

                    // Rule A & D: Periksa password dan pastikan role adalah admin
                    // Berikan pesan kesalahan yang seragam tanpa membocorkan apakah email terdaftar
                    if (!$user || !$passwordValid || ($user['role'] ?? '') !== 'admin') {
                        recordLoginAttempt($pdo, $email, $clientIp, false);
                        $error = 'Email atau kata sandi tidak valid.';
                    } else {
                        // 5. Login Berhasil:
                        // Catat keberhasilan (menghapus catatan percobaan gagal untuk IP/email ini)
                        recordLoginAttempt($pdo, $email, $clientIp, true);

                        // Rule C: Regenerasi Session ID untuk mencegah Session Fixation
                        session_regenerate_id(true);

                        // Rule A: Jangan pernah menyimpan hash password di dalam session
                        unset($user['password']);
                        $_SESSION['user'] = $user;

                        // Regenerasi CSRF token setelah autentikasi sukses
                        regenerateCsrfToken();

                        header('Location: index.php');
                        exit();
                    }
                }
            } catch (Throwable $e) {
                // Rule E: Jangan tampilkan $e->getMessage() ke pengguna
                logSecurityException('AdminLogin', $e);
                $error = getGenericErrorMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin — FitHome</title>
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
<body class="bg-dark-950 text-slate-100 min-h-screen flex items-center justify-center p-4">

<div class="w-full max-w-md">
    <!-- LOGO / HEADER -->
    <div class="text-center mb-8">
        <div class="inline-flex w-14 h-14 rounded-2xl bg-gradient-to-tr from-emerald-500 to-teal-400 items-center justify-center font-black text-black text-2xl shadow-xl shadow-emerald-500/20 mb-3">
            FH
        </div>
        <h1 class="text-2xl font-black tracking-tight text-white">FitHome Admin</h1>
        <p class="text-xs text-slate-400 mt-1">Masuk untuk mengelola seluruh konten dan pengguna aplikasi</p>
    </div>

    <!-- CARD -->
    <div class="bg-dark-900 border border-slate-800 rounded-2xl p-6 md:p-8 shadow-2xl">
        <?php if ($error): ?>
            <div class="mb-5 p-3.5 rounded-xl bg-red-500/10 border border-red-500/30 text-red-400 text-sm flex items-center gap-2.5">
                <i data-lucide="alert-triangle" class="w-4 h-4 shrink-0"></i>
                <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error']) && $_GET['error'] === 'unauthorized'): ?>
            <div class="mb-5 p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-400 text-sm flex items-center gap-2.5">
                <i data-lucide="shield-alert" class="w-4 h-4 shrink-0"></i>
                <span>Silakan login dengan akun Administrator terlebih dahulu.</span>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="space-y-4" autocomplete="off">
            <!-- CSRF Protection Token -->
            <?= getCsrfField() ?>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Email Administrator</label>
                <div class="relative">
                    <i data-lucide="mail" class="w-4 h-4 text-slate-500 absolute left-3.5 top-3"></i>
                    <input type="email" name="email"
                           value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                           required
                           autocomplete="email"
                           placeholder="nama@domain.com"
                           class="w-full pl-10 pr-4 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Kata Sandi</label>
                <div class="relative">
                    <i data-lucide="lock" class="w-4 h-4 text-slate-500 absolute left-3.5 top-3"></i>
                    <input type="password" name="password"
                           value=""
                           required
                           autocomplete="current-password"
                           placeholder="••••••••"
                           class="w-full pl-10 pr-4 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">
                </div>
            </div>

            <button type="submit"
                    class="w-full py-3 px-4 rounded-xl font-bold text-sm bg-gradient-to-r from-emerald-500 to-teal-500 text-black hover:from-emerald-400 hover:to-teal-400 transition shadow-lg shadow-emerald-500/25 flex items-center justify-center gap-2 mt-2">
                <i data-lucide="log-in" class="w-4 h-4"></i>
                Masuk ke Panel Admin
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-800 text-center">
            <p class="text-[11px] text-slate-500">
                FitHome Administrator Portal &bull; Akses Terproteksi
            </p>
        </div>
    </div>
</div>

<script>lucide.createIcons();</script>
</body>
</html>
