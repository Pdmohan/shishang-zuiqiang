<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;
use PDO;
use PDOException;
use RuntimeException;

require_once dirname(__DIR__) . '/Support/Database.php';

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
 * MySQL 账号存储。
 */
final class UserStore
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function findById(string $id): ?array
    {
        $row = $this->selectOne('SELECT * FROM users WHERE id = :id LIMIT 1', ['id' => $id]);

        return $row === null ? null : self::toPublic($this->hydrateRow($row));
    }

    public function findByUsername(string $username): ?array
    {
        $row = $this->selectOne(
            'SELECT * FROM users WHERE username = :username LIMIT 1',
            ['username' => $username],
        );

        return $row === null ? null : self::toPublic($this->hydrateRow($row));
    }

    public function verifyCredentials(string $username, string $password): ?array
    {
        $row = $this->selectOne(
            'SELECT * FROM users WHERE username = :username LIMIT 1',
            ['username' => $username],
        );

        if ($row === null) {
            return null;
        }

        $user = $this->hydrateRow($row);
        $hash = (string) ($user['passwordHash'] ?? '');

        if ($hash === '' || !password_verify($password, $hash)) {
            return null;
        }

        return self::toPublic($user);
    }

    public function create(string $username, string $displayName, string $password, string $role = 'user'): ?array
    {
        $record = [
            'id' => bin2hex(random_bytes(12)),
            'username' => $username,
            'displayName' => $displayName,
            'passwordHash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => self::normalizeRole($role),
            'createdAt' => gmdate('Y-m-d H:i:s'),
            'avatarEmoji' => '食',
            'avatarColor' => 'sage',
            'bio' => '',
            'preferences' => ['taste' => '', 'maxTime' => null],
            'health' => self::defaultHealth(),
        ];

        try {
            $statement = $this->pdo->prepare(
                'INSERT INTO users
                    (id, username, display_name, password_hash, role, created_at, avatar_emoji, avatar_color, bio, preferences, health)
                 VALUES
                    (:id, :username, :display_name, :password_hash, :role, :created_at, :avatar_emoji, :avatar_color, :bio, :preferences, :health)',
            );
            $statement->execute([
                'id' => $record['id'],
                'username' => $record['username'],
                'display_name' => $record['displayName'],
                'password_hash' => $record['passwordHash'],
                'role' => $record['role'],
                'created_at' => $record['createdAt'],
                'avatar_emoji' => $record['avatarEmoji'],
                'avatar_color' => $record['avatarColor'],
                'bio' => $record['bio'],
                'preferences' => self::encodeJson($record['preferences']),
                'health' => self::encodeJson($record['health']),
            ]);
        } catch (PDOException $error) {
            if (self::isDuplicate($error)) {
                return null;
            }

            throw $error;
        }

        return $this->findById($record['id']);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listAll(): array
    {
        $rows = $this->pdo->query('SELECT * FROM users ORDER BY created_at ASC, id ASC')->fetchAll();

        return array_map(
            fn (array $row): array => self::toPublic($this->hydrateRow($row)),
            $rows,
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findRawById(string $id): ?array
    {
        $row = $this->selectOne('SELECT * FROM users WHERE id = :id LIMIT 1', ['id' => $id]);

        return $row === null ? null : $this->hydrateRow($row);
    }

    /**
     * @return array<string, mixed>
     * @throws UserNotFound
     * @throws UserNameTaken
     */
    public function updateAccount(string $id, string $displayName, string $username, ?string $role = null): array
    {
        $current = $this->findRawById($id);

        if ($current === null) {
            throw new UserNotFound('要修改的账号不存在。');
        }

        $nextRole = $role === null ? (string) ($current['role'] ?? 'user') : self::normalizeRole($role);

        try {
            $statement = $this->pdo->prepare(
                'UPDATE users
                 SET username = :username, display_name = :display_name, role = :role
                 WHERE id = :id',
            );
            $statement->execute([
                'id' => $id,
                'username' => $username,
                'display_name' => $displayName,
                'role' => $nextRole,
            ]);
        } catch (PDOException $error) {
            if (self::isDuplicate($error)) {
                throw new UserNameTaken('这个用户名已经被其他账号使用。');
            }

            throw $error;
        }

        return $this->findById($id) ?? throw new UserNotFound('要修改的账号不存在。');
    }

    public function updatePassword(string $id, string $password): bool
    {
        if ($this->findRawById($id) === null) {
            throw new UserNotFound('要修改的账号不存在。');
        }

        $statement = $this->pdo->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');
        $statement->execute([
            'id' => $id,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        return true;
    }

    public function remove(string $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM users WHERE id = :id');
        $statement->execute(['id' => $id]);

        if ($statement->rowCount() === 0) {
            throw new UserNotFound('要删除的账号不存在。');
        }

        return true;
    }

    /**
     * @param array{displayName: string, bio: string, avatarEmoji: string, avatarColor: string, preferences: array{taste: string, maxTime: int|null}, health?: array<string, mixed>} $profile
     * @return array<string, mixed>|null
     */
    public function updateProfile(string $id, array $profile): ?array
    {
        $current = $this->findRawById($id);

        if ($current === null) {
            return null;
        }

        $statement = $this->pdo->prepare(
            'UPDATE users SET
                display_name = :display_name,
                bio = :bio,
                avatar_emoji = :avatar_emoji,
                avatar_color = :avatar_color,
                preferences = :preferences,
                health = :health
             WHERE id = :id',
        );
        $statement->execute([
            'id' => $id,
            'display_name' => $profile['displayName'],
            'bio' => $profile['bio'],
            'avatar_emoji' => $profile['avatarEmoji'],
            'avatar_color' => $profile['avatarColor'],
            'preferences' => self::encodeJson($profile['preferences']),
            'health' => self::encodeJson($profile['health'] ?? self::defaultHealth()),
        ]);

        return $this->findById($id);
    }

    public function hasAnyAdmin(): bool
    {
        return (bool) $this->pdo->query("SELECT 1 FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
    }

    public function promoteFirstToAdmin(): ?string
    {
        $this->pdo->beginTransaction();

        try {
            $row = $this->selectOne('SELECT id FROM users ORDER BY created_at ASC, id ASC LIMIT 1 FOR UPDATE');

            if ($row === null) {
                $this->pdo->commit();
                return null;
            }

            $id = (string) $row['id'];
            $statement = $this->pdo->prepare("UPDATE users SET role = 'admin' WHERE id = :id");
            $statement->execute(['id' => $id]);
            $this->pdo->commit();

            return $id;
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $error;
        }
    }

    public function countAdmins(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydrateRow(array $row): array
    {
        return [
            'id' => (string) ($row['id'] ?? ''),
            'username' => (string) ($row['username'] ?? ''),
            'displayName' => (string) ($row['display_name'] ?? ''),
            'passwordHash' => (string) ($row['password_hash'] ?? ''),
            'role' => self::normalizeRole($row['role'] ?? null),
            'createdAt' => self::isoDate((string) ($row['created_at'] ?? '')),
            'avatarEmoji' => (string) ($row['avatar_emoji'] ?? '食'),
            'avatarColor' => (string) ($row['avatar_color'] ?? 'sage'),
            'bio' => (string) ($row['bio'] ?? ''),
            'preferences' => self::decodeJson($row['preferences'] ?? null),
            'health' => self::decodeJson($row['health'] ?? null),
        ];
    }

    /**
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
     * @param array<string, mixed> $params
     * @return array<string, mixed>|null
     */
    private function selectOne(string $sql, array $params = []): ?array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    public static function normalizeRole(mixed $role): string
    {
        return $role === 'admin' ? 'admin' : 'user';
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

    /**
     * @return array<string, mixed>
     */
    private static function decodeJson(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (!is_string($value) || trim($value) === '') {
            return [];
        }

        try {
            $decoded = json_decode($value, true, 64, JSON_THROW_ON_ERROR);
            return is_array($decoded) ? $decoded : [];
        } catch (\JsonException) {
            return [];
        }
    }

    private static function encodeJson(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private static function isoDate(string $value): string
    {
        if ($value === '') {
            return '';
        }

        return str_replace(' ', 'T', $value) . '+00:00';
    }

    private static function isDuplicate(PDOException $error): bool
    {
        return (string) $error->getCode() === '23000';
    }
}
