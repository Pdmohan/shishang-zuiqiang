<?php

declare(strict_types=1);

namespace App\Support;

/**
 * 只读扫描 PHP 会话目录，统计账号的在线情况。
 *
 * 演示阶段会话存在 storage/sessions/ 下，文件名形如 sess_<id>，
 * 内容为标准 PHP 序列化格式，例如：user_id|s:24:"xxx";
 * 这里只做读取与时间推断，不修改任何会话文件。
 */
final class SessionInspector
{
    /**
     * @param string $directory 会话目录绝对路径
     * @param int $windowMinutes 多久没活动就不算在线
     * @return array{activeUsers: int, onlineUserIds: list<string>, sessions: int}
     */
    public static function summary(string $directory, int $windowMinutes = 30): array
    {
        $files = glob(rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'sess_*') ?: [];
        $threshold = time() - max(1, $windowMinutes) * 60;
        $online = [];
        $active = 0;

        foreach ($files as $file) {
            $mtime = @filemtime($file);

            if ($mtime === false) {
                continue;
            }

            $content = @file_get_contents($file, false, null, 0, 4096);

            if ($content === false || $content === '') {
                continue;
            }

            if (!preg_match('/user_id\|s:\d+:"([^"]+)";/', $content, $match)) {
                continue;
            }

            if ($mtime >= $threshold) {
                $online[$match[1]] = true;
                $active++;
            }
        }

        return [
            'activeUsers' => count($online),
            'onlineUserIds' => array_keys($online),
            'sessions' => $active,
        ];
    }

    /**
     * 某个账号最近一次会话活动时间（ISO8601），没有则返回 null。
     */
    public static function lastSeen(string $directory, string $userId): ?string
    {
        $files = glob(rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'sess_*') ?: [];
        $latest = null;

        foreach ($files as $file) {
            $content = @file_get_contents($file, false, null, 0, 4096);

            if ($content === false || $content === '') {
                continue;
            }

            if (!str_contains($content, 'user_id|s:' . strlen($userId) . ':"' . $userId . '";')) {
                continue;
            }

            $mtime = @filemtime($file);

            if ($mtime === false) {
                continue;
            }

            if ($latest === null || $mtime > $latest) {
                $latest = $mtime;
            }
        }

        return $latest === null ? null : gmdate(DATE_ATOM, $latest);
    }

    /**
     * 销毁某个账号的全部会话文件（删除账号时调用，避免残留登录态）。
     */
    public static function destroyForUser(string $directory, string $userId): int
    {
        $files = glob(rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'sess_*') ?: [];
        $needle = 'user_id|s:' . strlen($userId) . ':"' . $userId . '";';
        $removed = 0;

        foreach ($files as $file) {
            $content = @file_get_contents($file, false, null, 0, 4096);

            if ($content === false || !str_contains($content, $needle)) {
                continue;
            }

            if (@unlink($file)) {
                $removed++;
            }
        }

        return $removed;
    }
}
