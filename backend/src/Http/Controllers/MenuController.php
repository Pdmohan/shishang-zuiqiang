<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\HttpException;
use App\Http\Input;
use App\Http\Json;
use App\Services\FoodCatalog;
use App\Services\MenuPlanLimitReached;
use App\Services\MenuPlanMissing;
use App\Services\MenuPlanStore;
use App\Support\AuthSession;
use App\Support\Text;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * 菜单计划：GET 列表，POST 用 action 区分 save / delete。
 */
final class MenuController
{
    private const ID_PATTERN = '/^[a-f0-9]{16}$/';

    public function handle(Request $request, ResponseInterface $response): ResponseInterface
    {
        $userId = $this->requireUserId();
        $catalog = new FoodCatalog();
        $store = new MenuPlanStore(null, $catalog);

        if ($request->getMethod() === 'GET') {
            return $this->respond($response, $store, $userId);
        }

        $body = Input::json($request);
        $query = $request->getQueryParams();
        $action = trim((string) ($query['action'] ?? ($body['action'] ?? '')));

        switch ($action) {
            case 'save':
                return $this->save($response, $store, $catalog, $userId, $body);

            case 'delete':
                $planId = trim((string) ($body['id'] ?? ''));

                if ($planId === '') {
                    throw HttpException::badRequest('缺少菜单 id。');
                }

                if (preg_match(self::ID_PATTERN, $planId) !== 1) {
                    throw HttpException::badRequest('菜单 id 不合法。');
                }

                if (!$store->remove($userId, $planId)) {
                    throw HttpException::notFound('菜单不存在。');
                }

                return Json::ok($response, ['status' => 'ok', 'message' => '菜单已删除。']);

            default:
                throw HttpException::badRequest('未知的菜单操作。');
        }
    }

    /**
     * @param array<string, mixed> $body
     */
    private function save(
        ResponseInterface $response,
        MenuPlanStore $store,
        FoodCatalog $catalog,
        string $userId,
        array $body,
    ): ResponseInterface {
        $name = trim((string) ($body['name'] ?? ''));
        $note = trim((string) ($body['note'] ?? ''));
        $items = $body['items'] ?? [];
        $errors = [];

        if (!is_array($items)) {
            throw HttpException::unprocessable('items 必须是菜谱 id 数组。');
        }

        $ids = [];

        foreach ($items as $item) {
            if (!is_string($item) || trim($item) === '') {
                continue;
            }

            $id = trim($item);

            if ($catalog->recipe($id) === null) {
                throw HttpException::notFound('菜谱不存在：' . $id);
            }

            if (!in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        if (Text::length($name) > 30) {
            $errors['name'] = '菜单名称最多 30 个字。';
        }

        if (Text::length($note) > 200) {
            $errors['note'] = '备注最多 200 个字。';
        }

        if ($ids === []) {
            $errors['items'] = '至少选择一道菜。';
        }

        if ($errors !== []) {
            throw HttpException::unprocessable('菜单内容不符合要求。', ['errors' => $errors]);
        }

        $planId = trim((string) ($body['id'] ?? ''));

        if ($planId !== '' && preg_match(self::ID_PATTERN, $planId) !== 1) {
            throw HttpException::badRequest('菜单 id 不合法。');
        }

        try {
            $saved = $store->save($userId, $planId === '' ? null : $planId, $name, $note, $ids);
        } catch (MenuPlanMissing $exception) {
            throw HttpException::notFound($exception->getMessage());
        } catch (MenuPlanLimitReached $exception) {
            throw HttpException::conflict($exception->getMessage());
        } catch (\Throwable) {
            throw new HttpException(500, '菜单保存失败，请稍后重试。');
        }

        return Json::ok($response, [
            'status' => 'ok',
            'data' => $saved,
            'message' => $planId === '' ? '菜单已保存。' : '菜单已更新。',
        ], 201);
    }

    private function respond(ResponseInterface $response, MenuPlanStore $store, string $userId): ResponseInterface
    {
        $plans = $store->listFor($userId);

        return Json::ok($response, [
            'status' => 'ok',
            'data' => $plans,
            'count' => count($plans),
        ]);
    }

    private function requireUserId(): string
    {
        AuthSession::start();
        $userId = AuthSession::userId();

        if ($userId === null) {
            throw HttpException::unauthorized('请先登录后再管理菜单。');
        }

        return $userId;
    }
}
