<?php
/**
 * POST /api/auth/sync_user.php
 * Sinkronisasi akun dari Firebase Auth ke Database PHP (MySQL / SQLite)
 * 
 * Body JSON:
 * {
 *   "name": "Budi Santoso",
 *   "email": "budi@gmail.com"
 * }
 */

require_once __DIR__ . '/../../config/security.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/auth_middleware.php';

initSecureSession();
handleCors();

// Hanya izinkan metode POST untuk manipulasi data
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonError('Method tidak diizinkan. Gunakan POST.', 405);
}

// Super admin default yang diizinkan untuk inisialisasi awal
$SUPER_ADMINS = ['akhsankeduaa@gmail.com', 'admin@fithome.id'];

$input = getJsonInput();
$email = trim($input['email'] ?? '');
$name = trim($input['name'] ?? '');

if (empty($email)) {
    sendJsonError('Email wajib diisi.', 422);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendJsonError('Format email tidak valid.', 422);
}

if (empty($name)) {
    // Ambil nama dari bagian depan email jika tidak disediakan
    $parts = explode('@', $email);
    $name = ucwords(str_replace(['.', '_', '-'], ' ', $parts[0]));
}

try {
    $pdo = getDbConnection();

    // Cek apakah user sudah ada di database
    $stmt = $pdo->prepare("SELECT id, name, email, role, avatar, created_at FROM users WHERE LOWER(email) = LOWER(:email)");
    $stmt->execute([':email' => $email]);
    $existing = $stmt->fetch();

    if ($existing) {
        // Jika nama berbeda dan ada nama baru yang valid, perbarui nama tampilan
        if (!empty($name) && $name !== $existing['name']) {
            $upd = $pdo->prepare("UPDATE users SET name = :name WHERE id = :id");
            $upd->execute([':name' => $name, ':id' => $existing['id']]);
            $existing['name'] = $name;
        }

        sendJsonResponse([
            'user' => $existing,
            'isNew' => false,
            'isAdmin' => ($existing['role'] === 'admin')
        ], 200, 'User sudah tersinkronisasi.');
    }

    // KEAMANAN OTORISASI:
    // Role administrator TIDAK BOLEH ditentukan dari input request body pengguna ($input['role'])!
    // Akun baru selalu mendapat role 'user', kecuali jika terdaftar secara eksplisit dalam daftar SUPER_ADMINS.
    $role = 'user';
    if (in_array(strtolower($email), array_map('strtolower', $SUPER_ADMINS), true)) {
        $role = 'admin';
    }

    // Generate random dummy password hash aman untuk user yang login via Firebase
    $dummyHash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);

    $insert = $pdo->prepare("
        INSERT INTO users (name, email, password, role)
        VALUES (:name, :email, :password, :role)
    ");
    $insert->execute([
        ':name' => $name,
        ':email' => $email,
        ':password' => $dummyHash,
        ':role' => $role
    ]);

    $newId = (int)$pdo->lastInsertId();

    $newUser = [
        'id' => $newId,
        'name' => $name,
        'email' => $email,
        'role' => $role,
        'created_at' => date('Y-m-d H:i:s')
    ];

    sendJsonResponse([
        'user' => $newUser,
        'isNew' => true,
        'isAdmin' => ($role === 'admin')
    ], 201, 'User baru berhasil didaftarkan ke database!');

} catch (Throwable $e) {
    logSecurityException('SyncUser', $e);
    sendJsonError('Gagal sinkronisasi user. Silakan coba beberapa saat lagi.', 500);
}
