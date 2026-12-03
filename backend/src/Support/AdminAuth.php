<?php

declare(strict_types=1);

namespace App\Support;

use App\Http\JsonApi;
use App\Services\UserStore;

/**
 * 后台访问控制。
 *
 * 现在是「临时方案」：账号存在 JSON 文件里，用 role 字段区分管理员与普通用户。
 * 等数据库申请下来，只要 UserStore 换成数据库实现，这里不用改。
 *
 * 优先级：
 * 1. 设置了环境变量 ADMIN_USERNAMES 时，只有名单内的用户名能进（现场演示可用）；
 * 2. 否则看账号的 role 字段，admin 才能进。
 *
 * 历史数据没有 role 字段时，首次进入会自动把最早创建的账号提升为管理员，
 * 避免升级后没人能进后台。
 */
final class AdminAuth
{
    /**
     * @return array<string, mixed>
     */
    public static function requireUser(): array
    {
        AuthSession::start();

        $userId = AuthSession::userId();

        if ($userId === null) {
            JsonApi::send(401, ['status' => 'error', 'message' => '请先登录后再进入后台。']);
        }

        $store = new UserStore();
        $user = $store->findById($userId);

        if ($user === null) {
            AuthSession::logout();
            JsonApi::send(401, ['status' => 'error', 'message' => '登录状态已失效，请重新登录。']);
        }

        if (!self::isAdmin($user)) {
            // 一次性的历史数据迁移：谁都不是管理员时，把最早注册的账号提上来。
            if (!self::hasConfiguredWhitelist() && !$store->hasAnyAdmin()) {
                $promoted = $store->promoteFirstToAdmin();

                if ($promoted === $userId) {
                    $user['role'] = 'admin';
                } else {
                    $user = $store->findById($userId) ?? $user;
                }
            }
        }

        if (!self::isAdmin($user)) {
            JsonApi::send(403, [
                'status' => 'error',
                'message' => '当前账号没有后台管理权限。',
                'role' => $user['role'] ?? 'user',
            ]);
        }

        return $user;
    }

    /**
     * @param array<string, mixed> $user
     */
    public static function isAdmin(array $user): bool
    {
        if (self::hasConfiguredWhitelist()) {
            $allowed = array_map(
                'strtolower',
                array_filter(array_map('trim', explode(',', (string) getenv('ADMIN_USERNAMES')))),
            );

            return in_array(strtolower((string) ($user['username'] ?? '')), $allowed, true);
        }

        return UserStore::normalizeRole($user['role'] ?? null) === 'admin';
    }

    /** 是否用环境变量指定了管理员名单。 */
    public static function hasConfiguredWhitelist(): bool
    {
        return trim((string) getenv('ADMIN_USERNAMES')) !== '';
    }

    /**
     * 后台是否「只对管理员开放」。
     *
     * 引入角色后永远为 true：这个标记只用于前端展示权限来源。
     */
    public static function isRestricted(): bool
    {
        return true;
    }
}
