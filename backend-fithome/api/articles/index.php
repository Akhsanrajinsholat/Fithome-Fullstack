<?php
/**
 * GET  /api/articles/index.php  — List articles (with optional ?category=...&search=...)
 * POST /api/articles/index.php — Create article (requires admin)
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/auth_middleware.php';

handleCors();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function formatArticle($row) {
    if (!$row) return null;
    if (isset($row['content']) && is_string($row['content'])) {
        $decoded = json_decode($row['content'], true);
        $row['content'] = $decoded !== null ? $decoded : [];
    }
    $row['categoryLabel'] = $row['category_label'] ?? ucfirst($row['category'] ?? '');
    $row['readTime'] = $row['read_time'] ?? '4 menit';
    return $row;
}

if ($method === 'GET') {
    try {
        $pdo = getDbConnection();
        $query = "SELECT * FROM articles WHERE 1=1";
        $params = [];

        if (!empty($_GET['category']) && $_GET['category'] !== 'all') {
            $query .= " AND category = :category";
            $params[':category'] = $_GET['category'];
        }

        if (!empty($_GET['search'])) {
            $query .= " AND (title LIKE :search OR summary LIKE :search)";
            $params[':search'] = '%' . $_GET['search'] . '%';
        }

        $query .= " ORDER BY id DESC";
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $formatted = array_map('formatArticle', $rows);
        sendJsonResponse($formatted, 200);

    } catch (Throwable $e) {
        sendJsonError('Gagal mengambil data artikel: ' . $e->getMessage(), 500);
    }

} elseif ($method === 'POST') {
    requireApiAdmin();
    $input = getJsonInput();

    $title = trim($input['title'] ?? '');
    $slug = trim($input['slug'] ?? '');
    if (empty($slug) && !empty($title)) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    }

    if (empty($title) || empty($slug)) {
        sendJsonError('Judul dan slug artikel wajib diisi.', 422);
    }

    try {
        $pdo = getDbConnection();

        $chk = $pdo->prepare("SELECT id FROM articles WHERE slug = :slug");
        $chk->execute([':slug' => $slug]);
        if ($chk->fetch()) {
            sendJsonError("Slug '{$slug}' sudah digunakan oleh artikel lain.", 409);
        }

        $toJson = function($v) {
            if (is_array($v)) return json_encode($v, JSON_UNESCAPED_UNICODE);
            if (is_string($v) && !empty($v)) {
                $decoded = json_decode($v, true);
                if ($decoded !== null) return $v;
                return json_encode([['heading' => 'Isi Artikel', 'body' => $v]], JSON_UNESCAPED_UNICODE);
            }
            return null;
        };

        $stmt = $pdo->prepare("
            INSERT INTO articles (
                slug, category, category_label, title, summary, image, read_time, content
            ) VALUES (
                :slug, :category, :category_label, :title, :summary, :image, :read_time, :content
            )
        ");

        $category = $input['category'] ?? 'protein';
        $categoryLabel = $input['category_label'] ?? $input['categoryLabel'] ?? ucfirst($category);

        $stmt->execute([
            ':slug' => $slug,
            ':category' => $category,
            ':category_label' => $categoryLabel,
            ':title' => $title,
            ':summary' => $input['summary'] ?? '',
            ':image' => $input['image'] ?? '',
            ':read_time' => $input['read_time'] ?? $input['readTime'] ?? '4 menit',
            ':content' => $toJson($input['content'] ?? null),
        ]);

        $newId = (int)$pdo->lastInsertId();
        sendJsonResponse(['id' => $newId, 'slug' => $slug], 201, 'Artikel berhasil diterbitkan.');

    } catch (Throwable $e) {
        sendJsonError('Gagal menambahkan artikel: ' . $e->getMessage(), 500);
    }

} else {
    sendJsonError('Method tidak didukung. Gunakan GET atau POST.', 405);
}
