
<?php
/**
 * FitHome Backend - CORS Configuration
 */

function handleCors() {
    if (php_sapi_name() === 'cli') {
        return;
    }

    $allowedOrigins = [
        'https://fithome-fullstack.vercel.app',
        'http://localhost:5173',
        'http://localhost:4173',
        'http://127.0.0.1:5173',
        'http://127.0.0.1:4173',
    ];

    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $isVercelPreview = (bool)preg_match('/^https:\/\/fithome-fullstack(-[a-z0-9-]+)?\.vercel\.app$/i', $origin);

    if ($origin !== '' && (in_array($origin, $allowedOrigins, true) || $isVercelPreview)) {
        header("Access-Control-Allow-Origin: {$origin}");
        header('Access-Control-Allow-Credentials: true');
        header('Vary: Origin');
    }

    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept, Cache-Control, Pragma');
    header('Access-Control-Max-Age: 86400');

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(204);
        exit();
    }
}

function sendJsonResponse($data, $statusCode = 200, $message = 'Success') {
    if (php_sapi_name() !== 'cli') {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
    }

    echo json_encode([
        'status' => $statusCode >= 200 && $statusCode < 300 ? 'success' : 'error',
        'code' => $statusCode,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit();
}

function sendJsonError($message, $statusCode = 400, $errors = null) {
    if (php_sapi_name() !== 'cli') {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
    }

    $payload = [
        'status' => 'error',
        'code' => $statusCode,
        'message' => $message
    ];

    if ($errors !== null) {
        $payload['errors'] = $errors;
    }

    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit();
}

function getJsonInput() {
    $raw = file_get_contents('php://input');

    if (empty($raw)) {
        return $_POST;
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function getBearerToken() {
    $headers = getallheaders();
    $auth = $headers['Authorization'] ?? $headers['authorization'] ?? '';

    if (preg_match('/Bearer\s+(.*)$/i', $auth, $matches)) {
        return trim($matches[1]);
    }

    return null;
}
