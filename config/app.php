<?php

declare(strict_types=1);

use App\Core\Env;

$rootPath = dirname(__DIR__);

return [
    'name' => Env::get('APP_NAME', 'SkyMode'),
    'env' => Env::get('APP_ENV', 'local'),
    'debug' => Env::bool('APP_DEBUG', true),
    'timezone' => Env::get('APP_TIMEZONE', 'Asia/Ho_Chi_Minh'),
    'paths' => [
        'root' => $rootPath,
        'public' => $rootPath . '/public',
        'views' => $rootPath . '/src/Views',
        'storage' => $rootPath . '/storage',
        'uploads' => $rootPath . '/storage/uploads',
        'logs' => $rootPath . '/storage/logs',
        'cache' => $rootPath . '/storage/cache',
        'database' => $rootPath . '/storage/database',
    ],
    'gemini' => [
        'api_key' => Env::get('GEMINI_API_KEY', 'YOUR_GEMINI_API_KEY'),
        'model' => Env::get('GEMINI_MODEL', 'gemini-3.8-flash'),
        'fallback_models' => ['gemini-3.5-flash-lite', 'gemini-flash-latest'],
    ],
];
