<?php

declare(strict_types=1);

namespace App\Http;

final class JsonApi
{
    /**
     * 设置 JSON 响应头与 CORS，处理预检请求，并限制当前接口允许的方法。
     *
     * @param list<string> $allowedMethods
     */
    public static function bootstrap(array $allowedMethods = ['GET']): void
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
            header('Access-Control-Allow-Credentials: true');
            header('Vary: Origin');
        }

        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $allowedMethods = array_values(array_unique([...$allowedMethods, 'OPTIONS']));

        if ($method === 'OPTIONS') {
            header('Access-Control-Allow-Methods: ' . implode(', ', $allowedMethods));
            header('Access-Control-Allow-Headers: Content-Type');
            header('Access-Control-Max-Age: 600');
            http_response_code(204);
            exit;
        }

        if (!in_array($method, $allowedMethods, true)) {
            header('Allow: ' . implode(', ', $allowedMethods));
            self::send(405, ['status' => 'error', 'message' => 'Method not allowed.']);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public static function readJsonBody(int $maxBytes = 16384): array
    {
        $raw = file_get_contents('php://input');

        if ($raw === false) {
            self::send(400, ['status' => 'error', 'message' => 'Unable to read request body.']);
        }

        if (strlen($raw) > $maxBytes) {
            self::send(413, ['status' => 'error', 'message' => 'Request body is too large.']);
        }

        if (trim($raw) === '') {
            return [];
        }

        try {
            $payload = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            self::send(400, ['status' => 'error', 'message' => 'Request body must be valid JSON.']);
        }

        return is_array($payload) ? $payload : [];
    }

    /**
     * 以字符（而非字节）统计长度，且不依赖 mbstring 扩展。
     *
     * 未启用 mbstring 时 strlen() 会按 UTF-8 字节数计算，
     * 导致「3 个汉字 = 9 字节」被误判为超长。这里始终按 Unicode 字符计数。
     */
    public static function textLength(string $value): int
    {
        if ($value === '') {
            return 0;
        }

        if (function_exists('mb_strlen')) {
            return mb_strlen($value, 'UTF-8');
        }

        if (function_exists('iconv_strlen')) {
            $length = iconv_strlen($value, 'UTF-8');

            if ($length !== false) {
                return $length;
            }
        }

        // 兜底：统计非续接字节（UTF-8 续接字节形如 10xxxxxx）
        $length = 0;
        $bytes = strlen($value);

        for ($index = 0; $index < $bytes; $index++) {
            if ((ord($value[$index]) & 0xC0) !== 0x80) {
                $length++;
            }
        }

        return $length;
    }

    public static function send(int $status, array $payload): never
    {
        http_response_code($status);
        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
}
