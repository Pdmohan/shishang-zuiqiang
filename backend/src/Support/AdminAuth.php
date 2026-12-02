<?php

declare(strict_types=1);

namespace App\Support;

use App\Http\JsonApi;
use App\Services\UserStore;

/**
 * 后台访问控制。
 *
 * 演示阶段后台沿用前台账号体系：必须已登录才能进入。
 * 可用环境变量 ADMIN_USERNAMES 指定管理员用户名（逗号分隔）；
 * 未设置时，任何已登录账号都可管理数据，便于比赛现场演示。
 */
final class AdminAuth
{
    /**
     * @return array{id: string, username: string, displayName: string, createdAt: string}
     */
    public static function requireUser(): array
    {
        AuthSession::start();

        $userId = AuthSession::userId();

        if ($userId === null) {
            JsonApi::send(401, ['status' => 'error', 'message' => '请先登录后再进入后台。']);
        }

        $user = (new UserStore())->findById($userId);

        if ($user === null) {
            AuthSession::logout();
            JsonApi::send(401, ['status' => 'error', 'message' => '登录状态已失效，请重新登录。']);
        }

        $configured = trim((string) getenv('ADMIN_USERNAMES'));

        if ($configured !== '') {
            $allowed = array_filter(array_map('trim', explode(',', $configured)));

            if (!in_array(strtolower($user['username']), array_map('strtolower', $allowed), true)) {
                JsonApi::send(403, ['status' => 'error', 'message' => '当前账号没有后台管理权限。']);
            }
        }

        return $user;
    }

    public static function isRestricted(): bool
    {
        return trim((string) getenv('ADMIN_USERNAMES')) !== '';
    }
}
