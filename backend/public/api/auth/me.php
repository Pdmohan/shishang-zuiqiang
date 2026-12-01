<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/src/Http/JsonApi.php';
require_once dirname(__DIR__, 3) . '/src/Services/UserStore.php';
require_once dirname(__DIR__, 3) . '/src/Support/AuthSession.php';

use App\Http\JsonApi;
use App\Services\UserStore;
use App\Support\AuthSession;

JsonApi::bootstrap(['GET']);
AuthSession::start();

$userId = AuthSession::userId();
$user = $userId ? (new UserStore())->findById($userId) : null;

if ($userId !== null && $user === null) {
    AuthSession::logout();
}

JsonApi::send(200, ['status' => 'ok', 'data' => ['user' => $user]]);
