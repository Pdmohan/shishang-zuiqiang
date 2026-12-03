<?php

declare(strict_types=1);

namespace App\Support;

/**
 * 最后一道兜底：任何漏网的异常或致命错误都返回 JSON。
 *
 * 正常情况下 JsonErrorMiddleware 已经处理了业务异常；
 * 这里防的是中间件自身出错、内存耗尽、解析错误这类极端情况，
 * 避免前端收到 HTML 堆栈。
 */
final class FatalHandler
{
    public static function register(): void
    {
        set_exception_handler(static function (\Throwable $error): void {
            self::respond($error);
        });

        register_shutdown_function(static function (): void {
            $error = error_get_last();

            if ($error === null || !in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                return;
            }

            if (headers_sent()) {
                return;
            }

            self::respond(new \ErrorException(
                $error['message'],
                0,
                $error['type'],
                $error['file'],
                $error['line'],
            ));
        });
    }

    private static function respond(\Throwable $error): void
    {
        $requestId = bin2hex(random_bytes(8));

        ServerLog::record($error, $requestId);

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
    }
}
