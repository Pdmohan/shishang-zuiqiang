<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/Http/JsonApi.php';
require_once dirname(__DIR__, 2) . '/src/Services/AuditStore.php';
require_once dirname(__DIR__, 2) . '/src/Services/CommunityStore.php';
require_once dirname(__DIR__, 2) . '/src/Services/FoodRepository.php';
require_once dirname(__DIR__, 2) . '/src/Services/FavoriteStore.php';
require_once dirname(__DIR__, 2) . '/src/Services/MenuPlanStore.php';
require_once dirname(__DIR__, 2) . '/src/Services/UserStore.php';
require_once dirname(__DIR__, 2) . '/src/Support/AuthSession.php';
require_once dirname(__DIR__, 2) . '/src/Support/LocalLogger.php';
require_once dirname(__DIR__, 2) . '/src/Support/AdminAuth.php';
require_once dirname(__DIR__, 2) . '/src/Support/SessionInspector.php';

use App\Http\JsonApi;
use App\Services\AuditStore;
use App\Services\CommunityStore;
use App\Services\FavoriteStore;
use App\Services\FoodRepository;
use App\Services\MenuPlanStore;
use App\Services\UserNameTaken;
use App\Services\UserNotFound;
use App\Services\UserStore;
use App\Support\AdminAuth;
use App\Support\LocalLogger;
use App\Support\SessionInspector;

JsonApi::bootstrap(['GET', 'POST']);

$user = AdminAuth::requireUser();
$repository = new FoodRepository();
$logger = new LocalLogger(dirname(__DIR__, 2) . '/storage');
$auditLog = new AuditStore();
$action = isset($_GET['action']) ? trim((string) $_GET['action']) : '';

// 写操作只接受 POST，避免用 GET 触发数据修改。
$writeActions = [
    'recipe-save', 'recipe-delete',
    'ingredient-save', 'ingredient-delete',
    'user-save', 'user-password', 'user-delete',
    'data-cleanup',
    'submission-approve', 'submission-reject',
];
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
function admin_prepare_submission_recipe(array $draft, FoodRepository $repository): array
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

    if (JsonApi::textLength($name) < 2 || JsonApi::textLength($name) > 40) {
        $errors['name'] = '菜名需为 2–40 个字符。';
    }

    $categoryIds = array_column($repository->recipeCategories(), 'id');

    if (!in_array($category, $categoryIds, true)) {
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

    if (JsonApi::textLength($summary) < 5 || JsonApi::textLength($summary) > 200) {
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

        $ingredient = $repository->findIngredient($ingredientId);

        if ($ingredient === null) {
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

        if ($text !== '' && JsonApi::textLength($text) <= 240) {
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

        if ($text !== '' && JsonApi::textLength($text) <= 160) {
            $tips[] = $text;
        }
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
function admin_changed_fields(array $before, array $after, array $labels): array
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

/** @var array<string, string> $recipeFieldLabels */
$recipeFieldLabels = [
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

/** @var array<string, string> $ingredientFieldLabels */
$ingredientFieldLabels = [
    'name' => '名称',
    'category' => '分类',
    'season' => '当季',
    'storage' => '储存',
    'pick' => '挑选',
];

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
                'todayActions' => $auditLog->todayCount(),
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
        $beforeRecipe = null;

        if ($originalId !== '') {
            $existing = $repository->findRecipe($originalId);

            if ($existing === null) {
                JsonApi::send(404, ['status' => 'error', 'message' => '要修改的菜谱不存在。']);
            }

            $beforeRecipe = $existing;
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

        $changed = $beforeRecipe === null ? [] : admin_changed_fields($beforeRecipe, $recipe, $recipeFieldLabels);
        $auditLog->record(
            $user,
            $beforeRecipe === null ? 'recipe.create' : 'recipe.update',
            ['type' => 'recipe', 'id' => $id, 'name' => $name],
            $beforeRecipe === null
                ? sprintf('新增菜谱「%s」', $name)
                : sprintf('修改菜谱「%s」%s', $name, $changed === [] ? '（内容未变）' : '：' . implode('、', $changed)),
            $changed,
        );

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

        // 菜谱没了，别人收藏与菜单里指向它的 id 也要清掉，
        // 否则后台统计会比用户实际看到的数量多。
        $favoriteHits = (new FavoriteStore())->removeFromAll($id);
        $menuHits = (new MenuPlanStore())->removeRecipeFromAll($id);

        $auditLog->record(
            $user,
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

        JsonApi::send(200, [
            'status' => 'ok',
            'message' => '菜谱已删除。',
            'data' => ['favoriteUsers' => $favoriteHits, 'menuUsers' => $menuHits['users']],
        ]);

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

        $beforeIngredient = null;

        if ($originalId !== '') {
            $existing = $repository->findIngredient($originalId);

            if ($existing === null) {
                JsonApi::send(404, ['status' => 'error', 'message' => '要修改的食材不存在。']);
            }

            $beforeIngredient = $existing;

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

        $ingredient = [
            'id' => $id,
            'name' => $name,
            'category' => $category,
            'season' => $season,
            'storage' => $storage,
            'pick' => $pick,
        ];

        $repository->saveIngredient($ingredient);

        $logger->info('admin_ingredient_save', ['id' => $id, 'username' => $user['username']]);

        $changed = $beforeIngredient === null ? [] : admin_changed_fields($beforeIngredient, $ingredient, $ingredientFieldLabels);
        $auditLog->record(
            $user,
            $beforeIngredient === null ? 'ingredient.create' : 'ingredient.update',
            ['type' => 'ingredient', 'id' => $id, 'name' => $name],
            $beforeIngredient === null
                ? sprintf('新增食材「%s」', $name)
                : sprintf('修改食材「%s」%s', $name, $changed === [] ? '（内容未变）' : '：' . implode('、', $changed)),
            $changed,
        );

        JsonApi::send(200, ['status' => 'ok', 'data' => ['id' => $id], 'message' => '食材已保存。']);

    case 'ingredient-delete':
        $input = JsonApi::readJsonBody();
        $id = trim((string) ($input['id'] ?? ''));

        if ($id === '') {
            JsonApi::send(400, ['status' => 'error', 'message' => '缺少食材 id。']);
        }

        $used = $repository->recipesUsingIngredient($id);
        $removedIngredient = $repository->findIngredient($id);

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

        $auditLog->record(
            $user,
            'ingredient.delete',
            ['type' => 'ingredient', 'id' => $id, 'name' => (string) ($removedIngredient['name'] ?? $id)],
            sprintf(
                '删除食材「%s」%s',
                (string) ($removedIngredient['name'] ?? $id),
                $used === [] ? '' : sprintf('（同时解除 %d 道菜谱的引用）', count($used)),
            ),
        );

        JsonApi::send(200, ['status' => 'ok', 'message' => '食材已删除。']);

    case 'audit':
        JsonApi::send(200, ['status' => 'ok', 'data' => $repository->audit()]);

    // ---------- 数据维护 ----------

    case 'data-cleanup':
        $favoriteResult = (new FavoriteStore())->pruneInvalid();
        $menuResult = (new MenuPlanStore())->pruneInvalid();
        $totalRemoved = $favoriteResult['items'] + $menuResult['items'];

        $auditLog->record(
            $user,
            'system.cleanup',
            ['type' => 'system', 'id' => '', 'name' => '数据清理'],
            sprintf(
                '清理失效引用：收藏 %d 条、菜单 %d 道菜%s',
                $favoriteResult['items'],
                $menuResult['items'],
                $totalRemoved === 0 ? '（没有发现残留）' : '',
            ),
        );

        JsonApi::send(200, [
            'status' => 'ok',
            'message' => $totalRemoved === 0 ? '没有发现失效引用。' : sprintf('已清理 %d 条失效引用。', $totalRemoved),
            'data' => ['favorites' => $favoriteResult, 'menus' => $menuResult],
        ]);

    // ---------- 操作日志 ----------

    case 'audit-log':
        JsonApi::send(200, [
            'status' => 'ok',
            'data' => $auditLog->query([
                'category' => trim((string) ($_GET['category'] ?? '')),
                'keyword' => trim((string) ($_GET['keyword'] ?? '')),
                'actor' => trim((string) ($_GET['actor'] ?? '')),
                'days' => (int) ($_GET['days'] ?? 0),
            ], (int) ($_GET['limit'] ?? 40), (int) ($_GET['offset'] ?? 0)),
            'categories' => AuditStore::categoryLabels(),
        ]);

    // ---------- 用户管理 ----------

    case 'users':
        $store = new UserStore();
        $favoriteStore = new FavoriteStore();
        $menuStore = new MenuPlanStore();
        $sessionsDirectory = dirname(__DIR__, 2) . '/storage/sessions';
        $summary = SessionInspector::summary($sessionsDirectory, 30);
        $onlineIds = $summary['onlineUserIds'];
        $keyword = trim((string) ($_GET['keyword'] ?? ''));
        $list = [];

        foreach ($store->listAll() as $account) {
            $isOnline = in_array($account['id'], $onlineIds, true);

            if ($keyword !== '') {
                $haystack = $account['username'] . ' ' . $account['displayName'];
                $matched = stripos($haystack, $keyword) !== false;
                $byState = ($keyword === '在线' && $isOnline) || ($keyword === '离线' && !$isOnline);

                if (!$matched && !$byState) {
                    continue;
                }
            }

            $lastSeen = SessionInspector::lastSeen($sessionsDirectory, $account['id']);

            $list[] = [
                'id' => $account['id'],
                'username' => $account['username'],
                'displayName' => $account['displayName'],
                // 后台显示的是「实际生效的权限」：名单模式下列表里的人也算管理员。
                'role' => AdminAuth::isAdmin($account) ? 'admin' : 'user',
                'createdAt' => $account['createdAt'],
                'avatarEmoji' => $account['avatarEmoji'] ?? '食',
                'avatarColor' => $account['avatarColor'] ?? 'sage',
                'bio' => $account['bio'] ?? '',
                'preferences' => $account['preferences'] ?? ['taste' => '', 'maxTime' => null],
                'online' => $isOnline,
                'lastSeenAt' => $lastSeen,
                'favorites' => $favoriteStore->countFor($account['id']),
                'menus' => $menuStore->countFor($account['id']),
                'isSelf' => $account['id'] === $user['id'],
            ];
        }

        JsonApi::send(200, [
            'status' => 'ok',
            'data' => $list,
            'summary' => [
                'total' => count($store->listAll()),
                'online' => $summary['activeUsers'],
                'sessions' => $summary['sessions'],
                'admins' => $store->countAdmins(),
                // 名单模式下角色由环境变量决定，界面上要说明清楚，避免误会。
                'roleSource' => AdminAuth::hasConfiguredWhitelist() ? 'whitelist' : 'role',
            ],
        ]);

    case 'user-save':
        $input = JsonApi::readJsonBody();
        $id = trim((string) ($input['id'] ?? ''));
        $username = trim((string) ($input['username'] ?? ''));
        $displayName = trim((string) ($input['displayName'] ?? ''));
        $password = isset($input['password']) ? (string) $input['password'] : '';
        $role = strtolower(trim((string) ($input['role'] ?? '')));
        $errors = [];

        if ($role !== '' && !in_array($role, ['admin', 'user'], true)) {
            $errors['role'] = '角色只能是管理员或普通用户。';
        }

        if ($id === '') {
            if (!preg_match('/^[A-Za-z0-9_]{3,24}$/', $username)) {
                $errors['username'] = '用户名需为 3–24 位字母、数字或下划线。';
            }

            if (strlen($password) < 8 || strlen($password) > 72) {
                $errors['password'] = '密码需为 8–72 个字符。';
            }
        }

        if (JsonApi::textLength($displayName) < 2 || JsonApi::textLength($displayName) > 20) {
            $errors['displayName'] = '昵称需为 2–20 个字符。';
        }

        if ($errors !== []) {
            JsonApi::send(422, ['status' => 'error', 'message' => '请检查账号信息。', 'errors' => $errors]);
        }

        $store = new UserStore();

        try {
            if ($id === '') {
                $created = $store->create($username, $displayName, $password, $role === 'admin' ? 'admin' : 'user');

                if ($created === null) {
                    JsonApi::send(409, ['status' => 'error', 'message' => '这个用户名已经被使用。']);
                }

                $logger->info('admin_user_create', ['id' => $created['id'], 'operator' => $user['username']]);

                $auditLog->record(
                    $user,
                    'user.create',
                    ['type' => 'user', 'id' => (string) $created['id'], 'name' => $displayName],
                    sprintf(
                        '创建账号「%s」（@%s%s）',
                        $displayName,
                        $username,
                        $role === 'admin' ? '，管理员' : '',
                    ),
                );

                JsonApi::send(201, ['status' => 'ok', 'data' => $created, 'message' => '账号已创建。']);
            }

            $beforeUser = $store->findById($id);

            // 不允许把自己降级，也不允许把最后一个管理员降级，否则后台就没人能进了。
            if ($role === 'user' && !AdminAuth::hasConfiguredWhitelist()) {
                if ($id === $user['id']) {
                    JsonApi::send(409, ['status' => 'error', 'message' => '不能取消自己的管理权限。']);
                }

                $wasAdmin = $beforeUser !== null && AdminAuth::isAdmin($beforeUser);

                if ($wasAdmin && $store->countAdmins() <= 1) {
                    JsonApi::send(409, ['status' => 'error', 'message' => '至少要保留一个管理员账号。']);
                }
            }

            $updated = $store->updateAccount($id, $displayName, $username, $role === '' ? null : $role);

            $logger->info('admin_user_update', ['id' => $id, 'operator' => $user['username']]);

            $changed = [];

            if ($beforeUser !== null) {
                if (($beforeUser['displayName'] ?? '') !== $displayName) {
                    $changed[] = '昵称';
                }

                if (($beforeUser['username'] ?? '') !== $username) {
                    $changed[] = '用户名';
                }

                if ($role !== '' && ($beforeUser['role'] ?? 'user') !== $role) {
                    $changed[] = $role === 'admin' ? '角色改为管理员' : '角色改为普通用户';
                }
            }

            $auditLog->record(
                $user,
                'user.update',
                ['type' => 'user', 'id' => $id, 'name' => $displayName],
                sprintf('修改账号「%s」%s', $displayName, $changed === [] ? '（内容未变）' : '：' . implode('、', $changed)),
                $changed,
            );

            JsonApi::send(200, ['status' => 'ok', 'data' => $updated, 'message' => '账号已更新。']);
        } catch (UserNameTaken $exception) {
            JsonApi::send(409, ['status' => 'error', 'message' => $exception->getMessage()]);
        } catch (UserNotFound $exception) {
            JsonApi::send(404, ['status' => 'error', 'message' => $exception->getMessage()]);
        } catch (\Throwable) {
            JsonApi::send(500, ['status' => 'error', 'message' => '账号服务暂时不可用。']);
        }

    case 'user-password':
        $input = JsonApi::readJsonBody();
        $id = trim((string) ($input['id'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        if ($id === '') {
            JsonApi::send(400, ['status' => 'error', 'message' => '缺少账号 id。']);
        }

        if (strlen($password) < 8 || strlen($password) > 72) {
            JsonApi::send(422, [
                'status' => 'error',
                'message' => '密码需为 8–72 个字符。',
                'errors' => ['password' => '密码需为 8–72 个字符。'],
            ]);
        }

        try {
            if (!(new UserStore())->updatePassword($id, $password)) {
                JsonApi::send(404, ['status' => 'error', 'message' => '账号不存在。']);
            }
        } catch (UserNotFound $exception) {
            JsonApi::send(404, ['status' => 'error', 'message' => $exception->getMessage()]);
        } catch (\Throwable) {
            JsonApi::send(500, ['status' => 'error', 'message' => '账号服务暂时不可用。']);
        }

        $logger->info('admin_user_password', ['id' => $id, 'operator' => $user['username']]);

        $passwordTarget = (new UserStore())->findById($id);

        $auditLog->record(
            $user,
            'user.password',
            ['type' => 'user', 'id' => $id, 'name' => (string) ($passwordTarget['displayName'] ?? $id)],
            sprintf('重置账号「%s」的密码', (string) ($passwordTarget['displayName'] ?? $id)),
        );

        JsonApi::send(200, ['status' => 'ok', 'message' => '密码已重置。']);

    case 'user-delete':
        $input = JsonApi::readJsonBody();
        $id = trim((string) ($input['id'] ?? ''));

        if ($id === '') {
            JsonApi::send(400, ['status' => 'error', 'message' => '缺少账号 id。']);
        }

        if ($id === $user['id']) {
            JsonApi::send(409, ['status' => 'error', 'message' => '不能删除当前登录的账号。']);
        }

        $deleteStore = new UserStore();
        $deleteTarget = $deleteStore->findById($id);

        // 最后一个管理员不能被删掉，否则后台再也没人能进。
        if (
            $deleteTarget !== null
            && !AdminAuth::hasConfiguredWhitelist()
            && AdminAuth::isAdmin($deleteTarget)
            && $deleteStore->countAdmins() <= 1
        ) {
            JsonApi::send(409, ['status' => 'error', 'message' => '至少要保留一个管理员账号。']);
        }

        $deletedUser = (new UserStore())->findById($id);
        $deletedFavorites = (new FavoriteStore())->countFor($id);
        $deletedMenus = (new MenuPlanStore())->countFor($id);

        try {
            if (!(new UserStore())->remove($id)) {
                JsonApi::send(404, ['status' => 'error', 'message' => '账号不存在。']);
            }
        } catch (UserNotFound $exception) {
            JsonApi::send(404, ['status' => 'error', 'message' => $exception->getMessage()]);
        } catch (\Throwable) {
            JsonApi::send(500, ['status' => 'error', 'message' => '账号服务暂时不可用。']);
        }

        // 账号没了，残留的登录会话、收藏、菜单与未处理投稿要一并清掉。
        $killed = SessionInspector::destroyForUser(dirname(__DIR__, 2) . '/storage/sessions', $id);
        (new FavoriteStore())->clear($id);
        (new MenuPlanStore())->clear($id);
        $deletedSubmissions = (new CommunityStore())->deleteSubmissionsFor($id);
        $logger->info('admin_user_delete', ['id' => $id, 'sessions' => $killed, 'operator' => $user['username']]);

        $auditLog->record(
            $user,
            'user.delete',
            ['type' => 'user', 'id' => $id, 'name' => (string) ($deletedUser['displayName'] ?? $id)],
            sprintf(
                '删除账号「%s」（@%s），清理 %d 个会话、%d 条收藏、%d 份菜单、%d 篇投稿',
                (string) ($deletedUser['displayName'] ?? $id),
                (string) ($deletedUser['username'] ?? $id),
                $killed,
                $deletedFavorites,
                $deletedMenus,
                $deletedSubmissions,
            ),
        );

        JsonApi::send(200, ['status' => 'ok', 'message' => '账号已删除。']);

    case 'submissions':
        $submissions = (new CommunityStore())->submissions();
        $pending = count(array_filter(
            $submissions,
            static fn (array $item): bool => ($item['status'] ?? '') === 'pending',
        ));

        JsonApi::send(200, [
            'status' => 'ok',
            'pending' => $pending,
            'data' => $submissions,
        ]);

    case 'submission-approve':
        $input = JsonApi::readJsonBody();
        $id = trim((string) ($input['id'] ?? ''));
        $force = ($input['force'] ?? false) === true;
        $store = new CommunityStore();
        $submission = null;

        foreach ($store->submissions() as $item) {
            if (($item['id'] ?? '') === $id) {
                $submission = $item;
                break;
            }
        }

        if ($submission === null) {
            JsonApi::send(404, ['status' => 'error', 'message' => '投稿不存在。']);
        }

        if (($submission['status'] ?? '') !== 'pending') {
            JsonApi::send(409, ['status' => 'error', 'message' => '这条投稿已经处理过了。']);
        }

        $draft = is_array($submission['recipe'] ?? null) ? $submission['recipe'] : [];
        $prepared = admin_prepare_submission_recipe($draft, $repository);

        if ($prepared['errors'] !== []) {
            JsonApi::send(422, [
                'status' => 'error',
                'message' => '投稿内容与现在的食材/分类对不上，请退回让投稿人修正后再收录。',
                'errors' => $prepared['errors'],
                'data' => ['droppedIngredients' => $prepared['dropped']],
            ]);
        }

        $recipe = $prepared['recipe'];

        // 同一分类里已有同名菜谱时默认拦住，避免同一个人反复提交同一道菜。
        if (!$force) {
            $duplicate = null;

            foreach ($repository->allRecipes() as $existing) {
                if (($existing['category'] ?? '') !== $recipe['category']) {
                    continue;
                }

                if (JsonApi::textLength((string) ($existing['name'] ?? '')) === 0) {
                    continue;
                }

                if (trim((string) $existing['name']) === $recipe['name']) {
                    $duplicate = $existing;
                    break;
                }
            }

            if ($duplicate !== null) {
                JsonApi::send(409, [
                    'status' => 'error',
                    'message' => sprintf('这个分类下已有同名菜谱「%s」（%s），确认要再收录一份吗？', (string) $duplicate['name'], (string) $duplicate['id']),
                    'data' => ['duplicateRecipeId' => (string) $duplicate['id']],
                ]);
            }
        }

        $baseId = 'user-' . substr(sha1((string) $submission['id'] . $recipe['name']), 0, 10);
        $recipeId = $baseId;
        $suffix = 2;

        while ($repository->findRecipe($recipeId) !== null) {
            $recipeId = $baseId . '-' . $suffix;
            $suffix++;
        }

        $recipe['id'] = $recipeId;

        try {
            $repository->saveRecipe($recipe);
        } catch (\Throwable) {
            JsonApi::send(500, ['status' => 'error', 'message' => '菜谱写入失败，请检查数据。']);
        }

        $store->updateSubmission($id, static function (array $item) use ($recipeId, $user): array {
            $item['status'] = 'approved';
            $item['recipeId'] = $recipeId;
            $item['reviewNote'] = '';
            $item['reviewedBy'] = (string) ($user['displayName'] ?? $user['username'] ?? '');
            $item['updatedAt'] = gmdate(DATE_ATOM);

            return $item;
        });

        $logger->info('admin.submission.approved', ['submissionId' => $id, 'recipeId' => $recipeId]);
        $auditLog->record(
            $user,
            'submission.approve',
            ['type' => 'recipe', 'id' => $recipeId, 'name' => $recipe['name']],
            sprintf(
                '收录投稿「%s」（投稿人 %s），生成菜谱 %s',
                $recipe['name'],
                (string) ($submission['authorName'] ?? '未知'),
                $recipeId,
            ),
        );
        JsonApi::send(200, [
            'status' => 'ok',
            'message' => '投稿已收录为菜谱。',
            'data' => ['recipeId' => $recipeId, 'droppedIngredients' => $prepared['dropped']],
        ]);

    case 'submission-reject':
        $input = JsonApi::readJsonBody();
        $id = trim((string) ($input['id'] ?? ''));
        $note = trim((string) ($input['note'] ?? ''));
        $store = new CommunityStore();

        if ($id === '') {
            JsonApi::send(400, ['status' => 'error', 'message' => '缺少投稿 id。']);
        }

        $updated = $store->updateSubmission($id, static function (array $item) use ($note, $user): ?array {
            if (($item['status'] ?? '') !== 'pending') {
                return null;
            }

            $item['status'] = 'rejected';
            $item['reviewNote'] = $note !== '' ? $note : '内容还差一点，请补充后重新投稿。';
            $item['reviewedBy'] = (string) ($user['displayName'] ?? $user['username'] ?? '');
            $item['updatedAt'] = gmdate(DATE_ATOM);

            return $item;
        });

        if ($updated === null) {
            JsonApi::send(409, ['status' => 'error', 'message' => '投稿不存在或已经处理过了。']);
        }

        $logger->info('admin.submission.rejected', ['submissionId' => $id]);
        $auditLog->record(
            $user,
            'submission.reject',
            ['type' => 'submission', 'id' => $id, 'name' => (string) ($updated['recipe']['name'] ?? '')],
            sprintf('退回用户投稿「%s」', (string) ($updated['recipe']['name'] ?? '')),
        );
        JsonApi::send(200, ['status' => 'ok', 'message' => '投稿已退回。']);

    default:
        JsonApi::send(400, ['status' => 'error', 'message' => '未知的后台操作。']);
}
