<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/Http/JsonApi.php';

use App\Http\JsonApi;

JsonApi::bootstrap(['GET']);

// 健康检查会被探活脚本与前端频繁调用，不写日志，避免把审计日志淹掉。
$storage = dirname(__DIR__, 2) . '/storage';
$storageWritable = is_dir($storage) && is_writable($storage);

JsonApi::send($storageWritable ? 200 : 503, [
    'status' => $storageWritable ? 'ok' : 'degraded',
    'service' => 'shishang-zuiqiang-api',
    'storage' => $storageWritable ? 'writable' : 'unwritable',
    'timestamp' => gmdate(DATE_ATOM),
]);
