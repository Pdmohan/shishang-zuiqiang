<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

final class LocalLogger
{
    /** 单个日志文件上限，超过后轮转一份，避免长期运行把磁盘写满。 */
    private const MAX_BYTES = 5 * 1024 * 1024;

    public function __construct(private readonly string $storageDirectory)
    {
    }

    /** @param array<string, scalar|null> $context */
    public function info(string $event, array $context = []): void
    {
        $directory = rtrim($this->storageDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'logs';
        $this->ensureDirectory($directory);

        $entry = [
            'timestamp' => gmdate(DATE_ATOM),
            'level' => 'info',
            'event' => $event,
            'context' => $context,
        ];

        $line = json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $file = $directory . DIRECTORY_SEPARATOR . 'app-' . gmdate('Y-m-d') . '.log';

        $this->rotateIfNeeded($file);

        if (file_put_contents($file, $line . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('Unable to write the local application log.');
        }
    }

    /** 超过上限就把当前文件改名成 .1（旧 .1 被覆盖），只保留一代。 */
    private function rotateIfNeeded(string $file): void
    {
        if (!is_file($file)) {
            return;
        }

        $size = @filesize($file);

        if ($size === false || $size < self::MAX_BYTES) {
            return;
        }

        @rename($file, $file . '.1');
    }

    private function ensureDirectory(string $directory): void
    {
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Unable to create the local storage directory.');
        }
    }
}
