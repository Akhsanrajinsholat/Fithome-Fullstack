<?php
/**
 * GET    /api/exercises/detail.php?id=... (atau ?slug=...) — Detail latihan
 * PUT    /api/exercises/detail.php?id=... — Update latihan (requires admin)
 * DELETE /api/exercises/detail.php?id=... — Hapus latihan (requires admin)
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

function formatExercise($row) {
    if (!$row) return null;
    $jsonFields = ['secondary_muscles', 'instructions', 'common_mistakes', 'tips', 'easier', 'harder', 'tags'];
    foreach ($jsonFields as $field) {
        if (isset($row[$field]) && is_string($row[$field])) {
            $decoded = json_decode($row[$field], true);
            $row[$field] = $decoded !== null ? $decoded : [];
        }
    }
    $row['muscleGroup'] = $row['muscle_group'] ?? '';
    $row['muscleGroupLabel'] = $row['muscle_group_label'] ?? '';
    $row['nameId'] = $row['name_id'] ?? $row['name'];
    $row['difficultyLabel'] = $row['difficulty_label'] ?? '';
    $row['equipmentLabel'] = $row['equipment_label'] ?? '';
    $row['restSeconds'] = (int)($row['rest_seconds'] ?? 60);
    $row['secondaryMuscles'] = is_array($row['secondary_muscles'] ?? null) ? $row['secondary_muscles'] : [];
    $row['commonMistakes'] = is_array($row['common_mistakes'] ?? null) ? $row['common_mistakes'] : [];
    $row['instructions'] = is_array($row['instructions'] ?? null) ? $row['instructions'] : [];
    $row['tips'] = is_array($row['tips'] ?? null) ? $row['tips'] : [];
    $row['tags'] = is_array($row['tags'] ?? null) ? $row['tags'] : [];
    $row['easier'] = is_array($row['easier'] ?? null) ? $row['easier'] : [];
    $row['harder'] = is_array($row['harder'] ?? null) ? $row['harder'] : [];
    return $row;
}

try {
    $pdo = getDbConnection();

    // GET SINGLE
    if ($method === 'GET') {
        if ($id) {
            $stmt = $pdo->prepare("SELECT * FROM exercises WHERE id = :id");
            $stmt->execute([':id' => $id]);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM exercises WHERE slug = :slug");
            $stmt->execute([':slug' => $slug]);
        }
        $row = $stmt->fetch();
        if (!$row) {
            sendJsonError('Latihan tidak ditemukan.', 404);
        }
        sendJsonResponse(formatExercise($row));

    // UPDATE (PUT / PATCH)
    } elseif ($method === 'PUT' || $method === 'PATCH' || ($method === 'POST' && isset($_POST['_method']) && $_POST['_method'] === 'PUT')) {
        requireApiAdmin();
        $input = getJsonInput();

        // Cari record yang ada
        if ($id) {
            $chk = $pdo->prepare("SELECT id FROM exercises WHERE id = :id");
            $chk->execute([':id' => $id]);
        } else {
            $chk = $pdo->prepare("SELECT id FROM exercises WHERE slug = :slug");
            $chk->execute([':slug' => $slug]);
        }
        $existing = $chk->fetch();
        if (!$existing) {
            sendJsonError('Latihan yang akan diupdate tidak ditemukan.', 404);
        }
        $targetId = $existing['id'];

        $toJson = function($v) {
            if (is_array($v)) return json_encode($v, JSON_UNESCAPED_UNICODE);
            if (is_string($v) && !empty($v)) {
                $arr = array_filter(array_map('trim', explode("\n", $v)));
                return json_encode(array_values($arr), JSON_UNESCAPED_UNICODE);
            }
            return null;
        };

        $stmt = $pdo->prepare("
            UPDATE exercises SET
                slug = :slug,
                name = :name,
                name_id = :name_id,
                muscle_group = :muscle_group,
                muscle_group_label = :muscle_group_label,
                secondary_muscles = :secondary_muscles,
                difficulty = :difficulty,
                difficulty_label = :difficulty_label,
                equipment = :equipment,
                equipment_label = :equipment_label,
                sets = :sets,
                reps = :reps,
                rest_seconds = :rest_seconds,
                duration = :duration,
                image = :image,
                description = :description,
                instructions = :instructions,
                common_mistakes = :common_mistakes,
                tips = :tips,
                easier = :easier,
                harder = :harder,
                tags = :tags
            WHERE id = :id
        ");

        $stmt->execute([
            ':id' => $targetId,
            ':slug' => $input['slug'] ?? '',
            ':name' => $input['name'] ?? '',
            ':name_id' => $input['name_id'] ?? $input['nameId'] ?? ($input['name'] ?? ''),
            ':muscle_group' => $input['muscle_group'] ?? $input['muscleGroup'] ?? 'chest',
            ':muscle_group_label' => $input['muscle_group_label'] ?? $input['muscleGroupLabel'] ?? '',
            ':secondary_muscles' => $toJson($input['secondary_muscles'] ?? $input['secondaryMuscles'] ?? null),
            ':difficulty' => $input['difficulty'] ?? 'beginner',
            ':difficulty_label' => $input['difficulty_label'] ?? $input['difficultyLabel'] ?? 'Pemula',
            ':equipment' => $input['equipment'] ?? 'none',
            ':equipment_label' => $input['equipment_label'] ?? $input['equipmentLabel'] ?? 'Tanpa Alat',
            ':sets' => (int)($input['sets'] ?? 3),
            ':reps' => $input['reps'] ?? '10-12',
            ':rest_seconds' => (int)($input['rest_seconds'] ?? $input['restSeconds'] ?? 60),
            ':duration' => $input['duration'] ?? '8-10 menit',
            ':image' => $input['image'] ?? '',
            ':description' => $input['description'] ?? '',
            ':instructions' => $toJson($input['instructions'] ?? null),
            ':common_mistakes' => $toJson($input['common_mistakes'] ?? $input['commonMistakes'] ?? null),
            ':tips' => $toJson($input['tips'] ?? null),
            ':easier' => $toJson($input['easier'] ?? null),
            ':harder' => $toJson($input['harder'] ?? null),
            ':tags' => $toJson($input['tags'] ?? null),
        ]);

        sendJsonResponse(['id' => $targetId], 200, 'Latihan berhasil diperbarui.');

    // DELETE
    } elseif ($method === 'DELETE' || ($method === 'POST' && isset($_POST['_method']) && $_POST['_method'] === 'DELETE')) {
        requireApiAdmin();
        if ($id) {
            $del = $pdo->prepare("DELETE FROM exercises WHERE id = :id");
            $del->execute([':id' => $id]);
        } else {
            $del = $pdo->prepare("DELETE FROM exercises WHERE slug = :slug");
            $del->execute([':slug' => $slug]);
        }
        sendJsonResponse(null, 200, 'Latihan berhasil dihapus.');

    } else {
        sendJsonError('Method tidak didukung. Gunakan GET, PUT, atau DELETE.', 405);
    }

} catch (Throwable $e) {
    sendJsonError('Error pada operasi latihan: ' . $e->getMessage(), 500);
}
