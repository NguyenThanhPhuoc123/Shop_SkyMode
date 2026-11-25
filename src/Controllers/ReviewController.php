<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\ReviewService;

final class ReviewController
{
    public function store(Request $request): Response
    {
        $user = Session::user();
        if ($user === null) {
            return Response::json(['status' => 'error', 'message' => 'Vui lòng đăng nhập để đánh giá.'], 401);
        }

        $productId = (int) $request->input('product_id', 0);
        $rating = (int) $request->input('rating', 0);
        $comment = (string) $request->input('comment', '');

        $result = (new ReviewService())->submit($productId, $user, $rating, $comment);
        if (!$result['ok']) {
            return Response::json(['status' => 'error', 'message' => $result['message']], 400);
        }

        return Response::json(['status' => 'success', 'message' => $result['message']]);
    }
}
