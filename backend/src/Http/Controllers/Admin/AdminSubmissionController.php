<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\HttpException;
use App\Http\Input;
use App\Http\Json;
use App\Services\AuditStore;
use App\Services\CommunityStore;
use App\Services\FoodRepository;
use App\Support\AdminGuard;
use App\Support\LocalLogger;
use App\Support\Text;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * 投稿审核：列表、收录、退回。
 *
 * 收录前会按当前食材库与分类表重新校验，
 * 同分类同名菜谱默认拦住，确认后才用 force 再收录一份。
 */
final class AdminSubmissionController
{
    private FoodRepository $repository;

    private LocalLogger $logger;

    private AuditStore $audit;

    /** @var array<string, mixed> */
    private array $user;

    public function __construct()
    {
        $this->user = AdminGuard::requireUser();
        $this->repository = new FoodRepository();
        $this->audit = new AuditStore();
        $this->logger = new LocalLogger(dirname(__DIR__, 4) . '/storage');
    }

    public function index(Request $request, ResponseInterface $response): ResponseInterface
    {
        $submissions = (new CommunityStore())->submissions();
        $pending = count(array_filter(
            $submissions,
            static fn (array $item): bool => ($item['status'] ?? '') === 'pending',
        ));

        return Json::ok($response, [
            'status' => 'ok',
            'pending' => $pending,
            'data' => $submissions,
        ]);
    }

    public function approve(Request $request, ResponseInterface $response): ResponseInterface
    {
        $input = Input::json($request);
        $id = trim((string) ($input['id'] ?? ''));
        $force = ($input['force'] ?? false) === true;
        $store = new CommunityStore();
        $submission = null;

        foreach ($store->submissions() as $item) {
            if (($item['id'] ?? '') === $id) {
                $submission = $item;
                break;
            }
        }

        if ($submission === null) {
            throw HttpException::notFound('投稿不存在。');
        }

        if (($submission['status'] ?? '') !== 'pending') {
            throw HttpException::conflict('这条投稿已经处理过了。');
        }

        $draft = is_array($submission['recipe'] ?? null) ? $submission['recipe'] : [];
        $prepared = AdminSupport::prepareSubmissionRecipe($draft, $this->repository);

        if ($prepared['errors'] !== []) {
            throw HttpException::unprocessable(
                '投稿内容与现在的食材/分类对不上，请退回让投稿人修正后再收录。',
                [
                    'errors' => $prepared['errors'],
                    'data' => ['droppedIngredients' => $prepared['dropped']],
                ],
            );
        }

        $recipe = $prepared['recipe'];

        // 同一分类里已有同名菜谱时默认拦住，避免同一个人反复提交同一道菜。
        if (!$force) {
            $duplicate = null;

            foreach ($this->repository->allRecipes() as $existing) {
                if (($existing['category'] ?? '') !== $recipe['category']) {
                    continue;
                }

                if (Text::length((string) ($existing['name'] ?? '')) === 0) {
                    continue;
                }

                if (trim((string) $existing['name']) === $recipe['name']) {
                    $duplicate = $existing;
                    break;
                }
            }

            if ($duplicate !== null) {
                throw HttpException::conflict(
                    sprintf(
                        '这个分类下已有同名菜谱「%s」（%s），确认要再收录一份吗？',
                        (string) $duplicate['name'],
                        (string) $duplicate['id'],
                    ),
                    ['data' => ['duplicateRecipeId' => (string) $duplicate['id']]],
                );
            }
        }

        $baseId = 'user-' . substr(sha1((string) $submission['id'] . $recipe['name']), 0, 10);
        $recipeId = $baseId;
        $suffix = 2;

        while ($this->repository->findRecipe($recipeId) !== null) {
            $recipeId = $baseId . '-' . $suffix;
            $suffix++;
        }

        $recipe['id'] = $recipeId;

        try {
            $this->repository->saveRecipe($recipe);
        } catch (\Throwable) {
            throw new HttpException(500, '菜谱写入失败，请检查数据。');
        }

        $reviewer = (string) ($this->user['displayName'] ?? $this->user['username'] ?? '');

        $store->updateSubmission($id, static function (array $item) use ($recipeId, $reviewer): array {
            $item['status'] = 'approved';
            $item['recipeId'] = $recipeId;
            $item['reviewNote'] = '';
            $item['reviewedBy'] = $reviewer;
            $item['updatedAt'] = gmdate(DATE_ATOM);

            return $item;
        });

        $this->logger->info('admin.submission.approved', ['submissionId' => $id, 'recipeId' => $recipeId]);

        $this->audit->record(
            $this->user,
            'submission.approve',
            ['type' => 'recipe', 'id' => $recipeId, 'name' => $recipe['name']],
            sprintf(
                '收录投稿「%s」（投稿人 %s），生成菜谱 %s',
                $recipe['name'],
                (string) ($submission['authorName'] ?? '未知'),
                $recipeId,
            ),
        );

        return Json::ok($response, [
            'status' => 'ok',
            'message' => '投稿已收录为菜谱。',
            'data' => ['recipeId' => $recipeId, 'droppedIngredients' => $prepared['dropped']],
        ]);
    }

    public function reject(Request $request, ResponseInterface $response): ResponseInterface
    {
        $input = Input::json($request);
        $id = trim((string) ($input['id'] ?? ''));
        $note = trim((string) ($input['note'] ?? ''));

        if ($id === '') {
            throw HttpException::badRequest('缺少投稿 id。');
        }

        $reviewer = (string) ($this->user['displayName'] ?? $this->user['username'] ?? '');

        $updated = (new CommunityStore())->updateSubmission($id, static function (array $item) use ($note, $reviewer): ?array {
            if (($item['status'] ?? '') !== 'pending') {
                return null;
            }

            $item['status'] = 'rejected';
            $item['reviewNote'] = $note !== '' ? $note : '内容还差一点，请补充后重新投稿。';
            $item['reviewedBy'] = $reviewer;
            $item['updatedAt'] = gmdate(DATE_ATOM);

            return $item;
        });

        if ($updated === null) {
            throw HttpException::conflict('投稿不存在或已经处理过了。');
        }

        $this->logger->info('admin.submission.rejected', ['submissionId' => $id]);

        $recipeName = (string) ($updated['recipe']['name'] ?? '');

        $this->audit->record(
            $this->user,
            'submission.reject',
            ['type' => 'submission', 'id' => $id, 'name' => $recipeName],
            sprintf('退回用户投稿「%s」', $recipeName),
        );

        return Json::ok($response, ['status' => 'ok', 'message' => '投稿已退回。']);
    }
}
