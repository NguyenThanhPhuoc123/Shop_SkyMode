<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\ChatService;

final class ChatController
{
    public function reply(Request $request): Response
    {
        $input = $request->json();
        if (!is_array($input)) {
            return Response::json(['error' => 'Dữ liệu gửi lên không hợp lệ.'], 400);
        }

        $result = (new ChatService())->ask((string) ($input['message'] ?? ''));
        return Response::json($result['payload'], $result['status']);
    }
}
