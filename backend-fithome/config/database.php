<?php
/**
 * FitHome Backend - Database Configuration
 * Mendukung MySQL (default XAMPP) dan SQLite sebagai fallback otomatis/opsional
 */

// Konfigurasi Database
define('DB_DRIVER', getenv('DB_DRIVER') ?: 'mysql'); // 'mysql' atau 'sqlite'
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'fithome_db');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

// Path SQLite fallback
define('SQLITE_FILE', __DIR__ . '/../database/fithome.sqlite');

// Driver aktif saat runtime
$activeDriver = DB_DRIVER;

/**
 * Mendapatkan koneksi PDO
 * @param bool $autoCreateDb Buat database fithome_db jika belum ada (hanya untuk MySQL)
 * @return PDO
 */
function getDbConnection($autoCreateDb = false) {
    global $activeDriver;
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $driver = DB_DRIVER;

    // Jika driver eksplisit sqlite atau pdo_mysql tidak ada tapi sqlite ada
    $useSqlite = ($driver === 'sqlite') || (!extension_loaded('pdo_mysql') && extension_loaded('pdo_sqlite'));

    if ($useSqlite) {
        $activeDriver = 'sqlite';
        $sqliteDir = dirname(SQLITE_FILE);
        if (!is_dir($sqliteDir)) {
            mkdir($sqliteDir, 0777, true);
        }
        $pdo = new PDO('sqlite:' . SQLITE_FILE);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON;');
        return $pdo;
    }

    // Driver MySQL
    if (!extension_loaded('pdo_mysql')) {
        throw new Exception("Ekstensi 'pdo_mysql' belum diaktifkan di PHP ini. Jalankan server menggunakan 'serve.bat' atau 'C:\\xampp\\php\\php.exe -S localhost:8000'.");
    }

    try {
        if ($autoCreateDb) {
            // Koneksi awal tanpa nama DB untuk buat database
            $initDsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT);
            $initPdo = new PDO($initDsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);
            $initPdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        }

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $activeDriver = 'mysql';
        return $pdo;
    } catch (PDOException $e) {
        // Jika koneksi MySQL gagal dan database belum dibuat, coba sekali dengan autoCreateDb
        if (!$autoCreateDb && strpos($e->getMessage(), 'Unknown database') !== false) {
            return getDbConnection(true);
        }

        // Jika MySQL server mati/refused dan SQLite tersedia, fallback otomatis ke SQLite
        if (extension_loaded('pdo_sqlite') && file_exists(SQLITE_FILE)) {
            $activeDriver = 'sqlite';
            $pdo = new PDO('sqlite:' . SQLITE_FILE);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->exec('PRAGMA foreign_keys = ON;');
            return $pdo;
        }

        throw $e;
    }
}

/**
 * Cek apakah database terhubung
 * @return array [ 'connected' => bool, 'driver' => string, 'error' => string|null ]
 */
function checkDbConnection() {
    global $activeDriver;
    try {
        $db = getDbConnection();
        return [
            'connected' => true,
            'driver' => $activeDriver,
            'database' => $activeDriver === 'sqlite' ? SQLITE_FILE : DB_NAME,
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
