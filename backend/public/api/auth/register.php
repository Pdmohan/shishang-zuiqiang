<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/src/Http/JsonApi.php';
require_once dirname(__DIR__, 3) . '/src/Services/LoginThrottle.php';
require_once dirname(__DIR__, 3) . '/src/Services/UserStore.php';
require_once dirname(__DIR__, 3) . '/src/Support/AuthSession.php';
require_once dirname(__DIR__, 3) . '/src/Support/ClientIp.php';

use App\Http\JsonApi;
use App\Services\LoginThrottle;
use App\Services\UserStore;
use App\Support\AuthSession;
use App\Support\ClientIp;

JsonApi::bootstrap(['POST']);
AuthSession::start();

// 注册开关：默认开放（便于演示），设置 ALLOW_REGISTRATION=0 即关闭。
$flag = strtolower(trim((string) getenv('ALLOW_REGISTRATION')));

if (in_array($flag, ['0', 'false', 'off', 'no'], true)) {
    JsonApi::send(403, ['status' => 'error', 'message' => '当前暂未开放注册，请联系管理员开通账号。']);
}

// 同一 IP 每小时最多注册 10 个，超过则暂停半小时，防止批量刷号。
$throttle = new LoginThrottle();
$registerKey = 'register:ip:' . ClientIp::resolve();
$retryAfter = $throttle->lockSeconds($registerKey, 10, 3600, 1800);

if ($retryAfter > 0) {
    header('Retry-After: ' . $retryAfter);

    JsonApi::send(429, [
        'status' => 'error',
        'message' => sprintf('注册过于频繁，请 %d 分钟后再试。', (int) ceil($retryAfter / 60)),
        'retryAfter' => $retryAfter,
    ]);
}

$input = JsonApi::readJsonBody();
$username = trim((string) ($input['username'] ?? ''));
$displayName = trim((string) ($input['displayName'] ?? ''));
$password = (string) ($input['password'] ?? '');
$displayNameLength = JsonApi::textLength($displayName);

$errors = [];

if (!preg_match('/^[A-Za-z0-9_]{3,24}$/', $username)) {
    $errors['username'] = '用户名需为 3–24 位字母、数字或下划线。';
}

if ($displayNameLength < 2 || $displayNameLength > 20) {
    $errors['displayName'] = '昵称需为 2–20 个字符。';
}

if (strlen($password) < 8 || strlen($password) > 72) {
    $errors['password'] = '密码需为 8–72 个字符。';
}

if ($errors !== []) {
    JsonApi::send(422, ['status' => 'error', 'message' => '请检查注册信息。', 'errors' => $errors]);
}

try {
    $store = new UserStore();

    if ($store->findByUsername($username) !== null) {
        JsonApi::send(409, ['status' => 'error', 'message' => '这个用户名已经被使用。']);
    }

    $user = $store->create($username, $displayName, $password);
} catch (\Throwable) {
    JsonApi::send(500, ['status' => 'error', 'message' => '账号服务暂时不可用。']);
}

if ($user === null) {
    JsonApi::send(409, ['status' => 'error', 'message' => '这个用户名已经被使用。']);
}

// 注册出来的账号一律是普通用户，进不了后台。
$throttle->hit($registerKey, 10, 3600, 1800);

AuthSession::login($user['id']);

JsonApi::send(201, ['status' => 'ok', 'data' => ['user' => $user]]);
