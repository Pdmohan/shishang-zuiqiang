<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\JsonFile;

require_once dirname(__DIR__) . '/Support/JsonFile.php';

/**
 * 登录/注册失败的次数限制。
 *
 * 当前没有数据库，先用一个 JSON 文件记录「谁在什么时候失败了几次」，
 * 迁移到数据库时只要换掉这个类的实现（对外方法不变），接口层不用动。
 *
 * 键包含业务前缀（login / register），因此不同场景互不影响。
 */
final class LoginThrottle
{
    private readonly string $file;

    public function __construct(?string $file = null)
    {
        $this->file = $file ?? dirname(__DIR__, 2) . '/storage/security/attempts.json';
    }

    /**
     * 剩余锁定秒数；0 表示未被锁定。
     *
     * 窗口期内失败次数达到上限即锁定，锁定期结束自动解锁（并清空计数）。
     */
    public function lockSeconds(string $key, int $maxAttempts, int $windowSeconds, int $lockSeconds): int
    {
        $entry = $this->entries()[$this->hash($key)] ?? null;

        if (!is_array($entry)) {
            return 0;
        }

        $now = time();
        $lockedUntil = (int) ($entry['lockedUntil'] ?? 0);

        if ($lockedUntil > $now) {
            return $lockedUntil - $now;
        }

        // 锁已过期：连计数一起清掉，避免解锁后第一次失败就被再次锁住。
        if ($lockedUntil > 0) {
            $this->forget($key);

            return 0;
        }

        $firstAt = (int) ($entry['firstAt'] ?? 0);

        if ($firstAt > 0 && $now - $firstAt > $windowSeconds) {
            $this->forget($key);

            return 0;
        }

        return 0;
    }

    /**
     * 记一次失败；达到上限时写入锁定截止时间。
     */
    public function hit(string $key, int $maxAttempts, int $windowSeconds, int $lockSeconds): void
    {
        $hash = $this->hash($key);
        $now = time();

        JsonFile::update($this->file, static function (array $data) use ($hash, $now, $maxAttempts, $windowSeconds, $lockSeconds): string {
            $entry = is_array($data[$hash] ?? null) ? $data[$hash] : [];
            $firstAt = (int) ($entry['firstAt'] ?? 0);

            if ($firstAt === 0 || $now - $firstAt > $windowSeconds) {
                $firstAt = $now;
                $entry['count'] = 0;
            }

            $entry['count'] = (int) ($entry['count'] ?? 0) + 1;
            $entry['firstAt'] = $firstAt;
            $entry['lastAt'] = $now;

            if ($entry['count'] >= $maxAttempts) {
                $entry['lockedUntil'] = $now + $lockSeconds;
            }

            $data[$hash] = $entry;

            // 顺手清掉两周前的记录，文件不会无限增长。
            foreach ($data as $storedKey => $stored) {
                $lastAt = is_array($stored) ? (int) ($stored['lastAt'] ?? 0) : 0;

                if ($lastAt > 0 && $now - $lastAt > 1209600) {
                    unset($data[$storedKey]);
                }
            }

            return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        });
    }

    /** 登录成功后清空计数。 */
    public function clear(string $key): void
    {
        $this->forget($key);
    }

    private function forget(string $key): void
    {
        if (!is_file($this->file)) {
            return;
        }

        $hash = $this->hash($key);

        JsonFile::update($this->file, static function (array $data) use ($hash): ?string {
            if (!isset($data[$hash])) {
                return null;
            }

            unset($data[$hash]);

            return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function entries(): array
    {
        if (!is_file($this->file)) {
            return [];
        }

        return JsonFile::read($this->file);
    }

    /** 键可能含 IP 与用户名，落盘时只存哈希，避免泄露。 */
    private function hash(string $key): string
    {
        return hash('sha256', $key);
    }
}
