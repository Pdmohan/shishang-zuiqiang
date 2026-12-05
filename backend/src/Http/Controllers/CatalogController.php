<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\HttpException;
use App\Http\Input;
use App\Http\Json;
use App\Services\CommunityStore;
use App\Services\FavoriteStore;
use App\Services\FoodCatalog;
use App\Services\IngredientNutrition;
use App\Support\Database;
use App\Support\JsonFile;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * 浏览类接口：健康检查、食堂、菜谱、食材、排行榜、批量取菜谱。
 *
 * 全部只读，不涉及登录态。
 */
final class CatalogController
{
    private ?FoodCatalog $catalog = null;

    private function catalog(): FoodCatalog
    {
        return $this->catalog ??= new FoodCatalog();
    }

    public function health(Request $request, ResponseInterface $response): ResponseInterface
    {
        // 健康检查会被探活脚本与前端频繁调用，不写日志，避免把业务日志淹掉。
        $storage = dirname(__DIR__, 3) . '/storage';
        $writable = is_dir($storage) && is_writable($storage);
        $databaseReady = false;

        try {
            Database::connection()->query('SELECT 1');
            $databaseReady = true;
        } catch (\Throwable) {
            $databaseReady = false;
        }

        $healthy = $writable && $databaseReady;

        return Json::ok($response, [
            'status' => $healthy ? 'ok' : 'degraded',
            'service' => 'shishang-zuiqiang-api',
            'storage' => $writable ? 'writable' : 'unwritable',
            'database' => $databaseReady ? 'ok' : 'unavailable',
            'timestamp' => gmdate(DATE_ATOM),
        ], $healthy ? 200 : 503);
    }

    public function canteens(Request $request, ResponseInterface $response): ResponseInterface
    {
        $data = JsonFile::read(dirname(__DIR__, 3) . '/data/canteens.json');

        return Json::ok($response, [
            'status' => 'ok',
            'canteens' => $data['canteens'] ?? [],
            'data' => $data['windows'] ?? [],
        ]);
    }

    public function recipes(Request $request, ResponseInterface $response): ResponseInterface
    {
        $category = Input::query($request, 'category');

        return Json::ok($response, [
            'status' => 'ok',
            'categories' => $this->catalog()->categories()['recipes'],
            'data' => $this->catalog()->recipes($category === '' ? null : $category),
        ]);
    }

    public function recipe(Request $request, ResponseInterface $response): ResponseInterface
    {
        $id = Input::query($request, 'id');

        if ($id === '') {
            throw HttpException::badRequest('Missing recipe id.');
        }

        $recipe = $this->catalog()->recipe($id);

        if ($recipe === null) {
            throw HttpException::notFound('Recipe not found.');
        }

        return Json::ok($response, ['status' => 'ok', 'data' => $recipe]);
    }

    public function ingredients(Request $request, ResponseInterface $response): ResponseInterface
    {
        $category = Input::query($request, 'category');

        return Json::ok($response, [
            'status' => 'ok',
            'categories' => $this->catalog()->categories()['ingredients'],
            'data' => $this->catalog()->ingredients($category === '' ? null : $category),
        ]);
    }

    public function ingredient(Request $request, ResponseInterface $response): ResponseInterface
    {
        $id = Input::query($request, 'id');

        if ($id === '') {
            throw HttpException::badRequest('Missing ingredient id.');
        }

        $ingredient = $this->catalog()->ingredient($id);

        if ($ingredient === null) {
            throw HttpException::notFound('Ingredient not found.');
        }

        return Json::ok($response, ['status' => 'ok', 'data' => $ingredient]);
    }

    public function ingredientNutrition(Request $request, ResponseInterface $response): ResponseInterface
    {
        $name = Input::query($request, 'name');
        $code = Input::query($request, 'code');

        if ($name === '' && $code === '') {
            throw HttpException::badRequest('请提供食材名称或编码。');
        }

        try {
            $nutrition = (new IngredientNutrition())->lookup($name, $code);
        } catch (\Throwable $error) {
            throw new HttpException(502, $error->getMessage());
        }

        return Json::ok($response, [
            'status' => 'ok',
            'data' => $nutrition,
        ]);
    }

    /** 本周热度榜：收藏 5 分、评价 7 分、评分 2 分、浏览 0.25 分。 */
    public function rankings(Request $request, ResponseInterface $response): ResponseInterface
    {
        $catalog = $this->catalog();
        $recipes = $catalog->recipes();
        $categoryNames = array_column($catalog->categories()['recipes'], 'name', 'id');
        $favoriteCounts = (new FavoriteStore())->allCounts();

        $community = new CommunityStore();
        $reviewsByRecipe = $community->allReviews();
        $views = $community->recipeViews();
        $hasActivity = $favoriteCounts !== [] || $reviewsByRecipe !== [] || $views !== [];

        $reviews = [];

        foreach ($reviewsByRecipe as $recipeId => $list) {
            $ratings = array_map(static fn (array $review): int => (int) ($review['rating'] ?? 0), $list);
            $reviews[$recipeId] = [
                'count' => count($list),
                'average' => count($ratings) ? round(array_sum($ratings) / count($ratings), 1) : 0,
            ];
        }

        $weekSeed = gmdate('o-W');
        $ranked = [];

        foreach ($recipes as $recipe) {
            $id = (string) $recipe['id'];
            $favoriteCount = (int) ($favoriteCounts[$id] ?? 0);
            $review = $reviews[$id] ?? ['count' => 0, 'average' => 0];
            $viewCount = (int) ($views[$id] ?? 0);
            $score = $favoriteCount * 5 + $review['count'] * 7 + $review['average'] * 2 + $viewCount * 0.25;

            if (!$hasActivity) {
                // 冷启动阶段没有真实互动，用「菜谱 id + 本周」做稳定打散，避免榜单永远一样。
                $score = crc32($id . $weekSeed) % 1000;
            }

            $ranked[] = [
                'id' => $id,
                'name' => (string) $recipe['name'],
                'category' => (string) $recipe['category'],
                'categoryName' => (string) ($categoryNames[$recipe['category']] ?? $recipe['category']),
                'time' => (int) $recipe['time'],
                'servings' => (int) $recipe['servings'],
                'taste' => (string) $recipe['taste'],
                'summary' => (string) $recipe['summary'],
                'image' => (string) ($recipe['image'] ?? ''),
                'score' => round($score, 1),
                'favorites' => $favoriteCount,
                'reviews' => (int) $review['count'],
                'rating' => $review['average'],
                'views' => $viewCount,
            ];
        }

        usort($ranked, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return Json::ok($response, [
            'status' => 'ok',
            'fallback' => !$hasActivity,
            'data' => array_slice($ranked, 0, 8),
        ]);
    }

    /** 按 id 批量取菜谱，最多 24 条；找不到的直接跳过。 */
    public function recipeBatch(Request $request, ResponseInterface $response): ResponseInterface
    {
        $rawIds = Input::query($request, 'ids');
        $ids = $rawIds === ''
            ? []
            : array_slice(array_values(array_unique(array_filter(array_map('trim', explode(',', $rawIds))))), 0, 24);

        $recipes = [];

        foreach ($ids as $id) {
            $recipe = $this->catalog()->recipe($id);

            if ($recipe !== null) {
                $recipes[] = $recipe;
            }
        }

        return Json::ok($response, ['status' => 'ok', 'data' => $recipes]);
    }
}
