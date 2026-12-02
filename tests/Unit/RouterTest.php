<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use RuntimeException;

final class RouterTest
{
    public function testRouteMatchingAndParams(): void
    {
        $router = new Router();
        $router->get('/uploads/{filename}', static function (Request $req): Response {
            return Response::json(['file' => $req->param('filename')]);
        });

        $req = new Request('GET', '/uploads/banner1.webp', '');
        $res = $router->dispatch($req);

        $this->assertSame(200, $res->status(), 'Route should return 200');
        $this->assertSame('{"file":"banner1.webp"}', $res->body(), 'Param should be extracted');
    }

    public function testMethodNotAllowedAndNotFound(): void
    {
        $router = new Router();
        $router->post('/api/chat', static fn(): Response => Response::json(['ok' => true]));

        $res405 = $router->dispatch(new Request('GET', '/api/chat', ''));
        $this->assertSame(405, $res405->status(), 'Wrong HTTP method should return 405');

        $res404 = $router->dispatch(new Request('GET', '/does-not-exist', ''));
        $this->assertSame(404, $res404->status(), 'Unknown route should return 404');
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
