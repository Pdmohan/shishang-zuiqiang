<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\HttpException;
use App\Http\Input;
use App\Http\Json;
use App\Services\AuditStore;
use App\Services\FavoriteStore;
use App\Services\FoodRepository;
use App\Services\MenuPlanStore;
use App\Support\AdminGuard;
use App\Support\LocalLogger;
use App\Support\Text;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * 后台的菜谱与食材增删改。
 *
 * 每次写操作都落一条审计日志；改 id 时会同步菜谱里的食材引用。
 */
final class AdminRecipeController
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

    public function saveRecipe(Request $request, ResponseInterface $response): ResponseInterface
    {
        $repository = $this->repository;
        $input = Input::json($request, 65536);
        $id = trim((string) ($input['id'] ?? ''));
        $originalId = trim((string) ($input['originalId'] ?? ''));
        $name = trim((string) ($input['name'] ?? ''));
        $category = trim((string) ($input['category'] ?? ''));
        $difficulty = trim((string) ($input['difficulty'] ?? 'easy'));
        $taste = trim((string) ($input['taste'] ?? ''));
        $summary = trim((string) ($input['summary'] ?? ''));
        $time = (int) ($input['time'] ?? 0);
        $servings = (int) ($input['servings'] ?? 0);
        $errors = [];

        if (!preg_match('/^[a-z0-9-]{2,64}$/', $id)) {
            $errors['id'] = '菜谱 id 需为 2–64 位小写字母、数字或连字符。';
        }

        if ($name === '' || Text::length($name) > 40) {
            $errors['name'] = '菜名必填，且不超过 40 个字符。';
        }

        if (!in_array($category, array_column($repository->recipeCategories(), 'id'), true)) {
            $errors['category'] = '请选择有效的菜谱分类。';
        }

        if (!in_array($difficulty, ['easy', 'medium', 'hard'], true)) {
            $errors['difficulty'] = '难度取值无效。';
        }

        if ($taste === '') {
            $errors['taste'] = '请填写口味。';
        }

        if ($summary === '') {
            $errors['summary'] = '请填写简介。';
        }

        if ($time < 1 || $time > 600) {
            $errors['time'] = '耗时需在 1–600 分钟之间。';
        }

        if ($servings < 1 || $servings > 20) {
            $errors['servings'] = '人份需在 1–20 之间。';
        }

        $steps = AdminSupport::readStringList($input, 'steps');
        $tips = AdminSupport::readStringList($input, 'tips');
        $usedIngredients = AdminSupport::readIngredients($input);
        $ingredientIds = array_column($repository->ingredients(), 'id');

        if ($steps === []) {
            $errors['steps'] = '至少填写一个制作步骤。';
        }

        if ($usedIngredients === []) {
            $errors['ingredients'] = '至少填写一种食材。';
        }

        foreach ($usedIngredients as $used) {
            if (!in_array($used['id'], $ingredientIds, true)) {
                $errors['ingredients'] = '食材 id 不存在：' . $used['id'];
                break;
            }

            if ($used['amount'] === '') {
                $errors['ingredients'] = '请填写食材用量：' . $used['id'];
                break;
            }
        }

        if ($errors !== []) {
            throw HttpException::unprocessable('请检查表单内容。', ['errors' => $errors]);
        }

        $originalCategory = null;
        $beforeRecipe = null;

        if ($originalId !== '') {
            $existing = $repository->findRecipe($originalId);

            if ($existing === null) {
                throw HttpException::notFound('要修改的菜谱不存在。');
            }

            $beforeRecipe = $existing;
            $originalCategory = (string) $existing['category'];

            if ($originalId !== $id && $repository->findRecipe($id) !== null) {
                throw HttpException::conflict('新的菜谱 id 已被占用。');
            }

            if ($originalId !== $id) {
                $repository->removeRecipe($originalId, $originalCategory);
                $originalCategory = null;
            }
        } elseif ($repository->findRecipe($id) !== null) {
            throw HttpException::conflict('菜谱 id 已存在。');
        }

        $recipe = [
            'id' => $id,
            'name' => $name,
            'category' => $category,
            'difficulty' => $difficulty,
            'time' => $time,
            'servings' => $servings,
            'taste' => $taste,
            'summary' => $summary,
            'ingredients' => $usedIngredients,
            'steps' => $steps,
            'tips' => $tips,
        ];

        if (isset($input['image']) && is_string($input['image']) && trim($input['image']) !== '') {
            $recipe['image'] = trim($input['image']);
        }

        $repository->saveRecipe($recipe, $originalCategory);
        $this->logger->info('admin_recipe_save', ['id' => $id, 'username' => $this->user['username']]);

        $changed = $beforeRecipe === null
            ? []
            : AdminSupport::changedFields($beforeRecipe, $recipe, AdminSupport::RECIPE_LABELS);

        $this->audit->record(
            $this->user,
            $beforeRecipe === null ? 'recipe.create' : 'recipe.update',
            ['type' => 'recipe', 'id' => $id, 'name' => $name],
            $beforeRecipe === null
                ? sprintf('新增菜谱「%s」', $name)
                : sprintf('修改菜谱「%s」%s', $name, $changed === [] ? '（内容未变）' : '：' . implode('、', $changed)),
            $changed,
        );

        return Json::ok($response, ['status' => 'ok', 'data' => ['id' => $id], 'message' => '菜谱已保存。']);
    }

    public function deleteRecipe(Request $request, ResponseInterface $response): ResponseInterface
    {
        $input = Input::json($request);
        $id = trim((string) ($input['id'] ?? ''));

        if ($id === '') {
            throw HttpException::badRequest('缺少菜谱 id。');
        }

        $recipe = $this->repository->findRecipe($id);

        if ($recipe === null) {
            throw HttpException::notFound('菜谱不存在。');
        }

        $this->repository->removeRecipe($id, (string) $recipe['category']);
        $this->logger->info('admin_recipe_delete', ['id' => $id, 'username' => $this->user['username']]);

        // 菜谱没了，别人收藏与菜单里指向它的 id 也要清掉，
        // 否则后台统计会比用户实际看到的数量多。
        $favoriteHits = (new FavoriteStore())->removeFromAll($id);
        $menuHits = (new MenuPlanStore())->removeRecipeFromAll($id);

        $this->audit->record(
            $this->user,
            'recipe.delete',
            ['type' => 'recipe', 'id' => $id, 'name' => (string) $recipe['name']],
            sprintf(
                '删除菜谱「%s」%s',
                (string) $recipe['name'],
                $favoriteHits === 0 && $menuHits['users'] === 0
                    ? ''
                    : sprintf(
                        '（清理 %d 个账号的收藏、%d 个账号的菜单）',
                        $favoriteHits,
                        $menuHits['users'],
                    ),
            ),
        );

        return Json::ok($response, [
            'status' => 'ok',
            'message' => '菜谱已删除。',
            'data' => ['favoriteUsers' => $favoriteHits, 'menuUsers' => $menuHits['users']],
        ]);
    }

    public function saveIngredient(Request $request, ResponseInterface $response): ResponseInterface
    {
        $repository = $this->repository;
        $input = Input::json($request, 16384);
        $id = trim((string) ($input['id'] ?? ''));
        $originalId = trim((string) ($input['originalId'] ?? ''));
        $name = trim((string) ($input['name'] ?? ''));
        $category = trim((string) ($input['category'] ?? ''));
        $season = trim((string) ($input['season'] ?? ''));
        $storage = trim((string) ($input['storage'] ?? ''));
        $pick = trim((string) ($input['pick'] ?? ''));
        $errors = [];

        if (!preg_match('/^[a-z0-9-]{2,64}$/', $id)) {
            $errors['id'] = '食材 id 需为 2–64 位小写字母、数字或连字符。';
        }

        if ($name === '' || Text::length($name) > 30) {
            $errors['name'] = '食材名称必填，且不超过 30 个字符。';
        }

        if (!in_array($category, array_column($repository->ingredientCategories(), 'id'), true)) {
            $errors['category'] = '请选择有效的食材分类。';
        }

        if ($season === '' || $storage === '' || $pick === '') {
            $errors['detail'] = '当季、储存、挑选三项都需要填写。';
        }

        if ($errors !== []) {
            throw HttpException::unprocessable('请检查表单内容。', ['errors' => $errors]);
        }

        $beforeIngredient = null;

        if ($originalId !== '') {
            $existing = $repository->findIngredient($originalId);

            if ($existing === null) {
                throw HttpException::notFound('要修改的食材不存在。');
            }

            $beforeIngredient = $existing;

            if ($originalId !== $id) {
                $repository->removeIngredient($originalId);

                // 食材 id 变了，所有引用它的菜谱都要跟着改，否则前台会显示成裸 id。
                foreach ($repository->allRecipes() as $recipe) {
                    $changed = false;

                    foreach ($recipe['ingredients'] as $index => $used) {
                        if (($used['id'] ?? null) === $originalId) {
                            $recipe['ingredients'][$index]['id'] = $id;
                            $changed = true;
                        }
                    }

                    if ($changed) {
                        $repository->saveRecipe($recipe);
                    }
                }
            }
        } elseif ($repository->findIngredient($id) !== null) {
            throw HttpException::conflict('食材 id 已存在。');
        }

        $ingredient = [
            'id' => $id,
            'name' => $name,
            'category' => $category,
            'season' => $season,
            'storage' => $storage,
            'pick' => $pick,
        ];

        $repository->saveIngredient($ingredient);
        $this->logger->info('admin_ingredient_save', ['id' => $id, 'username' => $this->user['username']]);

        $changed = $beforeIngredient === null
            ? []
            : AdminSupport::changedFields($beforeIngredient, $ingredient, AdminSupport::INGREDIENT_LABELS);

        $this->audit->record(
            $this->user,
            $beforeIngredient === null ? 'ingredient.create' : 'ingredient.update',
            ['type' => 'ingredient', 'id' => $id, 'name' => $name],
            $beforeIngredient === null
                ? sprintf('新增食材「%s」', $name)
                : sprintf('修改食材「%s」%s', $name, $changed === [] ? '（内容未变）' : '：' . implode('、', $changed)),
            $changed,
        );

        return Json::ok($response, ['status' => 'ok', 'data' => ['id' => $id], 'message' => '食材已保存。']);
    }

    public function deleteIngredient(Request $request, ResponseInterface $response): ResponseInterface
    {
        $input = Input::json($request);
        $id = trim((string) ($input['id'] ?? ''));

        if ($id === '') {
            throw HttpException::badRequest('缺少食材 id。');
        }

        $used = $this->repository->recipesUsingIngredient($id);
        $removedIngredient = $this->repository->findIngredient($id);

        if ($used !== [] && !($input['force'] ?? false)) {
            throw HttpException::conflict(
                '该食材仍被 ' . count($used) . ' 道菜谱使用，请先调整菜谱。',
                ['usedBy' => $used],
            );
        }

        if (!$this->repository->removeIngredient($id)) {
            throw HttpException::notFound('食材不存在。');
        }

        $this->logger->info('admin_ingredient_delete', ['id' => $id, 'username' => $this->user['username']]);

        $name = (string) ($removedIngredient['name'] ?? $id);

        $this->audit->record(
            $this->user,
            'ingredient.delete',
            ['type' => 'ingredient', 'id' => $id, 'name' => $name],
            sprintf(
                '删除食材「%s」%s',
                $name,
                $used === [] ? '' : sprintf('（同时解除 %d 道菜谱的引用）', count($used)),
            ),
        );

        return Json::ok($response, ['status' => 'ok', 'message' => '食材已删除。']);
    }
}
