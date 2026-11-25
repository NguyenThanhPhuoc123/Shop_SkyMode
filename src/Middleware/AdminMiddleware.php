<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class AdminMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        if (!Session::isAdmin()) {
            if ($request->wantsJson()) {
                return Response::json(['error' => 'Bạn không có quyền truy cập quản trị.'], 403);
            }
            return Response::redirect($request->url('/login'));
        }

        return $next($request);
    }
}
