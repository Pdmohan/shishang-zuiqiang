<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

/**
 * JSON 文件的读写工具：共享锁读取、原子写入、严格校验。
 *
 * 后台管理需要频繁改写 backend/data 下的目录数据，
 * 这里统一处理加锁与「临时文件 + rename」的原子替换，
 * 避免并发写入产生半个文件。
 */
final class JsonFile
{
    /**
     * @return array<int|string, mixed>
     */
    public static function read(string $path): array
    {
        if (!is_file($path)) {
            return [];
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException('无法打开数据文件：' . basename($path));
        }

        try {
            if (!flock($handle, LOCK_SH)) {
                throw new RuntimeException('无法锁定数据文件：' . basename($path));
            }

            $raw = stream_get_contents($handle);

            if ($raw === false || trim($raw) === '') {
                return [];
            }

            $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

            return is_array($data) ? $data : [];
        } catch (\JsonException) {
            throw new RuntimeException('数据文件不是合法 JSON：' . basename($path));
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public static function writeAtomic(string $path, string $content): void
    {
        $directory = dirname($path);

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('无法创建数据目录。');
        }

        $temporary = $path . '.tmp';

        if (file_put_contents($temporary, $content, LOCK_EX) === false) {
            @unlink($temporary);
            throw new RuntimeException('无法写入临时数据文件。');
        }

        if (!rename($temporary, $path)) {
            @unlink($temporary);
            throw new RuntimeException('无法替换数据文件。');
        }
    }

    /**
     * 「加锁 → 读取 → 修改 → 写回」的原子更新，避免并发保存互相覆盖。
     *
     * 只把 writeAtomic 变成原子替换是不够的：两个请求同时读到旧列表、
     * 各自追加一条、再先后写回，后写的那份会把先写的那条丢掉。
     * 这里对同一路径的文件加排他锁，把「读—改—写」整段串起来。
     *
     * 锁文件放在 storage/locks（不落在 data 目录，避免污染版本库），
     * 用路径哈希命名，因此不同数据文件互不阻塞。
     *
     * @param callable(array<int|string, mixed>): (string|null) $mutator
     *        返回新的文件内容；返回 null 表示无需写盘。
     */
    public static function update(string $path, callable $mutator): void
    {
        $lock = self::acquireLock($path);

        try {
            $content = $mutator(self::read($path));

            if ($content !== null) {
                self::writeAtomic($path, $content);
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * @return resource
     */
    private static function acquireLock(string $path)
    {
        $root = rtrim((string) (getenv('APP_STORAGE_DIR') ?: dirname(__DIR__, 2) . '/storage'), '/\\');
        $directory = $root . DIRECTORY_SEPARATOR . 'locks';

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('无法创建锁目录。');
        }

        $handle = fopen($directory . DIRECTORY_SEPARATOR . sha1($path) . '.lock', 'c');

        if ($handle === false) {
            throw new RuntimeException('无法打开锁文件。');
        }

        if (!flock($handle, LOCK_EX)) {
            fclose($handle);
            throw new RuntimeException('无法锁定数据文件：' . basename($path));
        }

        return $handle;
    }

    public static function remove(string $path): void
    {
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
