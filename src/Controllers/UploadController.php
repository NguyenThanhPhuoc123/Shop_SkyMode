<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\UploadService;

final class UploadController
{
    public function show(Request $request): Response
    {
        $filename = (string) $request->param('filename', '');
        $resolved = (new UploadService())->resolvePublicFile($filename);

        if ($resolved === null) {
            return Response::html('Not Found', 404);
        }

        return Response::file($resolved['path'], $resolved['mime']);
    }
}
