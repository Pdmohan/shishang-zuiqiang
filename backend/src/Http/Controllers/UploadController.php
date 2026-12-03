<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\HttpException;
use App\Http\Json;
use App\Services\UploadService;
use App\Support\AuthSession;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;
use RuntimeException;
use Slim\Psr7\Stream;

/**
 * 图片上传与读取。
 *
 * POST /api/upload   —— 接收单个文件的表单字段 file，登录后才能调用
 * GET  /uploads/...  —— 把 storage/uploads 下的图片吐给浏览器（生产环境由 Nginx 直接处理）
 */
final class UploadController
{
    /**
     * 接一个文件，返回主图与缩略图地址。
     */
    public function store(Request $request, ResponseInterface $response): ResponseInterface
    {
        AuthSession::start();

        if (AuthSession::userId() === null) {
            throw HttpException::unauthorized('登录后才能上传图片。');
        }

        $files = $request->getUploadedFiles();
        $file = $files['file'] ?? null;

        if ($file === null) {
            throw HttpException::badRequest('没有收到图片，请重新选择。');
        }

        $upload = [
            'tmp_name' => $file->getStream()->getMetadata('uri'),
            'size' => $file->getSize(),
            'error' => $file->getError(),
            'name' => $file->getClientFilename(),
        ];

        try {
            $result = (new UploadService())->store($upload);
        } catch (RuntimeException $error) {
            throw HttpException::unprocessable($error->getMessage());
        }

        return Json::ok($response, ['status' => 'ok', 'data' => $result], 201);
    }

    /**
     * 输出图片字节。地址非法一律 404，避免暴露目录结构。
     */
    public function show(Request $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $path = (string) ($args['path'] ?? '');
        $file = (new UploadService())->locate('/uploads/' . ltrim($path, '/'));

        if ($file === null) {
            throw HttpException::notFound('图片不存在。');
        }

        $handle = fopen($file, 'rb');
        if ($handle === false) {
            throw HttpException::notFound('图片不存在。');
        }

        $mime = match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        return $response
            ->withHeader('Content-Type', $mime)
            // 文件名是随机串，内容不会变，可以长缓存
            ->withHeader('Cache-Control', 'public, max-age=31536000, immutable')
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withBody(new Stream($handle));
    }
}
