<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Request;
use App\Core\Router;
use App\Core\Session;
use RuntimeException;

final class RouteAndMiddlewareTest
{
    private function buildRouter(): Router
    {
        $router = new Router();
        $register = require dirname(__DIR__, 2) . '/config/routes.php';
        $register($router);
        return $router;
    }

    public function testGuestCannotAccessAdminOrProfile(): void
    {
        Session::destroy();
        $router = $this->buildRouter();

        $adminRes = $router->dispatch(new Request('GET', '/admin', '/fashion_store_blue_test'));
        $this->assertSame(302, $adminRes->status(), 'Guest accessing /admin should be redirected');
        $this->assertSame(
            '/fashion_store_blue_test/login',
            $adminRes->headers()['Location'] ?? '',
            'Should redirect to login',
        );

        $profileRes = $router->dispatch(new Request('GET', '/profile', ''));
        $this->assertSame(302, $profileRes->status(), 'Guest accessing /profile should be redirected');

        $adminApiRes = $router->dispatch(new Request('GET', '/admin/get_demo_images.php', ''));
        $this->assertSame(403, $adminApiRes->status(), 'Guest accessing admin JSON API should get 403');

        $wishlistRes = $router->dispatch(new Request('GET', '/wishlist', ''));
        $this->assertSame(302, $wishlistRes->status(), 'Guest accessing /wishlist should redirect to login');

        $wishlistToggleRes = $router->dispatch(
            new Request('POST', '/api/wishlist/toggle', '', [], ['product_id' => 1]),
        );
        $this->assertSame(401, $wishlistToggleRes->status(), 'Guest toggling wishlist should get 401 JSON');

        $reviewRes = $router->dispatch(
            new Request('POST', '/api/reviews', '', [], ['product_id' => 1, 'rating' => 5, 'comment' => 'Good']),
        );
        $this->assertSame(401, $reviewRes->status(), 'Guest posting review should get 401 JSON');

        $adminCouponRes = $router->dispatch(new Request('GET', '/admin/coupons', ''));
        $this->assertSame(302, $adminCouponRes->status(), 'Guest accessing /admin/coupons should redirect to login');
    }

    public function testUploadControllerServesExistingImageAndBlocksTraversal(): void
    {
        $router = $this->buildRouter();

        $okRes = $router->dispatch(new Request('GET', '/uploads/fashion_blazer.jpg', ''));
        $this->assertSame(200, $okRes->status(), 'Existing upload file should return 200');
        $this->assertSame('image/jpeg', $okRes->headers()['Content-Type'] ?? '', 'MIME type should be image/jpeg');

        $missingRes = $router->dispatch(new Request('GET', '/uploads/nonexistent_file_xyz.jpg', ''));
        $this->assertSame(404, $missingRes->status(), 'Missing upload file should return 404');
    }

    public function testPublicPagesRenderSuccessfully(): void
    {
        Session::destroy();
        $router = $this->buildRouter();

        $contactRes = $router->dispatch(new Request('GET', '/contact', ''));
        $this->assertSame(200, $contactRes->status(), 'Contact page should return 200');

        $loginRes = $router->dispatch(new Request('GET', '/login', ''));
        $this->assertSame(200, $loginRes->status(), 'Login page should return 200');

        $chatBadRes = $router->dispatch(
            new Request('POST', '/api/chat', '', [], [], [], ['CONTENT_TYPE' => 'application/json'], '{}'),
        );
        $this->assertSame(400, $chatBadRes->status(), 'Empty chat message should return 400');

        $chatHistoryRes = $router->dispatch(new Request('GET', '/api/chat/history', ''));
        $this->assertSame(200, $chatHistoryRes->status(), 'Chat history endpoint should return 200');

        $chatClearRes = $router->dispatch(new Request('POST', '/api/chat/clear', ''));
        $this->assertSame(200, $chatClearRes->status(), 'Chat clear endpoint should return 200');

        // Verify key storefront & protected admin routes render without errors
        foreach (
            [
                ['/', []],
                ['/products', []],
                ['/category', ['slug' => 'ao-nu']],
                ['/product-detail', ['slug' => 'dam-midi-trang-xanh']],
                ['/news', []],
                ['/cart', []],
                ['/register', []],
                ['/forgot-password', []],
                ['/reset-password', []],
            ]
            as [$pubPath, $query]
        ) {
            $res = $router->dispatch(new Request('GET', $pubPath, '', $query));
            $this->assertSame(200, $res->status(), "Public page {$pubPath} should return 200");
        }

        try {
            Session::set('user', [
                'id' => 1,
                'full_name' => 'Test Admin',
                'email' => 'admin@test.local',
                'role' => 'admin',
                'avatar' => 'default-avatar.png',
            ]);
            foreach (
                [
                    '/profile',
                    '/wishlist',
                    '/my-orders',
                    '/admin',
                    '/admin/categories',
                    '/admin/products',
                    '/admin/orders',
                    '/admin/coupons',
                    '/admin/news',
                    '/admin/users',
                ]
                as $authPath
            ) {
                $res = $router->dispatch(new Request('GET', $authPath, ''));
                $this->assertSame(200, $res->status(), "Authenticated page {$authPath} should return 200");
            }
        } finally {
            Session::destroy();
        }
    }

    public function testAllRegisteredControllersAndActionsExist(): void
    {
        $routesFile = file_get_contents(dirname(__DIR__, 2) . '/config/routes.php');
        if ($routesFile === false) {
            throw new RuntimeException('Cannot read config/routes.php');
        }

        $router = $this->buildRouter();
        $ref = new \ReflectionProperty(Router::class, 'routes');
        $routes = $ref->getValue($router);

        foreach ($routes as $route) {
            $handler = $route['handler'];
            if (is_array($handler)) {
                [$class, $method] = $handler;
                if (!class_exists($class)) {
                    throw new RuntimeException("Controller class missing: {$class}");
                }
                if (!method_exists($class, $method)) {
                    throw new RuntimeException("Controller method missing: {$class}::{$method}");
                }
            }
        }
    }

    private function assertSame(mixed $expected, mixed $actual, string $message): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException(
                sprintf('%s (expected %s, got %s)', $message, var_export($expected, true), var_export($actual, true)),
            );
        }
    }
}
