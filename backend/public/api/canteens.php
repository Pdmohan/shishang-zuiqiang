<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/Http/JsonApi.php';
require_once dirname(__DIR__, 2) . '/src/Support/JsonFile.php';

use App\Http\JsonApi;
use App\Support\JsonFile;

JsonApi::bootstrap(['GET']);

$data = JsonFile::read(dirname(__DIR__, 2) . '/data/canteens.json');

JsonApi::send(200, [
    'status' => 'ok',
    'canteens' => $data['canteens'] ?? [],
    'data' => $data['windows'] ?? [],
]);
