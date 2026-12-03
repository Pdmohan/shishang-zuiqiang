<?php

declare(strict_types=1);

namespace App\Support;

/**
 * 服务器错误日志。
 *
 * 只写 storage/logs/php-YYYY-MM-DD.log，一行为一条 JSON。
 * 响应体里不出现文件路径与方法细节，排障靠 requestId 对上日志。
 */
final class ServerLog
{
    public static function record(\Throwable $error, string $requestId, string $level = 'error'): void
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
            'requestId' => $requestId,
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
