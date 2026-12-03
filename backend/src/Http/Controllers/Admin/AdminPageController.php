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
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * 后台的只读页面与数据体检：概览、菜谱/食材列表、单条详情、体检、操作日志、清理失效引用。
 */
final class AdminPageController
{
    private FoodRepository $repository;

    private AuditStore $audit;

    /** @var array<string, mixed> */
    private array $user;

    public function __construct()
    {
        $this->user = AdminGuard::requireUser();
        $this->repository = new FoodRepository();
        $this->audit = new AuditStore();
    }

    public function overview(Request $request, ResponseInterface $response): ResponseInterface
    {
        $repository = $this->repository;
        $recipes = $repository->allRecipes();
        $ingredients = $repository->ingredients();
        $audit = $repository->audit();
        $perCategory = [];

        foreach ($repository->recipeCategories() as $category) {
            $perCategory[] = [
                'id' => (string) $category['id'],
                'name' => (string) $category['name'],
                'count' => count($repository->recipesInCategory((string) $category['id'])),
            ];
        }

        $ingredientPerCategory = [];

        foreach ($repository->ingredientCategories() as $category) {
            $ingredientPerCategory[] = [
                'id' => (string) $category['id'],
                'name' => (string) $category['name'],
                'count' => count(array_filter(
                    $ingredients,
                    static fn (array $item): bool => ($item['category'] ?? '') === $category['id'],
                )),
            ];
        }

        return Json::ok($response, [
            'status' => 'ok',
            'data' => [
                'recipes' => count($recipes),
                'ingredients' => count($ingredients),
                'categories' => count($repository->recipeCategories()),
                'ingredientCategories' => count($repository->ingredientCategories()),
                'issues' => count($audit['issues']),
                'auditOk' => $audit['ok'],
                'recipesPerCategory' => $perCategory,
                'ingredientsPerCategory' => $ingredientPerCategory,
                'adminRestricted' => AdminGuard::isRestricted(),
                'todayActions' => $this->audit->todayCount(),
                'user' => $this->user,
            ],
        ]);
    }

    public function recipes(Request $request, ResponseInterface $response): ResponseInterface
    {
        $keyword = Input::query($request, 'keyword');
        $category = Input::query($request, 'category');
        $list = [];

        foreach ($this->repository->allRecipes() as $recipe) {
            if ($category !== '' && ($recipe['category'] ?? '') !== $category) {
                continue;
            }

            if ($keyword !== '') {
                $haystack = implode(' ', [
                    (string) ($recipe['name'] ?? ''),
                    (string) ($recipe['taste'] ?? ''),
                    (string) ($recipe['summary'] ?? ''),
                    (string) ($recipe['id'] ?? ''),
                ]);

                if (stripos($haystack, $keyword) === false) {
                    continue;
                }
            }

            $list[] = [
                'id' => $recipe['id'] ?? '',
                'name' => $recipe['name'] ?? '',
                'category' => $recipe['category'] ?? '',
                'categoryName' => $recipe['categoryName'] ?? '',
                'difficulty' => $recipe['difficulty'] ?? 'easy',
                'time' => $recipe['time'] ?? 0,
                'servings' => $recipe['servings'] ?? 0,
                'taste' => $recipe['taste'] ?? '',
                'summary' => $recipe['summary'] ?? '',
                'ingredientCount' => count($recipe['ingredients'] ?? []),
                'stepCount' => count($recipe['steps'] ?? []),
            ];
        }

        return Json::ok($response, [
            'status' => 'ok',
            'categories' => $this->repository->recipeCategories(),
            'data' => $list,
        ]);
    }

    public function recipe(Request $request, ResponseInterface $response): ResponseInterface
    {
        $id = Input::query($request, 'id');

        if ($id === '') {
            throw HttpException::badRequest('缺少菜谱 id。');
        }

        $recipe = $this->repository->findRecipe($id);

        if ($recipe === null) {
            throw HttpException::notFound('菜谱不存在。');
        }

        return Json::ok($response, [
            'status' => 'ok',
            'data' => $recipe,
            'categories' => $this->repository->recipeCategories(),
            'ingredientCategories' => $this->repository->ingredientCategories(),
            'ingredients' => array_map(
                static fn (array $item): array => [
                    'id' => $item['id'],
                    'name' => $item['name'],
                    'category' => $item['category'],
                ],
                $this->repository->ingredients(),
            ),
        ]);
    }

    public function ingredients(Request $request, ResponseInterface $response): ResponseInterface
    {
        $keyword = Input::query($request, 'keyword');
        $category = Input::query($request, 'category');
        $list = [];

        foreach ($this->repository->ingredients() as $item) {
            if ($category !== '' && ($item['category'] ?? '') !== $category) {
                continue;
            }

            if ($keyword !== '') {
                $haystack = implode(' ', [
                    (string) ($item['name'] ?? ''),
                    (string) ($item['id'] ?? ''),
                    (string) ($item['season'] ?? ''),
                    (string) ($item['pick'] ?? ''),
                ]);

                if (stripos($haystack, $keyword) === false) {
                    continue;
                }
            }

            $item['usedBy'] = count($this->repository->recipesUsingIngredient((string) $item['id']));
            $list[] = $item;
        }

        return Json::ok($response, [
            'status' => 'ok',
            'categories' => $this->repository->ingredientCategories(),
            'data' => $list,
        ]);
    }

    public function ingredient(Request $request, ResponseInterface $response): ResponseInterface
    {
        $id = Input::query($request, 'id');

        if ($id === '') {
            throw HttpException::badRequest('缺少食材 id。');
        }

        $ingredient = $this->repository->findIngredient($id);

        if ($ingredient === null) {
            throw HttpException::notFound('食材不存在。');
        }

        return Json::ok($response, [
            'status' => 'ok',
            'data' => $ingredient,
            'categories' => $this->repository->ingredientCategories(),
            'usedBy' => $this->repository->recipesUsingIngredient($id),
        ]);
    }

    public function audit(Request $request, ResponseInterface $response): ResponseInterface
    {
        return Json::ok($response, ['status' => 'ok', 'data' => $this->repository->audit()]);
    }

    /** 批量清理收藏与菜单里指向已删除菜谱的残留。 */
    public function cleanup(Request $request, ResponseInterface $response): ResponseInterface
    {
        $favoriteResult = (new FavoriteStore())->pruneInvalid();
        $menuResult = (new MenuPlanStore())->pruneInvalid();
        $totalRemoved = $favoriteResult['items'] + $menuResult['items'];

        $this->audit->record(
            $this->user,
            'system.cleanup',
            ['type' => 'system', 'id' => '', 'name' => '数据清理'],
            sprintf(
                '清理失效引用：收藏 %d 条、菜单 %d 道菜%s',
                $favoriteResult['items'],
                $menuResult['items'],
                $totalRemoved === 0 ? '（没有发现残留）' : '',
            ),
        );

        return Json::ok($response, [
            'status' => 'ok',
            'message' => $totalRemoved === 0 ? '没有发现失效引用。' : sprintf('已清理 %d 条失效引用。', $totalRemoved),
            'data' => ['favorites' => $favoriteResult, 'menus' => $menuResult],
        ]);
    }

    public function auditLog(Request $request, ResponseInterface $response): ResponseInterface
    {
        $page = $this->audit->query([
            'category' => Input::query($request, 'category'),
            'keyword' => Input::query($request, 'keyword'),
            'actor' => Input::query($request, 'actor'),
            'days' => (int) (Input::query($request, 'days') ?: 0),
        ], (int) (Input::query($request, 'limit') ?: 40), (int) (Input::query($request, 'offset') ?: 0));

        return Json::ok($response, [
            'status' => 'ok',
            'data' => $page,
            'categories' => AuditStore::categoryLabels(),
        ]);
    }
}
