<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/Http/JsonApi.php';
require_once dirname(__DIR__, 2) . '/src/Services/CommunityStore.php';
require_once dirname(__DIR__, 2) . '/src/Services/FoodCatalog.php';
require_once dirname(__DIR__, 2) . '/src/Services/UserStore.php';
require_once dirname(__DIR__, 2) . '/src/Support/AuthSession.php';

use App\Http\JsonApi;
use App\Services\CommunityStore;
use App\Services\FoodCatalog;
use App\Services\UserStore;
use App\Support\AuthSession;

JsonApi::bootstrap(['GET', 'POST']);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$postInput = $method === 'POST' ? JsonApi::readJsonBody() : [];
$recipeId = trim((string) ($_GET['recipeId'] ?? ''));
$store = new CommunityStore();

if ($recipeId === '') {
    $recipeId = trim((string) ($postInput['recipeId'] ?? ''));
}

if ($recipeId === '') {
    JsonApi::send(400, ['status' => 'error', 'message' => '缺少菜谱 id。']);
}

if ((new FoodCatalog())->recipe($recipeId) === null) {
    JsonApi::send(404, ['status' => 'error', 'message' => '菜谱不存在。']);
}

if ($method === 'POST') {
    AuthSession::start();
    $userId = AuthSession::userId();

    if ($userId === null) {
        JsonApi::send(401, ['status' => 'error', 'message' => '登录后才能发表评价。']);
    }

    $rating = (int) ($postInput['rating'] ?? 0);
    $comment = trim((string) ($postInput['comment'] ?? ''));

    if ($rating < 1 || $rating > 5) {
        JsonApi::send(422, ['status' => 'error', 'message' => '评分需在 1–5 星之间。']);
    }

    if (JsonApi::textLength($comment) > 300) {
        JsonApi::send(422, ['status' => 'error', 'message' => '评价最多 300 个字符。']);
    }

    $user = (new UserStore())->findById($userId);

    if ($user === null) {
        AuthSession::logout();
        JsonApi::send(401, ['status' => 'error', 'message' => '登录状态已失效。']);
    }

    $now = gmdate(DATE_ATOM);
    $store->upsertReview([
        'id' => bin2hex(random_bytes(8)),
        'recipeId' => $recipeId,
        'userId' => $userId,
        'displayName' => (string) $user['displayName'],
        'avatarEmoji' => (string) $user['avatarEmoji'],
        'avatarColor' => (string) $user['avatarColor'],
        'rating' => $rating,
        'comment' => $comment,
        'createdAt' => $now,
        'updatedAt' => $now,
    ]);
}

$reviews = $store->reviews($recipeId);
$distribution = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
$ratingTotal = 0;

foreach ($reviews as $review) {
    $rating = max(1, min(5, (int) ($review['rating'] ?? 0)));
    $distribution[$rating]++;
    $ratingTotal += $rating;
}

JsonApi::send(200, [
    'status' => 'ok',
    'data' => [
        'reviews' => $reviews,
        'summary' => [
            'count' => count($reviews),
            'average' => count($reviews) ? round($ratingTotal / count($reviews), 1) : 0,
            'distribution' => $distribution,
        ],
    ],
]);
