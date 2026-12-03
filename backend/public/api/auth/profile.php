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

$store = new UserStore();
$currentUser = $store->findById($userId);

if ($currentUser === null) {
    AuthSession::logout();
    JsonApi::send(401, ['status' => 'error', 'message' => '登录状态已失效，请重新登录。']);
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
$healthInput = is_array($input['health'] ?? null) ? $input['health'] : null;
$health = $currentUser['health'] ?? [
    'height' => null,
    'weight' => null,
    'age' => null,
    'sex' => 'other',
    'activity' => 'light',
    'goal' => 'balanced',
    'diet' => [],
];
$displayNameLength = JsonApi::textLength($displayName);
$bioLength = JsonApi::textLength($bio);

$errors = [];
$allowedEmojis = ['食', '🍜', '🍚', '🥟', '🍰', '🍵', '🐱', '🌿', '✨'];
$allowedColors = ['sage', 'amber', 'rose', 'sky', 'violet', 'clay'];
$allowedTastes = ['', '酸甜', '香辣', '清爽', '鲜香'];
$allowedTimes = [null, 20, 30, 45];
$allowedSex = ['female', 'male', 'other'];
$allowedActivity = ['low', 'light', 'moderate', 'high'];
$allowedGoals = ['balanced', 'lose', 'gain'];
$allowedDiet = ['low-oil', 'low-sugar', 'low-salt', 'no-spicy', 'no-seafood'];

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

if ($healthInput !== null) {
    $heightInput = $healthInput['height'] ?? null;
    $weightInput = $healthInput['weight'] ?? null;
    $ageInput = $healthInput['age'] ?? null;
    $height = $heightInput === null || $heightInput === '' ? null : (int) $heightInput;
    $weight = $weightInput === null || $weightInput === '' ? null : (int) $weightInput;
    $age = $ageInput === null || $ageInput === '' ? null : (int) $ageInput;
    $sex = (string) ($healthInput['sex'] ?? 'other');
    $activity = (string) ($healthInput['activity'] ?? 'light');
    $goal = (string) ($healthInput['goal'] ?? 'balanced');
    $dietInput = is_array($healthInput['diet'] ?? null) ? $healthInput['diet'] : [];
    $diet = [];

    if ($height !== null && ($height < 120 || $height > 230)) {
        $errors['height'] = '身高需在 120–230 厘米之间。';
    }

    if ($weight !== null && ($weight < 30 || $weight > 200)) {
        $errors['weight'] = '体重需在 30–200 千克之间。';
    }

    if ($age !== null && ($age < 12 || $age > 100)) {
        $errors['age'] = '年龄需在 12–100 岁之间。';
    }

    if (!in_array($sex, $allowedSex, true)) {
        $errors['sex'] = '性别选项不正确。';
    }

    if (!in_array($activity, $allowedActivity, true)) {
        $errors['activity'] = '活动量选项不正确。';
    }

    if (!in_array($goal, $allowedGoals, true)) {
        $errors['goal'] = '饮食目标选项不正确。';
    }

    foreach ($dietInput as $item) {
        if (is_string($item) && in_array($item, $allowedDiet, true)) {
            $diet[] = $item;
        }
    }

    $health = [
        'height' => $height,
        'weight' => $weight,
        'age' => $age,
        'sex' => $sex,
        'activity' => $activity,
        'goal' => $goal,
        'diet' => array_values(array_unique($diet)),
    ];
}

if ($errors !== []) {
    JsonApi::send(422, ['status' => 'error', 'message' => '请检查个人设置。', 'errors' => $errors]);
}

try {
    $user = $store->updateProfile($userId, [
        'displayName' => $displayName,
        'bio' => $bio,
        'avatarEmoji' => $avatarEmoji,
        'avatarColor' => $avatarColor,
        'preferences' => [
            'taste' => $taste,
            'maxTime' => $maxTime,
        ],
        'health' => $health,
    ]);
} catch (\Throwable) {
    JsonApi::send(500, ['status' => 'error', 'message' => '个人设置暂时无法保存。']);
}

if ($user === null) {
    JsonApi::send(404, ['status' => 'error', 'message' => '账号不存在。']);
}

JsonApi::send(200, ['status' => 'ok', 'data' => ['user' => $user]]);
