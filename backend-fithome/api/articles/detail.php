<?php
/**
 * GET    /api/articles/detail.php?id=... (atau ?slug=...) — Detail artikel
 * PUT    /api/articles/detail.php?id=... — Update artikel (requires admin)
 * DELETE /api/articles/detail.php?id=... — Hapus artikel (requires admin)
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

try {
    $pdo = getDbConnection();

    // GET SINGLE
    if ($method === 'GET') {
        if ($id) {
            $stmt = $pdo->prepare("SELECT * FROM articles WHERE id = :id");
            $stmt->execute([':id' => $id]);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM articles WHERE slug = :slug");
            $stmt->execute([':slug' => $slug]);
        }
        $row = $stmt->fetch();
        if (!$row) {
            sendJsonError('Artikel tidak ditemukan.', 404);
        }
        sendJsonResponse(formatArticle($row));

    // UPDATE (PUT / PATCH)
    } elseif ($method === 'PUT' || $method === 'PATCH' || ($method === 'POST' && isset($_POST['_method']) && $_POST['_method'] === 'PUT')) {
        requireApiAdmin();
        $input = getJsonInput();

        if ($id) {
            $chk = $pdo->prepare("SELECT id FROM articles WHERE id = :id");
            $chk->execute([':id' => $id]);
        } else {
            $chk = $pdo->prepare("SELECT id FROM articles WHERE slug = :slug");
            $chk->execute([':slug' => $slug]);
        }
        $existing = $chk->fetch();
        if (!$existing) {
            sendJsonError('Artikel yang akan diupdate tidak ditemukan.', 404);
        }
        $targetId = $existing['id'];

        $toJson = function($v) {
            if (is_array($v)) return json_encode($v, JSON_UNESCAPED_UNICODE);
            if (is_string($v) && !empty($v)) {
                $decoded = json_decode($v, true);
                if ($decoded !== null) return $v;
                return json_encode([['heading' => 'Isi Artikel', 'body' => $v]], JSON_UNESCAPED_UNICODE);
            }
            return null;
        };

        $category = $input['category'] ?? 'protein';
        $categoryLabel = $input['category_label'] ?? $input['categoryLabel'] ?? ucfirst($category);

        $stmt = $pdo->prepare("
            UPDATE articles SET
                slug = :slug,
                category = :category,
                category_label = :category_label,
                title = :title,
                summary = :summary,
                image = :image,
                read_time = :read_time,
                content = :content
            WHERE id = :id
        ");

        $stmt->execute([
            ':id' => $targetId,
            ':slug' => $input['slug'] ?? '',
            ':category' => $category,
            ':category_label' => $categoryLabel,
            ':title' => $input['title'] ?? '',
            ':summary' => $input['summary'] ?? '',
            ':image' => $input['image'] ?? '',
            ':read_time' => $input['read_time'] ?? $input['readTime'] ?? '4 menit',
            ':content' => $toJson($input['content'] ?? null),
        ]);

        sendJsonResponse(['id' => $targetId], 200, 'Artikel berhasil diperbarui.');

    // DELETE
    } elseif ($method === 'DELETE' || ($method === 'POST' && isset($_POST['_method']) && $_POST['_method'] === 'DELETE')) {
        requireApiAdmin();
        if ($id) {
            $del = $pdo->prepare("DELETE FROM articles WHERE id = :id");
            $del->execute([':id' => $id]);
        } else {
            $del = $pdo->prepare("DELETE FROM articles WHERE slug = :slug");
            $del->execute([':slug' => $slug]);
        }
        sendJsonResponse(null, 200, 'Artikel berhasil dihapus.');

    } else {
        sendJsonError('Method tidak didukung. Gunakan GET, PUT, atau DELETE.', 405);
    }

} catch (Throwable $e) {
    sendJsonError('Error pada operasi artikel: ' . $e->getMessage(), 500);
}
