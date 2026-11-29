
<?php
/**
 * GET /api/stats.php
 * Dashboard Statistics - Admin Only
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth_middleware.php';

handleCors();

// Hanya admin yang boleh melihat statistik dashboard.
requireApiAdmin();

try {
    $pdo = getDbConnection();

    $exercisesCount = (int) $pdo
        ->query("SELECT COUNT(*) FROM exercises")
        ->fetchColumn();

    $programsCount = (int) $pdo
        ->query("SELECT COUNT(*) FROM programs")
        ->fetchColumn();

    $articlesCount = (int) $pdo
        ->query("SELECT COUNT(*) FROM articles")
        ->fetchColumn();

    $usersCount = (int) $pdo
        ->query("SELECT COUNT(*) FROM users")
        ->fetchColumn();

    $adminsCount = (int) $pdo
        ->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")
        ->fetchColumn();

    sendJsonResponse([
        'exercises' => $exercisesCount,
        'programs' => $programsCount,
        'articles' => $articlesCount,
        'users' => $usersCount,
        'admins' => $adminsCount,
    ]);

} catch (Throwable $e) {
    sendJsonError('Gagal mengambil statistik.', 500);
}
