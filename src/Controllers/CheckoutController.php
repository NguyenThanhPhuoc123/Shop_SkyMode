<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\OrderService;
use App\Services\ProductService;

final class CheckoutController
{
    public function buyNow(Request $request): Response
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

        $cartService = new CartService();
        $res = $cartService->setBuyNowItem($product, $qty, $size, $color);
        if (!$res['ok']) {
            return Response::json(['status' => 'error', 'message' => $res['error'] ?? 'Không thể đặt hàng.'], 400);
        }

        if (Session::user() === null) {
            return Response::json(
                [
                    'status' => 'unauthenticated',
                    'message' => 'Vui lòng đăng nhập để thanh toán sản phẩm này.',
                    'login_url' => $request->url('/login'),
                ],
                401,
            );
        }

        return Response::json([
            'status' => 'success',
            'redirect' => $request->url('/checkout'),
        ]);
    }

    public function syncSelection(Request $request): Response
    {
        $includeBuyNow = (string) $request->input('include_buy_now', '1') === '1';
        $rawKeys = $request->input('cart_keys', '[]');
        if (is_string($rawKeys)) {
            $decoded = json_decode($rawKeys, true);
            $cartKeys = is_array($decoded) ? $decoded : [];
        } elseif (is_array($rawKeys)) {
            $cartKeys = $rawKeys;
        } else {
            $cartKeys = [];
        }

        $cartService = new CartService();
        $res = $cartService->syncCheckoutSelection($includeBuyNow, $cartKeys);
        if (!$res['ok']) {
            return Response::json(
                ['status' => 'error', 'message' => $res['error'] ?? 'Vui lòng chọn ít nhất 1 sản phẩm.'],
                400,
            );
        }

        $subtotal = $cartService->checkoutSubtotal();
        $couponEval = (new CouponService())->evaluateCartCoupon($cartService, $subtotal);

        return Response::json([
            'status' => 'success',
            'selected_count' => count($cartService->checkoutItems()),
            'subtotal' => $subtotal,
            'coupon_code' => $couponEval['code'],
            'discount_amount' => $couponEval['discount'],
            'total_money' => $couponEval['final_total'],
            'coupon_notice' => $couponEval['notice'],
        ]);
    }

    public function index(Request $request): Response
    {
        $user = Session::user();
        $cartService = new CartService();
        $items = $cartService->checkoutItems();

        if ($user === null) {
            return Response::redirect($request->url('/login'));
        }
        if ($items === []) {
            return Response::redirect($request->url('/cart'));
        }

        $subtotal = $cartService->checkoutSubtotal();
        $couponService = new CouponService();
        $couponEval = $couponService->evaluateCartCoupon($cartService, $subtotal);

        return View::render('shop/checkout', $request, [
            'u' => $user,
            'cart' => $items,
            'all_cart_items' => $cartService->items(),
            'buy_now_item' => $cartService->buyNowItem(),
            'include_buy_now' => $cartService->isBuyNowIncluded(),
            'selected_cart_keys' => $cartService->selectedCartKeysForCheckout(),
            'checkout_mode' => $cartService->checkoutMode(),
            'subtotal' => $subtotal,
            'coupon_code' => $couponEval['code'],
            'discount_amount' => $couponEval['discount'],
            'total_money' => $couponEval['final_total'],
            'coupon_notice' => $couponEval['notice'],
            'available_coupons' => $couponService->availableCoupons(),
            'checkout_error' => (string) Session::pull('checkout_error', ''),
        ]);
    }

    public function store(Request $request): Response
    {
        $user = Session::user();
        $cartService = new CartService();

        if ($user === null || $cartService->checkoutItems() === []) {
            return Response::redirect($request->url('/cart'));
        }

        $result = (new OrderService())->placeOrder(
            (int) $user['id'],
            (string) $request->input('full_name', ''),
            (string) $request->input('phone', ''),
            (string) $request->input('address', ''),
            (string) $request->input('note', ''),
            (string) $request->input('payment_method', 'cod'),
        );

        if (!$result['ok']) {
            Session::set(
                'checkout_error',
                (string) ($result['error'] ?? 'Không thể đặt hàng, vui lòng kiểm tra lại giỏ hàng.'),
            );
            return Response::redirect($request->url('/checkout'));
        }

        Session::set('last_order_info', [
            'order_id' => $result['order_id'] ?? null,
            'total_amount' => $result['total_amount'] ?? 0,
            'payment_method' => $result['payment_method'] ?? 'cod',
        ]);

        return Response::redirect($request->url('/order-success'));
    }

    public function success(Request $request): Response
    {
        $lastOrder = Session::pull('last_order_info', null);
        return View::render('shop/order-success', $request, [
            'last_order' => is_array($lastOrder) ? $lastOrder : null,
        ]);
    }
}
