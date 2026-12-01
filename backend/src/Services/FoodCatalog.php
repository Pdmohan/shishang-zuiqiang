<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * 只读的菜谱与食材目录，数据来自 backend/data 下的 JSON 文件。
 */
final class FoodCatalog
{
    private readonly string $dataDirectory;

    /** @var array<string, array<string, mixed>>|null 食材按 id 索引 */
    private ?array $ingredients = null;

    /** @var list<array<string, mixed>>|null 全部菜谱（完整结构） */
    private ?array $recipes = null;

    /** @var array{recipes: list<array<string, mixed>>, ingredients: list<array<string, mixed>>}|null */
    private ?array $categories = null;

    public function __construct(?string $dataDirectory = null)
    {
        $this->dataDirectory = $dataDirectory ?? dirname(__DIR__, 2) . '/data';
    }

    /**
     * @return array{recipes: list<array<string, mixed>>, ingredients: list<array<string, mixed>>}
     */
    public function categories(): array
    {
        if ($this->categories === null) {
            $data = $this->readJson('categories.json');
            $this->categories = [
                'recipes' => $data['recipes'] ?? [],
                'ingredients' => $data['ingredients'] ?? [],
            ];
        }

        return $this->categories;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function ingredients(?string $category = null): array
    {
        $list = array_values($this->ingredientIndex());

        if ($category !== null && $category !== '') {
            $list = array_values(array_filter($list, static fn (array $item): bool => $item['category'] === $category));
        }

        return $list;
    }

    /**
     * 返回食材详情，并附带使用该食材的菜谱（含该食材在菜谱中的角色）。
     *
     * @return array<string, mixed>|null
     */
    public function ingredient(string $id): ?array
    {
        $index = $this->ingredientIndex();

        if (!isset($index[$id])) {
            return null;
        }

        $recipes = [];

        foreach ($this->allRecipes() as $recipe) {
            foreach ($recipe['ingredients'] as $used) {
                if ($used['id'] === $id) {
                    $recipes[] = $this->summary($recipe) + ['role' => $used['role']];
                    break;
                }
            }
        }

        // 主料排在前面
        usort($recipes, static fn (array $a, array $b): int => ($a['role'] === 'main' ? 0 : 1) <=> ($b['role'] === 'main' ? 0 : 1));

        return $index[$id] + ['recipes' => $recipes];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function recipes(?string $category = null): array
    {
        $list = $this->allRecipes();

        if ($category !== null && $category !== '') {
            $list = array_values(array_filter($list, static fn (array $item): bool => $item['category'] === $category));
        }

        return array_map(fn (array $recipe): array => $this->summary($recipe), $list);
    }

    /**
     * 返回菜谱详情，食材附带名称与分类。
     *
     * @return array<string, mixed>|null
     */
    public function recipe(string $id): ?array
    {
        foreach ($this->allRecipes() as $recipe) {
            if ($recipe['id'] !== $id) {
                continue;
            }

            $categoryNames = array_column($this->categories()['recipes'], 'name', 'id');
            $recipe['categoryName'] = $categoryNames[$recipe['category']] ?? $recipe['category'];

            $index = $this->ingredientIndex();
            $recipe['ingredients'] = array_map(static function (array $used) use ($index): array {
                $ingredient = $index[$used['id']] ?? null;

                return [
                    'id' => $used['id'],
                    'name' => $ingredient['name'] ?? $used['id'],
                    'category' => $ingredient['category'] ?? null,
                    'amount' => $used['amount'],
                    'role' => $used['role'],
                ];
            }, $recipe['ingredients']);

            return $recipe;
        }

        return null;
    }

    /**
     * @param array<string, mixed> $recipe
     * @return array<string, mixed>
     */
    private function summary(array $recipe): array
    {
        return [
            'id' => $recipe['id'],
            'name' => $recipe['name'],
            'category' => $recipe['category'],
            'difficulty' => $recipe['difficulty'],
            'time' => $recipe['time'],
            'servings' => $recipe['servings'],
            'taste' => $recipe['taste'],
            'summary' => $recipe['summary'],
            'image' => $recipe['image'] ?? null,
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function ingredientIndex(): array
    {
        if ($this->ingredients === null) {
            $this->ingredients = [];

            foreach ($this->readJson('ingredients.json') as $item) {
                $this->ingredients[$item['id']] = $item;
            }
        }

        return $this->ingredients;
    }

    /**
     * 按分类顺序读取所有菜谱文件。
     *
     * @return list<array<string, mixed>>
     */
    private function allRecipes(): array
    {
        if ($this->recipes === null) {
            $order = array_flip(array_column($this->categories()['recipes'], 'id'));
            $recipes = [];

            foreach (glob($this->dataDirectory . '/recipes/*.json') ?: [] as $file) {
                foreach ($this->decode((string) file_get_contents($file)) as $recipe) {
                    $recipes[] = $recipe;
                }
            }

            usort($recipes, static fn (array $a, array $b): int => ($order[$a['category']] ?? PHP_INT_MAX) <=> ($order[$b['category']] ?? PHP_INT_MAX));
            $this->recipes = $recipes;
        }

        return $this->recipes;
    }

    /**
     * @return array<int|string, mixed>
     */
    private function readJson(string $file): array
    {
        $path = $this->dataDirectory . '/' . $file;

        if (!is_file($path)) {
            throw new RuntimeException("Missing data file: {$file}");
        }

        return $this->decode((string) file_get_contents($path));
    }

    /**
     * @return array<int|string, mixed>
     */
    private function decode(string $json): array
    {
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        return is_array($data) ? $data : [];
    }
}
