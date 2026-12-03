<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

/**
 * 后台操作日志。
 *
 * 按月存 JSONL（storage/audit/YYYY-MM.jsonl），一行一条记录，追加写入。
 * 只记录"谁在什么时候对什么做了什么"，不保存数据快照，避免日志比数据还大。
 */
final class AuditStore
{
    private const KEEP_MONTHS = 12;
    private const MAX_LIMIT = 200;

    private string $directory;

    /** @var array<string, string> */
    private const CATEGORY_LABELS = [
        'recipe' => '菜谱',
        'ingredient' => '食材',
        'user' => '账号',
        'system' => '登录',
    ];

    public function __construct(?string $storageDirectory = null)
    {
        $root = $storageDirectory ?? dirname(__DIR__, 2) . '/storage';
        $this->directory = rtrim($root, '/\\') . DIRECTORY_SEPARATOR . 'audit';
    }

    /**
     * 写入一条操作记录。写日志失败不应该让业务失败，所以这里只返回是否写入成功。
     *
     * @param array{id?: string, username?: string, displayName?: string} $actor
     * @param array{type?: string, id?: string, name?: string} $target
     * @param list<string> $changes 发生变化的字段名
     */
    public function record(array $actor, string $action, array $target, string $summary, array $changes = []): bool
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $entry = [
            'id' => $now->format('YmdHis') . '-' . bin2hex(random_bytes(3)),
            'at' => $now->format(DATE_ATOM),
            'action' => $action,
            'category' => self::categoryOf($action),
            'actor' => [
                'id' => (string) ($actor['id'] ?? ''),
                'username' => (string) ($actor['username'] ?? ''),
                'displayName' => self::clip((string) ($actor['displayName'] ?? ($actor['username'] ?? '系统')), 24),
            ],
            'target' => [
                'type' => (string) ($target['type'] ?? ''),
                'id' => (string) ($target['id'] ?? ''),
                'name' => self::clip((string) ($target['name'] ?? ''), 48),
            ],
            'summary' => self::clip($summary, 120),
            'changes' => array_values(array_filter(
                array_map(static fn ($item): string => (string) $item, $changes),
                static fn (string $item): bool => $item !== '',
            )),
            'ip' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        ];

        try {
            $this->ensureDirectory();
            $file = $this->directory . DIRECTORY_SEPARATOR . $now->format('Y-m') . '.jsonl';
            $line = json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            if ($line === false) {
                return false;
            }

            $handle = @fopen($file, 'ab');

            if ($handle === false) {
                return false;
            }

            $written = false;

            if (flock($handle, LOCK_EX)) {
                $written = fwrite($handle, $line . "\n") !== false;
                fflush($handle);
                flock($handle, LOCK_UN);
            }

            fclose($handle);
            $this->prune();

            return $written;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @param array{category?: string, keyword?: string, actor?: string, days?: int} $filters
     * @return array{
     *     items: list<array<string, mixed>>,
     *     total: int,
     *     limit: int,
     *     offset: int,
     *     hasMore: bool,
     *     facets: array{categories: list<array{id: string, label: string, count: int}>, actors: list<array{id: string, displayName: string, count: int}>},
     *     summary: array{total: int, today: int, week: int, actors: int}
     * }
     */
    public function query(array $filters = [], int $limit = 40, int $offset = 0): array
    {
        $limit = max(1, min(self::MAX_LIMIT, $limit));
        $offset = max(0, $offset);
        $days = (int) ($filters['days'] ?? 0);
        $category = (string) ($filters['category'] ?? '');
        $keyword = trim((string) ($filters['keyword'] ?? ''));
        $actorId = (string) ($filters['actor'] ?? '');
        $now = time();

        $all = $this->readAll($days > 0 ? $now - $days * 86400 : 0);

        // 先按时间倒序，保证分页稳定（同一秒内用 id 兜底排序）。
        usort($all, static function (array $left, array $right): int {
            return [$right['at'], $right['id']] <=> [$left['at'], $left['id']];
        });

        $facets = $this->buildFacets($all, $now);

        $matched = array_values(array_filter(
            $all,
            static function (array $entry) use ($category, $keyword, $actorId): bool {
                if ($category !== '' && ($entry['category'] ?? '') !== $category) {
                    return false;
                }

                if ($actorId !== '' && (($entry['actor']['id'] ?? '') !== $actorId)) {
                    return false;
                }

                if ($keyword === '') {
                    return true;
                }

                $haystack = implode(' ', [
                    (string) ($entry['summary'] ?? ''),
                    (string) ($entry['action'] ?? ''),
                    (string) ($entry['target']['name'] ?? ''),
                    (string) ($entry['target']['id'] ?? ''),
                    (string) ($entry['actor']['displayName'] ?? ''),
                    (string) ($entry['actor']['username'] ?? ''),
                ]);

                return stripos($haystack, $keyword) !== false;
            },
        ));

        $total = count($matched);
        $items = array_slice($matched, $offset, $limit);

        return [
            'items' => array_map([$this, 'decorate'], $items),
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'hasMore' => $offset + $limit < $total,
            'facets' => $facets,
            'summary' => [
                'total' => count($all),
                'today' => count(array_filter(
                    $all,
                    static fn (array $entry): bool => strtotime((string) $entry['at']) >= self::todayStart(),
                )),
                'week' => count(array_filter(
                    $all,
                    static fn (array $entry): bool => strtotime((string) $entry['at']) >= $now - 7 * 86400,
                )),
                'actors' => count(array_unique(array_filter(
                    array_map(
                        static fn (array $entry): string => (string) ($entry['actor']['id'] ?? ''),
                        $all,
                    ),
                    static fn (string $id): bool => $id !== '',
                ))),
            ],
        ];
    }

    /** 今日操作条数，给后台概览用。 */
    public function todayCount(): int
    {
        $start = self::todayStart();

        return count(array_filter(
            $this->readFile($this->directory . DIRECTORY_SEPARATOR . gmdate('Y-m') . '.jsonl'),
            static fn (array $entry): bool => strtotime((string) $entry['at']) >= $start,
        ));
    }

    /**
     * "今天"按北京时间算，避免服务器用 UTC 时把早上的操作记到昨天。
     */
    private static function todayStart(): int
    {
        try {
            $zone = new DateTimeZone('Asia/Shanghai');
        } catch (\Throwable) {
            $zone = new DateTimeZone('UTC');
        }

        return (new DateTimeImmutable('today', $zone))->getTimestamp();
    }

    public static function categoryOf(string $action): string
    {
        $prefix = explode('.', $action, 2)[0];

        return isset(self::CATEGORY_LABELS[$prefix]) ? $prefix : 'system';
    }

    /** @return array<string, string> */
    public static function categoryLabels(): array
    {
        return self::CATEGORY_LABELS;
    }

    /**
     * @param list<array<string, mixed>> $entries
     * @return array{categories: list<array{id: string, label: string, count: int}>, actors: list<array{id: string, displayName: string, count: int}>}
     */
    private function buildFacets(array $entries, int $now): array
    {
        $categories = [];

        foreach (self::CATEGORY_LABELS as $id => $label) {
            $categories[] = ['id' => $id, 'label' => $label, 'count' => 0];
        }

        $actors = [];

        foreach ($entries as $entry) {
            $category = (string) ($entry['category'] ?? 'system');

            foreach ($categories as $index => $item) {
                if ($item['id'] === $category) {
                    $categories[$index]['count']++;
                    break;
                }
            }

            $actorKey = (string) ($entry['actor']['id'] ?? '');

            // 登录失败这类匿名事件没有操作人，不计入操作人统计。
            if ($actorKey === '') {
                continue;
            }

            if (!isset($actors[$actorKey])) {
                $actors[$actorKey] = [
                    'id' => $actorKey,
                    'displayName' => (string) ($entry['actor']['displayName'] ?? '未知'),
                    'count' => 0,
                    'lastAt' => 0,
                ];
            }

            $actors[$actorKey]['count']++;
            $actors[$actorKey]['lastAt'] = max($actors[$actorKey]['lastAt'], strtotime((string) $entry['at']) ?: 0);
        }

        $actorList = array_values($actors);
        usort($actorList, static fn (array $left, array $right): int => [$right['count'], $right['lastAt']] <=> [$left['count'], $left['lastAt']]);

        return [
            'categories' => $categories,
            'actors' => array_map(
                static fn (array $item): array => [
                    'id' => (string) $item['id'],
                    'displayName' => (string) $item['displayName'],
                    'count' => (int) $item['count'],
                ],
                array_slice($actorList, 0, 6),
            ),
        ];
    }

    /** @param array<string, mixed> $entry */
    private function decorate(array $entry): array
    {
        $action = (string) ($entry['action'] ?? '');

        return [
            'id' => (string) ($entry['id'] ?? ''),
            'at' => (string) ($entry['at'] ?? ''),
            'action' => $action,
            'actionLabel' => self::actionLabel($action),
            'category' => (string) ($entry['category'] ?? 'system'),
            'categoryLabel' => self::CATEGORY_LABELS[(string) ($entry['category'] ?? 'system')] ?? '其他',
            'actor' => [
                'id' => (string) ($entry['actor']['id'] ?? ''),
                'username' => (string) ($entry['actor']['username'] ?? ''),
                'displayName' => (string) ($entry['actor']['displayName'] ?? ''),
            ],
            'target' => [
                'type' => (string) ($entry['target']['type'] ?? ''),
                'id' => (string) ($entry['target']['id'] ?? ''),
                'name' => (string) ($entry['target']['name'] ?? ''),
            ],
            'summary' => (string) ($entry['summary'] ?? ''),
            'changes' => array_values(array_map('strval', (array) ($entry['changes'] ?? []))),
            'ip' => (string) ($entry['ip'] ?? ''),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function readAll(int $since): array
    {
        $files = glob($this->directory . DIRECTORY_SEPARATOR . '*.jsonl') ?: [];
        rsort($files);
        $entries = [];

        foreach ($files as $file) {
            // 文件名按月，早于窗口起点的整月文件可以直接跳过。
            if ($since > 0) {
                $month = substr(basename($file), 0, 7);
                $monthEnd = strtotime($month . '-01 +1 month') ?: 0;

                if ($monthEnd > 0 && $monthEnd <= $since) {
                    continue;
                }
            }

            foreach ($this->readFile($file) as $entry) {
                if ($since > 0 && (strtotime((string) $entry['at']) ?: 0) < $since) {
                    continue;
                }

                $entries[] = $entry;
            }
        }

        return $entries;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function readFile(string $file): array
    {
        if (!is_file($file)) {
            return [];
        }

        $handle = @fopen($file, 'rb');

        if ($handle === false) {
            return [];
        }

        $entries = [];

        while (($line = fgets($handle)) !== false) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            $decoded = json_decode($line, true);

            if (!is_array($decoded) || !isset($decoded['at'], $decoded['action'])) {
                continue;
            }

            $entries[] = $decoded;
        }

        fclose($handle);

        return $entries;
    }

    /** 只保留最近若干个月的日志，避免无限增长。 */
    private function prune(): void
    {
        $files = glob($this->directory . DIRECTORY_SEPARATOR . '*.jsonl') ?: [];

        if (count($files) <= self::KEEP_MONTHS) {
            return;
        }

        rsort($files);

        foreach (array_slice($files, self::KEEP_MONTHS) as $file) {
            @unlink($file);
        }
    }

    private function ensureDirectory(): void
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0775, true) && !is_dir($this->directory)) {
            throw new RuntimeException('Unable to create the audit log directory.');
        }
    }

    private static function actionLabel(string $action): string
    {
        return match ($action) {
            'recipe.create' => '新增菜谱',
            'recipe.update' => '修改菜谱',
            'recipe.delete' => '删除菜谱',
            'ingredient.create' => '新增食材',
            'ingredient.update' => '修改食材',
            'ingredient.delete' => '删除食材',
            'user.create' => '创建账号',
            'user.update' => '修改账号',
            'user.password' => '重置密码',
            'user.delete' => '删除账号',
            'system.login' => '登录',
            'system.login_failed' => '登录失败',
            'system.logout' => '退出登录',
            'system.cleanup' => '清理失效引用',
            default => $action,
        };
    }

    /** 无 mbstring 环境下的 UTF-8 安全截断。 */
    private static function clip(string $text, int $limit): string
    {
        $text = trim($text);

        if ($text === '' || strlen($text) <= $limit) {
            return $text;
        }

        $cut = 0;
        $count = 0;

        while (isset($text[$cut]) && $count < $limit) {
            $byte = ord($text[$cut]);
            $size = $byte < 0x80 ? 1 : ($byte < 0xE0 ? 2 : ($byte < 0xF0 ? 3 : 4));
            $cut += $size;
            $count++;
        }

        return substr($text, 0, $cut) . '…';
    }
}
