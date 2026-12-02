<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * 基于本地 JSON 文件的用户存储，适合当前无数据库的演示阶段。
 */
final class UserStore
{
    private readonly string $directory;
    private readonly string $file;

    public function __construct(?string $file = null)
    {
        $this->file = $file ?? dirname(__DIR__, 2) . '/storage/users/users.json';
        $this->directory = dirname($this->file);
    }

    public function findById(string $id): ?array
    {
        foreach ($this->all() as $user) {
            if (($user['id'] ?? null) === $id) {
                return $this->publicUser($user);
            }
        }

        return null;
    }

    public function findByUsername(string $username): ?array
    {
        $normalized = strtolower($username);

        foreach ($this->all() as $user) {
            if (strtolower((string) ($user['username'] ?? '')) === $normalized) {
                return $this->publicUser($user);
            }
        }

        return null;
    }

    public function verifyCredentials(string $username, string $password): ?array
    {
        $normalized = strtolower($username);

        foreach ($this->all() as $user) {
            if (strtolower((string) ($user['username'] ?? '')) !== $normalized) {
                continue;
            }

            $hash = (string) ($user['passwordHash'] ?? '');

            if ($hash === '' || !password_verify($password, $hash)) {
                return null;
            }

            return $this->publicUser($user);
        }

        return null;
    }

    public function create(string $username, string $displayName, string $password): ?array
    {
        $this->ensureDirectory();
        $handle = fopen($this->file, 'c+b');

        if ($handle === false) {
            throw new RuntimeException('Unable to open the user storage file.');
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('Unable to lock the user storage file.');
            }

            $users = $this->readHandle($handle);
            $normalized = strtolower($username);

            foreach ($users as $user) {
                if (strtolower((string) ($user['username'] ?? '')) === $normalized) {
                    return null;
                }
            }

            $record = [
                'id' => bin2hex(random_bytes(12)),
                'username' => $username,
                'displayName' => $displayName,
                'passwordHash' => password_hash($password, PASSWORD_DEFAULT),
                'createdAt' => gmdate(DATE_ATOM),
                'avatarEmoji' => '食',
                'avatarColor' => 'sage',
                'bio' => '',
                'preferences' => [
                    'taste' => '',
                    'maxTime' => null,
                ],
            ];
            $users[] = $record;

            $this->writeHandle($handle, $users);

            return $this->publicUser($record);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * @param array{displayName: string, bio: string, avatarEmoji: string, avatarColor: string, preferences: array{taste: string, maxTime: int|null}} $profile
     */
    public function updateProfile(string $id, array $profile): ?array
    {
        $this->ensureDirectory();
        $handle = fopen($this->file, 'c+b');

        if ($handle === false) {
            throw new RuntimeException('Unable to open the user storage file.');
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('Unable to lock the user storage file.');
            }

            $users = $this->readHandle($handle);
            $index = null;

            foreach ($users as $userIndex => $user) {
                if (($user['id'] ?? null) === $id) {
                    $index = $userIndex;
                    break;
                }
            }

            if ($index === null) {
                return null;
            }

            $users[$index] = array_merge($users[$index], [
                'displayName' => $profile['displayName'],
                'bio' => $profile['bio'],
                'avatarEmoji' => $profile['avatarEmoji'],
                'avatarColor' => $profile['avatarColor'],
                'preferences' => $profile['preferences'],
            ]);

            $this->writeHandle($handle, $users);

            return $this->publicUser($users[$index]);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function all(): array
    {
        if (!is_file($this->file)) {
            return [];
        }

        $handle = fopen($this->file, 'rb');

        if ($handle === false) {
            throw new RuntimeException('Unable to open the user storage file.');
        }

        try {
            if (!flock($handle, LOCK_SH)) {
                throw new RuntimeException('Unable to lock the user storage file.');
            }

            return $this->readHandle($handle);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * @param resource $handle
     * @return list<array<string, mixed>>
     */
    private function readHandle($handle): array
    {
        rewind($handle);
        $json = stream_get_contents($handle);

        if ($json === false || trim($json) === '') {
            return [];
        }

        try {
            $users = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new RuntimeException('The user storage file contains invalid JSON.');
        }

        return is_array($users) ? array_values($users) : [];
    }

    /**
     * @param resource $handle
     * @param list<array<string, mixed>> $users
     */
    private function writeHandle($handle, array $users): void
    {
        $json = json_encode(
            array_values($users),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR,
        );

        rewind($handle);
        ftruncate($handle, 0);

        if (fwrite($handle, $json . PHP_EOL) === false || !fflush($handle)) {
            throw new RuntimeException('Unable to write the user storage file.');
        }

        @chmod($this->file, 0600);
    }

    /**
     * @param array<string, mixed> $user
     * @return array{id: string, username: string, displayName: string, createdAt: string, avatarEmoji: string, avatarColor: string, bio: string, preferences: array{taste: string, maxTime: int|null}}
     */
    private function publicUser(array $user): array
    {
        $preferences = is_array($user['preferences'] ?? null) ? $user['preferences'] : [];

        return [
            'id' => (string) ($user['id'] ?? ''),
            'username' => (string) ($user['username'] ?? ''),
            'displayName' => (string) ($user['displayName'] ?? ''),
            'createdAt' => (string) ($user['createdAt'] ?? ''),
            'avatarEmoji' => (string) ($user['avatarEmoji'] ?? '食'),
            'avatarColor' => (string) ($user['avatarColor'] ?? 'sage'),
            'bio' => (string) ($user['bio'] ?? ''),
            'preferences' => [
                'taste' => (string) ($preferences['taste'] ?? ''),
                'maxTime' => isset($preferences['maxTime']) && is_numeric($preferences['maxTime'])
                    ? (int) $preferences['maxTime']
                    : null,
            ],
        ];
    }

    private function ensureDirectory(): void
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0700, true) && !is_dir($this->directory)) {
            throw new RuntimeException('Unable to create the user storage directory.');
        }
    }
}
