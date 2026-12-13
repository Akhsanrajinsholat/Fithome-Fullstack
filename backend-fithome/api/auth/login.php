<?php
/**
 * POST /api/auth/login.php
 * Body: { "email": "...", "password": "..." }
 */

require_once __DIR__ . '/../../config/cors.php';
handleCors();

if (php_sapi_name() !== 'cli') {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

require_once __DIR__ . '/../../config/security.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth_middleware.php';

initSecureSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonError('Method tidak diizinkan. Gunakan POST.', 405);
}

$input = getJsonInput();
$email = trim($input['email'] ?? '');
// Rule F: trim() hanya pada email, bukan password.
$password = (string)($input['password'] ?? '');

if (empty($email) || $password === '') {
    sendJsonError('Email dan kata sandi wajib diisi.', 422);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendJsonError('Format email tidak valid.', 422);
}

try {
    $pdo = getDbConnection();
    $clientIp = getClientIp();

    // Brute Force Protection (Rate Limiting)
    $rateLimit = checkLoginRateLimit($pdo, $email, $clientIp);
    if (!$rateLimit['allowed']) {
        sendJsonError($rateLimit['message'], 429);
    }

    $stmt = $pdo->prepare("SELECT id, name, email, password, role, avatar FROM users WHERE LOWER(email) = LOWER(:email)");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    // Timing attack mitigation
    $dummyHash = '$2y$10$cf8o9p5Q1A6mH2K7eL9n0OGVwR1tZ8yX2uJ5mK0oP3qS6vB9yD1e.';
    $passwordValid = false;

    if ($user && !empty($user['password'])) {
        $passwordValid = password_verify($password, $user['password']);
    } else {
        password_verify($password, $dummyHash);
    }

    if (!$user || !$passwordValid) {
        recordLoginAttempt($pdo, $email, $clientIp, false);
        sendJsonError('Email atau kata sandi tidak valid.', 401);
    }

    // Login sukses: hapus counter gagal
    recordLoginAttempt($pdo, $email, $clientIp, true);

    // Regenerasi session ID
    if (!session_regenerate_id(true)) {
    throw new RuntimeException('Gagal meregenerasi session ID.');
    }

    // Simpan data user
    unset($user['password']);
    $_SESSION['user'] = $user;

    // Pastikan session tersimpan sebelum respons dikirim
    if (!session_write_close()) {
        throw new RuntimeException('Gagal menyimpan session.');
    }
    

    // Buat token autentikasi
    $token = generateAuthToken($user);

    sendJsonResponse([
        'user' => $user,
        'token' => $token
    ], 200, 'Login berhasil!');

} catch (Throwable $e) {
    logSecurityException('ApiLogin', $e);
    sendJsonError(getGenericErrorMessage(), 500);
}
