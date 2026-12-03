<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Input;
use App\Http\Json;
use App\Services\FoodRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * 「冰箱里有什么」：按选中的食材反查能做的菜，按缺口与覆盖率排序。
 *
 * 纯只读，最多返回 36 条。
 */
final class FridgeController
{
    public function show(Request $request, ResponseInterface $response): ResponseInterface
    {
        $rawIds = Input::query($request, 'ids');
        $selected = $rawIds === ''
            ? []
            : array_values(array_unique(array_filter(array_map('trim', explode(',', $rawIds)))));

        if ($selected === []) {
            return Json::ok($response, ['status' => 'ok', 'selected' => [], 'data' => []]);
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
                'coverage' => (int) round((count($matched) / $total) * 100),
                'matchedMain' => $matchedMain,
                'missingMain' => $missingMain,
                'score' => $matchedMain * 4 + count($matched) - $missingMain * 3 - count($missing),
            ];
        }

        usort($results, static fn (array $a, array $b): int => [$a['missingMain'], -$a['coverage'], $a['time'], $a['name']]
            <=> [$b['missingMain'], -$b['coverage'], $b['time'], $b['name']]);

        return Json::ok($response, [
            'status' => 'ok',
            'selected' => $selected,
            'data' => array_slice($results, 0, 36),
        ]);
    }
}
