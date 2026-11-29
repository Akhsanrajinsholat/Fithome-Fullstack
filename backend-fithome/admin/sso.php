<?php
/**
 * Single Sign-On (SSO) Bridge (Khusus Lingkungan Development)
 * Memungkinkan user admin yang sudah login di React Web (Firebase)
 * untuk otomatis masuk ke Panel Admin PHP tanpa perlu login ulang.
 */

require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';

initSecureSession();

// Izinkan ditampilkan di dalam iframe web React localhost:5173
header_remove("X-Frame-Options");
header("Content-Security-Policy: frame-ancestors 'self' http://localhost:5173 http://localhost:* http://127.0.0.1:*");

$email = trim($_GET['email'] ?? '');
$target = trim($_GET['target'] ?? 'index.php');

// Sanitasi target redirect agar tidak open-redirect
$allowedTargets = ['index.php', 'exercises.php', 'programs.php', 'articles.php', 'users.php'];
if (!in_array($target, $allowedTargets, true)) {
    $target = 'index.php';
}

// Jika tidak ada email dan belum ada session, redirect ke login biasa
if (empty($email)) {
    if (!empty($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'admin') {
        header("Location: {$target}");
        exit();
    }
    header('Location: login.php');
    exit();
}

// Validasi format email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: login.php?error=unauthorized');
    exit();
}

try {
    $pdo = getDbConnection();

    // Cari user di database
    $stmt = $pdo->prepare("SELECT id, name, email, password, role, avatar FROM users WHERE LOWER(email) = LOWER(:email)");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if ($user) {
        // Jika user adalah admin atau super admin
        if ($user['role'] === 'admin' || strtolower($email) === 'akhsankeduaa@gmail.com') {
            if ($user['role'] !== 'admin') {
                $upd = $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = :id");
                $upd->execute([':id' => $user['id']]);
                $user['role'] = 'admin';
            }
            session_regenerate_id(true);
            unset($user['password']);
            $_SESSION['user'] = $user;
            header("Location: {$target}");
            exit();
        } else {
            $_SESSION['flash_error'] = "Akun belum memiliki hak akses Administrator.";
            header('Location: login.php?error=unauthorized');
            exit();
        }
    } else {
        // Jika akun super-admin belum ada di DB PHP lokal, buatkan dengan password acak aman
        if (strtolower($email) === 'akhsankeduaa@gmail.com') {
            $randomSecurePassword = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
            $insert = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, 'admin')");
            $insert->execute([
                ':name' => 'Akhsan (Admin)',
                ':email' => $email,
                ':password' => $randomSecurePassword
            ]);
            $newId = (int)$pdo->lastInsertId();

            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => $newId,
                'name' => 'Akhsan (Admin)',
                'email' => $email,
                'role' => 'admin',
                'avatar' => null
            ];
            header("Location: {$target}");
            exit();
        }

        header('Location: login.php?error=unauthorized');
        exit();
    }

} catch (Throwable $e) {
    logSecurityException('SSO', $e);
    header('Location: login.php?error=unauthorized');
    exit();
}
