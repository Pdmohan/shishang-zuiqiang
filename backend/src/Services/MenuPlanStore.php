<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;
use PDO;
use RuntimeException;

require_once dirname(__DIR__) . '/Services/FoodCatalog.php';
require_once dirname(__DIR__) . '/Support/Database.php';

/**
 * 用户自建菜单的 MySQL 存储。
 */
final class MenuPlanStore
{
    private const MAX_PLANS = 50;

    public const MAX_ITEMS = 12;

    private const MAX_NAME_LENGTH = 30;

    private const MAX_NOTE_LENGTH = 200;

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
        $statement = $this->pdo->prepare(
            'SELECT * FROM menu_plans
             WHERE user_id = :user_id
             ORDER BY updated_at DESC, created_at DESC, id DESC',
        );
        $statement->execute(['user_id' => $userId]);
        $rows = $statement->fetchAll();
        $hydrated = [];

        foreach ($rows as $row) {
            $items = $this->hydrateItems($this->readItemIds((string) $row['id']));

            if ($items === []) {
                continue;
            }

            $hydrated[] = [
                'id' => (string) $row['id'],
                'name' => (string) $row['name'],
                'note' => (string) $row['note'],
                'items' => $items,
                'totalTime' => array_sum(array_column($items, 'time')),
                'createdAt' => self::isoDate((string) $row['created_at']),
                'updatedAt' => self::isoDate((string) $row['updated_at']),
            ];
        }

        return $hydrated;
    }

    public function countFor(string $userId): int
    {
        return count($this->listFor($userId));
    }

    /**
     * @return array{users: int, plans: int, items: int}
     */
    public function removeRecipeFromAll(string $recipeId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT DISTINCT p.user_id
             FROM menu_plan_items i
             JOIN menu_plans p ON p.id = i.plan_id
             WHERE i.recipe_id = :recipe_id',
        );
        $statement->execute(['recipe_id' => $recipeId]);
        $userIds = $statement->fetchAll(PDO::FETCH_COLUMN);
        $users = 0;
        $plans = 0;
        $items = 0;

        foreach ($userIds as $userId) {
            $this->pdo->beginTransaction();

            try {
                $deleteItems = $this->pdo->prepare(
                    'DELETE i FROM menu_plan_items i
                     JOIN menu_plans p ON p.id = i.plan_id
                     WHERE p.user_id = :user_id AND i.recipe_id = :recipe_id',
                );
                $deleteItems->execute(['user_id' => (string) $userId, 'recipe_id' => $recipeId]);
                $removedItems = $deleteItems->rowCount();
                $removedPlans = $this->deleteEmptyPlans((string) $userId);
                $this->pdo->commit();

                if ($removedItems > 0) {
                    $users++;
                    $items += $removedItems;
                    $plans += $removedPlans;
                }
            } catch (\Throwable $error) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }

                throw $error;
            }
        }

        return ['users' => $users, 'plans' => $plans, 'items' => $items];
    }

    /**
     * @return array{users: int, plans: int, items: int}
     */
    public function pruneInvalid(): array
    {
        $valid = $this->summaryIndex();
        $rows = $this->pdo->query(
            'SELECT p.user_id, i.plan_id, i.recipe_id
             FROM menu_plan_items i
             JOIN menu_plans p ON p.id = i.plan_id',
        )->fetchAll();
        $users = [];
        $plans = [];
        $items = 0;
        $delete = $this->pdo->prepare(
            'DELETE FROM menu_plan_items WHERE plan_id = :plan_id AND recipe_id = :recipe_id',
        );

        $this->pdo->beginTransaction();

        try {
            foreach ($rows as $row) {
                $recipeId = (string) $row['recipe_id'];

                if (isset($valid[$recipeId])) {
                    continue;
                }

                $delete->execute([
                    'plan_id' => (string) $row['plan_id'],
                    'recipe_id' => $recipeId,
                ]);
                $items += $delete->rowCount();
                $users[(string) $row['user_id']] = true;
            }

            $planIds = $this->pdo->query(
                'SELECT p.id FROM menu_plans p LEFT JOIN menu_plan_items i ON i.plan_id = p.id WHERE i.plan_id IS NULL',
            )->fetchAll(PDO::FETCH_COLUMN);

            if ($planIds !== []) {
                $this->deletePlansByIds($planIds);
                $plans = array_fill_keys(array_map('strval', $planIds), true);
            }

            $this->pdo->commit();
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $error;
        }

        return ['users' => count($users), 'plans' => count($plans), 'items' => $items];
    }

    public function find(string $userId, string $planId): ?array
    {
        foreach ($this->listFor($userId) as $plan) {
            if ($plan['id'] === $planId) {
                return $plan;
            }
        }

        return null;
    }

    /**
     * @param list<string> $items
     * @return array<string, mixed>
     */
    public function save(string $userId, ?string $planId, string $name, string $note, array $items): array
    {
        $items = array_values(array_unique(array_filter(
            $items,
            static fn ($id): bool => is_string($id) && $id !== '',
        )));

        if ($items === []) {
            throw new MenuPlanLimitReached('菜单至少要包含一道菜。');
        }

        if (count($items) > self::MAX_ITEMS) {
            throw new MenuPlanLimitReached('一份菜单最多 ' . self::MAX_ITEMS . ' 道菜。');
        }

        $name = trim($name);
        $note = trim($note);

        if ($name === '') {
            $name = '我的菜单 · ' . date('n月j日 H:i');
        }

        $name = $this->truncate($name, self::MAX_NAME_LENGTH);
        $note = $this->truncate($note, self::MAX_NOTE_LENGTH);
        $now = gmdate('Y-m-d H:i:s');
        $savedId = $planId;

        $this->pdo->beginTransaction();

        try {
            if ($planId !== null && $planId !== '') {
                $existing = $this->planForUser($userId, $planId, true);

                if ($existing === null) {
                    throw new MenuPlanMissing('要修改的菜单不存在。');
                }

                $statement = $this->pdo->prepare(
                    'UPDATE menu_plans SET name = :name, note = :note, updated_at = :updated_at
                     WHERE id = :id AND user_id = :user_id',
                );
                $statement->execute([
                    'id' => $planId,
                    'user_id' => $userId,
                    'name' => $name,
                    'note' => $note,
                    'updated_at' => $now,
                ]);
            } else {
                $count = (int) $this->scalar(
                    'SELECT COUNT(*) FROM menu_plans WHERE user_id = :user_id',
                    ['user_id' => $userId],
                );

                if ($count >= self::MAX_PLANS) {
                    throw new MenuPlanLimitReached('最多保存 ' . self::MAX_PLANS . ' 份菜单，先删掉一些再保存。');
                }

                $savedId = bin2hex(random_bytes(8));
                $statement = $this->pdo->prepare(
                    'INSERT INTO menu_plans (id, user_id, name, note, created_at, updated_at)
                     VALUES (:id, :user_id, :name, :note, :created_at, :updated_at)',
                );
                $statement->execute([
                    'id' => $savedId,
                    'user_id' => $userId,
                    'name' => $name,
                    'note' => $note,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $delete = $this->pdo->prepare('DELETE FROM menu_plan_items WHERE plan_id = :plan_id');
            $delete->execute(['plan_id' => $savedId]);
            $insert = $this->pdo->prepare(
                'INSERT INTO menu_plan_items (plan_id, recipe_id, position_index)
                 VALUES (:plan_id, :recipe_id, :position_index)',
            );

            foreach ($items as $index => $recipeId) {
                $insert->execute([
                    'plan_id' => $savedId,
                    'recipe_id' => $recipeId,
                    'position_index' => $index,
                ]);
            }

            $this->pdo->commit();
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $error;
        }

        return $this->find($userId, (string) $savedId) ?? [];
    }

    public function remove(string $userId, string $planId): bool
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM menu_plans WHERE id = :id AND user_id = :user_id',
        );
        $statement->execute(['id' => $planId, 'user_id' => $userId]);

        return $statement->rowCount() > 0;
    }

    public function clear(string $userId): void
    {
        $statement = $this->pdo->prepare('DELETE FROM menu_plans WHERE user_id = :user_id');
        $statement->execute(['user_id' => $userId]);
    }

    /**
     * @return list<string>
     */
    private function readItemIds(string $planId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT recipe_id FROM menu_plan_items WHERE plan_id = :plan_id ORDER BY position_index ASC',
        );
        $statement->execute(['plan_id' => $planId]);

        return array_map('strval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * @param list<string> $ids
     * @return list<array<string, mixed>>
     */
    private function hydrateItems(array $ids): array
    {
        $index = $this->summaryIndex();
        $items = [];

        foreach ($ids as $id) {
            $recipe = $index[$id] ?? null;

            if ($recipe !== null) {
                $items[] = $recipe;
            }
        }

        return $items;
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
     * @return array<string, mixed>|null
     */
    private function planForUser(string $userId, string $planId, bool $forUpdate = false): ?array
    {
        $sql = 'SELECT * FROM menu_plans WHERE id = :id AND user_id = :user_id LIMIT 1'
            . ($forUpdate ? ' FOR UPDATE' : '');
        $statement = $this->pdo->prepare($sql);
        $statement->execute(['id' => $planId, 'user_id' => $userId]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    private function deleteEmptyPlans(string $userId): int
    {
        $statement = $this->pdo->prepare(
            'DELETE p FROM menu_plans p
             LEFT JOIN menu_plan_items i ON i.plan_id = p.id
             WHERE p.user_id = :user_id AND i.plan_id IS NULL',
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->rowCount();
    }

    /**
     * @param list<string> $planIds
     */
    private function deletePlansByIds(array $planIds): void
    {
        if ($planIds === []) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($planIds), '?'));
        $statement = $this->pdo->prepare("DELETE FROM menu_plans WHERE id IN ({$placeholders})");
        $statement->execute(array_values($planIds));
    }

    /**
     * @param array<string, mixed> $params
     */
    private function scalar(string $sql, array $params = []): mixed
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetchColumn();
    }

    private function truncate(string $value, int $limit): string
    {
        if ($value === '' || $limit <= 0) {
            return '';
        }

        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, $limit, 'UTF-8');
        }

        $count = 0;
        $bytes = strlen($value);

        for ($index = 0; $index < $bytes; $index++) {
            if ((ord($value[$index]) & 0xC0) === 0x80) {
                continue;
            }

            if ($count === $limit) {
                return substr($value, 0, $index);
            }

            $count++;
        }

        return $value;
    }

    private static function isoDate(string $value): string
    {
        return $value === '' ? '' : str_replace(' ', 'T', $value) . '+00:00';
    }
}

final class MenuPlanLimitReached extends RuntimeException
{
}

final class MenuPlanMissing extends RuntimeException
{
}
