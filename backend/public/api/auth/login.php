<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/src/Http/JsonApi.php';
require_once dirname(__DIR__, 3) . '/src/Services/AuditStore.php';
require_once dirname(__DIR__, 3) . '/src/Services/LoginThrottle.php';
require_once dirname(__DIR__, 3) . '/src/Services/UserStore.php';
require_once dirname(__DIR__, 3) . '/src/Support/AuthSession.php';
require_once dirname(__DIR__, 3) . '/src/Support/ClientIp.php';

use App\Http\JsonApi;
use App\Services\AuditStore;
use App\Services\LoginThrottle;
use App\Services\UserStore;
use App\Support\AuthSession;
use App\Support\ClientIp;

JsonApi::bootstrap(['POST']);
AuthSession::start();

$auditLog = new AuditStore();
$throttle = new LoginThrottle();

$input = JsonApi::readJsonBody();
$username = trim((string) ($input['username'] ?? ''));
$password = (string) ($input['password'] ?? '');

if ($username === '' || $password === '') {
    JsonApi::send(422, ['status' => 'error', 'message' => '请输入用户名和密码。']);
}

// 同一账号 15 分钟内错 5 次锁 10 分钟；同一 IP 错 20 次也锁，
// 避免换着用户名在同一台机器上撞库。
$accountKey = 'login:account:' . strtolower($username);
$ipKey = 'login:ip:' . ClientIp::resolve();
$retryAfter = max(
    $throttle->lockSeconds($accountKey, 5, 900, 600),
    $throttle->lockSeconds($ipKey, 20, 900, 600),
);

if ($retryAfter > 0) {
    header('Retry-After: ' . $retryAfter);

    JsonApi::send(429, [
        'status' => 'error',
        'message' => sprintf('尝试次数过多，请 %d 分钟后再试。', (int) ceil($retryAfter / 60)),
        'retryAfter' => $retryAfter,
    ]);
}

try {
    $user = (new UserStore())->verifyCredentials($username, $password);
} catch (\Throwable) {
    JsonApi::send(500, ['status' => 'error', 'message' => '账号服务暂时不可用。']);
}

if ($user === null) {
    $throttle->hit($accountKey, 5, 900, 600);
    $throttle->hit($ipKey, 20, 900, 600);

    $auditLog->record(
        ['username' => '', 'displayName' => '访客'],
        'system.login_failed',
        ['type' => 'account', 'id' => '', 'name' => $username],
        sprintf('登录失败：账号「%s」密码不正确', $username),
    );

    JsonApi::send(401, ['status' => 'error', 'message' => '用户名或密码不正确。']);
}

$throttle->clear($accountKey);

AuthSession::login($user['id']);

$auditLog->record(
    $user,
    'system.login',
    ['type' => 'account', 'id' => $user['id'], 'name' => $user['displayName']],
    '登录了系统',
);

JsonApi::send(200, ['status' => 'ok', 'data' => ['user' => $user]]);
