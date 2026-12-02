<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/Http/JsonApi.php';
require_once dirname(__DIR__, 2) . '/src/Services/FoodRepository.php';
require_once dirname(__DIR__, 2) . '/src/Services/UserStore.php';
require_once dirname(__DIR__, 2) . '/src/Support/AuthSession.php';
require_once dirname(__DIR__, 2) . '/src/Support/LocalLogger.php';
require_once dirname(__DIR__, 2) . '/src/Support/AdminAuth.php';

use App\Http\JsonApi;
use App\Services\FoodRepository;
use App\Support\AdminAuth;
use App\Support\LocalLogger;

JsonApi::bootstrap(['GET', 'POST']);

$user = AdminAuth::requireUser();
$repository = new FoodRepository();
$logger = new LocalLogger(dirname(__DIR__, 2) . '/storage');
$action = isset($_GET['action']) ? trim((string) $_GET['action']) : '';

// 写操作只接受 POST，避免用 GET 触发数据修改。
$writeActions = ['recipe-save', 'recipe-delete', 'ingredient-save', 'ingredient-delete'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (in_array($action, $writeActions, true) && $method !== 'POST') {
    header('Allow: POST, OPTIONS');
    JsonApi::send(405, ['status' => 'error', 'message' => '该操作只接受 POST 请求。']);
}

/**
 * @param array<string, mixed> $input
 * @return list<string>
 */
function admin_read_string_list(array $input, string $key): array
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
function admin_read_ingredients(array $input): array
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

switch ($action) {
    case 'overview':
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

        JsonApi::send(200, [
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
                'adminRestricted' => AdminAuth::isRestricted(),
                'user' => $user,
            ],
        ]);

    case 'recipes':
        $keyword = trim((string) ($_GET['keyword'] ?? ''));
        $category = trim((string) ($_GET['category'] ?? ''));
        $list = [];

        foreach ($repository->allRecipes() as $recipe) {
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

        JsonApi::send(200, [
            'status' => 'ok',
            'categories' => $repository->recipeCategories(),
            'data' => $list,
        ]);

    case 'recipe':
        $id = trim((string) ($_GET['id'] ?? ''));

        if ($id === '') {
            JsonApi::send(400, ['status' => 'error', 'message' => '缺少菜谱 id。']);
        }

        $recipe = $repository->findRecipe($id);

        if ($recipe === null) {
            JsonApi::send(404, ['status' => 'error', 'message' => '菜谱不存在。']);
        }

        JsonApi::send(200, [
            'status' => 'ok',
            'data' => $recipe,
            'categories' => $repository->recipeCategories(),
            'ingredientCategories' => $repository->ingredientCategories(),
            'ingredients' => array_map(
                static fn (array $item): array => [
                    'id' => $item['id'],
                    'name' => $item['name'],
                    'category' => $item['category'],
                ],
                $repository->ingredients(),
            ),
        ]);

    case 'ingredients':
        $keyword = trim((string) ($_GET['keyword'] ?? ''));
        $category = trim((string) ($_GET['category'] ?? ''));
        $list = [];

        foreach ($repository->ingredients() as $item) {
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

            $item['usedBy'] = count($repository->recipesUsingIngredient((string) $item['id']));
            $list[] = $item;
        }

        JsonApi::send(200, [
            'status' => 'ok',
            'categories' => $repository->ingredientCategories(),
            'data' => $list,
        ]);

    case 'ingredient':
        $id = trim((string) ($_GET['id'] ?? ''));

        if ($id === '') {
            JsonApi::send(400, ['status' => 'error', 'message' => '缺少食材 id。']);
        }

        $ingredient = $repository->findIngredient($id);

        if ($ingredient === null) {
            JsonApi::send(404, ['status' => 'error', 'message' => '食材不存在。']);
        }

        JsonApi::send(200, [
            'status' => 'ok',
            'data' => $ingredient,
            'categories' => $repository->ingredientCategories(),
            'usedBy' => $repository->recipesUsingIngredient($id),
        ]);

    case 'recipe-save':
        $input = JsonApi::readJsonBody(65536);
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

        if ($name === '' || JsonApi::textLength($name) > 40) {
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

        $steps = admin_read_string_list($input, 'steps');
        $tips = admin_read_string_list($input, 'tips');
        $usedIngredients = admin_read_ingredients($input);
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
            JsonApi::send(422, ['status' => 'error', 'message' => '请检查表单内容。', 'errors' => $errors]);
        }

        $originalCategory = null;

        if ($originalId !== '') {
            $existing = $repository->findRecipe($originalId);

            if ($existing === null) {
                JsonApi::send(404, ['status' => 'error', 'message' => '要修改的菜谱不存在。']);
            }

            $originalCategory = (string) $existing['category'];

            if ($originalId !== $id && $repository->findRecipe($id) !== null) {
                JsonApi::send(409, ['status' => 'error', 'message' => '新的菜谱 id 已被占用。']);
            }

            if ($originalId !== $id) {
                $repository->removeRecipe($originalId, $originalCategory);
                $originalCategory = null;
            }
        } elseif ($repository->findRecipe($id) !== null) {
            JsonApi::send(409, ['status' => 'error', 'message' => '菜谱 id 已存在。']);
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
        $logger->info('admin_recipe_save', ['id' => $id, 'username' => $user['username']]);

        JsonApi::send(200, ['status' => 'ok', 'data' => ['id' => $id], 'message' => '菜谱已保存。']);

    case 'recipe-delete':
        $input = JsonApi::readJsonBody();
        $id = trim((string) ($input['id'] ?? ''));

        if ($id === '') {
            JsonApi::send(400, ['status' => 'error', 'message' => '缺少菜谱 id。']);
        }

        $recipe = $repository->findRecipe($id);

        if ($recipe === null) {
            JsonApi::send(404, ['status' => 'error', 'message' => '菜谱不存在。']);
        }

        $repository->removeRecipe($id, (string) $recipe['category']);
        $logger->info('admin_recipe_delete', ['id' => $id, 'username' => $user['username']]);

        JsonApi::send(200, ['status' => 'ok', 'message' => '菜谱已删除。']);

    case 'ingredient-save':
        $input = JsonApi::readJsonBody(16384);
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

        if ($name === '' || JsonApi::textLength($name) > 30) {
            $errors['name'] = '食材名称必填，且不超过 30 个字符。';
        }

        if (!in_array($category, array_column($repository->ingredientCategories(), 'id'), true)) {
            $errors['category'] = '请选择有效的食材分类。';
        }

        if ($season === '' || $storage === '' || $pick === '') {
            $errors['detail'] = '当季、储存、挑选三项都需要填写。';
        }

        if ($errors !== []) {
            JsonApi::send(422, ['status' => 'error', 'message' => '请检查表单内容。', 'errors' => $errors]);
        }

        if ($originalId !== '') {
            $existing = $repository->findIngredient($originalId);

            if ($existing === null) {
                JsonApi::send(404, ['status' => 'error', 'message' => '要修改的食材不存在。']);
            }

            if ($originalId !== $id) {
                $repository->removeIngredient($originalId);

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
            JsonApi::send(409, ['status' => 'error', 'message' => '食材 id 已存在。']);
        }

        $repository->saveIngredient([
            'id' => $id,
            'name' => $name,
            'category' => $category,
            'season' => $season,
            'storage' => $storage,
            'pick' => $pick,
        ]);

        $logger->info('admin_ingredient_save', ['id' => $id, 'username' => $user['username']]);

        JsonApi::send(200, ['status' => 'ok', 'data' => ['id' => $id], 'message' => '食材已保存。']);

    case 'ingredient-delete':
        $input = JsonApi::readJsonBody();
        $id = trim((string) ($input['id'] ?? ''));

        if ($id === '') {
            JsonApi::send(400, ['status' => 'error', 'message' => '缺少食材 id。']);
        }

        $used = $repository->recipesUsingIngredient($id);

        if ($used !== [] && !($input['force'] ?? false)) {
            JsonApi::send(409, [
                'status' => 'error',
                'message' => '该食材仍被 ' . count($used) . ' 道菜谱使用，请先调整菜谱。',
                'usedBy' => $used,
            ]);
        }

        if (!$repository->removeIngredient($id)) {
            JsonApi::send(404, ['status' => 'error', 'message' => '食材不存在。']);
        }

        $logger->info('admin_ingredient_delete', ['id' => $id, 'username' => $user['username']]);

        JsonApi::send(200, ['status' => 'ok', 'message' => '食材已删除。']);

    case 'audit':
        JsonApi::send(200, ['status' => 'ok', 'data' => $repository->audit()]);

    default:
        JsonApi::send(400, ['status' => 'error', 'message' => '未知的后台操作。']);
}
