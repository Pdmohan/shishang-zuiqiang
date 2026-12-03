<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * 账号不存在时抛出，供后台接口映射成 404。
 */
final class UserNotFound extends RuntimeException
{
}

/**
 * 用户名被其他账号占用时抛出，供后台接口映射成 409。
 */
final class UserNameTaken extends RuntimeException
{
}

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

    public function create(string $username, string $displayName, string $password, string $role = 'user'): ?array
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
                'role' => self::normalizeRole($role),
                'createdAt' => gmdate(DATE_ATOM),
                'avatarEmoji' => '食',
                'avatarColor' => 'sage',
                'bio' => '',
                'preferences' => [
                    'taste' => '',
                    'maxTime' => null,
                ],
                'health' => self::defaultHealth(),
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
     * 后台用户管理用：列出全部账号（不含密码哈希）。
     *
     * @return list<array<string, mixed>>
     */
    public function listAll(): array
    {
        $users = [];

        foreach ($this->all() as $user) {
            $users[] = $this->publicUser($user);
        }

        return $users;
    }

    /**
     * 读取完整记录（含 passwordHash），仅供内部校验使用，不要直接返回给前端。
     *
     * @return array<string, mixed>|null
     */
    public function findRawById(string $id): ?array
    {
        foreach ($this->all() as $user) {
            if ((string) ($user['id'] ?? '') === $id) {
                return $user;
            }
        }

        return null;
    }

    /**
     * 后台管理用：修改昵称、用户名与角色；不会改动密码哈希与创建时间。
     * 与前台 profile.php 使用的 updateProfile（个人资料/偏好）区分开。
     *
     * @return array<string, mixed>
     * @throws UserNameTaken 用户名被其他账号占用
     */
    public function updateAccount(string $id, string $displayName, string $username, ?string $role = null): array
    {
        return $this->mutate(static function (array $users) use ($id, $displayName, $username, $role): array {
            $normalized = strtolower($username);
            $target = null;

            foreach ($users as $index => $user) {
                if ((string) ($user['id'] ?? '') === $id) {
                    $target = $index;
                }
            }

            if ($target === null) {
                throw new UserNotFound('要修改的账号不存在。');
            }

            foreach ($users as $index => $user) {
                if ($index === $target) {
                    continue;
                }

                if (strtolower((string) ($user['username'] ?? '')) === $normalized) {
                    throw new UserNameTaken('这个用户名已经被其他账号使用。');
                }
            }

            $users[$target]['username'] = $username;
            $users[$target]['displayName'] = $displayName;

            if ($role !== null) {
                $users[$target]['role'] = self::normalizeRole($role);
            }

            return [$users, self::toPublic($users[$target])];
        });
    }

    /**
     * 重置密码。
     */
    public function updatePassword(string $id, string $password): bool
    {
        $result = $this->mutate(static function (array $users) use ($id, $password): array {
            foreach ($users as $index => $user) {
                if ((string) ($user['id'] ?? '') === $id) {
                    $users[$index]['passwordHash'] = password_hash($password, PASSWORD_DEFAULT);

                    return [$users, true];
                }
            }

            throw new UserNotFound('要修改的账号不存在。');
        });

        return $result === true;
    }

    /**
     * 删除账号。
     */
    public function remove(string $id): bool
    {
        $result = $this->mutate(static function (array $users) use ($id): array {
            $filtered = [];

            foreach ($users as $user) {
                if ((string) ($user['id'] ?? '') === $id) {
                    continue;
                }

                $filtered[] = $user;
            }

            if (count($filtered) === count($users)) {
                throw new UserNotFound('要删除的账号不存在。');
            }

            return [$filtered, true];
        });

        return $result === true;
    }

    /**
     * 前台个人资料：更新昵称、签名、头像与口味偏好（由 profile.php 调用）。
     *
     * @param array{displayName: string, bio: string, avatarEmoji: string, avatarColor: string, preferences: array{taste: string, maxTime: int|null}, health?: array<string, mixed>} $profile
     */
    public function updateProfile(string $id, array $profile): ?array
    {
        $result = $this->mutate(static function (array $users) use ($id, $profile): array {
            foreach ($users as $index => $user) {
                if ((string) ($user['id'] ?? '') === $id) {
                    $users[$index] = array_merge($users[$index], [
                        'displayName' => $profile['displayName'],
                        'bio' => $profile['bio'],
                        'avatarEmoji' => $profile['avatarEmoji'],
                        'avatarColor' => $profile['avatarColor'],
                        'preferences' => $profile['preferences'],
                        'health' => $profile['health'] ?? self::defaultHealth(),
                    ]);

                    return [$users, self::toPublic($users[$index])];
                }
            }

            return [$users, null];
        });

        return $result;
    }

    /**
     * 是否已有管理员。老数据没有 role 字段，需要靠这里判断后再补一次。
     */
    public function hasAnyAdmin(): bool
    {
        foreach ($this->all() as $user) {
            if (self::normalizeRole($user['role'] ?? null) === 'admin') {
                return true;
            }
        }

        return false;
    }

    /**
     * 把最早创建的账号提升为管理员，返回其 id。
     *
     * 用于历史数据迁移：引入角色之前注册的账号都没有 role，
     * 若此时一个管理员都没有，后台会无人可进，这里一次性补齐。
     */
    public function promoteFirstToAdmin(): ?string
    {
        return $this->mutate(static function (array $users): array {
            $candidate = null;
            $candidateAt = null;

            foreach ($users as $index => $user) {
                $createdAt = (string) ($user['createdAt'] ?? '');

                if ($candidate === null || ($createdAt !== '' && ($candidateAt === null || $createdAt < $candidateAt))) {
                    $candidate = $index;
                    $candidateAt = $createdAt;
                }
            }

            if ($candidate === null) {
                return [$users, null];
            }

            $users[$candidate]['role'] = 'admin';

            return [$users, (string) ($users[$candidate]['id'] ?? '')];
        });
    }

    /**
     * 管理员数量，用于阻止「把最后一个管理员降级/删掉」。
     */
    public function countAdmins(): int
    {
        $count = 0;

        foreach ($this->all() as $user) {
            if (self::normalizeRole($user['role'] ?? null) === 'admin') {
                $count++;
            }
        }

        return $count;
    }

    /**
     * 加锁读改写。回调返回 [新用户列表, 返回值]，返回值会原样透出。
     *
     * @template T
     * @param callable(list<array<string, mixed>>): array{0: list<array<string, mixed>>, 1: T} $callback
     * @return T
     */
    private function mutate(callable $callback): mixed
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

            [$users, $result] = $callback($this->readHandle($handle));

            $this->writeHandle($handle, $users);

            return $result;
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
     * @return array{id: string, username: string, displayName: string, createdAt: string, avatarEmoji: string, avatarColor: string, bio: string, preferences: array{taste: string, maxTime: int|null}, health: array<string, mixed>}
     */
    private function publicUser(array $user): array
    {
        return self::toPublic($user);
    }

    /**
     * 只暴露给前端的字段，务必不包含 passwordHash。
     *
     * @param array<string, mixed> $user
     * @return array{id: string, username: string, displayName: string, role: string, createdAt: string, avatarEmoji: string, avatarColor: string, bio: string, preferences: array{taste: string, maxTime: int|null}, health: array<string, mixed>}
     */
    private static function toPublic(array $user): array
    {
        $preferences = is_array($user['preferences'] ?? null) ? $user['preferences'] : [];
        $health = is_array($user['health'] ?? null) ? $user['health'] : [];
        $diet = is_array($health['diet'] ?? null)
            ? array_values(array_filter(
                $health['diet'],
                static fn ($item): bool => is_string($item) && in_array($item, ['low-oil', 'low-sugar', 'low-salt', 'no-spicy', 'no-seafood'], true),
            ))
            : [];

        return [
            'id' => (string) ($user['id'] ?? ''),
            'username' => (string) ($user['username'] ?? ''),
            'displayName' => (string) ($user['displayName'] ?? ''),
            'role' => self::normalizeRole($user['role'] ?? null),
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
            'health' => [
                'height' => isset($health['height']) && is_numeric($health['height']) ? (int) $health['height'] : null,
                'weight' => isset($health['weight']) && is_numeric($health['weight']) ? (int) $health['weight'] : null,
                'age' => isset($health['age']) && is_numeric($health['age']) ? (int) $health['age'] : null,
                'sex' => in_array($health['sex'] ?? '', ['female', 'male', 'other'], true) ? (string) $health['sex'] : 'other',
                'activity' => in_array($health['activity'] ?? '', ['low', 'light', 'moderate', 'high'], true) ? (string) $health['activity'] : 'light',
                'goal' => in_array($health['goal'] ?? '', ['balanced', 'lose', 'gain'], true) ? (string) $health['goal'] : 'balanced',
                'diet' => array_values(array_unique($diet)),
            ],
        ];
    }

    /**
     * @return array{height: null, weight: null, age: null, sex: string, activity: string, goal: string, diet: list<string>}
     */
    private static function defaultHealth(): array
    {
        return [
            'height' => null,
            'weight' => null,
            'age' => null,
            'sex' => 'other',
            'activity' => 'light',
            'goal' => 'balanced',
            'diet' => [],
        ];
    }

    private function ensureDirectory(): void
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0700, true) && !is_dir($this->directory)) {
            throw new RuntimeException('Unable to create the user storage directory.');
        }
    }

    /** 角色只有两种；缺失或非法值一律按普通用户处理。 */
    public static function normalizeRole(mixed $role): string
    {
        return is_string($role) && strtolower($role) === 'admin' ? 'admin' : 'user';
    }
}
