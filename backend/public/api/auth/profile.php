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

$userId = AuthSession::userId();

if ($userId === null) {
    JsonApi::send(401, ['status' => 'error', 'message' => '请先登录。']);
}

$input = JsonApi::readJsonBody();
$displayName = trim((string) ($input['displayName'] ?? ''));
$bio = trim((string) ($input['bio'] ?? ''));
$avatarEmoji = (string) ($input['avatarEmoji'] ?? '食');
$avatarColor = (string) ($input['avatarColor'] ?? 'sage');
$preferencesInput = is_array($input['preferences'] ?? null) ? $input['preferences'] : [];
$taste = (string) ($preferencesInput['taste'] ?? '');
$maxTimeInput = $preferencesInput['maxTime'] ?? null;
$maxTime = $maxTimeInput === null || $maxTimeInput === '' ? null : (int) $maxTimeInput;
$displayNameLength = function_exists('mb_strlen') ? mb_strlen($displayName) : strlen($displayName);
$bioLength = function_exists('mb_strlen') ? mb_strlen($bio) : strlen($bio);

$errors = [];
$allowedEmojis = ['食', '🍜', '🍚', '🥟', '🍰', '🍵', '🐱', '🌿', '✨'];
$allowedColors = ['sage', 'amber', 'rose', 'sky', 'violet', 'clay'];
$allowedTastes = ['', '酸甜', '香辣', '清爽', '鲜香'];
$allowedTimes = [null, 20, 30, 45];

if ($displayNameLength < 2 || $displayNameLength > 20) {
    $errors['displayName'] = '昵称需为 2–20 个字符。';
}

if ($bioLength > 60) {
    $errors['bio'] = '个性签名不能超过 60 个字符。';
}

if (!in_array($avatarEmoji, $allowedEmojis, true)) {
    $errors['avatarEmoji'] = '请选择支持的头像表情。';
}

if (!in_array($avatarColor, $allowedColors, true)) {
    $errors['avatarColor'] = '请选择支持的头像配色。';
}

if (!in_array($taste, $allowedTastes, true)) {
    $errors['taste'] = '口味偏好不在支持范围内。';
}

if (!in_array($maxTime, $allowedTimes, true)) {
    $errors['maxTime'] = '耗时偏好不在支持范围内。';
}

if ($errors !== []) {
    JsonApi::send(422, ['status' => 'error', 'message' => '请检查个人设置。', 'errors' => $errors]);
}

try {
    $user = (new UserStore())->updateProfile($userId, [
        'displayName' => $displayName,
        'bio' => $bio,
        'avatarEmoji' => $avatarEmoji,
        'avatarColor' => $avatarColor,
        'preferences' => [
            'taste' => $taste,
            'maxTime' => $maxTime,
        ],
    ]);
} catch (\Throwable) {
    JsonApi::send(500, ['status' => 'error', 'message' => '个人设置暂时无法保存。']);
}

if ($user === null) {
    JsonApi::send(404, ['status' => 'error', 'message' => '账号不存在。']);
}

JsonApi::send(200, ['status' => 'ok', 'data' => ['user' => $user]]);
