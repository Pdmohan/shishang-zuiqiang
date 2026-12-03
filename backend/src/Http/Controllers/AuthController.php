<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\HttpException;
use App\Http\Input;
use App\Http\Json;
use App\Services\AuditStore;
use App\Services\LoginThrottle;
use App\Services\UserStore;
use App\Support\AuthSession;
use App\Support\ClientIp;
use App\Support\Text;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * 账号：登录、注册、退出、当前用户、个人资料。
 *
 * 登录态仍用 PHP session；账号数据在 UserStore 里，
 * 后面换成数据库时只替换 UserStore，这一层不用动。
 */
final class AuthController
{
    private const AVATAR_EMOJIS = ['食', '🍜', '🍚', '🥟', '🍰', '🍵', '🐱', '🌿', '✨'];

    private const AVATAR_COLORS = ['sage', 'amber', 'rose', 'sky', 'violet', 'clay'];

    private const TASTES = ['', '酸甜', '香辣', '清爽', '鲜香'];

    private const MAX_TIMES = [null, 20, 30, 45];

    private const SEXES = ['female', 'male', 'other'];

    private const ACTIVITIES = ['low', 'light', 'moderate', 'high'];

    private const GOALS = ['balanced', 'lose', 'gain'];

    private const DIETS = ['low-oil', 'low-sugar', 'low-salt', 'no-spicy', 'no-seafood'];

    public function login(Request $request, ResponseInterface $response): ResponseInterface
    {
        AuthSession::start();

        $auditLog = new AuditStore();
        $throttle = new LoginThrottle();

        $input = Input::json($request);
        $username = trim((string) ($input['username'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        if ($username === '' || $password === '') {
            throw HttpException::unprocessable('请输入用户名和密码。');
        }

        // 同一账号 15 分钟内错 5 次锁 10 分钟；同一 IP 错 20 次也锁，
        // 避免换着用户名在同一台机器上撞库。
        $accountKey = 'login:account:' . strtolower($username);
        $ipKey = 'login:ip:' . ClientIp::resolve();
        $retryAfter = max(
            $throttle->lockSeconds($accountKey, 5, 900, 600),
            $throttle->lockSeconds($ipKey, 20, 900, 600),
        );

        if ($retryAfter > 0) {
            throw HttpException::tooManyRequests(
                sprintf('尝试次数过多，请 %d 分钟后再试。', (int) ceil($retryAfter / 60)),
                ['retryAfter' => $retryAfter],
                ['Retry-After' => (string) $retryAfter],
            );
        }

        try {
            $user = (new UserStore())->verifyCredentials($username, $password);
        } catch (\Throwable) {
            throw new HttpException(500, '账号服务暂时不可用。');
        }

        if ($user === null) {
            $throttle->hit($accountKey, 5, 900, 600);
            $throttle->hit($ipKey, 20, 900, 600);

            $auditLog->record(
                ['username' => '', 'displayName' => '访客'],
                'system.login_failed',
                ['type' => 'account', 'id' => '', 'name' => $username],
                sprintf('登录失败：账号「%s」密码不正确', $username),
            );

            throw HttpException::unauthorized('用户名或密码不正确。');
        }

        $throttle->clear($accountKey);

        AuthSession::login($user['id']);

        $auditLog->record(
            $user,
            'system.login',
            ['type' => 'account', 'id' => $user['id'], 'name' => $user['displayName']],
            '登录了系统',
        );

        return Json::ok($response, ['status' => 'ok', 'data' => ['user' => $user]]);
    }

    public function register(Request $request, ResponseInterface $response): ResponseInterface
    {
        AuthSession::start();

        // 注册开关：默认开放（便于演示），设置 ALLOW_REGISTRATION=0 即关闭。
        $flag = strtolower(trim((string) getenv('ALLOW_REGISTRATION')));

        if (in_array($flag, ['0', 'false', 'off', 'no'], true)) {
            throw HttpException::forbidden('当前暂未开放注册，请联系管理员开通账号。');
        }

        // 同一 IP 每小时最多注册 10 个，超过则暂停半小时，防止批量刷号。
        $throttle = new LoginThrottle();
        $registerKey = 'register:ip:' . ClientIp::resolve();
        $retryAfter = $throttle->lockSeconds($registerKey, 10, 3600, 1800);

        if ($retryAfter > 0) {
            throw HttpException::tooManyRequests(
                sprintf('注册过于频繁，请 %d 分钟后再试。', (int) ceil($retryAfter / 60)),
                ['retryAfter' => $retryAfter],
                ['Retry-After' => (string) $retryAfter],
            );
        }

        $input = Input::json($request);
        $username = trim((string) ($input['username'] ?? ''));
        $displayName = trim((string) ($input['displayName'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $displayNameLength = Text::length($displayName);
        $errors = [];

        if (!preg_match('/^[A-Za-z0-9_]{3,24}$/', $username)) {
            $errors['username'] = '用户名需为 3–24 位字母、数字或下划线。';
        }

        if ($displayNameLength < 2 || $displayNameLength > 20) {
            $errors['displayName'] = '昵称需为 2–20 个字符。';
        }

        if (strlen($password) < 8 || strlen($password) > 72) {
            $errors['password'] = '密码需为 8–72 个字符。';
        }

        if ($errors !== []) {
            throw HttpException::unprocessable('请检查注册信息。', ['errors' => $errors]);
        }

        try {
            $store = new UserStore();

            if ($store->findByUsername($username) !== null) {
                throw HttpException::conflict('这个用户名已经被使用。');
            }

            $user = $store->create($username, $displayName, $password);
        } catch (HttpException $exception) {
            throw $exception;
        } catch (\Throwable) {
            throw new HttpException(500, '账号服务暂时不可用。');
        }

        if ($user === null) {
            throw HttpException::conflict('这个用户名已经被使用。');
        }

        // 注册出来的账号一律是普通用户，进不了后台。
        $throttle->hit($registerKey, 10, 3600, 1800);

        AuthSession::login($user['id']);

        return Json::ok($response, ['status' => 'ok', 'data' => ['user' => $user]], 201);
    }

    public function logout(Request $request, ResponseInterface $response): ResponseInterface
    {
        AuthSession::start();
        AuthSession::logout();

        return Json::ok($response, ['status' => 'ok']);
    }

    public function me(Request $request, ResponseInterface $response): ResponseInterface
    {
        AuthSession::start();

        $userId = AuthSession::userId();
        $user = $userId ? (new UserStore())->findById($userId) : null;

        if ($userId !== null && $user === null) {
            AuthSession::logout();
        }

        return Json::ok($response, ['status' => 'ok', 'data' => ['user' => $user]]);
    }

    public function profile(Request $request, ResponseInterface $response): ResponseInterface
    {
        $userId = $this->requireUserId('请先登录。');
        $store = new UserStore();
        $currentUser = $store->findById($userId);

        if ($currentUser === null) {
            AuthSession::logout();
            throw HttpException::unauthorized('登录状态已失效，请重新登录。');
        }

        $input = Input::json($request);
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

        $errors = [];

        if (Text::length($displayName) < 2 || Text::length($displayName) > 20) {
            $errors['displayName'] = '昵称需为 2–20 个字符。';
        }

        if (Text::length($bio) > 60) {
            $errors['bio'] = '个性签名不能超过 60 个字符。';
        }

        if (!in_array($avatarEmoji, self::AVATAR_EMOJIS, true)) {
            $errors['avatarEmoji'] = '请选择支持的头像表情。';
        }

        if (!in_array($avatarColor, self::AVATAR_COLORS, true)) {
            $errors['avatarColor'] = '请选择支持的头像配色。';
        }

        if (!in_array($taste, self::TASTES, true)) {
            $errors['taste'] = '口味偏好不在支持范围内。';
        }

        if (!in_array($maxTime, self::MAX_TIMES, true)) {
            $errors['maxTime'] = '耗时偏好不在支持范围内。';
        }

        if ($healthInput !== null) {
            $health = $this->normalizeHealth($healthInput, $errors);
        }

        if ($errors !== []) {
            throw HttpException::unprocessable('请检查个人设置。', ['errors' => $errors]);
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
            throw new HttpException(500, '个人设置暂时无法保存。');
        }

        if ($user === null) {
            throw HttpException::notFound('账号不存在。');
        }

        return Json::ok($response, ['status' => 'ok', 'data' => ['user' => $user]]);
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, string> $errors
     * @return array<string, mixed>
     */
    private function normalizeHealth(array $input, array &$errors): array
    {
        $heightInput = $input['height'] ?? null;
        $weightInput = $input['weight'] ?? null;
        $ageInput = $input['age'] ?? null;
        $height = $heightInput === null || $heightInput === '' ? null : (int) $heightInput;
        $weight = $weightInput === null || $weightInput === '' ? null : (int) $weightInput;
        $age = $ageInput === null || $ageInput === '' ? null : (int) $ageInput;
        $sex = (string) ($input['sex'] ?? 'other');
        $activity = (string) ($input['activity'] ?? 'light');
        $goal = (string) ($input['goal'] ?? 'balanced');
        $dietInput = is_array($input['diet'] ?? null) ? $input['diet'] : [];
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

        if (!in_array($sex, self::SEXES, true)) {
            $errors['sex'] = '性别选项不正确。';
        }

        if (!in_array($activity, self::ACTIVITIES, true)) {
            $errors['activity'] = '活动量选项不正确。';
        }

        if (!in_array($goal, self::GOALS, true)) {
            $errors['goal'] = '饮食目标选项不正确。';
        }

        foreach ($dietInput as $item) {
            if (is_string($item) && in_array($item, self::DIETS, true)) {
                $diet[] = $item;
            }
        }

        return [
            'height' => $height,
            'weight' => $weight,
            'age' => $age,
            'sex' => $sex,
            'activity' => $activity,
            'goal' => $goal,
            'diet' => array_values(array_unique($diet)),
        ];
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
