<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\ReviewService;
use App\Services\WishlistService;

final class WishlistController
{
    public function index(Request $request): Response
    {
        $user = Session::user();
        $products = (new WishlistService())->listProducts((int) $user['id']);
        $reviewSummaries = (new ReviewService())->summariesForProductList($products);

        return View::render('shop/wishlist', $request, [
            'products' => $products,
            'review_summaries' => $reviewSummaries,
        ]);
    }

    public function toggle(Request $request): Response
    {
        $user = Session::user();
        if ($user === null) {
            return Response::json(
                [
                    'status' => 'unauthenticated',
                    'message' => 'Vui lòng đăng nhập để lưu sản phẩm yêu thích.',
                ],
                401,
            );
        }

        $productId = (int) $request->input('product_id', 0);
        if ($productId <= 0) {
            return Response::json(['status' => 'error', 'message' => 'Sản phẩm không hợp lệ.'], 400);
        }

        $result = (new WishlistService())->toggle((int) $user['id'], $productId);
        return Response::json([
            'status' => 'success',
            'favorited' => $result['favorited'],
            'count' => $result['count'],
        ]);
    }
}
