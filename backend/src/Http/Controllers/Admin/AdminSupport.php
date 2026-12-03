<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Services\FoodRepository;
use App\Services\UploadService;
use App\Support\Text;

/**
 * 后台共用的表单清洗与校验。
 *
 * 这几个方法原先散落在 admin.php 顶部，现在集中在这里，
 * 供菜谱、食材、投稿收录三处复用。
 */
final class AdminSupport
{
    public const RECIPE_LABELS = [
        'name' => '菜名',
        'category' => '分类',
        'difficulty' => '难度',
        'taste' => '口味',
        'summary' => '简介',
        'time' => '耗时',
        'servings' => '人份',
        'ingredients' => '食材',
        'steps' => '步骤',
        'tips' => '小贴士',
        'image' => '封面',
    ];

    public const INGREDIENT_LABELS = [
        'name' => '名称',
        'category' => '分类',
        'season' => '当季',
        'storage' => '储存',
        'pick' => '挑选',
    ];

    /**
     * 读取「一行一条」的文本列表，也接受数组。
     *
     * @param array<string, mixed> $input
     * @return list<string>
     */
    public static function readStringList(array $input, string $key): array
    {
        $value = $input[$key] ?? [];

        if (is_string($value)) {
            $value = preg_split('/\r\n|\r|\n/', $value) ?: [];
        }

        if (!is_array($value)) {
            return [];
        }

        $list = [];

        foreach ($value as $item) {
            if (!is_scalar($item)) {
                continue;
            }

            $text = trim((string) $item);

            if ($text !== '') {
                $list[] = $text;
            }
        }

        return $list;
    }

    /**
     * @param array<string, mixed> $input
     * @return list<array{id: string, amount: string, role: string}>
     */
    public static function readIngredients(array $input): array
    {
        $rows = $input['ingredients'] ?? [];

        if (!is_array($rows)) {
            return [];
        }

        $list = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $id = trim((string) ($row['id'] ?? ''));

            if ($id === '') {
                continue;
            }

            $role = (string) ($row['role'] ?? 'main');

            $list[] = [
                'id' => $id,
                'amount' => trim((string) ($row['amount'] ?? '')),
                'role' => $role === 'seasoning' ? 'seasoning' : 'main',
            ];
        }

        return $list;
    }

    /**
     * 收录投稿前，按「现在的」食材库与分类表重新校验草稿。
     *
     * 投稿可能是几天前提交的：期间分类被删、食材下架都可能发生，
     * 直接写进菜谱库会生成一条前台显示不全的菜。这里宁可拦住并提示，
     * 也不把坏数据写进 data/。
     *
     * @param array<string, mixed> $draft
     * @return array{errors: array<string, string>, recipe: array<string, mixed>, dropped: list<string>}
     */
    public static function prepareSubmissionRecipe(array $draft, FoodRepository $repository): array
    {
        $errors = [];
        $dropped = [];

        $name = trim((string) ($draft['name'] ?? ''));
        $category = trim((string) ($draft['category'] ?? ''));
        $difficulty = trim((string) ($draft['difficulty'] ?? 'easy'));
        $taste = trim((string) ($draft['taste'] ?? ''));
        $summary = trim((string) ($draft['summary'] ?? ''));
        $time = (int) ($draft['time'] ?? 0);
        $servings = (int) ($draft['servings'] ?? 1);

        if (Text::length($name) < 2 || Text::length($name) > 40) {
            $errors['name'] = '菜名需为 2–40 个字符。';
        }

        if (!in_array($category, array_column($repository->recipeCategories(), 'id'), true)) {
            $errors['category'] = '投稿选的分类已经被删除，请退回让投稿人重新选择。';
        }

        if (!in_array($difficulty, ['easy', 'medium', 'hard'], true)) {
            $errors['difficulty'] = '难度不是 easy / medium / hard。';
        }

        if ($time < 5 || $time > 480) {
            $errors['time'] = '耗时需在 5–480 分钟之间。';
        }

        if ($servings < 1 || $servings > 20) {
            $errors['servings'] = '份量需在 1–20 人份之间。';
        }

        if (Text::length($summary) < 5 || Text::length($summary) > 200) {
            $errors['summary'] = '简介需为 5–200 个字符。';
        }

        $ingredients = [];

        foreach (is_array($draft['ingredients'] ?? null) ? $draft['ingredients'] : [] as $row) {
            if (!is_array($row)) {
                continue;
            }

            $ingredientId = trim((string) ($row['id'] ?? ''));

            if ($ingredientId === '') {
                continue;
            }

            if ($repository->findIngredient($ingredientId) === null) {
                $dropped[] = $ingredientId;
                continue;
            }

            $ingredients[] = [
                'id' => $ingredientId,
                'amount' => trim((string) ($row['amount'] ?? '')),
                'role' => ((string) ($row['role'] ?? 'main')) === 'seasoning' ? 'seasoning' : 'main',
            ];
        }

        if (count($ingredients) < 2) {
            $errors['ingredients'] = $dropped !== []
                ? sprintf('有 %d 种食材已从食材库删除，剩下的不足两种。', count($dropped))
                : '至少需要两种有效食材。';
        }

        $steps = [];

        foreach (is_array($draft['steps'] ?? null) ? $draft['steps'] : [] as $step) {
            $text = trim((string) (is_scalar($step) ? $step : ''));

            if ($text !== '' && Text::length($text) <= 240) {
                $steps[] = $text;
            }
        }

        $steps = array_slice($steps, 0, 30);

        if (count($steps) < 2) {
            $errors['steps'] = '至少需要两个有效步骤。';
        }

        $tips = [];

        foreach (is_array($draft['tips'] ?? null) ? $draft['tips'] : [] as $tip) {
            $text = trim((string) (is_scalar($tip) ? $tip : ''));

            if ($text !== '' && Text::length($text) <= 160) {
                $tips[] = $text;
            }
        }

        // 配图可能在上传后被清理掉，这种情况只丢图、不阻断收录。
        $image = trim((string) ($draft['image'] ?? ''));

        if ($image !== '' && (new UploadService())->locate($image) === null) {
            $image = '';
        }

        return [
            'errors' => $errors,
            'dropped' => $dropped,
            'recipe' => [
                'name' => $name,
                'category' => $category,
                'difficulty' => $difficulty,
                'time' => $time,
                'servings' => $servings,
                'taste' => $taste,
                'summary' => $summary,
                'image' => $image,
                'ingredients' => $ingredients,
                'steps' => $steps,
                'tips' => array_slice($tips, 0, 10),
            ],
        ];
    }

    /**
     * 对比保存前后的字段，返回变化字段的中文标签，供操作日志记录。
     *
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     * @param array<string, string> $labels
     * @return list<string>
     */
    public static function changedFields(array $before, array $after, array $labels): array
    {
        $changed = [];

        foreach ($labels as $key => $label) {
            $left = $before[$key] ?? null;
            $right = $after[$key] ?? null;

            if (is_array($left) || is_array($right)) {
                if (json_encode($left, JSON_UNESCAPED_UNICODE) !== json_encode($right, JSON_UNESCAPED_UNICODE)) {
                    $changed[] = $label;
                }

                continue;
            }

            if ((string) $left !== (string) $right) {
                $changed[] = $label;
            }
        }

        return $changed;
    }
}
