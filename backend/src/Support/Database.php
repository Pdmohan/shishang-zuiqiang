<?php

declare(strict_types=1);

namespace App\Support;

use PDO;
use RuntimeException;

/**
 * MySQL 连接与表结构初始化。
 *
 * 生产环境通过 DB_HOST、DB_PORT、DB_NAME、DB_USER、DB_PASSWORD 配置；
 * 也支持直接提供完整 DB_DSN。
 */
final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $host = (string) (getenv('DB_HOST') ?: '127.0.0.1');
        $port = (string) (getenv('DB_PORT') ?: '3306');
        $name = (string) (getenv('DB_NAME') ?: 'shishang_zuiqiang');
        $user = (string) (getenv('DB_USER') ?: 'root');
        $password = (string) (getenv('DB_PASSWORD') ?: '');
        $dsn = (string) (getenv('DB_DSN') ?: "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4");

        try {
            $pdo = new PDO($dsn, $user, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $pdo->exec("SET time_zone = '+00:00'");
            self::$connection = $pdo;
        } catch (\Throwable $error) {
            throw new RuntimeException('数据库连接失败，请检查 DB_* 环境变量。', 0, $error);
        }

        return self::$connection;
    }

    public static function migrate(?PDO $pdo = null): void
    {
        $pdo ??= self::connection();
        $schemaFile = dirname(__DIR__, 2) . '/database/schema.sql';
        $schema = is_file($schemaFile) ? file_get_contents($schemaFile) : false;

        if ($schema === false || trim($schema) === '') {
            throw new RuntimeException('找不到数据库结构文件。');
        }

        foreach (preg_split('/;\s*(?:\r?\n|$)/', $schema) ?: [] as $statement) {
            $sql = trim($statement);

            if ($sql !== '') {
                $pdo->exec($sql);
            }
        }
    }

    public static function resetForTests(): void
    {
        self::$connection = null;
    }
}
