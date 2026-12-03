<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\JsonFile;
use RuntimeException;

// 项目未引入 Composer 自动加载，入口文件是手动 require 的。
// 这里显式引入依赖，避免新入口忘记加载导致类找不到。
require_once dirname(__DIR__) . '/Support/JsonFile.php';

/**
 * 菜谱与食材数据的可写目录，供后台管理使用。
 *
 * 与只读的 FoodCatalog 分开，避免前台读取路径受写入逻辑影响：
 * - 菜谱按分类分文件存放（data/recipes/{category}.json）
 * - 食材集中在 data/ingredients.json
 * - 分类定义在 data/categories.json
 */
final class FoodRepository
{
    /**
     * 数据文件统一使用 LF 换行。
     * Windows 下 PHP_EOL 是 CRLF，直接使用会产生整份文件的换行差异。
     */
    private const EOL = "\n";

    private readonly string $dataDirectory;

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
            $data = JsonFile::read($this->dataDirectory . '/categories.json');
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
    public function recipeCategories(): array
    {
        return $this->categories()['recipes'];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function ingredientCategories(): array
    {
        return $this->categories()['ingredients'];
    }

    public function recipeFile(string $categoryId): string
    {
        return $this->dataDirectory . '/recipes/' . $categoryId . '.json';
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function recipesInCategory(string $categoryId): array
    {
        return array_values(JsonFile::read($this->recipeFile($categoryId)));
    }

    /**
     * 按分类顺序返回全部菜谱，附带 categoryName。
     *
     * @return list<array<string, mixed>>
     */
    public function allRecipes(): array
    {
        $names = array_column($this->recipeCategories(), 'name', 'id');
        $list = [];

        foreach ($this->recipeCategories() as $category) {
            foreach ($this->recipesInCategory((string) $category['id']) as $recipe) {
                $recipe['categoryName'] = $names[$recipe['category']] ?? $recipe['category'];
                $list[] = $recipe;
            }
        }

        return $list;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findRecipe(string $id): ?array
    {
        foreach ($this->allRecipes() as $recipe) {
            if (($recipe['id'] ?? null) === $id) {
                return $recipe;
            }
        }

        return null;
    }

    /**
     * 新增或更新菜谱。若分类改变，会从原分类文件中移除。
     *
     * @param array<string, mixed> $recipe
     */
    public function saveRecipe(array $recipe, ?string $originalCategory = null): void
    {
        $category = (string) $recipe['category'];
        $id = (string) $recipe['id'];

        if ($originalCategory !== null && $originalCategory !== '' && $originalCategory !== $category) {
            // 必须真正写回原分类文件，否则换分类后旧文件会残留同 id 的副本。
            $this->removeRecipe($id, $originalCategory);
        }

        // 读—改—写放在同一把排他锁里，否则两人同时保存会丢掉一条。
        JsonFile::update($this->recipeFile($category), function (array $list) use ($recipe, $id): string {
            $replaced = false;

            foreach ($list as $index => $item) {
                if (($item['id'] ?? null) === $id) {
                    $list[$index] = $recipe;
                    $replaced = true;
                    break;
                }
            }

            if (!$replaced) {
                $list[] = $recipe;
            }

            return $this->encode(array_values($list));
        });
    }

    public function removeRecipe(string $id, string $category, bool $write = true): bool
    {
        $removed = false;

        JsonFile::update($this->recipeFile($category), function (array $list) use ($id, $write, &$removed): ?string {
            $filtered = array_values(array_filter(
                $list,
                static fn (array $item): bool => ($item['id'] ?? null) !== $id,
            ));

            if (count($filtered) === count($list)) {
                return null;
            }

            $removed = true;

            if (!$write) {
                return null;
            }

            return $this->encode($filtered);
        });

        return $removed;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function ingredients(): array
    {
        return array_values(JsonFile::read($this->dataDirectory . '/ingredients.json'));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findIngredient(string $id): ?array
    {
        foreach ($this->ingredients() as $item) {
            if (($item['id'] ?? null) === $id) {
                return $item;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $ingredient
     */
    public function saveIngredient(array $ingredient): void
    {
        $id = (string) $ingredient['id'];

        JsonFile::update($this->ingredientsFile(), function (array $list) use ($ingredient, $id): string {
            $replaced = false;

            foreach ($list as $index => $item) {
                if (($item['id'] ?? null) === $id) {
                    $list[$index] = $ingredient;
                    $replaced = true;
                    break;
                }
            }

            if (!$replaced) {
                $list[] = $ingredient;
            }

            // 保持原有顺序：新增的追加到末尾，不重排已有数据，
            // 否则每次保存都会产生整份文件的假 diff。
            return $this->encodeIngredients(array_values($list));
        });
    }

    public function removeIngredient(string $id): bool
    {
        $removed = false;

        JsonFile::update($this->ingredientsFile(), function (array $list) use ($id, &$removed): ?string {
            $filtered = array_values(array_filter(
                $list,
                static fn (array $item): bool => ($item['id'] ?? null) !== $id,
            ));

            if (count($filtered) === count($list)) {
                return null;
            }

            $removed = true;

            return $this->encodeIngredients($filtered);
        });

        return $removed;
    }

    public function ingredientsFile(): string
    {
        return $this->dataDirectory . '/ingredients.json';
    }

    public function dataDirectory(): string
    {
        return $this->dataDirectory;
    }

    /**
     * 哪些菜谱引用了该食材，用于删除前的影响提示。
     *
     * @return list<array{id: string, name: string, amount: string, role: string}>
     */
    public function recipesUsingIngredient(string $ingredientId): array
    {
        $hits = [];

        foreach ($this->allRecipes() as $recipe) {
            foreach ($recipe['ingredients'] ?? [] as $used) {
                if (($used['id'] ?? null) === $ingredientId) {
                    $hits[] = [
                        'id' => (string) $recipe['id'],
                        'name' => (string) $recipe['name'],
                        'amount' => (string) ($used['amount'] ?? ''),
                        'role' => (string) ($used['role'] ?? 'main'),
                    ];
                    break;
                }
            }
        }

        return $hits;
    }

    /**
     * 校验整个目录的数据一致性，供后台「体检」使用。
     *
     * @return array{ok: bool, issues: list<array{level: string, message: string, target: string}>}
     */
    public function audit(): array
    {
        $issues = [];
        $ingredientIds = array_column($this->ingredients(), 'id');
        $ingredientIndex = array_flip($ingredientIds);
        $recipeCategories = array_column($this->recipeCategories(), 'id');
        $recipeIds = [];

        foreach ($this->allRecipes() as $recipe) {
            $id = (string) ($recipe['id'] ?? '');

            if ($id === '') {
                $issues[] = ['level' => 'error', 'message' => '存在缺少 id 的菜谱', 'target' => 'recipes'];
                continue;
            }

            if (isset($recipeIds[$id])) {
                $issues[] = ['level' => 'error', 'message' => '菜谱 id 重复：' . $id, 'target' => $id];
            }
            $recipeIds[$id] = true;

            if (!in_array($recipe['category'] ?? '', $recipeCategories, true)) {
                $issues[] = ['level' => 'error', 'message' => '菜谱分类不存在：' . ($recipe['category'] ?? ''), 'target' => $id];
            }

            if (($recipe['steps'] ?? []) === []) {
                $issues[] = ['level' => 'warn', 'message' => '菜谱没有制作步骤：' . ($recipe['name'] ?? $id), 'target' => $id];
            }

            if (($recipe['ingredients'] ?? []) === []) {
                $issues[] = ['level' => 'warn', 'message' => '菜谱没有食材：' . ($recipe['name'] ?? $id), 'target' => $id];
            }

            foreach ($recipe['ingredients'] ?? [] as $used) {
                if (!isset($ingredientIndex[(string) ($used['id'] ?? '')])) {
                    $issues[] = [
                        'level' => 'error',
                        'message' => sprintf('菜谱「%s」引用了不存在的食材：%s', $recipe['name'] ?? $id, $used['id'] ?? ''),
                        'target' => $id,
                    ];
                }
            }
        }

        return ['ok' => $issues === [], 'issues' => $issues];
    }

    /**
     * 菜谱文件保持仓库原有排版：
     * - 字段 2 空格缩进
     * - 每条食材一行内联
     * - 步骤逐行缩进
     * - 小贴士较短时合并成一行
     *
     * @param list<array<string, mixed>> $list
     */
    private function encode(array $list): string
    {
        if ($list === []) {
            return '[]' . self::EOL;
        }

        $blocks = array_map(fn (array $recipe): string => $this->encodeRecipe($recipe), array_values($list));

        return '[' . self::EOL . implode(',' . self::EOL, $blocks) . self::EOL . ']' . self::EOL;
    }

    /**
     * @param array<string, mixed> $recipe
     */
    private function encodeRecipe(array $recipe): string
    {
        $lines = [
            '  {',
            '    "id": ' . $this->inlineJsonString((string) $recipe['id']) . ',',
            '    "name": ' . $this->inlineJsonString((string) $recipe['name']) . ',',
            '    "category": ' . $this->inlineJsonString((string) $recipe['category']) . ',',
            '    "difficulty": ' . $this->inlineJsonString((string) $recipe['difficulty']) . ',',
            '    "time": ' . (int) $recipe['time'] . ',',
            '    "servings": ' . (int) $recipe['servings'] . ',',
            '    "taste": ' . $this->inlineJsonString((string) $recipe['taste']) . ',',
            '    "summary": ' . $this->inlineJsonString((string) $recipe['summary']) . ',',
        ];

        $ingredients = array_values($recipe['ingredients'] ?? []);

        if ($ingredients === []) {
            $lines[] = '    "ingredients": [],';
        } else {
            $lines[] = '    "ingredients": [';
            $rows = array_map(
                fn (array $row): string => '      ' . $this->inlineJson([
                    'id' => (string) ($row['id'] ?? ''),
                    'amount' => (string) ($row['amount'] ?? ''),
                    'role' => (string) ($row['role'] ?? 'main'),
                ]),
                $ingredients,
            );
            $lines[] = implode(',' . self::EOL, $rows);
            $lines[] = '    ],';
        }

        $steps = array_values($recipe['steps'] ?? []);

        if ($steps === []) {
            $lines[] = '    "steps": [],';
        } else {
            $lines[] = '    "steps": [';
            $stepRows = array_map(
                fn (string $step): string => '      ' . $this->inlineJsonString($step),
                array_map(static fn ($step): string => (string) $step, $steps),
            );
            $lines[] = implode(',' . self::EOL, $stepRows);
            $lines[] = '    ],';
        }

        $tips = array_values($recipe['tips'] ?? []);
        // 与仓库一致：tips 用一行表示，元素之间是 ", " 而不是 ","
        $tipsJson = '[' . implode(', ', array_map(
            fn ($tip): string => $this->inlineJsonString((string) $tip),
            $tips,
        )) . ']';
        $lines[] = '    "tips": ' . $tipsJson;

        if (isset($recipe['image']) && is_string($recipe['image']) && $recipe['image'] !== '') {
            $lines[count($lines) - 1] .= ',';
            $lines[] = '    "image": ' . $this->inlineJsonString($recipe['image']);
        }

        $lines[] = '  }';

        return implode(self::EOL, $lines);
    }

    /**
     * 食材文件使用「一条食材一行」的紧凑格式，保持原有风格不产生大范围 diff。
     *
     * @param list<array<string, mixed>> $list
     */
    private function encodeIngredients(array $list): string
    {
        if ($list === []) {
            return '[]' . self::EOL;
        }

        $lines = [];

        foreach ($list as $item) {
            $lines[] = '  ' . $this->inlineJson($item);
        }

        return '[' . self::EOL . implode(',' . self::EOL, $lines) . self::EOL . ']' . self::EOL;
    }

    /**
     * 把单条记录编码成一行 JSON，字段间用 ", " 分隔，与手工整理的风格一致。
     *
     * @param array<string, mixed> $item
     */
    private function inlineJson(array $item): string
    {
        $parts = [];

        foreach ($item as $key => $value) {
            $parts[] = $this->inlineJsonString((string) $key) . ': ' . (
                is_string($value)
                    ? $this->inlineJsonString($value)
                    : (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            );
        }

        return '{ ' . implode(', ', $parts) . ' }';
    }

    private function inlineJsonString(string $value): string
    {
        return (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
