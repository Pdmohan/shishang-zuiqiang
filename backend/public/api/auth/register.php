<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/src/Http/JsonApi.php';
require_once dirname(__DIR__, 3) . '/src/Services/UserStore.php';
require_once dirname(__DIR__, 3) . '/src/Support/AuthSession.php';

use App\Http\JsonApi;
use App\Services\UserStore;
use App\Support\AuthSession;

JsonApi::bootstrap(['POST']);
AuthSession::start();

$input = JsonApi::readJsonBody();
$username = trim((string) ($input['username'] ?? ''));
$displayName = trim((string) ($input['displayName'] ?? ''));
$password = (string) ($input['password'] ?? '');
$displayNameLength = function_exists('mb_strlen') ? mb_strlen($displayName) : strlen($displayName);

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

AuthSession::login($user['id']);

JsonApi::send(201, ['status' => 'ok', 'data' => ['user' => $user]]);
