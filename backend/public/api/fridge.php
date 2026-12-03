<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/Http/JsonApi.php';
require_once dirname(__DIR__, 2) . '/src/Services/FoodRepository.php';

use App\Http\JsonApi;
use App\Services\FoodRepository;

JsonApi::bootstrap(['GET']);

$rawIds = trim((string) ($_GET['ids'] ?? ''));
$selected = $rawIds === ''
    ? []
    : array_values(array_unique(array_filter(array_map('trim', explode(',', $rawIds)))));

if ($selected === []) {
    JsonApi::send(200, [
        'status' => 'ok',
        'selected' => [],
        'data' => [],
    ]);
}

$repository = new FoodRepository();
$ingredientIndex = [];

foreach ($repository->ingredients() as $ingredient) {
    $ingredientIndex[(string) $ingredient['id']] = $ingredient;
}

$selectedMap = array_fill_keys($selected, true);
$results = [];

foreach ($repository->allRecipes() as $recipe) {
    $used = $recipe['ingredients'] ?? [];
    $matched = [];
    $missing = [];
    $matchedMain = 0;
    $missingMain = 0;

    foreach ($used as $item) {
        $id = (string) ($item['id'] ?? '');
        $role = (string) ($item['role'] ?? 'main');
        $publicItem = [
            'id' => $id,
            'name' => (string) ($ingredientIndex[$id]['name'] ?? $id),
            'amount' => (string) ($item['amount'] ?? ''),
            'role' => $role,
        ];

        if (isset($selectedMap[$id])) {
            $matched[] = $publicItem;
            if ($role === 'main') {
                $matchedMain++;
            }
        } else {
            $missing[] = $publicItem;
            if ($role === 'main') {
                $missingMain++;
            }
        }
    }

    if ($matched === []) {
        continue;
    }

    $total = max(1, count($used));
    $coverage = (int) round((count($matched) / $total) * 100);

    $results[] = [
        'id' => (string) $recipe['id'],
        'name' => (string) $recipe['name'],
        'category' => (string) $recipe['category'],
        'categoryName' => (string) ($recipe['categoryName'] ?? $recipe['category']),
        'difficulty' => (string) $recipe['difficulty'],
        'time' => (int) $recipe['time'],
        'servings' => (int) $recipe['servings'],
        'taste' => (string) $recipe['taste'],
        'summary' => (string) $recipe['summary'],
        'matched' => $matched,
        'missing' => $missing,
        'matchedCount' => count($matched),
        'totalCount' => $total,
        'coverage' => $coverage,
        'matchedMain' => $matchedMain,
        'missingMain' => $missingMain,
        'score' => $matchedMain * 4 + count($matched) - $missingMain * 3 - count($missing),
    ];
}

usort($results, static function (array $a, array $b): int {
    return [$a['missingMain'], -$a['coverage'], $a['time'], $a['name']]
        <=> [$b['missingMain'], -$b['coverage'], $b['time'], $b['name']];
});

JsonApi::send(200, [
    'status' => 'ok',
    'selected' => $selected,
    'data' => array_slice($results, 0, 36),
]);
