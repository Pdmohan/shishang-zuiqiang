<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Slim\Psr7\Response;

/**
 * 兼容旧的 .php 后缀路径。
 *
 * 前端沿用 /api/auth/login.php、/api/recipes.php 这类地址，不做任何改动；
 * 这里在匹配路由之前把后缀去掉，路由表里只写干净的 /api/auth/login。
 */
final class NormalizePathMiddleware implements MiddlewareInterface
{
    public function process(Request $request, Handler $handler): ResponseInterface
    {
        $path = $request->getUri()->getPath();

        if ($path !== '/' && str_ends_with($path, '.php')) {
            $request = $request->withUri($request->getUri()->withPath(substr($path, 0, -4)));
        }

        return $handler->handle($request);
    }
}
