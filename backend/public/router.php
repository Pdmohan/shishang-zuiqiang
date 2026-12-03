<?php

declare(strict_types=1);

/**
 * PHP 内置服务器路由脚本。
 *
 * 用法：php -S 127.0.0.1:8000 -t public public/router.php
 *
 * 存在的静态文件直接交给内置服务器；其余一律走 index.php，
 * 这样 /api/auth/login.php 这类地址也会被 Slim 接管，而不是执行同名旧文件。
 */

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . $path;

if (!str_ends_with($path, '.php') && $path !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';
