<?php

declare(strict_types=1);

namespace App\Http;

use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * 请求体读取。
 *
 * 控制器统一从这里取 JSON，体积上限与错误文案沿用旧接口的行为，
 * 避免迁移后前端收到的提示发生变化。
 */
final class Input
{
    /**
     * @return array<string, mixed>
     */
    public static function json(Request $request, int $maxBytes = 16384): array
    {
        $raw = (string) $request->getBody();

        if (strlen($raw) > $maxBytes) {
            throw new HttpException(413, 'Request body is too large.');
        }

        if (trim($raw) === '') {
            return [];
        }

        try {
            $payload = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw HttpException::badRequest('Request body must be valid JSON.');
        }

        return is_array($payload) ? $payload : [];
    }

    /** 取查询参数并转成字符串，缺省返回空串。 */
    public static function query(Request $request, string $key): string
    {
        $params = $request->getQueryParams();

        return trim((string) ($params[$key] ?? ''));
    }
}
