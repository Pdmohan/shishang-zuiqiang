<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/src/Http/JsonApi.php';
require_once dirname(__DIR__, 3) . '/src/Services/AuditStore.php';
require_once dirname(__DIR__, 3) . '/src/Services/UserStore.php';
require_once dirname(__DIR__, 3) . '/src/Support/AuthSession.php';

use App\Http\JsonApi;
use App\Services\AuditStore;
use App\Services\UserStore;
use App\Support\AuthSession;

JsonApi::bootstrap(['POST']);
AuthSession::start();

$auditLog = new AuditStore();

$input = JsonApi::readJsonBody();
$username = trim((string) ($input['username'] ?? ''));
$password = (string) ($input['password'] ?? '');

if ($username === '' || $password === '') {
    JsonApi::send(422, ['status' => 'error', 'message' => '请输入用户名和密码。']);
}

try {
    $user = (new UserStore())->verifyCredentials($username, $password);
} catch (\Throwable) {
    JsonApi::send(500, ['status' => 'error', 'message' => '账号服务暂时不可用。']);
}

if ($user === null) {
    $auditLog->record(
        ['username' => '', 'displayName' => '访客'],
        'system.login_failed',
        ['type' => 'account', 'id' => '', 'name' => $username],
        sprintf('登录失败：账号「%s」密码不正确', $username),
    );

    JsonApi::send(401, ['status' => 'error', 'message' => '用户名或密码不正确。']);
}

AuthSession::login($user['id']);

$auditLog->record(
    $user,
    'system.login',
    ['type' => 'account', 'id' => $user['id'], 'name' => $user['displayName']],
    '登录了系统',
);

JsonApi::send(200, ['status' => 'ok', 'data' => ['user' => $user]]);
