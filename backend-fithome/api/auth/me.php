<?php
/**
 * GET /api/auth/me.php - Info user yang sedang aktif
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

$user = getCurrentUser();
if (!$user) {
    sendJsonError('Belum login.', 401);
}

// Ambil data terbaru dari database agar role, nama, dan avatar selalu akurat
try {
    $pdo = getDbConnection();
    $stmt = $pdo->prepare("SELECT id, name, email, role, avatar FROM users WHERE id = :id");
    $stmt->execute([':id' => (int)$user['id']]);
    $freshUser = $stmt->fetch();

    if (!$freshUser) {
        destroySecureSession();
        sendJsonError('Sesi pengguna tidak lagi valid.', 401);
    }

    $_SESSION['user'] = $freshUser;
    sendJsonResponse(['user' => $freshUser], 200);
} catch (Throwable $e) {
    logSecurityException('ApiMe', $e);
    sendJsonResponse(['user' => $user], 200);
}
