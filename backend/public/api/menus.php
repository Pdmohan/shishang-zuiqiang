<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/Http/JsonApi.php';
require_once dirname(__DIR__, 2) . '/src/Support/AuthSession.php';
require_once dirname(__DIR__, 2) . '/src/Services/FoodCatalog.php';
require_once dirname(__DIR__, 2) . '/src/Services/MenuPlanStore.php';

use App\Http\JsonApi;
use App\Services\FoodCatalog;
use App\Services\MenuPlanLimitReached;
use App\Services\MenuPlanMissing;
use App\Services\MenuPlanStore;
use App\Support\AuthSession;

JsonApi::bootstrap(['GET', 'POST']);

AuthSession::start();
$userId = AuthSession::userId();

if ($userId === null) {
    JsonApi::send(401, ['status' => 'error', 'message' => '请先登录后再管理菜单。']);
}

$catalog = new FoodCatalog();
$store = new MenuPlanStore(null, $catalog);

$respond = static function () use ($store, $userId): never {
    $plans = $store->listFor($userId);

    JsonApi::send(200, [
        'status' => 'ok',
        'data' => $plans,
        'count' => count($plans),
    ]);
};

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $respond();
}

$body = JsonApi::readJsonBody();
$action = isset($_GET['action']) ? trim((string) $_GET['action']) : trim((string) ($body['action'] ?? ''));

switch ($action) {
    case 'save':
        $name = trim((string) ($body['name'] ?? ''));
        $note = trim((string) ($body['note'] ?? ''));
        $items = $body['items'] ?? [];
        $errors = [];

        if (!is_array($items)) {
            JsonApi::send(422, ['status' => 'error', 'message' => 'items 必须是菜谱 id 数组。']);
        }

        $ids = [];

        foreach ($items as $item) {
            if (!is_string($item) || trim($item) === '') {
                continue;
            }

            $id = trim($item);

            if ($catalog->recipe($id) === null) {
                JsonApi::send(404, ['status' => 'error', 'message' => '菜谱不存在：' . $id]);
            }

            if (!in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        if (JsonApi::textLength($name) > 30) {
            $errors['name'] = '菜单名称最多 30 个字。';
        }

        if (JsonApi::textLength($note) > 200) {
            $errors['note'] = '备注最多 200 个字。';
        }

        if ($ids === []) {
            $errors['items'] = '至少选择一道菜。';
        }

        if ($errors !== []) {
            JsonApi::send(422, ['status' => 'error', 'message' => '菜单内容不符合要求。', 'errors' => $errors]);
        }

        $planId = trim((string) ($body['id'] ?? ''));

        if ($planId !== '' && preg_match('/^[a-f0-9]{16}$/', $planId) !== 1) {
            JsonApi::send(400, ['status' => 'error', 'message' => '菜单 id 不合法。']);
        }

        try {
            $saved = $store->save($userId, $planId === '' ? null : $planId, $name, $note, $ids);
        } catch (MenuPlanMissing $exception) {
            JsonApi::send(404, ['status' => 'error', 'message' => $exception->getMessage()]);
        } catch (MenuPlanLimitReached $exception) {
            JsonApi::send(409, ['status' => 'error', 'message' => $exception->getMessage()]);
        } catch (\Throwable) {
            JsonApi::send(500, ['status' => 'error', 'message' => '菜单保存失败，请稍后重试。']);
        }

        JsonApi::send(201, [
            'status' => 'ok',
            'data' => $saved,
            'message' => $planId === '' ? '菜单已保存。' : '菜单已更新。',
        ]);

        // no break — send 已结束请求

    case 'delete':
        $planId = trim((string) ($body['id'] ?? ''));

        if ($planId === '') {
            JsonApi::send(400, ['status' => 'error', 'message' => '缺少菜单 id。']);
        }

        if (preg_match('/^[a-f0-9]{16}$/', $planId) !== 1) {
            JsonApi::send(400, ['status' => 'error', 'message' => '菜单 id 不合法。']);
        }

        if (!$store->remove($userId, $planId)) {
            JsonApi::send(404, ['status' => 'error', 'message' => '菜单不存在。']);
        }

        JsonApi::send(200, ['status' => 'ok', 'message' => '菜单已删除。']);

        // no break

    default:
        JsonApi::send(400, ['status' => 'error', 'message' => '未知的菜单操作。']);
}
