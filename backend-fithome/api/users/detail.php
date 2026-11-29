<?php
/**
 * GET    /api/users/detail.php?id=... — Detail user
 * PUT    /api/users/detail.php?id=... — Update role / profile user
 * DELETE /api/users/detail.php?id=... — Hapus user
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/auth_middleware.php';

handleCors();

$method = $_SERVER['REQUEST_METHOD'];
$currentAdmin = requireApiAdmin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    sendJsonError('Parameter id pengguna wajib disertakan.', 400);
}

try {
    $pdo = getDbConnection();

    if ($method === 'GET') {
        $stmt = $pdo->prepare("SELECT id, name, email, role, avatar, created_at, updated_at FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();
        if (!$user) {
            sendJsonError('Pengguna tidak ditemukan.', 404);
        }
        $user['isAdmin'] = ($user['role'] === 'admin');
        sendJsonResponse($user);

    } elseif ($method === 'PUT' || $method === 'PATCH' || ($method === 'POST' && isset($_POST['_method']) && $_POST['_method'] === 'PUT')) {
        $input = getJsonInput();

        $stmt = $pdo->prepare("SELECT id, email, role FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $existing = $stmt->fetch();
        if (!$existing) {
            sendJsonError('Pengguna tidak ditemukan.', 404);
        }

        $name = trim($input['name'] ?? '');
        $role = null;
        if (isset($input['role'])) {
            $role = $input['role'] === 'admin' ? 'admin' : 'user';
        } elseif (isset($input['isAdmin'])) {
            $role = $input['isAdmin'] ? 'admin' : 'user';
        }

        // Jangan izinkan admin menghapus status admin dirinya sendiri jika hanya 1 admin
        if ($id === (int)$currentAdmin['id'] && $role === 'user') {
            sendJsonError('Anda tidak dapat mencabut hak akses admin akun Anda sendiri.', 400);
        }

        $fields = [];
        $params = [':id' => $id];

        if (!empty($name)) {
            $fields[] = "name = :name";
            $params[':name'] = $name;
        }

        if ($role !== null) {
            $fields[] = "role = :role";
            $params[':role'] = $role;
        }

        if (!empty($input['password'])) {
            $fields[] = "password = :password";
            $params[':password'] = password_hash(trim($input['password']), PASSWORD_BCRYPT);
        }

        if (empty($fields)) {
            sendJsonError('Tidak ada data yang diubah.', 400);
        }

        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = :id";
        $updateStmt = $pdo->prepare($sql);
        $updateStmt->execute($params);

        sendJsonResponse(['id' => $id], 200, 'Data pengguna berhasil diperbarui.');

    } elseif ($method === 'DELETE' || ($method === 'POST' && isset($_POST['_method']) && $_POST['_method'] === 'DELETE')) {
        // Jangan izinkan admin menghapus dirinya sendiri
        if ($id === (int)$currentAdmin['id']) {
            sendJsonError('Anda tidak dapat menghapus akun Anda sendiri.', 400);
        }

        $del = $pdo->prepare("DELETE FROM users WHERE id = :id");
        $del->execute([':id' => $id]);
        sendJsonResponse(null, 200, 'Pengguna berhasil dihapus.');

    } else {
        sendJsonError('Method tidak didukung.', 405);
    }

} catch (Throwable $e) {
    sendJsonError('Error pada operasi user: ' . $e->getMessage(), 500);
}
