<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/Http/JsonApi.php';
require_once dirname(__DIR__, 2) . '/src/Services/FoodCatalog.php';

use App\Http\JsonApi;
use App\Services\FoodCatalog;

JsonApi::bootstrap();

$id = isset($_GET['id']) ? trim((string) $_GET['id']) : '';

if ($id === '') {
    JsonApi::send(400, ['status' => 'error', 'message' => 'Missing recipe id.']);
}

$recipe = (new FoodCatalog())->recipe($id);

if ($recipe === null) {
    JsonApi::send(404, ['status' => 'error', 'message' => 'Recipe not found.']);
}

JsonApi::send(200, ['status' => 'ok', 'data' => $recipe]);
