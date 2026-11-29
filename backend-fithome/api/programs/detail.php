<?php
/**
 * GET    /api/programs/detail.php?id=... (atau ?slug=...) — Detail program
 * PUT    /api/programs/detail.php?id=... — Update program (requires admin)
 * DELETE /api/programs/detail.php?id=... — Hapus program (requires admin)
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/auth_middleware.php';

handleCors();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$id = $_GET['id'] ?? null;
$slug = $_GET['slug'] ?? null;

if (!$id && !$slug) {
    sendJsonError('Parameter id atau slug wajib disertakan.', 400);
}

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

try {
    $pdo = getDbConnection();

    // GET SINGLE
    if ($method === 'GET') {
        if ($id) {
            $stmt = $pdo->prepare("SELECT * FROM programs WHERE id = :id");
            $stmt->execute([':id' => $id]);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM programs WHERE slug = :slug");
            $stmt->execute([':slug' => $slug]);
        }
        $row = $stmt->fetch();
        if (!$row) {
            sendJsonError('Program tidak ditemukan.', 404);
        }
        sendJsonResponse(formatProgram($row));

    // UPDATE (PUT / PATCH)
    } elseif ($method === 'PUT' || $method === 'PATCH' || ($method === 'POST' && isset($_POST['_method']) && $_POST['_method'] === 'PUT')) {
        requireApiAdmin();
        $input = getJsonInput();

        if ($id) {
            $chk = $pdo->prepare("SELECT id FROM programs WHERE id = :id");
            $chk->execute([':id' => $id]);
        } else {
            $chk = $pdo->prepare("SELECT id FROM programs WHERE slug = :slug");
            $chk->execute([':slug' => $slug]);
        }
        $existing = $chk->fetch();
        if (!$existing) {
            sendJsonError('Program yang akan diupdate tidak ditemukan.', 404);
        }
        $targetId = $existing['id'];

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
            UPDATE programs SET
                slug = :slug,
                name = :name,
                subtitle = :subtitle,
                description = :description,
                target = :target,
                difficulty = :difficulty,
                difficulty_label = :difficulty_label,
                days_per_week = :days_per_week,
                session_duration = :session_duration,
                total_weeks = :total_weeks,
                image = :image,
                tags = :tags,
                goals = :goals,
                schedule = :schedule
            WHERE id = :id
        ");

        $stmt->execute([
            ':id' => $targetId,
            ':slug' => $input['slug'] ?? $targetId,
            ':name' => $input['name'] ?? '',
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

        sendJsonResponse(['id' => $targetId], 200, 'Program berhasil diperbarui.');

    // DELETE
    } elseif ($method === 'DELETE' || ($method === 'POST' && isset($_POST['_method']) && $_POST['_method'] === 'DELETE')) {
        requireApiAdmin();
        if ($id) {
            $del = $pdo->prepare("DELETE FROM programs WHERE id = :id");
            $del->execute([':id' => $id]);
        } else {
            $del = $pdo->prepare("DELETE FROM programs WHERE slug = :slug");
            $del->execute([':slug' => $slug]);
        }
        sendJsonResponse(null, 200, 'Program berhasil dihapus.');

    } else {
        sendJsonError('Method tidak didukung. Gunakan GET, PUT, atau DELETE.', 405);
    }

} catch (Throwable $e) {
    sendJsonError('Error pada operasi program: ' . $e->getMessage(), 500);
}
