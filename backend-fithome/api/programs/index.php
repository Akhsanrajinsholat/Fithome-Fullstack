<?php
/**
 * GET  /api/programs/index.php  — List all workout programs
 * POST /api/programs/index.php — Create new program (requires admin)
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/auth_middleware.php';

handleCors();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function formatProgram($row) {
    if (!$row) return null;
    $jsonFields = ['tags', 'goals', 'schedule'];
    foreach ($jsonFields as $field) {
        if (isset($row[$field]) && is_string($row[$field])) {
            $decoded = json_decode($row[$field], true);
            $row[$field] = $decoded !== null ? $decoded : [];
        }
    }
    $row['daysPerWeek'] = (int)($row['days_per_week'] ?? 3);
    $row['sessionDuration'] = $row['session_duration'] ?? '';
    $row['totalWeeks'] = (int)($row['total_weeks'] ?? 4);
    $row['difficultyLabel'] = $row['difficulty_label'] ?? '';
    return $row;
}

if ($method === 'GET') {
    try {
        $pdo = getDbConnection();
        $query = "SELECT * FROM programs ORDER BY name ASC";
        $stmt = $pdo->query($query);
        $rows = $stmt->fetchAll();
        $formatted = array_map('formatProgram', $rows);
        sendJsonResponse($formatted, 200);
    } catch (Throwable $e) {
        sendJsonError('Gagal mengambil data program: ' . $e->getMessage(), 500);
    }

} elseif ($method === 'POST') {
    requireApiAdmin();
    $input = getJsonInput();

    $name = trim($input['name'] ?? '');
    $slug = trim($input['slug'] ?? '');
    if (empty($slug) && !empty($name)) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
    }
    $id = trim($input['id'] ?? $slug);

    if (empty($name) || empty($slug)) {
        sendJsonError('Nama dan slug program wajib diisi.', 422);
    }

    try {
        $pdo = getDbConnection();

        // Cek keunikan slug / id
        $chk = $pdo->prepare("SELECT id FROM programs WHERE id = :id OR slug = :slug");
        $chk->execute([':id' => $id, ':slug' => $slug]);
        if ($chk->fetch()) {
            sendJsonError("Program dengan ID atau Slug ini sudah ada.", 409);
        }

        $toJson = function($v) {
            if (is_array($v)) return json_encode($v, JSON_UNESCAPED_UNICODE);
            if (is_string($v) && !empty($v)) {
                $decoded = json_decode($v, true);
                if ($decoded !== null) return $v;
                $arr = array_filter(array_map('trim', explode("\n", $v)));
                return json_encode(array_values($arr), JSON_UNESCAPED_UNICODE);
            }
            return null;
        };

        $stmt = $pdo->prepare("
            INSERT INTO programs (
                id, slug, name, subtitle, description, target, difficulty, difficulty_label,
                days_per_week, session_duration, total_weeks, image, tags, goals, schedule
            ) VALUES (
                :id, :slug, :name, :subtitle, :description, :target, :difficulty, :difficulty_label,
                :days_per_week, :session_duration, :total_weeks, :image, :tags, :goals, :schedule
            )
        ");

        $stmt->execute([
            ':id' => $id,
            ':slug' => $slug,
            ':name' => $name,
            ':subtitle' => $input['subtitle'] ?? '',
            ':description' => $input['description'] ?? '',
            ':target' => $input['target'] ?? '',
            ':difficulty' => $input['difficulty'] ?? 'beginner',
            ':difficulty_label' => $input['difficulty_label'] ?? $input['difficultyLabel'] ?? 'Pemula',
            ':days_per_week' => (int)($input['days_per_week'] ?? $input['daysPerWeek'] ?? 3),
            ':session_duration' => $input['session_duration'] ?? $input['sessionDuration'] ?? '30-40 menit',
            ':total_weeks' => (int)($input['total_weeks'] ?? $input['totalWeeks'] ?? 4),
            ':image' => $input['image'] ?? '',
            ':tags' => $toJson($input['tags'] ?? null),
            ':goals' => $toJson($input['goals'] ?? null),
            ':schedule' => $toJson($input['schedule'] ?? null),
        ]);

        sendJsonResponse(['id' => $id, 'slug' => $slug], 201, 'Program berhasil dibuat.');

    } catch (Throwable $e) {
        sendJsonError('Gagal menambahkan program: ' . $e->getMessage(), 500);
    }

} else {
    sendJsonError('Method tidak didukung. Gunakan GET atau POST.', 405);
}
