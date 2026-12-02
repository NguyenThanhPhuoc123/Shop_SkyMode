#!/usr/bin/env php
<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\Env;
use App\Core\SchemaBootstrapper;

$rootPath = dirname(__DIR__);
require_once $rootPath . '/vendor/autoload.php';

Env::load($rootPath . '/.env');
Config::load([
    'app' => require $rootPath . '/config/app.php',
    'database' => require $rootPath . '/config/database.php',
]);

try {
    SchemaBootstrapper::ensure(true);
    echo "Group 1 schema migration completed successfully.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . "\n");
    exit(1);
}

