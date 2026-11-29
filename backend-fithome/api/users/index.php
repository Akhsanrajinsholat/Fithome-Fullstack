<?php
/**
 * GET  /api/users/index.php — List all users (requires admin)
 * POST /api/users/index.php — Create user (requires admin)
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/auth_middleware.php';

handleCors();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Semua aksi user management membutuhkan role admin
requireApiAdmin();

try {
    $pdo = getDbConnection();

    if ($method === 'GET') {
        $stmt = $pdo->query("SELECT id, name, email, role, avatar, created_at, updated_at FROM users ORDER BY id DESC");
        $users = $stmt->fetchAll();
        // Sediakan alias isAdmin boolean untuk kompatibilitas frontend
        foreach ($users as &$u) {
            $u['isAdmin'] = ($u['role'] === 'admin');
        }
        sendJsonResponse($users, 200);

    } elseif ($method === 'POST') {
        $input = getJsonInput();
        $name = trim($input['name'] ?? '');
        $email = trim($input['email'] ?? '');
        $password = trim($input['password'] ?? 'user123');
        $role = ($input['role'] ?? '') === 'admin' || !empty($input['isAdmin']) ? 'admin' : 'user';

        if (empty($name) || empty($email)) {
            sendJsonError('Nama dan email wajib diisi.', 422);
        }

        $chk = $pdo->prepare("SELECT id FROM users WHERE email = :email");
        $chk->execute([':email' => $email]);
        if ($chk->fetch()) {
            sendJsonError('Email sudah terdaftar.', 409);
        }

        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, :role)");
        $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':password' => password_hash($password, PASSWORD_BCRYPT),
            ':role' => $role
        ]);

        $id = (int)$pdo->lastInsertId();
        sendJsonResponse(['id' => $id, 'name' => $name, 'email' => $email, 'role' => $role], 201, 'User berhasil dibuat.');

    } else {
        sendJsonError('Method tidak didukung.', 405);
    }

} catch (Throwable $e) {
    sendJsonError('Gagal memproses data pengguna: ' . $e->getMessage(), 500);
}
