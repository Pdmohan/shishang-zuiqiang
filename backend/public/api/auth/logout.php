<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/src/Http/JsonApi.php';
require_once dirname(__DIR__, 3) . '/src/Support/AuthSession.php';

use App\Http\JsonApi;
use App\Support\AuthSession;

JsonApi::bootstrap(['POST']);
AuthSession::start();
AuthSession::logout();

JsonApi::send(200, ['status' => 'ok']);
