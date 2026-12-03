<?php

declare(strict_types=1);

namespace App\Http;

use Psr\Http\Message\ResponseInterface;

/**
 * JSON 响应工厂。
 *
 * 全站只有这里负责把数组编码成响应，编码选项和响应头集中在一处，
 * 避免每个控制器各写一遍 json_encode。
 */
final class Json
{
    public const ENCODE_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

    /**
     * @param array<string, mixed> $payload
     */
    public static function write(ResponseInterface $response, array $payload, int $status = 200): ResponseInterface
    {
        $body = json_encode($payload, self::ENCODE_FLAGS);

        $response->getBody()->write($body === false ? '{"status":"error","message":"响应编码失败。"}' : $body);

        return $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withHeader('Cache-Control', 'no-store');
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function ok(ResponseInterface $response, array $payload, int $status = 200): ResponseInterface
    {
        return self::write($response, $payload, $status);
    }

    /**
     * @param array<string, mixed> $extra 附加字段，例如 role、requestId、retryAfter
     */
    public static function error(
        ResponseInterface $response,
        int $status,
        string $message,
        array $extra = [],
    ): ResponseInterface {
        return self::write($response, ['status' => 'error', 'message' => $message] + $extra, $status);
    }
}
