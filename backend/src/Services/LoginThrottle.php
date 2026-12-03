<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;
use PDO;

require_once dirname(__DIR__) . '/Support/Database.php';

/**
 * 登录/注册失败次数限制，存储在 MySQL。
 */
final class LoginThrottle
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function lockSeconds(string $key, int $maxAttempts, int $windowSeconds, int $lockSeconds): int
    {
        $entry = $this->entry($key);

        if ($entry === null) {
            return 0;
        }

        $now = time();
        $lockedUntil = (int) $entry['locked_until'];

        if ($lockedUntil > $now) {
            return $lockedUntil - $now;
        }

        if ($lockedUntil > 0) {
            $this->forget($key);
            return 0;
        }

        $firstAt = (int) $entry['first_at'];

        if ($firstAt > 0 && $now - $firstAt > $windowSeconds) {
            $this->forget($key);
            return 0;
        }

        return 0;
    }

    public function hit(string $key, int $maxAttempts, int $windowSeconds, int $lockSeconds): void
    {
        $hash = $this->hash($key);
        $now = time();
        $this->pdo->beginTransaction();

        try {
            $statement = $this->pdo->prepare(
                'SELECT failure_count, first_at FROM login_attempts WHERE key_hash = :key_hash FOR UPDATE',
            );
            $statement->execute(['key_hash' => $hash]);
            $entry = $statement->fetch();
            $firstAt = is_array($entry) ? (int) $entry['first_at'] : 0;
            $count = is_array($entry) ? (int) $entry['failure_count'] : 0;

            if ($firstAt === 0 || $now - $firstAt > $windowSeconds) {
                $firstAt = $now;
                $count = 0;
            }

            $count++;
            $lockedUntil = $count >= $maxAttempts ? $now + $lockSeconds : 0;

            if (is_array($entry)) {
                $update = $this->pdo->prepare(
                    'UPDATE login_attempts
                     SET failure_count = :failure_count, first_at = :first_at, last_at = :last_at, locked_until = :locked_until
                     WHERE key_hash = :key_hash',
                );
                $update->execute([
                    'key_hash' => $hash,
                    'failure_count' => $count,
                    'first_at' => $firstAt,
                    'last_at' => $now,
                    'locked_until' => $lockedUntil,
                ]);
            } else {
                $insert = $this->pdo->prepare(
                    'INSERT INTO login_attempts
                        (key_hash, failure_count, first_at, last_at, locked_until)
                     VALUES
                        (:key_hash, :failure_count, :first_at, :last_at, :locked_until)',
                );
                $insert->execute([
                    'key_hash' => $hash,
                    'failure_count' => $count,
                    'first_at' => $firstAt,
                    'last_at' => $now,
                    'locked_until' => $lockedUntil,
                ]);
            }

            $prune = $this->pdo->prepare('DELETE FROM login_attempts WHERE last_at < :cutoff');
            $prune->execute(['cutoff' => $now - 1209600]);
            $this->pdo->commit();
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $error;
        }
    }

    public function clear(string $key): void
    {
        $this->forget($key);
    }

    private function forget(string $key): void
    {
        $statement = $this->pdo->prepare('DELETE FROM login_attempts WHERE key_hash = :key_hash');
        $statement->execute(['key_hash' => $this->hash($key)]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function entry(string $key): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT failure_count, first_at, last_at, locked_until FROM login_attempts WHERE key_hash = :key_hash LIMIT 1',
        );
        $statement->execute(['key_hash' => $this->hash($key)]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    private function hash(string $key): string
    {
        return hash('sha256', $key);
    }
}
