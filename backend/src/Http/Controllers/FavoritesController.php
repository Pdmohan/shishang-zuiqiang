<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\HttpException;
use App\Http\Input;
use App\Http\Json;
use App\Services\FavoriteStore;
use App\Services\FoodCatalog;
use App\Support\AuthSession;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * 收藏。
 *
 * GET 直接返回列表；POST 用 action 区分 add / remove / toggle / merge。
 * 所有写操作都要求菜谱真实存在（remove 除外：菜谱被删后用户也要能清理）。
 */
final class FavoritesController
{
    public function handle(Request $request, ResponseInterface $response): ResponseInterface
    {
        $userId = $this->requireUserId('请先登录后再使用收藏。');
        $catalog = new FoodCatalog();
        $store = new FavoriteStore(null, $catalog);

        if ($request->getMethod() === 'GET') {
            return $this->respond($response, $store, $userId);
        }

        $body = Input::json($request);
        $query = $request->getQueryParams();
        $action = trim((string) ($query['action'] ?? ($body['action'] ?? '')));

        switch ($action) {
            case 'add':
                $store->add($userId, $this->requireRecipe($catalog, (string) ($body['id'] ?? '')));

                return $this->respond($response, $store, $userId);

            case 'remove':
                $id = trim((string) ($body['id'] ?? ''));

                if (preg_match('/^[a-z0-9-]{2,64}$/', $id) !== 1) {
                    throw HttpException::badRequest('菜谱 id 不合法。');
                }

                $store->remove($userId, $id);

                return $this->respond($response, $store, $userId);

            case 'toggle':
                $id = $this->requireRecipe($catalog, (string) ($body['id'] ?? ''));
                $exists = false;

                foreach ($store->listFor($userId) as $item) {
                    if (($item['id'] ?? '') === $id) {
                        $exists = true;
                        break;
                    }
                }

                $exists ? $store->remove($userId, $id) : $store->add($userId, $id);

                return $this->respond($response, $store, $userId);

            case 'merge':
                $ids = $body['ids'] ?? [];

                if (!is_array($ids)) {
                    throw HttpException::badRequest('ids 必须是数组。');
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

                return $this->respond($response, $store, $userId);

            default:
                throw HttpException::badRequest('未知的收藏操作。');
        }
    }

    private function respond(ResponseInterface $response, FavoriteStore $store, string $userId): ResponseInterface
    {
        $list = $store->listFor($userId);

        return Json::ok($response, [
            'status' => 'ok',
            'data' => $list,
            'count' => count($list),
        ]);
    }

    private function requireRecipe(FoodCatalog $catalog, string $id): string
    {
        $id = trim($id);

        if ($id === '' || $catalog->recipe($id) === null) {
            throw HttpException::notFound('菜谱不存在。');
        }

        return $id;
    }

    private function requireUserId(string $message): string
    {
        AuthSession::start();
        $userId = AuthSession::userId();

        if ($userId === null) {
            throw HttpException::unauthorized($message);
        }

        return $userId;
    }
}
