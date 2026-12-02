<?php

declare(strict_types=1);

namespace App\Core;

use App\Middleware\MiddlewareInterface;

final class Router
{
    /** @var array<int, array{method: string, pattern: string, regex: string, handler: array{0: class-string, 1: string}|callable, middleware: array<int, class-string<MiddlewareInterface>>}> */
    private array $routes = [];

    /** @var array<int, class-string<MiddlewareInterface>> */
    private array $globalMiddleware = [];

    /**
     * @param class-string<MiddlewareInterface> $middlewareClass
     */
    public function addGlobalMiddleware(string $middlewareClass): void
    {
        $this->globalMiddleware[] = $middlewareClass;
    }

    /**
     * @param array{0: class-string, 1: string}|callable $handler
     * @param array<int, class-string<MiddlewareInterface>> $middleware
     */
    public function get(string $pattern, array|callable $handler, array $middleware = []): void
    {
        $this->addRoute('GET', $pattern, $handler, $middleware);
    }

    /**
     * @param array{0: class-string, 1: string}|callable $handler
     * @param array<int, class-string<MiddlewareInterface>> $middleware
     */
    public function post(string $pattern, array|callable $handler, array $middleware = []): void
    {
        $this->addRoute('POST', $pattern, $handler, $middleware);
    }

    /**
     * @param array{0: class-string, 1: string}|callable $handler
     * @param array<int, class-string<MiddlewareInterface>> $middleware
     */
    public function addRoute(string $method, string $pattern, array|callable $handler, array $middleware = []): void
    {
        $normalized = '/' . trim($pattern, '/');
        if ($normalized !== '/') {
            $normalized = rtrim($normalized, '/');
        }

        $regex = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            static function (array $m): string {
                return '(?P<' . $m[1] . '>[^/]+)';
            },
            $normalized,
        );

        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $normalized,
            'regex' => '#^' . $regex . '$#u',
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(Request $request): Response
    {
        $path = $request->path();
        $method = $request->method();
        $pathMatched = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }

            $pathMatched = true;
            if ($route['method'] !== $method) {
                continue;
            }

            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = $value;
                }
            }
            $request->setRouteParams($params);

            $middlewareChain = array_merge($this->globalMiddleware, $route['middleware']);
            $coreHandler = function (Request $req) use ($route): Response {
                $handler = $route['handler'];
                if (is_array($handler)) {
                    [$controllerClass, $action] = $handler;
                    $controller = new $controllerClass();
                    return $controller->$action($req);
                }
                return $handler($req);
            };

            $pipeline = array_reduce(
                array_reverse($middlewareChain),
                static function (callable $next, string $middlewareClass): callable {
                    return static function (Request $req) use ($next, $middlewareClass): Response {
                        /** @var MiddlewareInterface $middleware */
                        $middleware = new $middlewareClass();
                        return $middleware->handle($req, $next);
                    };
                },
                $coreHandler,
            );

            return $pipeline($request);
        }

        if ($pathMatched) {
            if ($request->wantsJson()) {
                return Response::json(['error' => 'Phương thức HTTP không được hỗ trợ.'], 405);
            }
            return Response::html('<h1>405 - Method Not Allowed</h1>', 405);
        }

        if ($request->wantsJson()) {
            return Response::json(['error' => 'Không tìm thấy endpoint.'], 404);
        }
        return Response::html(
            '<h1>404 - Không tìm thấy trang</h1><p><a href="' .
                htmlspecialchars($request->url('/')) .
                '">Quay về trang chủ</a></p>',
            404,
        );
    }
}
