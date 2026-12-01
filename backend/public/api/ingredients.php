<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/Http/JsonApi.php';
require_once dirname(__DIR__, 2) . '/src/Services/FoodCatalog.php';

use App\Http\JsonApi;
use App\Services\FoodCatalog;

JsonApi::bootstrap();

$catalog = new FoodCatalog();
$category = isset($_GET['category']) ? trim((string) $_GET['category']) : null;

JsonApi::send(200, [
    'status' => 'ok',
    'categories' => $catalog->categories()['ingredients'],
    'data' => $catalog->ingredients($category),
]);
