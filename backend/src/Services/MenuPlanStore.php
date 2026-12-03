<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

// 项目未引入 Composer 自动加载，入口文件是手动 require 的。
require_once dirname(__DIR__) . '/Services/FoodCatalog.php';

/**
 * 用户自建菜单（「我的菜单」）的持久化存储。
 *
 * 和收藏一样只存菜谱 id，展示字段读取时从菜谱目录现取，
 * 菜谱改名或下架后菜单列表会自动跟随。
 *
 * 每个账号一个文件：storage/menus/{userId}.json
 * 结构：{ userId, updatedAt, plans: [ { id, name, note, items: [id], createdAt, updatedAt } ] }
 */
final class MenuPlanStore
{
    /** 单个账号最多保存的菜单份数。 */
    private const MAX_PLANS = 50;

    /** 单份菜单最多放的菜数（前端编排器也是 4 道，这里放宽但不无限）。 */
    public const MAX_ITEMS = 12;

    private const MAX_NAME_LENGTH = 30;

    private const MAX_NOTE_LENGTH = 200;

    private const EOL = "\n";

    private readonly string $storageDirectory;

    private readonly FoodCatalog $catalog;

    /** @var array<string, array<string, mixed>>|null */
    private ?array $summaryIndex = null;

    public function __construct(?string $storageDirectory = null, ?FoodCatalog $catalog = null)
    {
        $this->storageDirectory = $storageDirectory ?? dirname(__DIR__, 2) . '/storage/menus';
        $this->catalog = $catalog ?? new FoodCatalog();
    }

    /**
     * 列出账号的全部菜单，按更新时间倒序。
     *
     * @return list<array<string, mixed>>
     */
    public function listFor(string $userId): array
    {
        $plans = $this->read($userId);
        $hydrated = [];

        foreach ($plans as $plan) {
            $items = $this->hydrateItems($plan['items']);

            // 菜谱全被删掉的空菜单没有意义，直接跳过。
            if ($items === []) {
                continue;
            }

            $hydrated[] = [
                'id' => $plan['id'],
                'name' => $plan['name'],
                'note' => $plan['note'],
                'items' => $items,
                'totalTime' => array_sum(array_column($items, 'time')),
                'createdAt' => $plan['createdAt'],
                'updatedAt' => $plan['updatedAt'],
            ];
        }

        usort(
            $hydrated,
            static fn (array $a, array $b): int => strcmp((string) $b['updatedAt'], (string) $a['updatedAt']),
        );

        return $hydrated;
    }

    /**
     * 账号保存的菜单份数。
     *
     * 只算「还能看到」的：菜谱全被删掉的空调度不显示在页面上，
     * 也不该算进后台统计。
     */
    public function countFor(string $userId): int
    {
        return count($this->listFor($userId));
    }

    /**
     * 菜谱被删除后，从所有账号的菜单里摘掉这条 id。
     * 摘完一份都不剩的菜单直接删掉（页面上本来就看不到它）。
     *
     * @return array{users: int, plans: int, items: int}
     */
    public function removeRecipeFromAll(string $recipeId): array
    {
        $users = 0;
        $plans = 0;
        $items = 0;

        foreach ($this->userIds() as $userId) {
            $has = false;

            foreach ($this->read($userId) as $plan) {
                if (in_array($recipeId, $plan['items'], true)) {
                    $has = true;
                    break;
                }
            }

            if (!$has) {
                continue;
            }

            $touched = false;
            $droppedPlans = 0;
            $droppedItems = 0;

            $this->mutate($userId, static function (array $all) use ($recipeId, &$touched, &$droppedPlans, &$droppedItems): array {
                $next = [];

                foreach ($all as $plan) {
                    if (!in_array($recipeId, $plan['items'], true)) {
                        $next[] = $plan;
                        continue;
                    }

                    $touched = true;
                    $droppedItems++;
                    $plan['items'] = array_values(array_filter(
                        $plan['items'],
                        static fn (string $id): bool => $id !== $recipeId,
                    ));

                    if ($plan['items'] === []) {
                        $droppedPlans++;
                        continue;
                    }

                    $next[] = $plan;
                }

                return $next;
            });

            if ($touched) {
                $users++;
                $plans += $droppedPlans;
                $items += $droppedItems;
            }
        }

        return ['users' => $users, 'plans' => $plans, 'items' => $items];
    }

    /**
     * 清理菜单里指向「已不存在的菜谱」的残留 id。
     *
     * @return array{users: int, plans: int, items: int}
     */
    public function pruneInvalid(): array
    {
        $valid = $this->summaryIndex();
        $users = 0;
        $plans = 0;
        $items = 0;

        foreach ($this->userIds() as $userId) {
            $all = $this->read($userId);
            $stale = [];

            foreach ($all as $plan) {
                $invalid = array_values(array_filter(
                    $plan['items'],
                    static fn (string $id): bool => !isset($valid[$id]),
                ));

                if ($invalid !== []) {
                    $stale[$plan['id']] = $invalid;
                }
            }

            if ($stale === []) {
                continue;
            }

            $droppedPlans = 0;
            $droppedItems = 0;

            $this->mutate($userId, static function (array $plansIn) use ($valid, &$droppedPlans, &$droppedItems): array {
                $next = [];

                foreach ($plansIn as $plan) {
                    $before = count($plan['items']);
                    $plan['items'] = array_values(array_filter(
                        $plan['items'],
                        static fn (string $id): bool => isset($valid[$id]),
                    ));
                    $droppedItems += $before - count($plan['items']);

                    if ($plan['items'] === []) {
                        $droppedPlans++;
                        continue;
                    }

                    $next[] = $plan;
                }

                return $next;
            });

            $users++;
            $plans += $droppedPlans;
            $items += $droppedItems;
        }

        return ['users' => $users, 'plans' => $plans, 'items' => $items];
    }

    /**
     * 菜单目录下的账号 id 列表。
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
     * 新建或更新一份菜单。
     *
     * @param list<string> $items 菜谱 id，顺序即用户编排顺序
     * @return array<string, mixed> 保存后的菜单
     * @throws MenuPlanLimitReached 菜单数量或条目数超限
     */
    public function save(string $userId, ?string $planId, string $name, string $note, array $items): array
    {
        $items = array_values(array_unique(array_filter($items, static fn ($id): bool => is_string($id) && $id !== '')));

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

        $saved = null;

        $this->mutate($userId, function (array $plans) use ($userId, $planId, $name, $note, $items, &$saved): array {
            $now = gmdate(DATE_ATOM);
            $index = null;

            if ($planId !== null && $planId !== '') {
                foreach ($plans as $position => $plan) {
                    if ($plan['id'] === $planId) {
                        $index = $position;
                        break;
                    }
                }

                if ($index === null) {
                    throw new MenuPlanMissing('要修改的菜单不存在。');
                }
            }

            if ($index === null) {
                if (count($plans) >= self::MAX_PLANS) {
                    throw new MenuPlanLimitReached('最多保存 ' . self::MAX_PLANS . ' 份菜单，先删掉一些再保存。');
                }

                $plan = [
                    'id' => bin2hex(random_bytes(8)),
                    'name' => $this->truncate($name, self::MAX_NAME_LENGTH),
                    'note' => $this->truncate($note, self::MAX_NOTE_LENGTH),
                    'items' => $items,
                    'createdAt' => $now,
                    'updatedAt' => $now,
                ];

                array_unshift($plans, $plan);
                $saved = $plan;

                return $plans;
            }

            $plans[$index]['name'] = $this->truncate($name, self::MAX_NAME_LENGTH);
            $plans[$index]['note'] = $this->truncate($note, self::MAX_NOTE_LENGTH);
            $plans[$index]['items'] = $items;
            $plans[$index]['updatedAt'] = $now;
            $saved = $plans[$index];

            return $plans;
        });

        // 返回给前端的版本要带上补全后的菜谱信息。
        return $this->find($userId, (string) ($saved['id'] ?? '')) ?? [];
    }

    public function remove(string $userId, string $planId): bool
    {
        $removed = false;

        $this->mutate($userId, static function (array $plans) use ($planId, &$removed): array {
            $filtered = array_values(array_filter(
                $plans,
                static function (array $plan) use ($planId, &$removed): bool {
                    if ($plan['id'] === $planId) {
                        $removed = true;
                        return false;
                    }

                    return true;
                },
            ));

            return $filtered;
        });

        return $removed;
    }

    public function clear(string $userId): void
    {
        $file = $this->fileFor($userId);

        if (is_file($file)) {
            @unlink($file);
        }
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

            if ($recipe === null) {
                continue;
            }

            $items[] = $recipe;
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
     * @return list<array{id: string, name: string, note: string, items: list<string>, createdAt: string, updatedAt: string}>
     */
    private function read(string $userId): array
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
            return [];
        }

        return $this->normalize(is_array($data['plans'] ?? null) ? $data['plans'] : []);
    }

    /**
     * @param mixed $plans
     * @return list<array{id: string, name: string, note: string, items: list<string>, createdAt: string, updatedAt: string}>
     */
    private function normalize(mixed $plans): array
    {
        if (!is_array($plans)) {
            return [];
        }

        $result = [];
        $seen = [];

        foreach ($plans as $plan) {
            if (!is_array($plan)) {
                continue;
            }

            $id = (string) ($plan['id'] ?? '');

            if (preg_match('/^[a-f0-9]{16}$/', $id) !== 1 || isset($seen[$id])) {
                continue;
            }

            $seen[$id] = true;
            $items = [];

            foreach ((array) ($plan['items'] ?? []) as $item) {
                if (is_string($item) && $item !== '' && !in_array($item, $items, true)) {
                    $items[] = $item;
                }
            }

            $result[] = [
                'id' => $id,
                'name' => (string) ($plan['name'] ?? ''),
                'note' => (string) ($plan['note'] ?? ''),
                'items' => $items,
                'createdAt' => (string) ($plan['createdAt'] ?? ''),
                'updatedAt' => (string) ($plan['updatedAt'] ?? ''),
            ];
        }

        return $result;
    }

    /**
     * 加锁读改写，避免并发保存互相覆盖。
     *
     * @param callable(list<array{id: string, name: string, note: string, items: list<string>, createdAt: string, updatedAt: string}>): list<array{id: string, name: string, note: string, items: list<string>, createdAt: string, updatedAt: string}> $callback
     */
    private function mutate(string $userId, callable $callback): void
    {
        $file = $this->fileFor($userId);
        $directory = dirname($file);

        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('无法创建菜单目录。');
        }

        $handle = fopen($file, 'c+b');

        if ($handle === false) {
            throw new RuntimeException('无法打开菜单文件。');
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('无法锁定菜单文件。');
            }

            $raw = stream_get_contents($handle);
            $plans = [];

            if (is_string($raw) && trim($raw) !== '') {
                try {
                    $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
                    $plans = $this->normalize(is_array($data['plans'] ?? null) ? $data['plans'] : []);
                } catch (\JsonException) {
                    $plans = [];
                }
            }

            $next = $callback($plans);

            $payload = json_encode(
                [
                    'userId' => $userId,
                    'updatedAt' => gmdate(DATE_ATOM),
                    'plans' => array_values($next),
                ],
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR,
            );

            rewind($handle);
            ftruncate($handle, 0);

            if (fwrite($handle, $payload . self::EOL) === false || !fflush($handle)) {
                throw new RuntimeException('无法写入菜单文件。');
            }

            @chmod($file, 0600);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * 按「字符」截断，而不是按字节。
     * 当前环境的 PHP 没有装 mbstring，直接 mb_substr 会致命错误，
     * 这里用 UTF-8 续接字节的规则兜底，保证不会把汉字切一半。
     */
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
            // 续接字节形如 10xxxxxx，跳过；遇到首字节才计一个字符。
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

    private function fileFor(string $userId): string
    {        if (preg_match('/^[A-Za-z0-9_-]{4,64}$/', $userId) !== 1) {
            throw new RuntimeException('非法的账号标识。');
        }

        return rtrim($this->storageDirectory, '/\\') . DIRECTORY_SEPARATOR . $userId . '.json';
    }
}

/**
 * 菜单数量或条目数超出限制。
 */
final class MenuPlanLimitReached extends RuntimeException
{
}

/**
 * 要修改的菜单不存在。
 */
final class MenuPlanMissing extends RuntimeException
{
}
