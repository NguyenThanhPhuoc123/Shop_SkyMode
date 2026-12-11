<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\FlashSaleService;
use App\Services\ProductService;
use App\Services\ReviewService;

final class CartController
{
    public function index(Request $request): Response
    {
        $cartService = new CartService();
        $couponService = new CouponService();
        $productService = new ProductService();
        $cartItems = $cartService->items();
        $couponEval = $couponService->evaluateCartCoupon($cartService);
        $relatedProducts = $productService->relatedForCart($cartItems, 4);
        $relatedReviewSummaries = (new ReviewService())->summariesForProductList($relatedProducts);

        return View::render('shop/cart', $request, [
            'cart' => $cartItems,
            'subtotal' => $cartService->totalAmount(),
            'coupon_code' => $couponEval['code'],
            'discount_amount' => $couponEval['discount'],
            'total_money' => $couponEval['final_total'],
            'coupon_notice' => $couponEval['notice'],
            'available_coupons' => $couponService->availableCoupons(),
            'flash_error' => (string) Session::pull('checkout_error', ''),
            'related_products' => $relatedProducts,
            'related_review_summaries' => $relatedReviewSummaries,
            'flash_sale_active' => FlashSaleService::isActive(),
        ]);
    }

    public function add(Request $request): Response
    {
        $id = (int) $request->input('id', 0);
        $qty = max(1, (int) $request->input('quantity', 1));
        $size = (string) $request->input('size', '');
        $color = (string) $request->input('color', '');

        if ($id <= 0) {
            return Response::json(['status' => 'error', 'message' => 'Sản phẩm không hợp lệ.'], 400);
        }

        $product = (new ProductService())->findById($id);
        if ($product === null) {
            return Response::json(['status' => 'error', 'message' => 'Không tìm thấy sản phẩm.'], 404);
        }

        $result = (new CartService())->addProduct($product, $qty, $size, $color);
        if (!$result['ok']) {
            return Response::json(
                [
                    'status' => 'error',
                    'message' => $result['error'] ?? 'Không thể thêm sản phẩm vào giỏ.',
                    'total_items' => $result['total_items'],
                ],
                400,
            );
        }

        return Response::json([
            'status' => 'success',
            'total_items' => $result['total_items'],
        ]);
    }

    public function action(Request $request): Response
    {
        $action = (string) $request->input('action', '');
        $itemKey = (string) $request->input('key', (string) $request->input('id', ''));
        $cartService = new CartService();

        if ($action === 'update') {
            $delta = (int) $request->input('delta', 0);
            $items = $cartService->items();
            $liveStock = null;
            $perSizeStock = false;
            if (isset($items[$itemKey])) {
                $product = (new ProductService())->findById((int) $items[$itemKey]['product_id']);
                if ($product !== null) {
                    $sizeStock = CartService::resolveSizeStock($product, (string) ($items[$itemKey]['size'] ?? ''));
                    if ($sizeStock !== null) {
                        $liveStock = $sizeStock;
                        $perSizeStock = true;
                    } else {
                        $liveStock = (int) ($product['stock_quantity'] ?? 0);
                    }
                }
            }

            $res = $cartService->updateQuantity($itemKey, $delta, $liveStock, $perSizeStock);
            if (!$res['ok']) {
                return Response::json(
                    ['status' => 'error', 'message' => $res['error'] ?? 'Không thể cập nhật số lượng.'],
                    400,
                );
            }
        } elseif ($action === 'remove') {
            $cartService->remove($itemKey);
        }

        return Response::json(['status' => 'success']);
    }

    public function prepareSelectedCheckout(Request $request): Response
    {
        $rawKeys = $request->input('selected_keys', []);
        if (is_string($rawKeys)) {
            $decoded = json_decode($rawKeys, true);
            $keys = is_array($decoded) ? $decoded : [];
        } elseif (is_array($rawKeys)) {
            $keys = $rawKeys;
        } else {
            $keys = [];
        }

        $result = (new CartService())->setSelectedCartKeys($keys);
        if (!$result['ok']) {
            return Response::json(
                [
                    'status' => 'error',
                    'message' => $result['error'] ?? 'Vui lòng chọn ít nhất 1 sản phẩm.',
                ],
                400,
            );
        }

        return Response::json([
            'status' => 'success',
            'redirect' => $request->url('/checkout'),
        ]);
    }

    public function applyCoupon(Request $request): Response
    {
        $code = (string) $request->input('code', '');
        $context = (string) $request->input('context', 'cart');
        $cartService = new CartService();

        if ($context === 'checkout') {
            $subtotal = $cartService->checkoutSubtotal();
        } else {
            $rawKeys = $request->input('selected_keys', null);
            if (is_string($rawKeys) && $rawKeys !== '') {
                $decoded = json_decode($rawKeys, true);
                $subtotal =
                    is_array($decoded) && $decoded !== []
                        ? $cartService->subtotalForKeys($decoded)
                        : $cartService->totalAmount();
            } elseif (is_array($rawKeys) && $rawKeys !== []) {
                $subtotal = $cartService->subtotalForKeys($rawKeys);
            } else {
                $subtotal = $cartService->totalAmount();
            }
        }

        if ($subtotal <= 0) {
            return Response::json(
                ['status' => 'error', 'message' => 'Vui lòng chọn ít nhất 1 sản phẩm trước khi áp dụng mã.'],
                400,
            );
        }

        $result = (new CouponService())->validateForSubtotal($code, $subtotal);
        if (!$result['ok']) {
            return Response::json(['status' => 'error', 'message' => $result['message']], 400);
        }

        $cartService->setCouponCode($code);
        return Response::json([
            'status' => 'success',
            'message' => $result['message'],
            'discount' => $result['discount'],
        ]);
    }

    public function removeCoupon(Request $request): Response
    {
        (new CartService())->clearCoupon();
        return Response::json(['status' => 'success', 'message' => 'Đã gỡ mã giảm giá.']);
    }
}
