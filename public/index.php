<?php

declare(strict_types=1);

use App\Bootstrap;
use App\Database;

require __DIR__ . '/../vendor/autoload.php';

$pdo = Database::connect();
Database::migrate($pdo);

Bootstrap::create($pdo)->run();
