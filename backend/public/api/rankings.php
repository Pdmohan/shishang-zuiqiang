<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/Http/JsonApi.php';
require_once dirname(__DIR__, 2) . '/src/Services/CommunityStore.php';
require_once dirname(__DIR__, 2) . '/src/Services/FavoriteStore.php';
require_once dirname(__DIR__, 2) . '/src/Services/FoodCatalog.php';

use App\Http\JsonApi;
use App\Services\CommunityStore;
use App\Services\FavoriteStore;
use App\Services\FoodCatalog;

JsonApi::bootstrap(['GET']);

$catalog = new FoodCatalog();
$recipes = $catalog->recipes();
$categoryNames = array_column($catalog->categories()['recipes'], 'name', 'id');
$favoriteCounts = (new FavoriteStore())->allCounts();

$reviewsByRecipe = (new CommunityStore())->allReviews();
$reviews = [];
$views = (new CommunityStore())->recipeViews();
$hasActivity = $favoriteCounts !== [] || $reviewsByRecipe !== [] || $views !== [];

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
        'score' => round($score, 1),
        'favorites' => $favoriteCount,
        'reviews' => (int) $review['count'],
        'rating' => $review['average'],
        'views' => $viewCount,
    ];
}

usort($ranked, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

JsonApi::send(200, [
    'status' => 'ok',
    'fallback' => !$hasActivity,
    'data' => array_slice($ranked, 0, 8),
]);
