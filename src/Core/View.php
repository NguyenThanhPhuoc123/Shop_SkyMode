<?php

declare(strict_types=1);

namespace App\Core;

use App\Services\CartService;
use App\Services\WishlistService;
use RuntimeException;
use Throwable;

final class View
{
    /**
     * @param array<string, mixed> $data
     */
    public static function render(string $viewName, Request $request, array $data = []): Response
    {
        $viewsPath = (string) Config::get('app.paths.views', dirname(__DIR__) . '/Views');
        $viewFile = $viewsPath . '/' . ltrim($viewName, '/') . '.php';

        if (!is_file($viewFile)) {
            throw new RuntimeException('View not found: ' . $viewName);
        }

        $baseUrl = $request->basePath();
        $currentPath = $request->path();
        $authUser = Session::user();
        $cartCount = (new CartService())->totalItems();

        $wishlistIds = [];
        $wishlistCount = 0;
        if ($authUser !== null) {
            try {
                $wishlistIds = (new WishlistService())->productIds((int) $authUser['id']);
                $wishlistCount = count($wishlistIds);
            } catch (Throwable) {
                $wishlistIds = [];
                $wishlistCount = 0;
            }
        }

        $url = static fn(string $path = '/'): string => $request->url($path);
        $asset = static fn(string $path): string => $baseUrl . '/assets/' . ltrim($path, '/');
        $uploadUrl = static fn(?string $file): string => $baseUrl .
            '/uploads/' .
            rawurlencode((string) ($file ?: 'default.png'));
        $e = static fn(mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $html = (string) ob_get_clean();

        return Response::html($html);
    }
}
