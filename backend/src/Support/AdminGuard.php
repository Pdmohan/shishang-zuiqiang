<?php

declare(strict_types=1);

namespace App\Support;

use App\Http\HttpException;
use App\Services\UserStore;

/**
 * 后台访问控制（Slim 版）。
 *
 * 与 AdminAuth 的区别只有一点：这里抛 HttpException，由中间件转成 JSON，
 * 不再自己 echo + exit，所以能在控制器里正常 return。
 *
 * 优先级：
 * 1. 设置了 ADMIN_USERNAMES 时，只有名单内的用户名能进（现场演示可用）；
 * 2. 否则看账号的 role 字段，admin 才能进。
 */
final class AdminGuard
{
    /**
     * @return array<string, mixed>
     */
    public static function requireUser(): array
    {
        AuthSession::start();

        $userId = AuthSession::userId();

        if ($userId === null) {
            throw HttpException::unauthorized('请先登录后再进入后台。');
        }

        $store = new UserStore();
        $user = $store->findById($userId);

        if ($user === null) {
            AuthSession::logout();
            throw HttpException::unauthorized('登录状态已失效，请重新登录。');
        }

        if (!self::isAdmin($user) && !self::hasConfiguredWhitelist() && !$store->hasAnyAdmin()) {
            // 历史数据迁移：谁都不是管理员时，把最早注册的账号提上来。
            $promoted = $store->promoteFirstToAdmin();
            $user = $promoted === $userId ? ['role' => 'admin'] + $user : ($store->findById($userId) ?? $user);
        }

        if (!self::isAdmin($user)) {
            throw HttpException::forbidden('当前账号没有后台管理权限。', ['role' => $user['role'] ?? 'user']);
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

    public static function hasConfiguredWhitelist(): bool
    {
        return trim((string) getenv('ADMIN_USERNAMES')) !== '';
    }

    public static function isRestricted(): bool
    {
        return true;
    }
}
