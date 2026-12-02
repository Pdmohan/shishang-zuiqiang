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

    public static function remove(string $path): void
    {
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
