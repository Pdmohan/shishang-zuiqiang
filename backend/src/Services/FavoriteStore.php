<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;
use PDO;
use RuntimeException;

require_once dirname(__DIR__) . '/Services/FoodCatalog.php';
require_once dirname(__DIR__) . '/Support/Database.php';

/**
 * 用户收藏的 MySQL 存储。
 *
 * 只存「菜谱 id + 收藏时间」，展示字段读取时从菜谱目录现取。
 */
final class FavoriteStore
{
    private const MAX_ITEMS = 200;

    private PDO $pdo;

    private FoodCatalog $catalog;

    /** @var array<string, array<string, mixed>>|null */
    private ?array $summaryIndex = null;

    public function __construct(?PDO $pdo = null, ?FoodCatalog $catalog = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->catalog = $catalog ?? new FoodCatalog();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listFor(string $userId): array
    {
        return $this->hydrate($this->readIds($userId));
    }

    public function add(string $userId, string $recipeId): bool
    {
        $statement = $this->pdo->prepare(
            'INSERT IGNORE INTO favorites (user_id, recipe_id, added_at)
             VALUES (:user_id, :recipe_id, :added_at)',
        );
        $statement->execute([
            'user_id' => $userId,
            'recipe_id' => $recipeId,
            'added_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $added = $statement->rowCount() > 0;

        if ($added) {
            $this->trimToLimit($userId);
        }

        return $added;
    }

    public function remove(string $userId, string $recipeId): bool
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM favorites WHERE user_id = :user_id AND recipe_id = :recipe_id',
        );
        $statement->execute(['user_id' => $userId, 'recipe_id' => $recipeId]);

        return $statement->rowCount() > 0;
    }

    /**
     * @param list<string> $recipeIds
     */
    public function merge(string $userId, array $recipeIds): void
    {
        if ($recipeIds === []) {
            return;
        }

        $this->pdo->beginTransaction();

        try {
            $statement = $this->pdo->prepare(
                'INSERT IGNORE INTO favorites (user_id, recipe_id, added_at)
                 VALUES (:user_id, :recipe_id, :added_at)',
            );
            $now = gmdate('Y-m-d H:i:s');

            foreach ($recipeIds as $recipeId) {
                if (!is_string($recipeId) || $recipeId === '') {
                    continue;
                }

                $statement->execute([
                    'user_id' => $userId,
                    'recipe_id' => $recipeId,
                    'added_at' => $now,
                ]);
            }

            $this->trimToLimit($userId);
            $this->pdo->commit();
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $error;
        }
    }

    public function countFor(string $userId): int
    {
        return count($this->listFor($userId));
    }

    public function removeFromAll(string $recipeId): int
    {
        $statement = $this->pdo->prepare('DELETE FROM favorites WHERE recipe_id = :recipe_id');
        $statement->execute(['recipe_id' => $recipeId]);

        return $statement->rowCount();
    }

    /**
     * @return array{users: int, items: int}
     */
    public function pruneInvalid(): array
    {
        $valid = $this->summaryIndex();
        $rows = $this->pdo->query('SELECT user_id, recipe_id FROM favorites')->fetchAll();
        $users = [];
        $items = 0;
        $delete = $this->pdo->prepare(
            'DELETE FROM favorites WHERE user_id = :user_id AND recipe_id = :recipe_id',
        );

        $this->pdo->beginTransaction();

        try {
            foreach ($rows as $row) {
                $recipeId = (string) ($row['recipe_id'] ?? '');

                if (isset($valid[$recipeId])) {
                    continue;
                }

                $userId = (string) ($row['user_id'] ?? '');
                $delete->execute(['user_id' => $userId, 'recipe_id' => $recipeId]);
                $users[$userId] = true;
                $items += $delete->rowCount();
            }

            $this->pdo->commit();
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $error;
        }

        return ['users' => count($users), 'items' => $items];
    }

    /**
     * @return array<string, int>
     */
    public function allCounts(): array
    {
        $rows = $this->pdo->query(
            'SELECT recipe_id, COUNT(*) AS total FROM favorites GROUP BY recipe_id',
        )->fetchAll();
        $counts = [];

        foreach ($rows as $row) {
            $counts[(string) $row['recipe_id']] = (int) $row['total'];
        }

        return $counts;
    }

    public function clear(string $userId): void
    {
        $statement = $this->pdo->prepare('DELETE FROM favorites WHERE user_id = :user_id');
        $statement->execute(['user_id' => $userId]);
    }

    /**
     * @param list<array{id: string, addedAt: string}> $items
     * @return list<array<string, mixed>>
     */
    private function hydrate(array $items): array
    {
        $index = $this->summaryIndex();
        $result = [];

        foreach ($items as $item) {
            $recipe = $index[$item['id']] ?? null;

            if ($recipe === null) {
                continue;
            }

            $recipe['addedAt'] = $item['addedAt'];
            $result[] = $recipe;
        }

        return $result;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function summaryIndex(): array
    {
        if ($this->summaryIndex !== null) {
            return $this->summaryIndex;
        }

        $categoryNames = array_column($this->catalog->categories()['recipes'], 'name', 'id');
        $index = [];

        foreach ($this->catalog->recipes() as $recipe) {
            $id = (string) ($recipe['id'] ?? '');

            if ($id === '') {
                continue;
            }

            $recipe['categoryName'] = $categoryNames[$recipe['category']] ?? (string) $recipe['category'];
            $index[$id] = $recipe;
        }

        $this->summaryIndex = $index;

        return $index;
    }

    /**
     * @return list<array{id: string, addedAt: string}>
     */
    private function readIds(string $userId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT recipe_id, added_at FROM favorites
             WHERE user_id = :user_id
             ORDER BY added_at DESC, recipe_id DESC',
        );
        $statement->execute(['user_id' => $userId]);
        $rows = $statement->fetchAll();
        $result = [];

        foreach ($rows as $row) {
            $result[] = [
                'id' => (string) $row['recipe_id'],
                'addedAt' => self::isoDate((string) $row['added_at']),
            ];
        }

        return $result;
    }

    private function trimToLimit(string $userId): void
    {
        $count = (int) $this->pdo->query(
            'SELECT COUNT(*) FROM favorites WHERE user_id = ' . $this->pdo->quote($userId),
        )->fetchColumn();
        $excess = $count - self::MAX_ITEMS;

        if ($excess <= 0) {
            return;
        }

        $statement = $this->pdo->prepare(
            'DELETE FROM favorites
             WHERE user_id = :user_id
             ORDER BY added_at ASC, recipe_id ASC
             LIMIT ' . $excess,
        );
        $statement->execute(['user_id' => $userId]);
    }

    private static function isoDate(string $value): string
    {
        return $value === '' ? '' : str_replace(' ', 'T', $value) . '+00:00';
    }
}
