<?php

declare(strict_types=1);

use App\Support\LocalLogger;

require_once dirname(__DIR__, 2) . '/src/Support/LocalLogger.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$defaultOrigins = 'http://localhost:3000,http://127.0.0.1:3000';
$allowedOrigins = array_filter(array_map(
    'trim',
    explode(',', getenv('CORS_ALLOWED_ORIGINS') ?: $defaultOrigins),
));
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Access-Control-Allow-Methods: GET, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET, OPTIONS');
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit;
}

$logger = new LocalLogger(dirname(__DIR__, 2) . '/storage');
$logger->info('health_check', ['method' => 'GET']);

http_response_code(200);
echo json_encode([
    'status' => 'ok',
    'service' => 'shishang-zuiqiang-api',
    'timestamp' => gmdate(DATE_ATOM),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
