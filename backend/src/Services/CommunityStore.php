<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;
use PDO;

require_once dirname(__DIR__) . '/Support/Database.php';

/**
 * 校园社区内容的 MySQL 存储。
 *
 * 评价与浏览数使用关系表；拼饭和投稿保留 JSON payload，
 * 便于审核字段继续演进，同时关键索引字段单独落列。
 */
final class CommunityStore
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function reviews(string $recipeId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM reviews WHERE recipe_id = :recipe_id ORDER BY updated_at DESC, id DESC',
        );
        $statement->execute(['recipe_id' => $recipeId]);

        return array_map([$this, 'reviewFromRow'], $statement->fetchAll());
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    public function allReviews(): array
    {
        $rows = $this->pdo->query(
            'SELECT * FROM reviews ORDER BY recipe_id ASC, updated_at DESC, id DESC',
        )->fetchAll();
        $grouped = [];

        foreach ($rows as $row) {
            $review = $this->reviewFromRow($row);
            $grouped[(string) $review['recipeId']][] = $review;
        }

        return $grouped;
    }

    /**
     * @param array<string, mixed> $review
     * @return list<array<string, mixed>>
     */
    public function upsertReview(array $review): array
    {
        $now = self::sqlDate((string) ($review['updatedAt'] ?? gmdate(DATE_ATOM)));
        $createdAt = self::sqlDate((string) ($review['createdAt'] ?? gmdate(DATE_ATOM)));
        $existing = $this->scalar(
            'SELECT id FROM reviews WHERE recipe_id = :recipe_id AND user_id = :user_id LIMIT 1',
            [
                'recipe_id' => (string) $review['recipeId'],
                'user_id' => (string) $review['userId'],
            ],
        );

        if ($existing === false || $existing === null) {
            $statement = $this->pdo->prepare(
                'INSERT INTO reviews
                    (id, recipe_id, user_id, display_name, avatar_emoji, avatar_color, rating, comment, created_at, updated_at)
                 VALUES
                    (:id, :recipe_id, :user_id, :display_name, :avatar_emoji, :avatar_color, :rating, :comment, :created_at, :updated_at)',
            );
            $statement->execute([
                'id' => (string) $review['id'],
                'recipe_id' => (string) $review['recipeId'],
                'user_id' => (string) $review['userId'],
                'display_name' => (string) $review['displayName'],
                'avatar_emoji' => (string) $review['avatarEmoji'],
                'avatar_color' => (string) $review['avatarColor'],
                'rating' => max(1, min(5, (int) $review['rating'])),
                'comment' => (string) $review['comment'],
                'created_at' => $createdAt,
                'updated_at' => $now,
            ]);
        } else {
            $statement = $this->pdo->prepare(
                'UPDATE reviews SET
                    display_name = :display_name,
                    avatar_emoji = :avatar_emoji,
                    avatar_color = :avatar_color,
                    rating = :rating,
                    comment = :comment,
                    updated_at = :updated_at
                 WHERE recipe_id = :recipe_id AND user_id = :user_id',
            );
            $statement->execute([
                'recipe_id' => (string) $review['recipeId'],
                'user_id' => (string) $review['userId'],
                'display_name' => (string) $review['displayName'],
                'avatar_emoji' => (string) $review['avatarEmoji'],
                'avatar_color' => (string) $review['avatarColor'],
                'rating' => max(1, min(5, (int) $review['rating'])),
                'comment' => (string) $review['comment'],
                'updated_at' => $now,
            ]);
        }

        return $this->reviews((string) $review['recipeId']);
    }

    public function incrementRecipeView(string $recipeId): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $statement = $this->pdo->prepare(
            'INSERT INTO recipe_views (recipe_id, view_count, updated_at)
             VALUES (:recipe_id, 1, :updated_at)
             ON DUPLICATE KEY UPDATE view_count = view_count + 1, updated_at = VALUES(updated_at)',
        );
        $statement->execute(['recipe_id' => $recipeId, 'updated_at' => $now]);

        return (int) $this->scalar(
            'SELECT view_count FROM recipe_views WHERE recipe_id = :recipe_id',
            ['recipe_id' => $recipeId],
        );
    }

    /**
     * @return array<string, int>
     */
    public function recipeViews(): array
    {
        $rows = $this->pdo->query('SELECT recipe_id, view_count FROM recipe_views')->fetchAll();
        $views = [];

        foreach ($rows as $row) {
            $views[(string) $row['recipe_id']] = (int) $row['view_count'];
        }

        return $views;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function meetups(): array
    {
        $rows = $this->pdo->query('SELECT payload FROM meetups ORDER BY created_at DESC, id DESC')->fetchAll();

        return array_map(fn (array $row): array => self::decodePayload($row['payload'] ?? null), $rows);
    }

    /**
     * @param array<string, mixed> $meetup
     * @return array<string, mixed>
     */
    public function createMeetup(array $meetup): array
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO meetups
                (id, host_id, host_name, title, place, event_at, max_people, taste, note, status, participants, payload, created_at, updated_at)
             VALUES
                (:id, :host_id, :host_name, :title, :place, :event_at, :max_people, :taste, :note, :status, :participants, :payload, :created_at, :updated_at)',
        );
        $now = gmdate('Y-m-d H:i:s');
        $statement->execute($this->meetupParams($meetup, $now));

        return $meetup;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findMeetup(string $id): ?array
    {
        $payload = $this->scalar('SELECT payload FROM meetups WHERE id = :id LIMIT 1', ['id' => $id]);

        return $payload === false || $payload === null ? null : self::decodePayload($payload);
    }

    /**
     * @param callable(array<string, mixed>): array<string, mixed>|null $callback
     * @return array<string, mixed>|null
     */
    public function updateMeetup(string $id, callable $callback): ?array
    {
        $this->pdo->beginTransaction();

        try {
            $statement = $this->pdo->prepare('SELECT payload FROM meetups WHERE id = :id LIMIT 1 FOR UPDATE');
            $statement->execute(['id' => $id]);
            $row = $statement->fetch();

            if (!is_array($row)) {
                $this->pdo->commit();
                return null;
            }

            $updated = $callback(self::decodePayload($row['payload'] ?? null));

            if ($updated === null) {
                $this->pdo->commit();
                return null;
            }

            $params = $this->meetupParams($updated, gmdate('Y-m-d H:i:s'));
            $params['id'] = $id;
            $update = $this->pdo->prepare(
                'UPDATE meetups SET
                    host_id = :host_id,
                    host_name = :host_name,
                    title = :title,
                    place = :place,
                    event_at = :event_at,
                    max_people = :max_people,
                    taste = :taste,
                    note = :note,
                    status = :status,
                    participants = :participants,
                    payload = :payload,
                    created_at = :created_at,
                    updated_at = :updated_at
                 WHERE id = :id',
            );
            $update->execute($params);
            $this->pdo->commit();

            return $updated;
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $error;
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function submissions(?string $userId = null): array
    {
        if ($userId === null) {
            $statement = $this->pdo->prepare(
                'SELECT payload FROM submissions ORDER BY created_at DESC, id DESC',
            );
            $statement->execute();
        } else {
            $statement = $this->pdo->prepare(
                'SELECT payload FROM submissions WHERE user_id = :user_id ORDER BY created_at DESC, id DESC',
            );
            $statement->execute(['user_id' => $userId]);
        }

        return array_map(fn (array $row): array => self::decodePayload($row['payload'] ?? null), $statement->fetchAll());
    }

    public function deleteSubmissionsFor(string $userId): int
    {
        $statement = $this->pdo->prepare('DELETE FROM submissions WHERE user_id = :user_id');
        $statement->execute(['user_id' => $userId]);

        return $statement->rowCount();
    }

    /**
     * @param array<string, mixed> $submission
     * @return array<string, mixed>
     */
    public function createSubmission(array $submission): array
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO submissions
                (id, user_id, author_name, status, recipe_id, review_note, reviewed_by, recipe, payload, created_at, updated_at)
             VALUES
                (:id, :user_id, :author_name, :status, :recipe_id, :review_note, :reviewed_by, :recipe, :payload, :created_at, :updated_at)',
        );
        $statement->execute($this->submissionParams($submission));

        return $submission;
    }

    /**
     * @param callable(array<string, mixed>): array<string, mixed>|null $callback
     * @return array<string, mixed>|null
     */
    public function updateSubmission(string $id, callable $callback): ?array
    {
        $this->pdo->beginTransaction();

        try {
            $statement = $this->pdo->prepare('SELECT payload FROM submissions WHERE id = :id LIMIT 1 FOR UPDATE');
            $statement->execute(['id' => $id]);
            $row = $statement->fetch();

            if (!is_array($row)) {
                $this->pdo->commit();
                return null;
            }

            $updated = $callback(self::decodePayload($row['payload'] ?? null));

            if ($updated === null) {
                $this->pdo->commit();
                return null;
            }

            $params = $this->submissionParams($updated);
            $params['id'] = $id;
            $update = $this->pdo->prepare(
                'UPDATE submissions SET
                    user_id = :user_id,
                    author_name = :author_name,
                    status = :status,
                    recipe_id = :recipe_id,
                    review_note = :review_note,
                    reviewed_by = :reviewed_by,
                    recipe = :recipe,
                    payload = :payload,
                    created_at = :created_at,
                    updated_at = :updated_at
                 WHERE id = :id',
            );
            $update->execute($params);
            $this->pdo->commit();

            return $updated;
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $error;
        }
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function reviewFromRow(array $row): array
    {
        return [
            'id' => (string) $row['id'],
            'recipeId' => (string) $row['recipe_id'],
            'userId' => (string) $row['user_id'],
            'displayName' => (string) $row['display_name'],
            'avatarEmoji' => (string) $row['avatar_emoji'],
            'avatarColor' => (string) $row['avatar_color'],
            'rating' => (int) $row['rating'],
            'comment' => (string) $row['comment'],
            'createdAt' => self::isoDate((string) $row['created_at']),
            'updatedAt' => self::isoDate((string) $row['updated_at']),
        ];
    }

    /**
     * @param array<string, mixed> $meetup
     * @return array<string, mixed>
     */
    private function meetupParams(array $meetup, string $now): array
    {
        $participants = is_array($meetup['participants'] ?? null) ? array_values($meetup['participants']) : [];

        return [
            'id' => (string) $meetup['id'],
            'host_id' => (string) ($meetup['hostId'] ?? ''),
            'host_name' => (string) ($meetup['hostName'] ?? ''),
            'title' => (string) ($meetup['title'] ?? ''),
            'place' => (string) ($meetup['place'] ?? ''),
            'event_at' => self::sqlDate((string) ($meetup['dateTime'] ?? ''), true),
            'max_people' => max(2, min(12, (int) ($meetup['maxPeople'] ?? 4))),
            'taste' => (string) ($meetup['taste'] ?? ''),
            'note' => (string) ($meetup['note'] ?? ''),
            'status' => (string) ($meetup['status'] ?? 'open'),
            'participants' => self::encodeJson($participants),
            'payload' => self::encodeJson($meetup),
            'created_at' => self::sqlDate((string) ($meetup['createdAt'] ?? $now)),
            'updated_at' => $now,
        ];
    }

    /**
     * @param array<string, mixed> $submission
     * @return array<string, mixed>
     */
    private function submissionParams(array $submission): array
    {
        $recipe = is_array($submission['recipe'] ?? null) ? $submission['recipe'] : [];
        $createdAt = self::sqlDate((string) ($submission['createdAt'] ?? gmdate(DATE_ATOM)));
        $updatedAt = self::sqlDate((string) ($submission['updatedAt'] ?? gmdate(DATE_ATOM)));

        return [
            'id' => (string) ($submission['id'] ?? ''),
            'user_id' => (string) ($submission['userId'] ?? ''),
            'author_name' => (string) ($submission['authorName'] ?? ''),
            'status' => (string) ($submission['status'] ?? 'pending'),
            'recipe_id' => isset($submission['recipeId']) ? (string) $submission['recipeId'] : null,
            'review_note' => (string) ($submission['reviewNote'] ?? ''),
            'reviewed_by' => (string) ($submission['reviewedBy'] ?? ''),
            'recipe' => self::encodeJson($recipe),
            'payload' => self::encodeJson($submission),
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
        ];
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

    private static function decodePayload(mixed $value): array
    {
        if (!is_string($value) || trim($value) === '') {
            return [];
        }

        try {
            $decoded = json_decode($value, true, 128, JSON_THROW_ON_ERROR);
            return is_array($decoded) ? $decoded : [];
        } catch (\JsonException) {
            return [];
        }
    }

    private static function encodeJson(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private static function sqlDate(string $value, bool $nullable = false): ?string
    {
        if ($value === '') {
            return $nullable ? null : gmdate('Y-m-d H:i:s');
        }

        $timestamp = strtotime($value);

        return $timestamp === false ? ($nullable ? null : gmdate('Y-m-d H:i:s')) : gmdate('Y-m-d H:i:s', $timestamp);
    }

    private static function isoDate(string $value): string
    {
        return $value === '' ? '' : str_replace(' ', 'T', $value) . '+00:00';
    }
}
