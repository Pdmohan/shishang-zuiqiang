<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/Http/JsonApi.php';
require_once dirname(__DIR__, 2) . '/src/Services/CommunityStore.php';
require_once dirname(__DIR__, 2) . '/src/Services/UserStore.php';
require_once dirname(__DIR__, 2) . '/src/Support/AuthSession.php';

use App\Http\JsonApi;
use App\Services\CommunityStore;
use App\Services\UserStore;
use App\Support\AuthSession;

JsonApi::bootstrap(['GET', 'POST']);

$store = new CommunityStore();

/**
 * @param array<string, mixed> $user
 * @return array<string, mixed>
 */
function meetup_user_payload(array $user): array
{
    return [
        'id' => (string) ($user['id'] ?? ''),
        'displayName' => (string) ($user['displayName'] ?? '校园食客'),
        'avatarEmoji' => (string) ($user['avatarEmoji'] ?? '食'),
        'avatarColor' => (string) ($user['avatarColor'] ?? 'sage'),
    ];
}

/**
 * @param array<string, mixed> $meetup
 * @return array<string, mixed>
 */
function meetup_public(array $meetup): array
{
    $participants = is_array($meetup['participants'] ?? null) ? array_values($meetup['participants']) : [];
    $meetup['participants'] = $participants;
    $meetup['participantCount'] = count($participants);
    $meetup['isPast'] = strtotime((string) ($meetup['dateTime'] ?? '')) < time();

    return $meetup;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    $items = array_map('meetup_public', $store->meetups());
    usort($items, static fn (array $a, array $b): int => strcmp((string) $a['dateTime'], (string) $b['dateTime']));

    JsonApi::send(200, ['status' => 'ok', 'data' => $items]);
}

AuthSession::start();
$userId = AuthSession::userId();

if ($userId === null) {
    JsonApi::send(401, ['status' => 'error', 'message' => '登录后才能发起或加入拼饭。']);
}

$currentUser = (new UserStore())->findById($userId);

if ($currentUser === null) {
    AuthSession::logout();
    JsonApi::send(401, ['status' => 'error', 'message' => '登录状态已失效。']);
}

$input = JsonApi::readJsonBody();
$action = (string) ($input['action'] ?? '');
$now = gmdate(DATE_ATOM);

if ($action === 'create') {
    $title = trim((string) ($input['title'] ?? ''));
    $place = trim((string) ($input['place'] ?? ''));
    $dateTime = trim((string) ($input['dateTime'] ?? ''));
    $maxPeople = (int) ($input['maxPeople'] ?? 4);
    $taste = trim((string) ($input['taste'] ?? ''));
    $note = trim((string) ($input['note'] ?? ''));
    $timestamp = strtotime($dateTime);
    $errors = [];

    if (JsonApi::textLength($title) < 2 || JsonApi::textLength($title) > 40) {
        $errors['title'] = '标题需为 2–40 个字符。';
    }

    if (JsonApi::textLength($place) < 2 || JsonApi::textLength($place) > 60) {
        $errors['place'] = '地点需为 2–60 个字符。';
    }

    if ($timestamp === false || $timestamp < time() - 300) {
        $errors['dateTime'] = '请选择未来的时间。';
    }

    if ($maxPeople < 2 || $maxPeople > 12) {
        $errors['maxPeople'] = '拼饭人数需在 2–12 人之间。';
    }

    if (JsonApi::textLength($note) > 160) {
        $errors['note'] = '备注最多 160 个字符。';
    }

    if ($errors !== []) {
        JsonApi::send(422, ['status' => 'error', 'message' => '请检查拼饭信息。', 'errors' => $errors]);
    }

    $participant = meetup_user_payload($currentUser);
    $meetup = [
        'id' => bin2hex(random_bytes(8)),
        'title' => $title,
        'place' => $place,
        'dateTime' => gmdate(DATE_ATOM, $timestamp),
        'maxPeople' => $maxPeople,
        'taste' => $taste,
        'note' => $note,
        'hostId' => $userId,
        'hostName' => $participant['displayName'],
        'participants' => [$participant],
        'status' => 'open',
        'createdAt' => $now,
    ];

    JsonApi::send(201, ['status' => 'ok', 'data' => meetup_public($store->createMeetup($meetup))]);
}

$meetupId = trim((string) ($input['id'] ?? ''));
$meetup = $meetupId === '' ? null : $store->findMeetup($meetupId);

if ($meetup === null) {
    JsonApi::send(404, ['status' => 'error', 'message' => '找不到这条拼饭邀请。']);
}

if ($action === 'join') {
    $updated = $store->updateMeetup($meetupId, static function (array $item) use ($currentUser, $userId): ?array {
        if (($item['status'] ?? '') !== 'open') {
            return null;
        }

        $participants = is_array($item['participants'] ?? null) ? array_values($item['participants']) : [];

        foreach ($participants as $participant) {
            if (($participant['id'] ?? '') === $userId) {
                return $item;
            }
        }

        if (count($participants) >= (int) ($item['maxPeople'] ?? 0)) {
            return null;
        }

        $participants[] = meetup_user_payload($currentUser);
        $item['participants'] = $participants;

        return $item;
    });

    if ($updated === null) {
        JsonApi::send(409, ['status' => 'error', 'message' => '这人已经满了，或者拼饭已结束。']);
    }

    JsonApi::send(200, ['status' => 'ok', 'data' => meetup_public($updated)]);
}

if ($action === 'leave') {
    $updated = $store->updateMeetup($meetupId, static function (array $item) use ($userId): ?array {
        if (($item['hostId'] ?? '') === $userId) {
            return null;
        }

        $participants = array_values(array_filter(
            is_array($item['participants'] ?? null) ? $item['participants'] : [],
            static fn (array $participant): bool => ($participant['id'] ?? '') !== $userId,
        ));
        $item['participants'] = $participants;

        return $item;
    });

    if ($updated === null) {
        JsonApi::send(409, ['status' => 'error', 'message' => '发起人不能直接退出，请取消这条邀请。']);
    }

    JsonApi::send(200, ['status' => 'ok', 'data' => meetup_public($updated)]);
}

if ($action === 'cancel') {
    $updated = $store->updateMeetup($meetupId, static function (array $item) use ($userId): ?array {
        if (($item['hostId'] ?? '') !== $userId) {
            return null;
        }

        $item['status'] = 'cancelled';

        return $item;
    });

    if ($updated === null) {
        JsonApi::send(403, ['status' => 'error', 'message' => '只有发起人可以取消拼饭。']);
    }

    JsonApi::send(200, ['status' => 'ok', 'data' => meetup_public($updated)]);
}

JsonApi::send(422, ['status' => 'error', 'message' => '不支持的拼饭操作。']);
