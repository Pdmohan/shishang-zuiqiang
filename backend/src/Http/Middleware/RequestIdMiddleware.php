<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;

/**
 * 为每个请求分配追踪号。
 *
 * 外部传来的 X-Request-Id 只接受安全字符，避免把任意内容写进响应头；
 * 追踪号同时写进响应头与请求属性，出错时前端报这个号即可定位日志。
 */
final class RequestIdMiddleware implements MiddlewareInterface
{
    public function process(Request $request, Handler $handler): ResponseInterface
    {
        $incoming = trim($request->getHeaderLine('X-Request-Id'));

        $requestId = preg_match('/^[A-Za-z0-9_-]{8,64}$/', $incoming) === 1
            ? $incoming
            : bin2hex(random_bytes(8));

        $response = $handler->handle($request->withAttribute('requestId', $requestId));

        return $response->withHeader('X-Request-Id', $requestId);
    }
}
