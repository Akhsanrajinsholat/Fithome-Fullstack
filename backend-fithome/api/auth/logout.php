<?php
/**
 * POST or GET /api/auth/logout.php
 */

require_once __DIR__ . '/../../config/cors.php';
handleCors();

if (php_sapi_name() !== 'cli') {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

require_once __DIR__ . '/../../config/security.php';

initSecureSession();
destroySecureSession();

sendJsonResponse(null, 200, 'Berhasil logout.');
