<?php
/**
 * POST /api/auth/register.php
 * Body: { "name": "...", "email": "...", "password": "..." }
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
$name = trim($input['name'] ?? '');
$email = trim($input['email'] ?? '');
// Rule F: trim() hanya pada email, bukan password.
$password = (string)($input['password'] ?? '');

if (empty($name) || empty($email) || $password === '') {
    sendJsonError('Nama, email, dan kata sandi wajib diisi.', 422);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendJsonError('Format email tidak valid.', 422);
}

if (strlen($password) < 6) {
    sendJsonError('Kata sandi minimal 6 karakter.', 422);
}

try {
    $pdo = getDbConnection();
    
    // Cek apakah email sudah terdaftar
    $check = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = LOWER(:email)");
    $check->execute([':email' => $email]);
    if ($check->fetch()) {
        sendJsonError('Email sudah terdaftar. Silakan gunakan email lain atau login.', 409);
    }

    // Rule A: Gunakan password_hash() dengan PASSWORD_DEFAULT
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, 'user')");
    $stmt->execute([
        ':name' => $name,
        ':email' => $email,
        ':password' => $hashed
    ]);

    $userId = (int)$pdo->lastInsertId();
    $newUser = [
        'id' => $userId,
        'name' => $name,
        'email' => $email,
        'role' => 'user',
        'avatar' => null
    ];

    session_regenerate_id(true);
    $_SESSION['user'] = $newUser;
    $token = generateAuthToken($newUser);

    sendJsonResponse([
        'user' => $newUser,
        'token' => $token
    ], 201, 'Registrasi berhasil!');

} catch (Throwable $e) {
    logSecurityException('ApiRegister', $e);
    sendJsonError(getGenericErrorMessage(), 500);
}
