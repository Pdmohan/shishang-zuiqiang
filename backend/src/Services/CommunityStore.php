<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * 校园社区内容：评价、拼饭与用户投稿。
 * 单文件 JSON + flock 适合比赛演示，正式部署应换数据库。
 */
final class CommunityStore
{
    private readonly string $file;

    public function __construct(?string $file = null)
    {
        $this->file = $file ?? dirname(__DIR__, 2) . '/storage/community/community.json';
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function reviews(string $recipeId): array
    {
        $data = $this->read();
        $reviews = $data['reviews'][$recipeId] ?? [];

        return is_array($reviews) ? array_values($reviews) : [];
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    public function allReviews(): array
    {
        $data = $this->read();
        $reviews = $data['reviews'] ?? [];

        return is_array($reviews) ? $reviews : [];
    }

    /**
     * 同一用户对同一道菜只保留一条评价，再次提交会更新原评价。
     *
     * @param array<string, mixed> $review
     * @return list<array<string, mixed>>
     */
    public function upsertReview(array $review): array
    {
        return $this->mutate(static function (array $data) use ($review): array {
            $recipeId = (string) $review['recipeId'];
            $list = $data['reviews'][$recipeId] ?? [];
            $list = is_array($list) ? array_values($list) : [];
            $replaced = false;

            foreach ($list as $index => $item) {
                if (($item['userId'] ?? '') === $review['userId']) {
                    $review['createdAt'] = $item['createdAt'] ?? $review['createdAt'];
                    $list[$index] = $review;
                    $replaced = true;
                    break;
                }
            }

            if (!$replaced) {
                $list[] = $review;
            }

            usort($list, static fn (array $a, array $b): int => strcmp((string) ($b['updatedAt'] ?? ''), (string) ($a['updatedAt'] ?? '')));
            $data['reviews'][$recipeId] = $list;

            return [$data, $list];
        });
    }

    public function incrementRecipeView(string $recipeId): int
    {
        return $this->mutate(static function (array $data) use ($recipeId): array {
            $views = $data['recipeViews'] ?? [];
            $views = is_array($views) ? $views : [];
            $views[$recipeId] = max(0, (int) ($views[$recipeId] ?? 0)) + 1;
            $data['recipeViews'] = $views;

            return [$data, $views[$recipeId]];
        });
    }

    /**
     * @return array<string, int>
     */
    public function recipeViews(): array
    {
        $views = $this->read()['recipeViews'] ?? [];

        return is_array($views) ? array_map('intval', $views) : [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function meetups(): array
    {
        $meetups = $this->read()['meetups'] ?? [];

        return is_array($meetups) ? array_values($meetups) : [];
    }

    /**
     * @param array<string, mixed> $meetup
     * @return array<string, mixed>
     */
    public function createMeetup(array $meetup): array
    {
        return $this->mutate(static function (array $data) use ($meetup): array {
            $meetups = $data['meetups'] ?? [];
            $meetups = is_array($meetups) ? array_values($meetups) : [];
            array_unshift($meetups, $meetup);
            $data['meetups'] = array_slice($meetups, 0, 200);

            return [$data, $meetup];
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findMeetup(string $id): ?array
    {
        foreach ($this->meetups() as $meetup) {
            if (($meetup['id'] ?? '') === $id) {
                return $meetup;
            }
        }

        return null;
    }

    /**
     * @param callable(array<string, mixed>): array<string, mixed>|null $callback
     * @return array<string, mixed>|null
     */
    public function updateMeetup(string $id, callable $callback): ?array
    {
        return $this->mutate(static function (array $data) use ($id, $callback): array {
            $meetups = $data['meetups'] ?? [];
            $meetups = is_array($meetups) ? array_values($meetups) : [];
            $updated = null;

            foreach ($meetups as $index => $meetup) {
                if (($meetup['id'] ?? '') !== $id) {
                    continue;
                }

                $next = $callback($meetup);
                if ($next === null) {
                    return [$data, null];
                }

                $meetups[$index] = $next;
                $updated = $next;
                break;
            }

            $data['meetups'] = $meetups;

            return [$data, $updated];
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function submissions(?string $userId = null): array
    {
        $submissions = $this->read()['submissions'] ?? [];
        $list = is_array($submissions) ? array_values($submissions) : [];

        if ($userId !== null) {
            $list = array_values(array_filter(
                $list,
                static fn (array $item): bool => ($item['userId'] ?? '') === $userId,
            ));
        }

        usort($list, static fn (array $a, array $b): int => strcmp((string) ($b['createdAt'] ?? ''), (string) ($a['createdAt'] ?? '')));

        return $list;
    }

    /**
     * 删号时清掉这个人的投稿，避免后台留下点不开的「幽灵投稿」。
     * 已收录成菜谱的内容不受影响，菜谱里有自己的 id。
     */
    public function deleteSubmissionsFor(string $userId): int
    {
        return $this->mutate(static function (array $data) use ($userId): array {
            $list = $data['submissions'] ?? [];
            $list = is_array($list) ? array_values($list) : [];
            $kept = array_values(array_filter(
                $list,
                static fn (array $item): bool => ($item['userId'] ?? '') !== $userId,
            ));

            $removed = count($list) - count($kept);
            $data['submissions'] = $kept;

            return [$data, $removed];
        });
    }

    /**
     * @param array<string, mixed> $submission
     * @return array<string, mixed>
     */
    public function createSubmission(array $submission): array
    {
        return $this->mutate(static function (array $data) use ($submission): array {
            $list = $data['submissions'] ?? [];
            $list = is_array($list) ? array_values($list) : [];
            array_unshift($list, $submission);
            $data['submissions'] = array_slice($list, 0, 200);

            return [$data, $submission];
        });
    }

    /**
     * @param callable(array<string, mixed>): array<string, mixed>|null $callback
     * @return array<string, mixed>|null
     */
    public function updateSubmission(string $id, callable $callback): ?array
    {
        return $this->mutate(static function (array $data) use ($id, $callback): array {
            $list = $data['submissions'] ?? [];
            $list = is_array($list) ? array_values($list) : [];
            $updated = null;

            foreach ($list as $index => $submission) {
                if (($submission['id'] ?? '') !== $id) {
                    continue;
                }

                $next = $callback($submission);
                if ($next === null) {
                    return [$data, null];
                }

                $list[$index] = $next;
                $updated = $next;
                break;
            }

            $data['submissions'] = $list;

            return [$data, $updated];
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function read(): array
    {
        if (!is_file($this->file)) {
            return $this->emptyData();
        }

        $handle = fopen($this->file, 'rb');

        if ($handle === false) {
            throw new RuntimeException('无法打开社区内容文件。');
        }

        try {
            if (!flock($handle, LOCK_SH)) {
                throw new RuntimeException('无法锁定社区内容文件。');
            }

            return $this->readHandle($handle);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * @template T
     * @param callable(array<string, mixed>): array{0: array<string, mixed>, 1: T} $callback
     * @return T
     */
    private function mutate(callable $callback): mixed
    {
        $directory = dirname($this->file);

        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('无法创建社区内容目录。');
        }

        $handle = fopen($this->file, 'c+b');

        if ($handle === false) {
            throw new RuntimeException('无法打开社区内容文件。');
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('无法锁定社区内容文件。');
            }

            [$data, $result] = $callback($this->readHandle($handle));
            $this->writeHandle($handle, $data);

            return $result;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * @param resource $handle
     * @return array<string, mixed>
     */
    private function readHandle($handle): array
    {
        rewind($handle);
        $raw = stream_get_contents($handle);

        if ($raw === false || trim($raw) === '') {
            return $this->emptyData();
        }

        try {
            $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new RuntimeException('社区内容文件不是合法 JSON。');
        }

        return is_array($data) ? $data : $this->emptyData();
    }

    /**
     * @param resource $handle
     * @param array<string, mixed> $data
     */
    private function writeHandle($handle, array $data): void
    {
        $json = json_encode(
            $data,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR,
        );

        rewind($handle);
        ftruncate($handle, 0);

        if (fwrite($handle, $json . PHP_EOL) === false || !fflush($handle)) {
            throw new RuntimeException('无法写入社区内容文件。');
        }

        @chmod($this->file, 0600);
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyData(): array
    {
        return [
            'reviews' => [],
            'meetups' => [],
            'submissions' => [],
            'recipeViews' => [],
        ];
    }
}
