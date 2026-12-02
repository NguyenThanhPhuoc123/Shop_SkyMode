<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Env;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\SchemaBootstrapper;
use App\Core\Session;
use App\Middleware\RequestLoggerMiddleware;

$rootPath = dirname(__DIR__);

// Support PHP built-in server static files (`php -S localhost:8000 -t public`)
if (PHP_SAPI === 'cli-server') {
    $requestedFile = __DIR__ . parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if ($requestedFile !== __DIR__ . '/' && is_file($requestedFile)) {
        return false;
    }
}

require_once $rootPath . '/vendor/autoload.php';

Env::load($rootPath . '/.env');

Config::load([
    'app' => require $rootPath . '/config/app.php',
    'database' => require $rootPath . '/config/database.php',
]);

date_default_timezone_set((string) Config::get('app.timezone', 'Asia/Ho_Chi_Minh'));
Session::start();
SchemaBootstrapper::ensure();

$request = Request::capture();

$router = new Router();
$router->addGlobalMiddleware(RequestLoggerMiddleware::class);

$registerRoutes = require $rootPath . '/config/routes.php';
$registerRoutes($router);

try {
    $response = $router->dispatch($request);
    $response->send();
} catch (Throwable $e) {
    Logger::error('Unhandled exception: ' . $e->getMessage(), [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'path' => $request->path(),
    ]);

    if ($request->wantsJson()) {
        Response::json(
            [
                'error' => Config::get('app.debug', false)
                    ? $e->getMessage()
                    : 'Đã xảy ra lỗi hệ thống. Vui lòng thử lại sau.',
            ],
            500,
        )->send();
        exit();
    }

    $message = Config::get('app.debug', false)
        ? '<h3>Application Error</h3><pre>' .
            htmlspecialchars($e->getMessage() . "\n" . $e->getTraceAsString()) .
            '</pre>'
        : '<h1>500 - Lỗi hệ thống</h1><p>Vui lòng thử lại sau.</p>';

    Response::html($message, 500)->send();
}
