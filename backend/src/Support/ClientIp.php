<?php

declare(strict_types=1);

namespace App\Support;

/**
 * 解析请求来源 IP。
 *
 * 默认只信 REMOTE_ADDR：X-Forwarded-For 可以被客户端随意伪造，
 * 只有在确认前面有反向代理时才应打开 TRUST_PROXY。
 */
final class ClientIp
{
    public static function resolve(): string
    {
        $trustProxy = in_array(
            strtolower(trim((string) getenv('TRUST_PROXY'))),
            ['1', 'true', 'on', 'yes'],
            true,
        );

        if ($trustProxy) {
            $forwarded = trim((string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));

            if ($forwarded !== '') {
                $first = trim(explode(',', $forwarded)[0]);

                if (filter_var($first, FILTER_VALIDATE_IP) !== false) {
                    return $first;
                }
            }
        }

        $remote = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));

        return filter_var($remote, FILTER_VALIDATE_IP) !== false ? $remote : '0.0.0.0';
    }
}
