
<?php
/**
 * POST /api/users/avatar.php
 * Upload atau hapus foto profil milik user yang sedang login.
 */

require_once __DIR__ . '/../../config/security.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/auth_middleware.php';

initSecureSession();
handleCors();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonError('Method tidak diizinkan. Gunakan POST.', 405);
}

$user = requireApiAuth();
$userId = (int) $user['id'];
$action = trim($_POST['action'] ?? 'upload');
$name = trim($_POST['name'] ?? '');

if ($name !== '' && mb_strlen($name) > 60) {
    sendJsonError('Nama maksimal 60 karakter.', 422);
}

try {
    $pdo = getDbConnection();

    $stmt = $pdo->prepare(
        "SELECT id, avatar FROM users WHERE id = :id LIMIT 1"
    );
    $stmt->execute([':id' => $userId]);
    $dbUser = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$dbUser) {
        sendJsonError('Pengguna tidak ditemukan.', 404);
    }

    $uploadDir = __DIR__ . '/../../uploads/avatars/';

    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        sendJsonError('Folder penyimpanan foto tidak tersedia.', 500);
    }

    $deleteOldAvatar = function ($oldAvatar) use ($uploadDir) {
        if (
            is_string($oldAvatar) &&
            strpos($oldAvatar, '/uploads/avatars/') === 0
        ) {
            $oldFile = $uploadDir . basename($oldAvatar);

            if (is_file($oldFile)) {
                @unlink($oldFile);
            }
        }
    };

    if ($action === 'remove') {
        $stmt = $pdo->prepare(
            "UPDATE users SET avatar = NULL WHERE id = :id"
        );
        $stmt->execute([':id' => $userId]);

        $deleteOldAvatar($dbUser['avatar']);

        $updatedUser = array_merge($user, [
            'avatar' => null,
        ]);
        $_SESSION['user'] = $updatedUser;

        sendJsonResponse([
            'avatar' => null,
            'url' => null,
            'user' => $updatedUser,
        ], 200, 'Foto profil berhasil dihapus.');
    }

    if ($action !== 'upload') {
        sendJsonError('Aksi tidak valid.', 422);
    }

    if (
        !isset($_FILES['avatar']) ||
        $_FILES['avatar']['error'] !== UPLOAD_ERR_OK
    ) {
        sendJsonError('Silakan pilih file foto terlebih dahulu.', 422);
    }

    $file = $_FILES['avatar'];

    if ($file['size'] > 5 * 1024 * 1024) {
        sendJsonError('Ukuran foto maksimal 5 MB.', 422);
    }

    $imageInfo = @getimagesize($file['tmp_name']);

    $mimeToExtension = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    $mime = $imageInfo['mime'] ?? '';

    if (!isset($mimeToExtension[$mime])) {
        sendJsonError(
            'Format foto tidak valid. Gunakan JPG, PNG, WEBP, atau GIF.',
            422
        );
    }

    $extension = $mimeToExtension[$mime];
    $filename = 'av_' . $userId . '_' . time() . '_' .
        bin2hex(random_bytes(4)) . '.' . $extension;

    $targetPath = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        sendJsonError('Gagal menyimpan foto ke server.', 500);
    }

    $relativePath = '/uploads/avatars/' . $filename;

    if ($name !== '') {
        $stmt = $pdo->prepare(
            "UPDATE users SET avatar = :avatar, name = :name WHERE id = :id"
        );
        $stmt->execute([
            ':avatar' => $relativePath,
            ':name' => $name,
            ':id' => $userId,
        ]);
    } else {
        $stmt = $pdo->prepare(
            "UPDATE users SET avatar = :avatar WHERE id = :id"
        );
        $stmt->execute([
            ':avatar' => $relativePath,
            ':id' => $userId,
        ]);
    }

    $deleteOldAvatar($dbUser['avatar']);

    $updatedUser = array_merge($user, [
        'name' => $name !== '' ? $name : $user['name'],
        'avatar' => $relativePath,
    ]);

    $_SESSION['user'] = $updatedUser;

    $scheme = isHttps() ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $fullUrl = $scheme . '://' . $host . $relativePath;

    sendJsonResponse([
        'avatar' => $relativePath,
        'url' => $fullUrl,
        'user' => $updatedUser,
    ], 200, 'Foto profil berhasil diperbarui.');

} catch (Throwable $e) {
    logSecurityException('UserAvatarUpload', $e);
    sendJsonError(getGenericErrorMessage(), 500);
}
