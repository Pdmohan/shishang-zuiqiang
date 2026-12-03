<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

// 项目未引入 Composer 自动加载，入口文件是手动 require 的。
// 这里显式引入依赖，避免新入口忘记加载导致类找不到。
require_once dirname(__DIR__) . '/Services/FoodCatalog.php';

/**
 * 用户收藏的持久化存储。
 *
 * 只存「菜谱 id + 收藏时间」，不存菜谱快照：
 * 菜谱改了名字或分类，收藏列表读出来就是最新的，不会出现旧标题。
 * 菜谱被删除后，对应收藏在读取时自动略过。
 *
 * 每个用户一个文件：storage/favorites/{userId}.json
 */
final class FavoriteStore
{
    /** 单个账号最多收藏的菜谱数，避免被刷爆存储。 */
    private const MAX_ITEMS = 200;

    private const EOL = "\n";

    private readonly string $storageDirectory;

    private readonly FoodCatalog $catalog;

    /** @var array<string, array<string, mixed>>|null 菜谱 id => 摘要 */
    private ?array $summaryIndex = null;

    public function __construct(?string $storageDirectory = null, ?FoodCatalog $catalog = null)
    {
        $this->storageDirectory = $storageDirectory ?? dirname(__DIR__, 2) . '/storage/favorites';
        $this->catalog = $catalog ?? new FoodCatalog();
    }

    /**
     * 读取某用户的收藏（已按菜谱目录补全展示字段）。
     *
     * @return list<array<string, mixed>>
     */
    public function listFor(string $userId): array
    {
        return $this->hydrate($this->readIds($userId));
    }

    /**
     * 加入收藏，返回是否为新加入。
     */
    public function add(string $userId, string $recipeId): bool
    {
        $added = false;

        $this->mutate($userId, static function (array $items) use ($recipeId, &$added): array {
            foreach ($items as $item) {
                if ($item['id'] === $recipeId) {
                    return $items; // 已收藏，保持原有位置
                }
            }

            $added = true;
            array_unshift($items, [
                'id' => $recipeId,
                'addedAt' => gmdate(DATE_ATOM),
            ]);

            return array_slice($items, 0, self::MAX_ITEMS);
        });

        return $added;
    }

    /**
     * 移出收藏，返回是否确有移除。
     */
    public function remove(string $userId, string $recipeId): bool
    {
        $removed = false;

        $this->mutate($userId, static function (array $items) use ($recipeId, &$removed): array {
            $filtered = array_values(array_filter(
                $items,
                static fn (array $item): bool => $item['id'] !== $recipeId,
            ));

            $removed = count($filtered) !== count($items);

            return $filtered;
        });

        return $removed;
    }

    /**
     * 把本地（浏览器）收藏合并进账号收藏。
     *
     * 用于登录时迁移游客期间收藏的内容：账号已有的排在前面，
     * 新迁移的按传入顺序追加，重复的不重复写入。
     *
     * @param list<string> $recipeIds
     */
    public function merge(string $userId, array $recipeIds): void
    {
        if ($recipeIds === []) {
            return;
        }

        $this->mutate($userId, static function (array $items) use ($recipeIds): array {
            $seen = [];

            foreach ($items as $item) {
                $seen[$item['id']] = true;
            }

            $now = gmdate(DATE_ATOM);

            foreach ($recipeIds as $recipeId) {
                if (isset($seen[$recipeId])) {
                    continue;
                }

                $seen[$recipeId] = true;
                $items[] = ['id' => $recipeId, 'addedAt' => $now];
            }

            return array_slice($items, 0, self::MAX_ITEMS);
        });
    }

    /**
     * 收藏数量，供后台用户列表使用。
     *
     * 按「用户实际能看到几条」统计：菜谱被删掉后残留的 id 不算数，
     * 否则后台数量会比收藏页里多。
     */
    public function countFor(string $userId): int
    {
        return count($this->listFor($userId));
    }

    /**
     * 菜谱被删除后，从所有账号的收藏里清掉这条 id。
     *
     * @return int 受影响的账号数
     */
    public function removeFromAll(string $recipeId): int
    {
        $affected = 0;

        foreach ($this->userIds() as $userId) {
            $has = false;

            foreach ($this->readIds($userId) as $item) {
                if ($item['id'] === $recipeId) {
                    $has = true;
                    break;
                }
            }

            if (!$has) {
                continue;
            }

            if ($this->remove($userId, $recipeId)) {
                $affected++;
            }
        }

        return $affected;
    }

    /**
     * 清理所有账号里指向「已不存在的菜谱」的残留记录。
     *
     * @return array{users: int, items: int}
     */
    public function pruneInvalid(): array
    {
        $valid = $this->summaryIndex();
        $users = 0;
        $items = 0;

        foreach ($this->userIds() as $userId) {
            $before = $this->readIds($userId);
            $stale = array_filter(
                $before,
                static fn (array $item): bool => !isset($valid[$item['id']]),
            );

            if ($stale === []) {
                continue;
            }

            $this->mutate($userId, static fn (array $list): array => array_values(array_filter(
                $list,
                static fn (array $item): bool => isset($valid[$item['id']]),
            )));

            $users++;
            $items += count($stale);
        }

        return ['users' => $users, 'items' => $items];
    }

    /**
     * 收藏目录下的账号 id 列表。
     *
     * @return list<string>
     */
    private function userIds(): array
    {
        $files = glob(rtrim($this->storageDirectory, '/\\') . DIRECTORY_SEPARATOR . '*.json');

        if ($files === false) {
            return [];
        }

        $ids = [];

        foreach ($files as $file) {
            $id = basename($file, '.json');

            if (preg_match('/^[A-Za-z0-9_-]{4,64}$/', $id) === 1) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * 汇总所有账号的收藏次数，供本周榜单使用。
     *
     * @return array<string, int>
     */
    public function allCounts(): array
    {
        $counts = [];

        foreach (glob(rtrim($this->storageDirectory, '/\\') . DIRECTORY_SEPARATOR . '*.json') ?: [] as $file) {
            $userId = basename($file, '.json');

            if (preg_match('/^[A-Za-z0-9_-]{4,64}$/', $userId) !== 1) {
                continue;
            }

            foreach ($this->readIds($userId) as $item) {
                $id = (string) ($item['id'] ?? '');

                if ($id !== '') {
                    $counts[$id] = ($counts[$id] ?? 0) + 1;
                }
            }
        }

        return $counts;
    }

    /**
     * 清空某用户的收藏，删除账号时一并调用。
     */
    public function clear(string $userId): void
    {
        $file = $this->fileFor($userId);

        if (is_file($file)) {
            @unlink($file);
        }
    }

    /**
     * 只保留仍然存在的菜谱，并补全名称、分类名等展示字段。
     *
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
                continue; // 菜谱已被删除，收藏自动失效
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
        $file = $this->fileFor($userId);

        if (!is_file($file)) {
            return [];
        }

        $handle = fopen($file, 'rb');

        if ($handle === false) {
            return [];
        }

        try {
            flock($handle, LOCK_SH);
            $raw = stream_get_contents($handle);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }

        if ($raw === false || trim($raw) === '') {
            return [];
        }

        try {
            $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return []; // 文件损坏时按空收藏处理，不阻塞用户浏览
        }

        $items = is_array($data['items'] ?? null) ? $data['items'] : [];
        $result = [];
        $seen = [];

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $id = (string) ($item['id'] ?? '');

            if ($id === '' || isset($seen[$id])) {
                continue;
            }

            $seen[$id] = true;
            $result[] = [
                'id' => $id,
                'addedAt' => (string) ($item['addedAt'] ?? ''),
            ];
        }

        return $result;
    }

    /**
     * 加锁读改写，避免两个请求同时写入时互相覆盖。
     *
     * @param callable(list<array{id: string, addedAt: string}>): list<array{id: string, addedAt: string}> $callback
     */
    private function mutate(string $userId, callable $callback): void
    {
        $file = $this->fileFor($userId);
        $directory = dirname($file);

        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('无法创建收藏目录。');
        }

        $handle = fopen($file, 'c+b');

        if ($handle === false) {
            throw new RuntimeException('无法打开收藏文件。');
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('无法锁定收藏文件。');
            }

            $raw = stream_get_contents($handle);
            $items = [];

            if (is_string($raw) && trim($raw) !== '') {
                try {
                    $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
                    $items = is_array($data['items'] ?? null) ? $data['items'] : [];
                } catch (\JsonException) {
                    $items = [];
                }
            }

            $normalized = [];

            foreach ($items as $item) {
                if (is_array($item) && is_string($item['id'] ?? null) && $item['id'] !== '') {
                    $normalized[] = [
                        'id' => (string) $item['id'],
                        'addedAt' => (string) ($item['addedAt'] ?? ''),
                    ];
                }
            }

            $next = $callback($normalized);

            $payload = json_encode(
                [
                    'userId' => $userId,
                    'updatedAt' => gmdate(DATE_ATOM),
                    'items' => array_values($next),
                ],
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR,
            );

            rewind($handle);
            ftruncate($handle, 0);

            if (fwrite($handle, $payload . self::EOL) === false || !fflush($handle)) {
                throw new RuntimeException('无法写入收藏文件。');
            }

            @chmod($file, 0600);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function fileFor(string $userId): string
    {
        if (preg_match('/^[A-Za-z0-9_-]{4,64}$/', $userId) !== 1) {
            throw new RuntimeException('非法的账号标识。');
        }

        return rtrim($this->storageDirectory, '/\\') . DIRECTORY_SEPARATOR . $userId . '.json';
    }
}
