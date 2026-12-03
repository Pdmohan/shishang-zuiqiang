<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\HttpException;
use App\Http\Input;
use App\Http\Json;
use App\Services\CommunityStore;
use App\Services\FoodRepository;
use App\Services\UploadService;
use App\Services\UserStore;
use App\Support\AuthSession;
use App\Support\Text;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * 用户投稿：查看自己的投稿记录、提交新投稿。
 *
 * 一个人同时最多挂 5 篇待审，避免把审核列表刷满。
 */
final class SubmissionController
{
    private const MAX_PENDING = 5;

    public function handle(Request $request, ResponseInterface $response): ResponseInterface
    {
        $userId = $this->requireUserId();

        $store = new CommunityStore();

        if ($request->getMethod() === 'GET') {
            return Json::ok($response, ['status' => 'ok', 'data' => $store->submissions($userId)]);
        }

        $user = (new UserStore())->findById($userId);

        if ($user === null) {
            AuthSession::logout();
            throw HttpException::unauthorized('登录状态已失效。');
        }

        $pendingOfMine = array_filter(
            $store->submissions($userId),
            static fn (array $item): bool => ($item['status'] ?? '') === 'pending',
        );

        if (count($pendingOfMine) >= self::MAX_PENDING) {
            throw HttpException::tooManyRequests(
                '你还有 5 篇投稿在等待审核，等审核完再投新的吧。',
                [],
                ['Retry-After' => '3600'],
            );
        }

        $input = Input::json($request, 65536);
        $repository = new FoodRepository();
        $categoryIds = array_column($repository->recipeCategories(), 'id');

        $name = trim((string) ($input['name'] ?? ''));
        $category = trim((string) ($input['category'] ?? ''));
        $difficulty = trim((string) ($input['difficulty'] ?? 'easy'));
        $taste = trim((string) ($input['taste'] ?? ''));
        $summary = trim((string) ($input['summary'] ?? ''));
        $time = (int) ($input['time'] ?? 0);
        $servings = (int) ($input['servings'] ?? 2);
        $ingredients = is_array($input['ingredients'] ?? null) ? array_values($input['ingredients']) : [];
        $steps = is_array($input['steps'] ?? null) ? array_values($input['steps']) : [];
        $tips = is_array($input['tips'] ?? null) ? array_values($input['tips']) : [];
        $errors = [];

        // 配图只接受本站上传产生的地址：既校验前缀，也确认文件真的存在，
        // 避免有人把任意外链或伪造路径塞进菜谱数据。
        $image = trim((string) ($input['image'] ?? ''));
        $uploads = new UploadService();

        if ($image !== '' && $uploads->locate($image) === null) {
            $errors['image'] = '图片地址无效，请重新上传。';
            $image = '';
        }

        if (Text::length($name) < 2 || Text::length($name) > 40) {
            $errors['name'] = '菜名需为 2–40 个字符。';
        }

        if (!in_array($category, $categoryIds, true)) {
            $errors['category'] = '菜谱分类不存在。';
        }

        if (!in_array($difficulty, ['easy', 'medium', 'hard'], true)) {
            $errors['difficulty'] = '难度不正确。';
        }

        if ($time < 5 || $time > 480) {
            $errors['time'] = '耗时需在 5–480 分钟之间。';
        }

        if ($servings < 1 || $servings > 20) {
            $errors['servings'] = '份量需在 1–20 人份之间。';
        }

        if (Text::length($summary) < 5 || Text::length($summary) > 200) {
            $errors['summary'] = '简介需为 5–200 个字符。';
        }

        $cleanIngredients = [];

        foreach ($ingredients as $item) {
            if (!is_array($item)) {
                continue;
            }

            $id = trim((string) ($item['id'] ?? ''));
            $amount = trim((string) ($item['amount'] ?? ''));
            $role = (string) ($item['role'] ?? 'main');

            if ($id === '' || $repository->findIngredient($id) === null || Text::length($amount) > 40) {
                continue;
            }

            $cleanIngredients[] = [
                'id' => $id,
                'amount' => $amount,
                'role' => $role === 'seasoning' ? 'seasoning' : 'main',
            ];
        }

        $cleanSteps = [];

        foreach (array_slice($steps, 0, 30) as $step) {
            $text = trim((string) $step);

            if ($text !== '' && Text::length($text) <= 240) {
                $cleanSteps[] = $text;
            }
        }

        $cleanTips = [];

        foreach (array_slice($tips, 0, 10) as $tip) {
            $text = trim((string) $tip);

            if ($text !== '' && Text::length($text) <= 160) {
                $cleanTips[] = $text;
            }
        }

        if (count($cleanIngredients) < 2) {
            $errors['ingredients'] = '至少填写两种食材。';
        }

        if (count($cleanSteps) < 2) {
            $errors['steps'] = '至少填写两个步骤。';
        }

        if ($errors !== []) {
            throw HttpException::unprocessable('请检查投稿内容。', ['errors' => $errors]);
        }

        $now = gmdate(DATE_ATOM);

        $submission = [
            'id' => bin2hex(random_bytes(8)),
            'userId' => $userId,
            'authorName' => (string) $user['displayName'],
            'status' => 'pending',
            'createdAt' => $now,
            'updatedAt' => $now,
            'recipe' => [
                'name' => $name,
                'category' => $category,
                'difficulty' => $difficulty,
                'time' => $time,
                'servings' => $servings,
                'taste' => $taste,
                'summary' => $summary,
                'image' => $image,
                'ingredients' => $cleanIngredients,
                'steps' => $cleanSteps,
                'tips' => $cleanTips,
            ],
        ];

        return Json::ok($response, ['status' => 'ok', 'data' => $store->createSubmission($submission)], 201);
    }

    private function requireUserId(): string
    {
        AuthSession::start();
        $userId = AuthSession::userId();

        if ($userId === null) {
            throw HttpException::unauthorized('登录后才能投稿菜谱。');
        }

        return $userId;
    }
}
