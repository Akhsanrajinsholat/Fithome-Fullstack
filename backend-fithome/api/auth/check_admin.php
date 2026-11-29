<?php
/**
 * GET /api/auth/check_admin.php?email=...
 * Mengecek apakah email tertentu memiliki role admin di database PHP
 */

require_once __DIR__ . '/../../config/security.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/cors.php';

initSecureSession();
handleCors();

$email = trim($_GET['email'] ?? '');

if (empty($email)) {
    sendJsonError('Parameter email wajib disertakan.', 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendJsonError('Format email tidak valid.', 400);
}

try {
    $pdo = getDbConnection();
    // Selalu verifikasi langsung ke database, jangan gunakan hardcoded bypass
    $stmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE LOWER(email) = LOWER(:email)");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    $isAdmin = ($user && ($user['role'] ?? '') === 'admin');

    sendJsonResponse([
        'email' => $email,
        'isAdmin' => $isAdmin,
        'role' => $user['role'] ?? 'guest'
    ]);
} catch (Throwable $e) {
    logSecurityException('CheckAdmin', $e);
    sendJsonError('Gagal memeriksa status akun. Silakan coba lagi.', 500);
}
