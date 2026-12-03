<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Support/Database.php';

use App\Support\Database;

/**
 * 把旧版 JSON 数据一次性导入 MySQL。
 *
 * 脚本可重复执行，使用 upsert / INSERT IGNORE 保持幂等。
 */

$root = dirname(__DIR__);
$storage = $root . '/storage';
$pdo = Database::connection();
Database::migrate($pdo);
$counts = [
    'users' => 0,
    'favorites' => 0,
    'menus' => 0,
    'menuItems' => 0,
    'reviews' => 0,
    'meetups' => 0,
    'submissions' => 0,
    'views' => 0,
    'attempts' => 0,
];

function read_json_file(string $file): array
{
    if (!is_file($file)) {
        return [];
    }

    $raw = file_get_contents($file);

    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    return is_array($data) ? $data : [];
}

function sql_date(mixed $value, bool $nullable = false): ?string
{
    $text = is_string($value) ? trim($value) : '';

    if ($text === '') {
        return $nullable ? null : gmdate('Y-m-d H:i:s');
    }

    $timestamp = strtotime($text);
    return $timestamp === false
        ? ($nullable ? null : gmdate('Y-m-d H:i:s'))
        : gmdate('Y-m-d H:i:s', $timestamp);
}

function json_text(mixed $value): string
{
    return json_encode(
        is_array($value) ? $value : [],
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
    );
}

$pdo->beginTransaction();

try {
    $userFile = $storage . '/users/users.json';
    $userStatement = $pdo->prepare(
        'INSERT INTO users
            (id, username, display_name, password_hash, role, created_at, avatar_emoji, avatar_color, bio, preferences, health)
         VALUES
            (:id, :username, :display_name, :password_hash, :role, :created_at, :avatar_emoji, :avatar_color, :bio, :preferences, :health)
         ON DUPLICATE KEY UPDATE
            username = VALUES(username),
            display_name = VALUES(display_name),
            password_hash = VALUES(password_hash),
            role = VALUES(role),
            avatar_emoji = VALUES(avatar_emoji),
            avatar_color = VALUES(avatar_color),
            bio = VALUES(bio),
            preferences = VALUES(preferences),
            health = VALUES(health)',
    );

    foreach (read_json_file($userFile) as $user) {
        if (!is_array($user) || (string) ($user['id'] ?? '') === '') {
            continue;
        }

        $userStatement->execute([
            'id' => (string) $user['id'],
            'username' => (string) ($user['username'] ?? ''),
            'display_name' => (string) ($user['displayName'] ?? ''),
            'password_hash' => (string) ($user['passwordHash'] ?? ''),
            'role' => ($user['role'] ?? '') === 'admin' ? 'admin' : 'user',
            'created_at' => sql_date($user['createdAt'] ?? null),
            'avatar_emoji' => (string) ($user['avatarEmoji'] ?? '食'),
            'avatar_color' => (string) ($user['avatarColor'] ?? 'sage'),
            'bio' => (string) ($user['bio'] ?? ''),
            'preferences' => json_text($user['preferences'] ?? []),
            'health' => json_text($user['health'] ?? []),
        ]);
        $counts['users']++;
    }

    $favoriteStatement = $pdo->prepare(
        'INSERT IGNORE INTO favorites (user_id, recipe_id, added_at)
         VALUES (:user_id, :recipe_id, :added_at)',
    );

    foreach (glob($storage . '/favorites/*.json') ?: [] as $file) {
        $userId = basename($file, '.json');
        $data = read_json_file($file);
        $items = is_array($data['items'] ?? null) ? $data['items'] : [];

        foreach ($items as $item) {
            $recipeId = is_array($item) ? (string) ($item['id'] ?? '') : '';

            if ($userId === '' || $recipeId === '') {
                continue;
            }

            $favoriteStatement->execute([
                'user_id' => $userId,
                'recipe_id' => $recipeId,
                'added_at' => sql_date($item['addedAt'] ?? null),
            ]);
            $counts['favorites'] += $favoriteStatement->rowCount();
        }
    }

    $planStatement = $pdo->prepare(
        'INSERT INTO menu_plans (id, user_id, name, note, created_at, updated_at)
         VALUES (:id, :user_id, :name, :note, :created_at, :updated_at)
         ON DUPLICATE KEY UPDATE
            name = VALUES(name),
            note = VALUES(note),
            updated_at = VALUES(updated_at)',
    );
    $deleteItems = $pdo->prepare('DELETE FROM menu_plan_items WHERE plan_id = :plan_id');
    $itemStatement = $pdo->prepare(
        'INSERT INTO menu_plan_items (plan_id, recipe_id, position_index)
         VALUES (:plan_id, :recipe_id, :position_index)',
    );

    foreach (glob($storage . '/menus/*.json') ?: [] as $file) {
        $userId = basename($file, '.json');
        $data = read_json_file($file);
        $plans = is_array($data['plans'] ?? null) ? $data['plans'] : [];

        foreach ($plans as $plan) {
            if (!is_array($plan) || (string) ($plan['id'] ?? '') === '') {
                continue;
            }

            $planId = (string) $plan['id'];
            $planStatement->execute([
                'id' => $planId,
                'user_id' => $userId,
                'name' => (string) ($plan['name'] ?? ''),
                'note' => (string) ($plan['note'] ?? ''),
                'created_at' => sql_date($plan['createdAt'] ?? null),
                'updated_at' => sql_date($plan['updatedAt'] ?? null),
            ]);
            $deleteItems->execute(['plan_id' => $planId]);

            foreach (array_values((array) ($plan['items'] ?? [])) as $index => $recipeId) {
                if (!is_string($recipeId) || $recipeId === '') {
                    continue;
                }

                $itemStatement->execute([
                    'plan_id' => $planId,
                    'recipe_id' => $recipeId,
                    'position_index' => $index,
                ]);
                $counts['menuItems']++;
            }

            $counts['menus']++;
        }
    }

    $community = read_json_file($storage . '/community/community.json');
    $reviewStatement = $pdo->prepare(
        'INSERT INTO reviews
            (id, recipe_id, user_id, display_name, avatar_emoji, avatar_color, rating, comment, created_at, updated_at)
         VALUES
            (:id, :recipe_id, :user_id, :display_name, :avatar_emoji, :avatar_color, :rating, :comment, :created_at, :updated_at)
         ON DUPLICATE KEY UPDATE
            id = VALUES(id),
            display_name = VALUES(display_name),
            avatar_emoji = VALUES(avatar_emoji),
            avatar_color = VALUES(avatar_color),
            rating = VALUES(rating),
            comment = VALUES(comment),
            updated_at = VALUES(updated_at)',
    );

    foreach ((array) ($community['reviews'] ?? []) as $recipeId => $reviews) {
        foreach ((array) $reviews as $review) {
            if (!is_array($review)) {
                continue;
            }

            $reviewStatement->execute([
                'id' => (string) ($review['id'] ?? bin2hex(random_bytes(8))),
                'recipe_id' => (string) ($review['recipeId'] ?? $recipeId),
                'user_id' => (string) ($review['userId'] ?? ''),
                'display_name' => (string) ($review['displayName'] ?? ''),
                'avatar_emoji' => (string) ($review['avatarEmoji'] ?? '食'),
                'avatar_color' => (string) ($review['avatarColor'] ?? 'sage'),
                'rating' => max(1, min(5, (int) ($review['rating'] ?? 5))),
                'comment' => (string) ($review['comment'] ?? ''),
                'created_at' => sql_date($review['createdAt'] ?? null),
                'updated_at' => sql_date($review['updatedAt'] ?? null),
            ]);
            $counts['reviews']++;
        }
    }

    $meetupStatement = $pdo->prepare(
        'INSERT IGNORE INTO meetups
            (id, host_id, host_name, title, place, event_at, max_people, taste, note, status, participants, payload, created_at, updated_at)
         VALUES
            (:id, :host_id, :host_name, :title, :place, :event_at, :max_people, :taste, :note, :status, :participants, :payload, :created_at, :updated_at)',
    );

    foreach ((array) ($community['meetups'] ?? []) as $meetup) {
        if (!is_array($meetup) || (string) ($meetup['id'] ?? '') === '') {
            continue;
        }

        $meetupStatement->execute([
            'id' => (string) $meetup['id'],
            'host_id' => (string) ($meetup['hostId'] ?? ''),
            'host_name' => (string) ($meetup['hostName'] ?? ''),
            'title' => (string) ($meetup['title'] ?? ''),
            'place' => (string) ($meetup['place'] ?? ''),
            'event_at' => sql_date($meetup['dateTime'] ?? null, true),
            'max_people' => (int) ($meetup['maxPeople'] ?? 4),
            'taste' => (string) ($meetup['taste'] ?? ''),
            'note' => (string) ($meetup['note'] ?? ''),
            'status' => (string) ($meetup['status'] ?? 'open'),
            'participants' => json_text($meetup['participants'] ?? []),
            'payload' => json_text($meetup),
            'created_at' => sql_date($meetup['createdAt'] ?? null),
            'updated_at' => sql_date($meetup['updatedAt'] ?? $meetup['createdAt'] ?? null),
        ]);
        $counts['meetups'] += $meetupStatement->rowCount();
    }

    $submissionStatement = $pdo->prepare(
        'INSERT IGNORE INTO submissions
            (id, user_id, author_name, status, recipe_id, review_note, reviewed_by, recipe, payload, created_at, updated_at)
         VALUES
            (:id, :user_id, :author_name, :status, :recipe_id, :review_note, :reviewed_by, :recipe, :payload, :created_at, :updated_at)',
    );

    foreach ((array) ($community['submissions'] ?? []) as $submission) {
        if (!is_array($submission) || (string) ($submission['id'] ?? '') === '') {
            continue;
        }

        $submissionStatement->execute([
            'id' => (string) $submission['id'],
            'user_id' => (string) ($submission['userId'] ?? ''),
            'author_name' => (string) ($submission['authorName'] ?? ''),
            'status' => (string) ($submission['status'] ?? 'pending'),
            'recipe_id' => isset($submission['recipeId']) ? (string) $submission['recipeId'] : null,
            'review_note' => (string) ($submission['reviewNote'] ?? ''),
            'reviewed_by' => (string) ($submission['reviewedBy'] ?? ''),
            'recipe' => json_text($submission['recipe'] ?? []),
            'payload' => json_text($submission),
            'created_at' => sql_date($submission['createdAt'] ?? null),
            'updated_at' => sql_date($submission['updatedAt'] ?? $submission['createdAt'] ?? null),
        ]);
        $counts['submissions'] += $submissionStatement->rowCount();
    }

    $viewStatement = $pdo->prepare(
        'INSERT INTO recipe_views (recipe_id, view_count, updated_at)
         VALUES (:recipe_id, :view_count, :updated_at)
         ON DUPLICATE KEY UPDATE view_count = GREATEST(view_count, VALUES(view_count))',
    );

    foreach ((array) ($community['recipeViews'] ?? []) as $recipeId => $views) {
        $viewStatement->execute([
            'recipe_id' => (string) $recipeId,
            'view_count' => max(0, (int) $views),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $counts['views']++;
    }

    $attempts = read_json_file($storage . '/security/attempts.json');
    $attemptStatement = $pdo->prepare(
        'INSERT INTO login_attempts (key_hash, failure_count, first_at, last_at, locked_until)
         VALUES (:key_hash, :failure_count, :first_at, :last_at, :locked_until)
         ON DUPLICATE KEY UPDATE
            failure_count = VALUES(failure_count),
            first_at = VALUES(first_at),
            last_at = VALUES(last_at),
            locked_until = VALUES(locked_until)',
    );

    foreach ($attempts as $keyHash => $entry) {
        if (!is_array($entry)) {
            continue;
        }

        $attemptStatement->execute([
            'key_hash' => (string) $keyHash,
            'failure_count' => (int) ($entry['count'] ?? 0),
            'first_at' => (int) ($entry['firstAt'] ?? 0),
            'last_at' => (int) ($entry['lastAt'] ?? 0),
            'locked_until' => (int) ($entry['lockedUntil'] ?? 0),
        ]);
        $counts['attempts']++;
    }

    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    fwrite(STDERR, "导入失败：" . $error->getMessage() . "\n");
    exit(1);
}

fwrite(STDOUT, json_encode(
    ['status' => 'ok', 'imported' => $counts],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT,
) . "\n");
