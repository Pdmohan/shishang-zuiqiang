<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\HttpException;
use App\Http\Input;
use App\Http\Json;
use App\Services\CommunityStore;
use App\Services\FoodCatalog;
use App\Services\UserStore;
use App\Support\AuthSession;
use App\Support\Text;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * 社区互动：浏览计数、评价、拼饭。
 *
 * 读接口不需要登录；写接口一律先确认登录态，再校验内容。
 */
final class CommunityController
{
    /** 记录一次菜谱浏览（匿名可调用）。 */
    public function recordView(Request $request, ResponseInterface $response): ResponseInterface
    {
        $input = Input::json($request);
        $recipeId = trim((string) ($input['recipeId'] ?? ''));

        if ($recipeId === '' || (new FoodCatalog())->recipe($recipeId) === null) {
            throw HttpException::unprocessable('菜谱 id 不正确。');
        }

        $views = (new CommunityStore())->incrementRecipeView($recipeId);

        return Json::ok($response, ['status' => 'ok', 'data' => ['views' => $views]]);
    }

    /** 评价列表与发表评价。 */
    public function reviews(Request $request, ResponseInterface $response): ResponseInterface
    {
        $isPost = $request->getMethod() === 'POST';
        $input = $isPost ? Input::json($request) : [];
        $recipeId = Input::query($request, 'recipeId');

        if ($recipeId === '') {
            $recipeId = trim((string) ($input['recipeId'] ?? ''));
        }

        if ($recipeId === '') {
            throw HttpException::badRequest('缺少菜谱 id。');
        }

        if ((new FoodCatalog())->recipe($recipeId) === null) {
            throw HttpException::notFound('菜谱不存在。');
        }

        $store = new CommunityStore();

        if ($isPost) {
            $this->createReview($request, $input, $recipeId, $store);
        }

        $reviews = $store->reviews($recipeId);
        $distribution = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
        $ratingTotal = 0;

        foreach ($reviews as $review) {
            $rating = max(1, min(5, (int) ($review['rating'] ?? 0)));
            $distribution[$rating]++;
            $ratingTotal += $rating;
        }

        return Json::ok($response, [
            'status' => 'ok',
            'data' => [
                'reviews' => $reviews,
                'summary' => [
                    'count' => count($reviews),
                    'average' => count($reviews) ? round($ratingTotal / count($reviews), 1) : 0,
                    'distribution' => $distribution,
                ],
            ],
        ]);
    }

    /** @param array<string, mixed> $input */
    private function createReview(Request $request, array $input, string $recipeId, CommunityStore $store): void
    {
        $userId = $this->requireUserId('登录后才能发表评价。');
        $rating = (int) ($input['rating'] ?? 0);
        $comment = trim((string) ($input['comment'] ?? ''));

        if ($rating < 1 || $rating > 5) {
            throw HttpException::unprocessable('评分需在 1–5 星之间。');
        }

        if (Text::length($comment) > 300) {
            throw HttpException::unprocessable('评价最多 300 个字符。');
        }

        $user = (new UserStore())->findById($userId);

        if ($user === null) {
            AuthSession::logout();
            throw HttpException::unauthorized('登录状态已失效。');
        }

        $now = gmdate(DATE_ATOM);
        $store->upsertReview([
            'id' => bin2hex(random_bytes(8)),
            'recipeId' => $recipeId,
            'userId' => $userId,
            'displayName' => (string) $user['displayName'],
            'avatarEmoji' => (string) $user['avatarEmoji'],
            'avatarColor' => (string) $user['avatarColor'],
            'rating' => $rating,
            'comment' => $comment,
            'createdAt' => $now,
            'updatedAt' => $now,
        ]);
    }

    /** 拼饭：GET 列表，POST 用 action 区分 create / join / leave / cancel。 */
    public function meetups(Request $request, ResponseInterface $response): ResponseInterface
    {
        $store = new CommunityStore();

        if ($request->getMethod() === 'GET') {
            $items = array_map([$this, 'meetupPublic'], $store->meetups());
            usort($items, static fn (array $a, array $b): int => strcmp((string) $a['dateTime'], (string) $b['dateTime']));

            return Json::ok($response, ['status' => 'ok', 'data' => $items]);
        }

        $userId = $this->requireUserId('登录后才能发起或加入拼饭。');
        $currentUser = (new UserStore())->findById($userId);

        if ($currentUser === null) {
            AuthSession::logout();
            throw HttpException::unauthorized('登录状态已失效。');
        }

        $input = Input::json($request);
        $action = (string) ($input['action'] ?? '');

        if ($action === 'create') {
            return $this->createMeetup($response, $input, $currentUser, $userId, $store);
        }

        $meetupId = trim((string) ($input['id'] ?? ''));
        $meetup = $meetupId === '' ? null : $store->findMeetup($meetupId);

        if ($meetup === null) {
            throw HttpException::notFound('找不到这条拼饭邀请。');
        }

        $updated = match ($action) {
            'join' => $store->updateMeetup($meetupId, static function (array $item) use ($currentUser, $userId): ?array {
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

                $participants[] = self::meetupUserPayload($currentUser);
                $item['participants'] = $participants;

                return $item;
            }),
            'leave' => $store->updateMeetup($meetupId, static function (array $item) use ($userId): ?array {
                if (($item['hostId'] ?? '') === $userId) {
                    return null;
                }

                $item['participants'] = array_values(array_filter(
                    is_array($item['participants'] ?? null) ? $item['participants'] : [],
                    static fn (array $participant): bool => ($participant['id'] ?? '') !== $userId,
                ));

                return $item;
            }),
            'cancel' => $store->updateMeetup($meetupId, static function (array $item) use ($userId): ?array {
                if (($item['hostId'] ?? '') !== $userId) {
                    return null;
                }

                $item['status'] = 'cancelled';

                return $item;
            }),
            default => throw HttpException::unprocessable('不支持的拼饭操作。'),
        };

        if ($updated === null) {
            throw match ($action) {
                'join' => HttpException::conflict('这人已经满了，或者拼饭已结束。'),
                'leave' => HttpException::conflict('发起人不能直接退出，请取消这条邀请。'),
                default => HttpException::forbidden('只有发起人可以取消拼饭。'),
            };
        }

        return Json::ok($response, ['status' => 'ok', 'data' => $this->meetupPublic($updated)]);
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed> $currentUser
     */
    private function createMeetup(
        ResponseInterface $response,
        array $input,
        array $currentUser,
        string $userId,
        CommunityStore $store,
    ): ResponseInterface {
        $title = trim((string) ($input['title'] ?? ''));
        $place = trim((string) ($input['place'] ?? ''));
        $dateTime = trim((string) ($input['dateTime'] ?? ''));
        $maxPeople = (int) ($input['maxPeople'] ?? 4);
        $taste = trim((string) ($input['taste'] ?? ''));
        $note = trim((string) ($input['note'] ?? ''));
        $timestamp = strtotime($dateTime);
        $errors = [];

        if (Text::length($title) < 2 || Text::length($title) > 40) {
            $errors['title'] = '标题需为 2–40 个字符。';
        }

        if (Text::length($place) < 2 || Text::length($place) > 60) {
            $errors['place'] = '地点需为 2–60 个字符。';
        }

        if ($timestamp === false || $timestamp < time() - 300) {
            $errors['dateTime'] = '请选择未来的时间。';
        }

        if ($maxPeople < 2 || $maxPeople > 12) {
            $errors['maxPeople'] = '拼饭人数需在 2–12 人之间。';
        }

        if (Text::length($note) > 160) {
            $errors['note'] = '备注最多 160 个字符。';
        }

        if ($errors !== []) {
            throw HttpException::unprocessable('请检查拼饭信息。', ['errors' => $errors]);
        }

        $participant = self::meetupUserPayload($currentUser);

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
            'createdAt' => gmdate(DATE_ATOM),
        ];

        return Json::ok($response, ['status' => 'ok', 'data' => $this->meetupPublic($store->createMeetup($meetup))], 201);
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, string>
     */
    private static function meetupUserPayload(array $user): array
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
    private function meetupPublic(array $meetup): array
    {
        $participants = is_array($meetup['participants'] ?? null) ? array_values($meetup['participants']) : [];
        $meetup['participants'] = $participants;
        $meetup['participantCount'] = count($participants);
        $meetup['isPast'] = strtotime((string) ($meetup['dateTime'] ?? '')) < time();

        return $meetup;
    }

    private function requireUserId(string $message): string
    {
        AuthSession::start();
        $userId = AuthSession::userId();

        if ($userId === null) {
            throw HttpException::unauthorized($message);
        }

        return $userId;
    }
}
