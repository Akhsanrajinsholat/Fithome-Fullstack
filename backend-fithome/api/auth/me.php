<?php
/**
 * GET /api/auth/me.php - Info user yang sedang aktif
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/auth_middleware.php';

handleCors();

$user = getCurrentUser();
if (!$user) {
    sendJsonError('Belum login.', 401);
}

sendJsonResponse(['user' => $user], 200);
