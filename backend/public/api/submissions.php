<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/Http/JsonApi.php';
require_once dirname(__DIR__, 2) . '/src/Services/CommunityStore.php';
require_once dirname(__DIR__, 2) . '/src/Services/FoodRepository.php';
require_once dirname(__DIR__, 2) . '/src/Services/UserStore.php';
require_once dirname(__DIR__, 2) . '/src/Support/AuthSession.php';

use App\Http\JsonApi;
use App\Services\CommunityStore;
use App\Services\FoodRepository;
use App\Services\UserStore;
use App\Support\AuthSession;

JsonApi::bootstrap(['GET', 'POST']);
AuthSession::start();

$userId = AuthSession::userId();

if ($userId === null) {
    JsonApi::send(401, ['status' => 'error', 'message' => '登录后才能投稿菜谱。']);
}

$store = new CommunityStore();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    JsonApi::send(200, [
        'status' => 'ok',
        'data' => $store->submissions($userId),
    ]);
}

$user = (new UserStore())->findById($userId);

if ($user === null) {
    AuthSession::logout();
    JsonApi::send(401, ['status' => 'error', 'message' => '登录状态已失效。']);
}

// 一个人同时挂着的待审投稿最多 5 篇，避免刷屏把审核列表刷满。
$pendingOfMine = array_filter(
    $store->submissions($userId),
    static fn (array $item): bool => ($item['status'] ?? '') === 'pending',
);

if (count($pendingOfMine) >= 5) {
    header('Retry-After: 3600');
    JsonApi::send(429, ['status' => 'error', 'message' => '你还有 5 篇投稿在等待审核，等审核完再投新的吧。']);
}

$input = JsonApi::readJsonBody(65536);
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
$repository = new FoodRepository();
$categoryIds = array_column($repository->recipeCategories(), 'id');
$errors = [];

if (JsonApi::textLength($name) < 2 || JsonApi::textLength($name) > 40) {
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

if (JsonApi::textLength($summary) < 5 || JsonApi::textLength($summary) > 200) {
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

    if ($id === '' || $repository->findIngredient($id) === null || JsonApi::textLength($amount) > 40) {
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
    if ($text !== '' && JsonApi::textLength($text) <= 240) {
        $cleanSteps[] = $text;
    }
}

$cleanTips = [];
foreach (array_slice($tips, 0, 10) as $tip) {
    $text = trim((string) $tip);
    if ($text !== '' && JsonApi::textLength($text) <= 160) {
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
    JsonApi::send(422, ['status' => 'error', 'message' => '请检查投稿内容。', 'errors' => $errors]);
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
        'ingredients' => $cleanIngredients,
        'steps' => $cleanSteps,
        'tips' => $cleanTips,
    ],
];

JsonApi::send(201, [
    'status' => 'ok',
    'data' => $store->createSubmission($submission),
]);
