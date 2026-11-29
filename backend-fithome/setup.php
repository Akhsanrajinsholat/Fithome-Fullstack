
<?php
/**
 * FitHome - Database Setup
 * Hanya dapat dijalankan melalui PHP CLI.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Akses ditolak. Setup hanya dapat dijalankan melalui terminal.');
}

require_once __DIR__ . '/config/database.php';

echo "Memeriksa koneksi database...\n";

$dbCheck = checkDbConnection();

if (!$dbCheck['connected']) {
    exit("Koneksi database gagal. Periksa konfigurasi database.\n");
}

echo "Database terhubung: {$dbCheck['database']}\n";
echo "Menjalankan migrasi dan seeder...\n";

require_once __DIR__ . '/database/seed.php';

echo "\nSetup database selesai.\n";
