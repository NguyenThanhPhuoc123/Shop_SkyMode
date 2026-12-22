<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\Order;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\OrderService;
use App\Services\PaymentSandboxService;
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

        $orderId = (int) ($result['order_id'] ?? 0);
        $paymentMethod = (string) ($result['payment_method'] ?? 'cod');
        $totalAmount = (float) ($result['total_amount'] ?? 0);

        if ($orderId > 0 && Order::isOnlinePaymentMethod($paymentMethod)) {
            return Response::redirect($request->url('/payment/sandbox?order_id=' . $orderId));
        }

        Session::set('last_order_info', [
            'order_id' => $orderId,
            'total_amount' => $totalAmount,
            'payment_method' => $paymentMethod,
            'payment_status' => 'unpaid',
            'transaction_id' => null,
        ]);

        return Response::redirect($request->url('/order-success'));
    }

    public function sandbox(Request $request): Response
    {
        $user = Session::user();
        if ($user === null) {
            return Response::redirect($request->url('/login'));
        }

        $orderId = (int) $request->query('order_id', 0);
        if ($orderId <= 0) {
            return Response::redirect($request->url('/my-orders'));
        }

        $isAdmin = ($user['role'] ?? '') === 'admin';
        $sandbox = new PaymentSandboxService();
        $prep = $sandbox->prepareSession($orderId, (int) $user['id'], $isAdmin);

        if (!$prep['ok']) {
            Session::set('orders_flash_error', (string) ($prep['error'] ?? 'Không thể mở cổng thanh toán.'));
            return Response::redirect($request->url('/my-orders'));
        }

        $order = $prep['order'];
        if ((string) ($order['payment_status'] ?? 'unpaid') === 'paid') {
            Session::set('last_order_info', [
                'order_id' => $orderId,
                'total_amount' => (float) ($order['total_amount'] ?? 0),
                'payment_method' => (string) ($order['payment_method'] ?? 'bank_transfer'),
                'payment_status' => 'paid',
                'transaction_id' => (string) ($order['payment_transaction_id'] ?? ''),
            ]);
            return Response::redirect($request->url('/order-success'));
        }

        return View::render('shop/payment-sandbox', $request, [
            'order' => $order,
            'profile' => $prep['profile'],
            'signature' => $prep['signature'],
            'demo_otp' => PaymentSandboxService::DEMO_OTP,
            'sandbox_error' => (string) Session::pull('sandbox_error', ''),
        ]);
    }

    public function confirmSandbox(Request $request): Response
    {
        $user = Session::user();
        if ($user === null) {
            return Response::redirect($request->url('/login'));
        }

        $orderId = (int) $request->input('order_id', 0);
        $action = (string) $request->input('sandbox_action', 'fail');
        $signature = (string) $request->input('signature', '');
        $otp = (string) $request->input('otp', '');
        $channel = (string) $request->input('channel', '');

        $isAdmin = ($user['role'] ?? '') === 'admin';
        $res = (new PaymentSandboxService())->processCallback(
            $orderId,
            (int) $user['id'],
            $isAdmin,
            $action,
            $signature,
            $otp,
            $channel,
        );

        if ($res['outcome'] === 'paid') {
            Session::set('last_order_info', [
                'order_id' => (int) ($res['order_id'] ?? $orderId),
                'total_amount' => (float) ($res['total_amount'] ?? 0),
                'payment_method' => (string) ($res['payment_method'] ?? 'bank_transfer'),
                'payment_status' => 'paid',
                'transaction_id' => (string) ($res['transaction_id'] ?? ''),
            ]);
            return Response::redirect($request->url('/order-success'));
        }

        if ($res['outcome'] === 'cancelled') {
            $cartService = new CartService();
            if ($cartService->checkoutItems() !== []) {
                Session::set(
                    'checkout_error',
                    (string) ($res['message'] ??
                        'Bạn đã hủy giao dịch thanh toán. Sản phẩm vẫn được giữ nguyên trong giỏ hàng.'),
                );
                return Response::redirect($request->url('/checkout'));
            }
            Session::set('orders_flash_info', (string) ($res['message'] ?? 'Đã hủy giao dịch thanh toán.'));
            return Response::redirect($request->url('/my-orders'));
        }

        if ($res['outcome'] === 'invalid') {
            Session::set('orders_flash_error', (string) ($res['message'] ?? 'Giao dịch không hợp lệ.'));
            return Response::redirect($request->url('/my-orders'));
        }

        Session::set('sandbox_error', (string) ($res['message'] ?? 'Thanh toán Sandbox thất bại.'));
        return Response::redirect($request->url('/payment/sandbox?order_id=' . $orderId));
    }

    public function success(Request $request): Response
    {
        $lastOrder = Session::pull('last_order_info', null);
        return View::render('shop/order-success', $request, [
            'last_order' => is_array($lastOrder) ? $lastOrder : null,
        ]);
    }
}
