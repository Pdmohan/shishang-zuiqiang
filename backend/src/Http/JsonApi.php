<?php

declare(strict_types=1);

namespace App\Http;

final class JsonApi
{
    /**
     * 设置 JSON 响应头与 CORS，处理预检请求，并拒绝非 GET 方法。
     */
    public static function bootstrap(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        $allowedOrigins = array_filter(array_map(
            'trim',
            explode(',', getenv('CORS_ALLOWED_ORIGINS') ?: 'http://localhost:3000,http://127.0.0.1:3000'),
        ));
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

        if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
        }

        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        if ($method === 'OPTIONS') {
            header('Access-Control-Allow-Methods: GET, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type');
            http_response_code(204);
            exit;
        }

        if ($method !== 'GET') {
            header('Allow: GET, OPTIONS');
            self::send(405, ['status' => 'error', 'message' => 'Method not allowed.']);
        }
    }

    public static function send(int $status, array $payload): never
    {
        http_response_code($status);
        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
}
