
<?php
/**
 * FitHome Backend - Production Database Configuration
 */

// Konfigurasi MySQL InfinityFree
define('DB_DRIVER', 'mysql');
define('DB_HOST', 'sql305.infinityfree.com');
define('DB_PORT', '3306');
define('DB_NAME', 'if0_43566080_fithome');
define('DB_USER', 'if0_43566080');
define('DB_PASS', 'nkZUKErFw1zfgW');

// File SQLite tidak digunakan di production
define('SQLITE_FILE', __DIR__ . '/../database/fithome.sqlite');

$activeDriver = 'mysql';

function getDbConnection($autoCreateDb = false) {
    global $activeDriver;
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    if (!extension_loaded('pdo_mysql')) {
        throw new Exception('Ekstensi PDO MySQL tidak tersedia.');
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $activeDriver = 'mysql';
    return $pdo;
}

function checkDbConnection() {
    global $activeDriver;

    try {
        $db = getDbConnection();

        return [
            'connected' => true,
            'driver' => $activeDriver,
            'database' => DB_NAME,
            'error' => null
        ];
    } catch (Throwable $e) {
        return [
            'connected' => false,
            'driver' => $activeDriver,
            'database' => DB_NAME,
            'error' => $e->getMessage()
        ];
    }
}
