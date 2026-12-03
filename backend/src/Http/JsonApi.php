<?php

declare(strict_types=1);

namespace App\Http;

final class JsonApi
{
    private static string $requestId = '';

    /**
     * 设置 JSON 响应头与 CORS，处理预检请求，并限制当前接口允许的方法。
     *
     * @param list<string> $allowedMethods
     */
    public static function bootstrap(array $allowedMethods = ['GET']): void
    {
        self::installErrorHandlers();

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header('X-Request-Id: ' . self::requestId());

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

    /** 当前请求的追踪号，出错时前端可以报给后端定位。 */
    public static function requestId(): string
    {
        if (self::$requestId !== '') {
            return self::$requestId;
        }

        $incoming = trim((string) ($_SERVER['HTTP_X_REQUEST_ID'] ?? ''));

        // 只接受安全字符，避免把外部输入直接塞进响应头和日志。
        self::$requestId = preg_match('/^[A-Za-z0-9_-]{8,64}$/', $incoming) === 1
            ? $incoming
            : bin2hex(random_bytes(8));

        return self::$requestId;
    }

    /**
     * 统一兜底：任何未捕获异常或致命错误都返回 JSON，而不是 HTML 堆栈。
     *
     * 默认 PHP 配置下 display_errors=On，一旦某个数据文件损坏，
     * 前端会收到 500 HTML 加绝对路径堆栈 —— 既不安全也无法解析。
     */
    private static function installErrorHandlers(): void
    {
        set_exception_handler(static function (\Throwable $error): void {
            self::report($error);
            self::sendFailure();
        });

        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if ((error_reporting() & $severity) === 0) {
                return false; // 被 @ 抑制的错误按原样交给 PHP
            }

            $exception = new \ErrorException($message, 0, $severity, $file, $line);

            // 提示类错误只记日志，不要污染 JSON 响应体。
            if (in_array($severity, [E_DEPRECATED, E_USER_DEPRECATED, E_NOTICE, E_USER_NOTICE], true)) {
                self::report($exception, 'notice');

                return true;
            }

            throw $exception;
        });

        register_shutdown_function(static function (): void {
            $error = error_get_last();

            if ($error === null || !in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                return;
            }

            self::report(new \ErrorException(
                $error['message'],
                0,
                $error['type'],
                $error['file'],
                $error['line'],
            ));

            if (!headers_sent()) {
                self::sendFailure();
            }
        });
    }

    private static function sendFailure(): never
    {
        $requestId = self::requestId();

        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            header('X-Request-Id: ' . $requestId);
        }

        echo json_encode([
            'status' => 'error',
            'message' => '服务器处理请求时出错，请稍后重试。',
            'requestId' => $requestId,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        exit;
    }

    /** 把错误写进 storage/logs，响应体里不出现路径与方法细节。 */
    private static function report(\Throwable $error, string $level = 'error'): void
    {
        $root = rtrim((string) (getenv('APP_STORAGE_DIR') ?: dirname(__DIR__, 2) . '/storage'), '/\\');
        $directory = $root . DIRECTORY_SEPARATOR . 'logs';

        if (!is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }

        $line = json_encode([
            'timestamp' => gmdate(DATE_ATOM),
            'level' => $level,
            'event' => 'unhandled_error',
            'requestId' => self::requestId(),
            'method' => $_SERVER['REQUEST_METHOD'] ?? '',
            'uri' => $_SERVER['REQUEST_URI'] ?? '',
            'message' => $error->getMessage(),
            'file' => basename($error->getFile()) . ':' . $error->getLine(),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if ($line === false) {
            return;
        }

        $file = $directory . DIRECTORY_SEPARATOR . 'php-' . gmdate('Y-m-d') . '.log';

        if (@file_put_contents($file, $line . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            error_log('shishang-zuiqiang api error: ' . $error->getMessage());
        }
    }
}
