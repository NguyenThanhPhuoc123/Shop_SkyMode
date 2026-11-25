<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    /** @var array<string, string> */
    private array $routeParams = [];

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     * @param array<string, mixed> $files
     * @param array<string, mixed> $server
     */
    public function __construct(
        private string $method,
        private string $path,
        private string $basePath,
        private array $query = [],
        private array $post = [],
        private array $files = [],
        private array $server = [],
        private ?string $rawBody = null
    ) {
    }

    public static function capture(): self
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $rawPath = (string) (parse_url($requestUri, PHP_URL_PATH) ?: '/');
        $rawPath = rawurldecode($rawPath);

        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $scriptDir = rtrim(dirname($scriptName), '/');
        if ($scriptDir === '.') {
            $scriptDir = '';
        }

        $basePath = '';
        if ($scriptDir !== '' && ($rawPath === $scriptDir || str_starts_with($rawPath, $scriptDir . '/'))) {
            $basePath = $scriptDir;
        } elseif ($scriptDir !== '' && str_ends_with($scriptDir, '/public')) {
            $parentDir = rtrim(substr($scriptDir, 0, -strlen('/public')), '/');
            if ($parentDir !== '' && ($rawPath === $parentDir || str_starts_with($rawPath, $parentDir . '/'))) {
                $basePath = $parentDir;
            }
        }

        $path = $rawPath;
        if ($basePath !== '' && str_starts_with($path, $basePath)) {
            $path = substr($path, strlen($basePath));
        }

        $path = '/' . trim($path, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        return new self(
            $method,
            $path,
            $basePath,
            $_GET,
            $_POST,
            $_FILES,
            $_SERVER,
            null
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function basePath(): string
    {
        return $this->basePath;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->post)) {
            return $this->post[$key];
        }
        return $this->query[$key] ?? $default;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function json(): ?array
    {
        $body = $this->rawBody ?? file_get_contents('php://input');
        if (!is_string($body) || trim($body) === '') {
            return null;
        }
        $decoded = json_decode($body, true);
        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function file(string $key): ?array
    {
        return isset($this->files[$key]) && is_array($this->files[$key]) ? $this->files[$key] : null;
    }

    /**
     * @param array<string, string> $params
     */
    public function setRouteParams(array $params): void
    {
        $this->routeParams = $params;
    }

    public function param(string $key, ?string $default = null): ?string
    {
        return $this->routeParams[$key] ?? $default;
    }

    public function wantsJson(): bool
    {
        $accept = strtolower((string) ($this->server['HTTP_ACCEPT'] ?? ''));
        $contentType = strtolower((string) ($this->server['CONTENT_TYPE'] ?? ''));
        return str_contains($accept, 'application/json')
            || str_contains($contentType, 'application/json')
            || str_starts_with($this->path, '/api/')
            || in_array($this->path, [
                '/chat_api.php',
                '/ajax_cart.php',
                '/handle_cart_actions.php',
                '/get_order_detail.php',
                '/admin/get_demo_images.php',
                '/admin/process_orders_ajax.php',
            ], true);
    }

    public function url(string $path = '/'): string
    {
        $normalized = '/' . ltrim($path, '/');
        if ($normalized === '//') {
            $normalized = '/';
        }
        return $this->basePath . $normalized;
    }
}
