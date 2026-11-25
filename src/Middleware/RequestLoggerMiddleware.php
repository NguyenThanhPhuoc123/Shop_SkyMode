<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;

final class RequestLoggerMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        $response = $next($request);

        if (!str_starts_with($request->path(), '/uploads/')) {
            Logger::info($request->method() . ' ' . $request->path(), [
                'status' => $response->status(),
            ]);
        }

        return $response;
    }
}
