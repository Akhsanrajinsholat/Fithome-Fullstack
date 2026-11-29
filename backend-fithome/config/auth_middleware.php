<?php
/**
 * FitHome Backend - Authentication & Authorization Middleware
 */

require_once __DIR__ . '/security.php';

if (php_sapi_name() !== 'cli' && session_status() === PHP_SESSION_NONE) {
    initSecureSession();
}

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/cors.php';

/**
 * Dapatkan user yang sedang login saat ini
 * Cek dari PHP Session atau dari Bearer Token
 * @return array|null
 */
function getCurrentUser() {
    // 1. Cek dari PHP Session
    if (!empty($_SESSION['user'])) {
        return $_SESSION['user'];
    }

    // 2. Cek dari Authorization Header (Bearer token)
    $token = getBearerToken();
    if ($token) {
        // Format token sederhana: base64(userId:timestamp:hash) atau json
        $decoded = base64_decode($token);
        if ($decoded) {
            $parts = explode(':', $decoded);
            if (count($parts) >= 2) {
                $userId = (int)$parts[0];
                try {
                    $pdo = getDbConnection();
                    $stmt = $pdo->prepare("SELECT id, name, email, role, avatar FROM users WHERE id = :id");
                    $stmt->execute([':id' => $userId]);
                    $user = $stmt->fetch();
                    if ($user) {
                        return $user;
                    }
                } catch (Throwable $e) {
                    return null;
                }
            }
        }
    }

    return null;
}

/**
 * Buat auth token sederhana untuk API
 */
function generateAuthToken($user) {
    $payload = $user['id'] . ':' . time() . ':' . substr(hash('sha256', $user['email'] . 'fithome_secret_key'), 0, 16);
    return base64_encode($payload);
}

/**
 * Wajib login untuk API endpoint
 */
function requireApiAuth() {
    $user = getCurrentUser();
    if (!$user) {
        sendJsonError('Unauthorized: Silakan login terlebih dahulu.', 401);
    }
    return $user;
}

/**
 * Wajib role admin untuk API endpoint
 */
function requireApiAdmin() {
    $user = requireApiAuth();
    if (($user['role'] ?? '') !== 'admin') {
        sendJsonError('Forbidden: Akses khusus Administrator.', 403);
    }
    return $user;
}

/**
 * Wajib login admin untuk halaman web Admin Panel
 */
function requireWebAdmin() {
    if (session_status() === PHP_SESSION_NONE) {
        initSecureSession();
    }
    $user = $_SESSION['user'] ?? null;
    if (!$user || ($user['role'] ?? '') !== 'admin') {
        header('Location: login.php?error=unauthorized');
        exit();
    }
    return $user;
}
