<?php
/**
 * GET /api/exercises/index.php  — List all exercises (with optional ?muscle_group=...&difficulty=...&search=...)
 * POST /api/exercises/index.php — Create a new exercise (requires admin)
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/auth_middleware.php';

handleCors();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function formatExercise($row) {
    if (!$row) return null;
    $jsonFields = ['secondary_muscles', 'instructions', 'common_mistakes', 'tips', 'easier', 'harder', 'tags'];
    foreach ($jsonFields as $field) {
        if (isset($row[$field]) && is_string($row[$field])) {
            $decoded = json_decode($row[$field], true);
            $row[$field] = $decoded !== null ? $decoded : [];
        }
    }
    // Sediakan camelCase alias untuk kompatibilitas frontend React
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

if ($method === 'GET') {
    try {
        $pdo = getDbConnection();
        $query = "SELECT * FROM exercises WHERE 1=1";
        $params = [];

        // Filter group otot
        if (!empty($_GET['muscle_group']) && $_GET['muscle_group'] !== 'all') {
            $query .= " AND muscle_group = :muscle_group";
            $params[':muscle_group'] = $_GET['muscle_group'];
        }

        // Filter tingkat kesulitan
        if (!empty($_GET['difficulty']) && $_GET['difficulty'] !== 'all') {
            $query .= " AND difficulty = :difficulty";
            $params[':difficulty'] = $_GET['difficulty'];
        }

        // Filter pencarian nama
        if (!empty($_GET['search'])) {
            $query .= " AND (name LIKE :search OR name_id LIKE :search OR description LIKE :search)";
            $params[':search'] = '%' . $_GET['search'] . '%';
        }

        $query .= " ORDER BY name ASC";
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $formatted = array_map('formatExercise', $rows);
        sendJsonResponse($formatted, 200);

    } catch (Throwable $e) {
        sendJsonError('Gagal mengambil data latihan: ' . $e->getMessage(), 500);
    }

} elseif ($method === 'POST') {
    // Memerlukan admin
    requireApiAdmin();

    $input = getJsonInput();
    $name = trim($input['name'] ?? '');
    $slug = trim($input['slug'] ?? '');
    if (empty($slug) && !empty($name)) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
    }

    if (empty($name) || empty($slug)) {
        sendJsonError('Nama dan slug latihan wajib diisi.', 422);
    }

    try {
        $pdo = getDbConnection();

        // Cek keunikan slug
        $chk = $pdo->prepare("SELECT id FROM exercises WHERE slug = :slug");
        $chk->execute([':slug' => $slug]);
        if ($chk->fetch()) {
            sendJsonError("Slug '{$slug}' sudah digunakan oleh latihan lain.", 409);
        }

        $stmt = $pdo->prepare("
            INSERT INTO exercises (
                slug, name, name_id, muscle_group, muscle_group_label, secondary_muscles,
                difficulty, difficulty_label, equipment, equipment_label, sets, reps,
                rest_seconds, duration, image, description, instructions, common_mistakes,
                tips, easier, harder, tags
            ) VALUES (
                :slug, :name, :name_id, :muscle_group, :muscle_group_label, :secondary_muscles,
                :difficulty, :difficulty_label, :equipment, :equipment_label, :sets, :reps,
                :rest_seconds, :duration, :image, :description, :instructions, :common_mistakes,
                :tips, :easier, :harder, :tags
            )
        ");

        $toJson = function($v) {
            if (is_array($v)) return json_encode($v, JSON_UNESCAPED_UNICODE);
            if (is_string($v) && !empty($v)) {
                // jika dikirim string baris-per-baris
                $arr = array_filter(array_map('trim', explode("\n", $v)));
                return json_encode(array_values($arr), JSON_UNESCAPED_UNICODE);
            }
            return null;
        };

        $stmt->execute([
            ':slug' => $slug,
            ':name' => $name,
            ':name_id' => $input['name_id'] ?? $input['nameId'] ?? $name,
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

        $newId = (int)$pdo->lastInsertId();
        sendJsonResponse(['id' => $newId, 'slug' => $slug], 201, 'Latihan baru berhasil ditambahkan.');

    } catch (Throwable $e) {
        sendJsonError('Gagal menambahkan latihan: ' . $e->getMessage(), 500);
    }

} else {
    sendJsonError('Method tidak didukung. Gunakan GET atau POST.', 405);
}
