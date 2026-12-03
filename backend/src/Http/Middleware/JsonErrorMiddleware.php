<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\HttpException;
use App\Http\Json;
use App\Support\ServerLog;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;

/**
 * 把异常统一转成 JSON 响应。
 *
 * - HttpException：按自带的状态码、附加字段和响应头返回，属于预期内的业务错误；
 * - 其它 Throwable：返回 500 与 requestId，细节只进 storage/logs。
 *
 * 这样即使数据文件损坏，前端也永远收到可解析的 JSON，而不是 HTML 堆栈。
 */
final class JsonErrorMiddleware implements MiddlewareInterface
{
    public function process(Request $request, Handler $handler): ResponseInterface
    {
        try {
            return $handler->handle($request);
        } catch (HttpException $error) {
            $response = Json::error(
                (new \Slim\Psr7\Response())->withStatus($error->status()),
                $error->status(),
                $error->getMessage(),
                $error->extra(),
            );

            foreach ($error->headers() as $name => $value) {
                $response = $response->withHeader($name, $value);
            }

            return $response;
        } catch (\Slim\Exception\HttpException $error) {
            // 路由层面的 404 / 405：405 需要带上允许的方法。
            $status = (int) $error->getCode();
            $message = $status === 405 ? 'Method not allowed.' : '接口不存在。';
            $response = Json::error(new \Slim\Psr7\Response(), $status, $message);

            if ($error instanceof \Slim\Exception\HttpMethodNotAllowedException) {
                $response = $response->withHeader('Allow', implode(', ', $error->getAllowedMethods()));
            }

            return $response;
        } catch (\Throwable $error) {
            $requestId = (string) ($request->getAttribute('requestId') ?? '');
            ServerLog::record($error, $requestId);

            return Json::error(new \Slim\Psr7\Response(), 500, '服务器处理请求时出错，请稍后重试。', [
                'requestId' => $requestId,
            ]);
        }
    }
}
