<?php
/**
 * POST or GET /api/auth/logout.php
 */

require_once __DIR__ . '/../../config/security.php';
require_once __DIR__ . '/../../config/cors.php';

handleCors();

destroySecureSession();

sendJsonResponse(null, 200, 'Berhasil logout.');
