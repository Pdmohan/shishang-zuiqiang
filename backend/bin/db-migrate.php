<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Support/Database.php';

use App\Support\Database;

try {
    Database::migrate();
    fwrite(STDOUT, "数据库表结构已就绪。\n");
    exit(0);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
