<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/Http/JsonApi.php';
require_once dirname(__DIR__, 2) . '/src/Support/AuthSession.php';
require_once dirname(__DIR__, 2) . '/src/Services/FoodCatalog.php';
require_once dirname(__DIR__, 2) . '/src/Services/FavoriteStore.php';

use App\Http\JsonApi;
use App\Services\FavoriteStore;
use App\Services\FoodCatalog;
use App\Support\AuthSession;

JsonApi::bootstrap(['GET', 'POST']);

AuthSession::start();
$userId = AuthSession::userId();

if ($userId === null) {
    JsonApi::send(401, ['status' => 'error', 'message' => '请先登录后再使用收藏。']);
}

$catalog = new FoodCatalog();
$store = new FavoriteStore(null, $catalog);

/**
 * 只接受真实存在的菜谱 id，避免脏数据写进收藏文件。
 */
$requireRecipe = static function (string $id) use ($catalog): string {
    $id = trim($id);

    if ($id === '' || $catalog->recipe($id) === null) {
        JsonApi::send(404, ['status' => 'error', 'message' => '菜谱不存在。']);
    }

    return $id;
};

$respond = static function () use ($store, $userId): never {
    $list = $store->listFor($userId);

    JsonApi::send(200, [
        'status' => 'ok',
        'data' => $list,
        'count' => count($list),
    ]);
};

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $respond();
}

$body = JsonApi::readJsonBody();
$action = isset($_GET['action']) ? trim((string) $_GET['action']) : trim((string) ($body['action'] ?? ''));

switch ($action) {
    case 'add':
        $id = $requireRecipe((string) ($body['id'] ?? ''));
        $store->add($userId, $id);
        $respond();

        // no break — $respond 已结束请求

    case 'remove':
        // 移除不要求菜谱仍然存在：菜谱被删掉后，用户也需要能清掉这条收藏。
        $id = trim((string) ($body['id'] ?? ''));

        if (preg_match('/^[a-z0-9-]{2,64}$/', $id) !== 1) {
            JsonApi::send(400, ['status' => 'error', 'message' => '菜谱 id 不合法。']);
        }

        $store->remove($userId, $id);
        $respond();

        // no break

    case 'toggle':
        $id = $requireRecipe((string) ($body['id'] ?? ''));
        $exists = false;

        foreach ($store->listFor($userId) as $item) {
            if (($item['id'] ?? '') === $id) {
                $exists = true;
                break;
            }
        }

        if ($exists) {
            $store->remove($userId, $id);
        } else {
            $store->add($userId, $id);
        }

        $respond();

        // no break

    case 'merge':
        $ids = $body['ids'] ?? [];

        if (!is_array($ids)) {
            JsonApi::send(400, ['status' => 'error', 'message' => 'ids 必须是数组。']);
        }

        $valid = [];

        foreach (array_slice($ids, 0, 200) as $candidate) {
            if (!is_string($candidate)) {
                continue;
            }

            $candidate = trim($candidate);

            if ($candidate !== '' && $catalog->recipe($candidate) !== null) {
                $valid[$candidate] = true;
            }
        }

        $store->merge($userId, array_keys($valid));
        $respond();

        // no break

    default:
        JsonApi::send(400, ['status' => 'error', 'message' => '未知的收藏操作。']);
}
