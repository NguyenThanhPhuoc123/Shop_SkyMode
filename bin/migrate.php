#!/usr/bin/env php
<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Env;

$rootPath = dirname(__DIR__);
require_once $rootPath . '/vendor/autoload.php';

Env::load($rootPath . '/.env');
Config::load([
    'app' => require $rootPath . '/config/app.php',
    'database' => require $rootPath . '/config/database.php',
]);

$sqlFile = (string) Config::get('app.paths.database') . '/fashion_shop.sql';
if (!is_file($sqlFile)) {
    fwrite(STDERR, "SQL file not found: {$sqlFile}\n");
    exit(1);
}

$host = (string) Config::get('database.host', 'localhost');
$port = (string) Config::get('database.port', '3306');
$user = (string) Config::get('database.username', 'root');
$pass = (string) Config::get('database.password', '');
$charset = (string) Config::get('database.charset', 'utf8mb4');

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%s;charset=%s', $host, $port, $charset),
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $sql = (string) file_get_contents($sqlFile);
    $pdo->exec($sql);
    echo "Migration completed successfully from storage/database/fashion_shop.sql\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . "\n");
    exit(1);
}
