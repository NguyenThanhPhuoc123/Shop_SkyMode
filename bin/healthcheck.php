#!/usr/bin/env php
<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\Database;
use App\Core\Env;

$rootPath = dirname(__DIR__);
require_once $rootPath . '/vendor/autoload.php';

Env::load($rootPath . '/.env');
Config::load([
    'app' => require $rootPath . '/config/app.php',
    'database' => require $rootPath . '/config/database.php',
]);

echo "=== SkyMode Healthcheck ===\n";
echo 'PHP Version: ' . PHP_VERSION . "\n";

$extensions = ['pdo', 'pdo_mysql', 'curl', 'json', 'mbstring'];
foreach ($extensions as $ext) {
    echo sprintf("Extension %-10s: %s\n", $ext, extension_loaded($ext) ? 'OK' : 'MISSING');
}

$writableDirs = [
    'storage/logs' => (string) Config::get('app.paths.logs'),
    'storage/cache' => (string) Config::get('app.paths.cache'),
    'storage/uploads' => (string) Config::get('app.paths.uploads'),
];
foreach ($writableDirs as $label => $path) {
    $probe = $path . '/.healthcheck_' . getmypid();
    $ok = is_dir($path) && @file_put_contents($probe, '1') !== false;
    if ($ok) {
        @unlink($probe);
    }
    echo sprintf("Directory %-16s: %s\n", $label, $ok ? 'WRITABLE' : 'NOT WRITABLE');
}

try {
    $pdo = Database::connection();
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    echo 'Database connection : OK (' . count($tables) . " tables)\n";
} catch (Throwable $e) {
    echo 'Database connection : FAILED (' . $e->getMessage() . ")\n";
    exit(1);
}

$apiKey = (string) Config::get('app.gemini.api_key', '');
echo 'Gemini API Key      : ' .
    ($apiKey !== '' && $apiKey !== 'YOUR_GEMINI_API_KEY' ? 'CONFIGURED' : 'PLACEHOLDER (update .env)') .
    "\n";

