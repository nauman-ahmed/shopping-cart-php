<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure;

use PDO;

final class Database
{
    public static function connect(string $path): PDO
    {
        $pdo = new PDO('sqlite:' . $path);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');   // SQLite ignores REFERENCES without this
        $pdo->exec('PRAGMA busy_timeout = 5000'); // wait instead of failing when another request is writing

        if (!self::isInstalled($pdo)) {
            $pdo->exec((string) file_get_contents(dirname(__DIR__, 3) . '/database/schema.sql'));
        }

        return $pdo;
    }

    private static function isInstalled(PDO $pdo): bool
    {
        $found = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'products'")->fetchColumn();

        return $found !== false;
    }
}
