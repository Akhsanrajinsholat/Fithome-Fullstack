<?php
/**
 * FitHome - Security & Authentication Hardening Module
 * Mengelola Session Security, CSRF Protection, Rate Limiting, & Error Handling
 */

/**
 * Cek apakah koneksi saat ini menggunakan protokol HTTPS
 * @return bool
 */
function isHttps(): bool {
    if (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    return false;
}

/**
 * Inisialisasi session dengan konfigurasi cookie yang aman (HttpOnly, SameSite, Secure jika HTTPS)
 */
function initSecureSession(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (!headers_sent()) {
        // Pastikan session save path berada di folder proyek yang aman & terisolasi
        $sessionDir = __DIR__ . '/../sessions';
        if (!is_dir($sessionDir)) {
            @mkdir($sessionDir, 0700, true);
        }
        if (is_dir($sessionDir)) {
            @session_save_path($sessionDir);
            // Lindungi folder sessions agar tidak dapat diakses langsung via web server
            $htaccess = $sessionDir . '/.htaccess';
            if (!file_exists($htaccess)) {
                @file_put_contents($htaccess, "Deny from all\n");
            }
        }

        // Hindari session fixation dan pengiriman session ID via URL
        @ini_set('session.use_strict_mode', '1');
        @ini_set('session.use_only_cookies', '1');

        $isSecure = isHttps();

        
        // SameSite=None diperlukan untuk cookie lintas situs di production.
        // Localhost (termasuk localhost:8000 / 127.0.0.1:8000) tetap menggunakan Lax.
        $host = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]);
        $isLocalhost = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
        $isProduction = !$isLocalhost;

        $sameSite = $isProduction ? 'None' : 'Lax';
        $isSecure = $isProduction ? true : isHttps();

        if (PHP_VERSION_ID >= 70300) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'domain'   => '',
                'secure'   => $isSecure,
                'httponly' => true,
                'samesite' => $sameSite
            ]);
        } else {
            session_set_cookie_params(
                0,
                '/; samesite=' . strtolower($sameSite),
                '',
                $isSecure,
                true
            );
        }

    }

    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
}

/**
 * Hancurkan session dan hapus cookie session secara menyeluruh
 */
function destroySecureSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        initSecureSession();
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies') && !headers_sent()) {
        $params = session_get_cookie_params();
        if (PHP_VERSION_ID >= 70300) {
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $params['path'] ?? '/',
                'domain'   => $params['domain'] ?? '',
                'secure'   => $params['secure'] ?? false,
                'httponly' => $params['httponly'] ?? true,
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        } else {
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'] ?? '/',
                $params['domain'] ?? '',
                $params['secure'] ?? false,
                $params['httponly'] ?? true
            );
        }
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_destroy();
    }
}

/**
 * Dapatkan token CSRF aktif untuk sesi saat ini (buat baru jika belum ada)
 * @return string
 */
function getCsrfToken(): string {
    if (session_status() === PHP_SESSION_NONE) {
        initSecureSession();
    }

    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }

    return $_SESSION['csrf_token'];
}

/**
 * Render elemen HTML input hidden untuk token CSRF
 * @return string
 */
function getCsrfField(): string {
    $token = htmlspecialchars(getCsrfToken(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

/**
 * Validasi token CSRF terhadap sesi yang tersimpan menggunakan perbandingan constant-time
 * @param string|null $token
 * @return bool
 */
function verifyCsrfToken(?string $token): bool {
    if (session_status() === PHP_SESSION_NONE) {
        initSecureSession();
    }

    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Regenerasi token CSRF setelah aksi sensitif
 */
function regenerateCsrfToken(): string {
    if (session_status() === PHP_SESSION_NONE) {
        initSecureSession();
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['csrf_token_time'] = time();
    return $_SESSION['csrf_token'];
}

/**
 * Dapatkan IP address klien yang aman & terverifikasi.
 * Mencegah IP Spoofing melalui manipulasi header X-Forwarded-For / Client-IP.
 * Header proxy hanya dipercaya jika koneksi berasal dari reverse proxy terpercaya.
 * @return string
 */
function getClientIp(): string {
    $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

    // Daftar IP proxy terpercaya dari environment (jika aplikasi di belakang Cloudflare/Nginx)
    $trustedProxiesEnv = getenv('TRUSTED_PROXIES') ?: '';
    $trustedProxies = array_filter(array_map('trim', explode(',', $trustedProxiesEnv)));

    // Hanya evaluasi header jika REMOTE_ADDR benar-benar proxy terpercaya
    if (!empty($trustedProxies) && in_array($remoteAddr, $trustedProxies, true)) {
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $client = trim($parts[0]);
            if (filter_var($client, FILTER_VALIDATE_IP)) {
                return $client;
            }
        }
    }

    // Secara default, gunakan REMOTE_ADDR yang diisi langsung oleh socket TCP web server
    return filter_var($remoteAddr, FILTER_VALIDATE_IP) ? $remoteAddr : '127.0.0.1';
}

/**
 * Pastikan tabel login_attempts sudah ada di database (auto-migration transparan)
 * @param PDO $pdo
 */
function ensureLoginAttemptsTable(PDO $pdo): void {
    static $ensured = false;
    if ($ensured) {
        return;
    }

    try {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS login_attempts (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    ip_address TEXT NOT NULL,
                    email TEXT NOT NULL,
                    attempted_at DATETIME NOT NULL,
                    is_success INTEGER NOT NULL DEFAULT 0
                );
                CREATE INDEX IF NOT EXISTS idx_login_ip ON login_attempts (ip_address, attempted_at);
                CREATE INDEX IF NOT EXISTS idx_login_email ON login_attempts (email, attempted_at);
            ");
        } else {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `login_attempts` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `ip_address` VARCHAR(45) NOT NULL,
                    `email` VARCHAR(150) NOT NULL,
                    `attempted_at` DATETIME NOT NULL,
                    `is_success` TINYINT(1) NOT NULL DEFAULT 0,
                    INDEX `idx_login_ip` (`ip_address`, `attempted_at`),
                    INDEX `idx_login_email` (`email`, `attempted_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
        }
        $ensured = true;
    } catch (Throwable $e) {
        error_log('[Security] Gagal membuat tabel login_attempts: ' . $e->getMessage());
    }
}

/**
 * Periksa pembatasan percobaan login (Rate Limiting)
 * Kebijakan: Maksimal 5 percobaan gagal dalam window 15 menit (900 detik).
 * @param PDO $pdo
 * @param string $email
 * @param string $ip
 * @return array ['allowed' => bool, 'retry_after_minutes' => int, 'message' => string]
 */
function checkLoginRateLimit(PDO $pdo, string $email, string $ip): array {
    ensureLoginAttemptsTable($pdo);

    $windowSeconds = 15 * 60; // 15 menit
    $maxAttempts = 5;
    $since = date('Y-m-d H:i:s', time() - $windowSeconds);

    try {
        // 1. Cek percobaan gagal berdasarkan IP Address
        $stmtIp = $pdo->prepare("
            SELECT COUNT(*) FROM login_attempts 
            WHERE ip_address = :ip AND is_success = 0 AND attempted_at >= :since
        ");
        $stmtIp->execute([':ip' => $ip, ':since' => $since]);
        $attemptsByIp = (int)$stmtIp->fetchColumn();

        // 2. Cek percobaan gagal berdasarkan Email Akun
        $attemptsByEmail = 0;
        if (!empty($email)) {
            $stmtEmail = $pdo->prepare("
                SELECT COUNT(*) FROM login_attempts 
                WHERE LOWER(email) = LOWER(:email) AND is_success = 0 AND attempted_at >= :since
            ");
            $stmtEmail->execute([':email' => $email, ':since' => $since]);
            $attemptsByEmail = (int)$stmtEmail->fetchColumn();
        }

        $highestAttempts = max($attemptsByIp, $attemptsByEmail);

        if ($highestAttempts >= $maxAttempts) {
            // Hitung sisa waktu cooldown
            $stmtOldest = $pdo->prepare("
                SELECT MIN(attempted_at) FROM (
                    SELECT attempted_at FROM login_attempts 
                    WHERE (ip_address = :ip OR LOWER(email) = LOWER(:email)) 
                      AND is_success = 0 
                      AND attempted_at >= :since
                    ORDER BY attempted_at DESC 
                    LIMIT :limit
                ) as recent_attempts
            ");
            
            // Pada SQLite/MySQL query sederhana untuk waktu percobaan pertama dalam window
            $stmtTime = $pdo->prepare("
                SELECT attempted_at FROM login_attempts 
                WHERE (ip_address = :ip OR LOWER(email) = LOWER(:email)) 
                  AND is_success = 0 
                  AND attempted_at >= :since
                ORDER BY attempted_at ASC 
                LIMIT 1
            ");
            $stmtTime->execute([':ip' => $ip, ':email' => $email, ':since' => $since]);
            $firstAttemptTime = $stmtTime->fetchColumn();

            $remainingSeconds = $windowSeconds;
            if ($firstAttemptTime) {
                $elapsed = time() - strtotime($firstAttemptTime);
                $remainingSeconds = max(60, $windowSeconds - $elapsed);
            }
            $remainingMinutes = (int)ceil($remainingSeconds / 60);

            return [
                'allowed' => false,
                'retry_after_minutes' => $remainingMinutes,
                'message' => "Terlalu banyak percobaan login gagal. Demi keamanan akun, silakan coba lagi dalam {$remainingMinutes} menit."
            ];
        }

        return [
            'allowed' => true,
            'remaining_attempts' => max(0, $maxAttempts - $highestAttempts),
            'retry_after_minutes' => 0,
            'message' => ''
        ];

    } catch (Throwable $e) {
        error_log('[RateLimit] Error saat memeriksa rate limit: ' . $e->getMessage());
        // Fallback aman: izinkan proses jika query gagal, tapi catat error
        return ['allowed' => true, 'retry_after_minutes' => 0, 'message' => ''];
    }
}

/**
 * Catat percobaan login (sukses atau gagal) ke database
 * @param PDO $pdo
 * @param string $email
 * @param string $ip
 * @param bool $isSuccess
 */
function recordLoginAttempt(PDO $pdo, string $email, string $ip, bool $isSuccess): void {
    ensureLoginAttemptsTable($pdo);

    try {
        $now = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare("
            INSERT INTO login_attempts (ip_address, email, attempted_at, is_success) 
            VALUES (:ip, :email, :attempted_at, :is_success)
        ");
        $stmt->execute([
            ':ip' => $ip,
            ':email' => $email,
            ':attempted_at' => $now,
            ':is_success' => $isSuccess ? 1 : 0
        ]);

        // Jika berhasil login, hapus catatan gagal sebelumnya untuk IP dan email ini
        if ($isSuccess) {
            $cleanStmt = $pdo->prepare("
                DELETE FROM login_attempts 
                WHERE (ip_address = :ip OR LOWER(email) = LOWER(:email)) 
                  AND is_success = 0
            ");
            $cleanStmt->execute([':ip' => $ip, ':email' => $email]);
        }

        // Pembersihan berkala riwayat login yang lebih dari 7 hari (1 dari 50 request)
        if (random_int(1, 50) === 1) {
            $olderThan = date('Y-m-d H:i:s', time() - (7 * 86400));
            $purge = $pdo->prepare("DELETE FROM login_attempts WHERE attempted_at < :older");
            $purge->execute([':older' => $olderThan]);
        }
    } catch (Throwable $e) {
        error_log('[RateLimit] Gagal mencatat percobaan login: ' . $e->getMessage());
    }
}

/**
 * Catat error internal ke log server tanpa membocorkan detail ke pengguna
 * @param string $context
 * @param Throwable $e
 */
function logSecurityException(string $context, Throwable $e): void {
    $msg = sprintf(
        "[%s] Security Exception in %s: %s in %s:%d\nStack trace:\n%s",
        date('Y-m-d H:i:s'),
        $context,
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
        $e->getTraceAsString()
    );
    error_log($msg);
}

/**
 * Pesan error aman untuk pengguna umum
 * @return string
 */
function getGenericErrorMessage(): string {
    return 'Terjadi kesalahan pada sistem. Silakan coba lagi nanti.';
}
