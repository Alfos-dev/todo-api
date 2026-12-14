<?php

declare(strict_types=1);

namespace App;

use PDO;

final class Database
{
    /** Conecta ao SQLite. O caminho pode ser alterado com a variável DB_PATH. */
    public static function connect(?string $path = null): PDO
    {
        $path ??= getenv('DB_PATH') ?: __DIR__ . '/../database/tasks.sqlite';

        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $pdo = new PDO('sqlite:' . $path);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        return $pdo;
    }

    public static function migrate(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS tasks (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                description TEXT,
                status TEXT NOT NULL DEFAULT \'pending\',
                priority TEXT NOT NULL DEFAULT \'medium\',
                due_date TEXT,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )'
        );
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_tasks_status ON tasks (status)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_tasks_priority ON tasks (priority)');
    }
}
