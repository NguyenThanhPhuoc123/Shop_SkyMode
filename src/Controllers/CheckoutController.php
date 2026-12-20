<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\OrderRepository;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\OrderService;
use App\Services\ProductService;
use App\Services\SePayService;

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

        // Bắt buộc chuyển khoản quét mã VietQR thật qua cổng SePay trước khi hoàn tất đơn
        if ($paymentMethod === 'bank_transfer' && $orderId > 0) {
            return Response::redirect($request->url('/checkout/vietqr?order_id=' . $orderId));
        }

        Session::set('last_order_info', [
            'order_id' => $orderId,
            'total_amount' => $result['total_amount'] ?? 0,
            'payment_method' => $paymentMethod,
            'payment_status' => 'unpaid',
        ]);

        return Response::redirect($request->url('/order-success'));
    }

    public function vietqr(Request $request): Response
    {
        $user = Session::user();
        $orderId = (int) $request->query('order_id', 0);
        if ($user === null || $orderId <= 0) {
            return Response::redirect($request->url('/my-orders'));
        }

        $order = (new OrderRepository())->findById($orderId);
        if ($order === null) {
            return Response::redirect($request->url('/my-orders'));
        }

        $isAdmin = ($user['role'] ?? '') === 'admin';
        if (!$isAdmin && (int) ($order['user_id'] ?? 0) !== (int) $user['id']) {
            return Response::redirect($request->url('/my-orders'));
        }

        if ((string) ($order['payment_status'] ?? 'unpaid') === 'paid') {
            return Response::redirect($request->url('/order-success?order_id=' . $orderId));
        }

        $sepay = new SePayService();
        $paymentRef = trim((string) ($order['payment_ref'] ?? '')) ?: SePayService::referenceForOrder($orderId);

        return View::render('shop/payment-vietqr', $request, [
            'order' => $order,
            'payment_ref' => $paymentRef,
            'qr_url' => $sepay->qrImageUrl($orderId, (float) ($order['total_amount'] ?? 0)),
            'bank_info' => $sepay->bankInfo(),
            'remaining_seconds' => $sepay->remainingSeconds($order),
        ]);
    }

    public function vietqrStatus(Request $request): Response
    {
        $user = Session::user();
        $orderId = (int) $request->query('order_id', 0);
        if ($user === null) {
            return Response::json(['status' => 'unauthenticated', 'message' => 'Vui lòng đăng nhập.'], 401);
        }
        if ($orderId <= 0) {
            return Response::json(['status' => 'error', 'message' => 'Mã đơn hàng không hợp lệ.'], 400);
        }

        $order = (new OrderRepository())->findById($orderId);
        if ($order === null) {
            return Response::json(['status' => 'error', 'message' => 'Không tìm thấy đơn hàng.'], 404);
        }

        $isAdmin = ($user['role'] ?? '') === 'admin';
        if (!$isAdmin && (int) ($order['user_id'] ?? 0) !== (int) $user['id']) {
            return Response::json(['status' => 'error', 'message' => 'Bạn không có quyền truy cập đơn hàng này.'], 403);
        }

        $force = (string) $request->query('force', '0') === '1';
        $result = (new SePayService())->verifyOrderPayment($order, $force);

        if (($result['status'] ?? '') === 'paid') {
            $result['redirect_url'] = $request->url('/order-success?order_id=' . $orderId);
        }

        return Response::json($result);
    }

    public function sepayWebhook(Request $request): Response
    {
        $payload = $request->json();
        if ($payload === []) {
            $payload = $request->post();
        }
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null);

        $res = (new SePayService())->handleWebhook($payload, is_string($authHeader) ? $authHeader : null);

        return Response::json(
            ['success' => $res['ok'], 'message' => $res['message'], 'order_id' => $res['order_id'] ?? null],
            $res['http_status'],
        );
    }

    public function success(Request $request): Response
    {
        $user = Session::user();
        $orderId = (int) $request->query('order_id', 0);
        $lastOrder = Session::pull('last_order_info', null);

        if ($orderId > 0 && $user !== null) {
            $order = (new OrderRepository())->findById($orderId);
            $isAdmin = ($user['role'] ?? '') === 'admin';
            if ($order !== null && ($isAdmin || (int) ($order['user_id'] ?? 0) === (int) $user['id'])) {
                // Chặn bỏ qua bước quét mã VietQR khi đơn chưa được xác nhận thanh toán thật
                if (
                    (string) ($order['payment_method'] ?? '') === 'bank_transfer' &&
                    (string) ($order['payment_status'] ?? 'unpaid') !== 'paid'
                ) {
                    return Response::redirect($request->url('/checkout/vietqr?order_id=' . $orderId));
                }

                $lastOrder = [
                    'order_id' => (int) $order['id'],
                    'total_amount' => (float) ($order['total_amount'] ?? 0),
                    'payment_method' => (string) ($order['payment_method'] ?? 'cod'),
                    'payment_status' => (string) ($order['payment_status'] ?? 'unpaid'),
                    'payment_ref' => (string) ($order['payment_ref'] ?? ''),
                    'payment_tx_id' => (string) ($order['payment_tx_id'] ?? ''),
                    'paid_at' => (string) ($order['paid_at'] ?? ''),
                ];
            }
        }

        return View::render('shop/order-success', $request, [
            'last_order' => is_array($lastOrder) ? $lastOrder : null,
        ]);
    }
}
