<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/Http/JsonApi.php';
require_once dirname(__DIR__, 2) . '/src/Services/FoodCatalog.php';

use App\Http\JsonApi;
use App\Services\FoodCatalog;

JsonApi::bootstrap(['GET']);

$rawIds = trim((string) ($_GET['ids'] ?? ''));
$ids = $rawIds === ''
    ? []
    : array_slice(array_values(array_unique(array_filter(array_map('trim', explode(',', $rawIds))))), 0, 24);
$catalog = new FoodCatalog();
$recipes = [];

foreach ($ids as $id) {
    $recipe = $catalog->recipe($id);
    if ($recipe !== null) {
        $recipes[] = $recipe;
    }
}

JsonApi::send(200, ['status' => 'ok', 'data' => $recipes]);
