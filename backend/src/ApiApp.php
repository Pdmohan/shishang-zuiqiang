<?php

declare(strict_types=1);

namespace App;

use App\Http\Middleware\CorsMiddleware;
use App\Http\Middleware\JsonErrorMiddleware;
use App\Http\Middleware\NormalizePathMiddleware;
use App\Http\Middleware\RequestIdMiddleware;
use Slim\App as SlimApp;
use Slim\Factory\AppFactory;

/**
 * 应用装配。
 *
 * 这里只做三件事：建 Slim 实例、挂路由、按顺序注册中间件。
 * 中间件是后进先出（最后 add 的在最外层），所以注册顺序与执行顺序相反：
 *
 *   请求 → CORS → 请求号 → 异常处理 → 路径归一化 → 路由 → 控制器
 */
final class ApiApp
{
    public static function create(): SlimApp
    {
        $app = AppFactory::create();

        $app->addRoutingMiddleware();

        (require __DIR__ . '/Routes/api.php')($app);

        // 越晚 add 越靠外层
        $app->add(new NormalizePathMiddleware());
        $app->add(new JsonErrorMiddleware());
        $app->add(new RequestIdMiddleware());
        $app->add(new CorsMiddleware());

        return $app;
    }
}
