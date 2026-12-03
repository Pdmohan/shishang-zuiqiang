<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/Http/JsonApi.php';
require_once dirname(__DIR__, 2) . '/src/Services/CommunityStore.php';
require_once dirname(__DIR__, 2) . '/src/Services/FoodCatalog.php';

use App\Http\JsonApi;
use App\Services\CommunityStore;
use App\Services\FoodCatalog;

JsonApi::bootstrap(['POST']);

$input = JsonApi::readJsonBody();
$recipeId = trim((string) ($input['recipeId'] ?? ''));

if ($recipeId === '' || (new FoodCatalog())->recipe($recipeId) === null) {
    JsonApi::send(422, ['status' => 'error', 'message' => '菜谱 id 不正确。']);
}

$views = (new CommunityStore())->incrementRecipeView($recipeId);

JsonApi::send(200, ['status' => 'ok', 'data' => ['views' => $views]]);
