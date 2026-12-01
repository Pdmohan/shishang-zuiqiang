<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;
use RuntimeException;

final class LocalFileCache
{
    public function __construct(private readonly string $storageDirectory)
    {
    }

    public function get(string $key): mixed
    {
        $file = $this->pathFor($key);
        if (!is_file($file)) {
            return null;
        }

        $contents = file_get_contents($file);
        if ($contents === false) {
            return null;
        }

        try {
            $entry = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            @unlink($file);
            return null;
        }

        if (!is_array($entry) || !isset($entry['expires_at']) || $entry['expires_at'] <= time()) {
            @unlink($file);
            return null;
        }

        return $entry['value'] ?? null;
    }

    public function set(string $key, mixed $value, int $ttlSeconds): void
    {
        if ($ttlSeconds < 1) {
            throw new InvalidArgumentException('Cache TTL must be at least one second.');
        }

        $directory = rtrim($this->storageDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'cache';
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Unable to create the local cache directory.');
        }

        $payload = json_encode(
            ['expires_at' => time() + $ttlSeconds, 'value' => $value],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        );
        $temporaryFile = $this->pathFor($key) . '.tmp';

        if (file_put_contents($temporaryFile, $payload, LOCK_EX) === false) {
            throw new RuntimeException('Unable to write the local cache entry.');
        }

        if (!rename($temporaryFile, $this->pathFor($key))) {
            @unlink($temporaryFile);
            throw new RuntimeException('Unable to publish the local cache entry.');
        }
    }

    private function pathFor(string $key): string
    {
        $directory = rtrim($this->storageDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'cache';
        return $directory . DIRECTORY_SEPARATOR . hash('sha256', $key) . '.json';
    }
}
