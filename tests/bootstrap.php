<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Env;
use App\Core\Session;

$rootPath = dirname(__DIR__);
require_once $rootPath . '/vendor/autoload.php';

Env::load($rootPath . '/.env');
Config::load([
    'app' => require $rootPath . '/config/app.php',
    'database' => require $rootPath . '/config/database.php',
]);

Session::start();
