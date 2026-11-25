<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class AuthMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        if (Session::user() === null) {
            if ($request->wantsJson()) {
                return Response::json(['error' => 'Vui lòng đăng nhập để tiếp tục.'], 401);
            }
            return Response::redirect($request->url('/login'));
        }

        return $next($request);
    }
}
