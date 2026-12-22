<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Env;
use App\Core\Session;
use App\Models\Order;
use App\Repositories\OrderRepository;

/**
 * Dịch vụ giả lập Cổng thanh toán Sandbox (VietQR / MoMo-ZaloPay / VNPay-NAPAS-Card).
 * Cung cấp chữ ký HMAC-SHA256, mã OTP kiểm thử và cập nhật trạng thái thanh toán về đơn hàng.
 */
final class PaymentSandboxService
{
    public const DEMO_OTP = '123456';

    private const GATEWAY_PROFILES = [
        'bank_transfer' => [
            'code' => 'QR',
            'gateway_name' => 'Chuyển khoản VietQR',
            'provider' => 'MB Bank • Chuyển nhanh NAPAS 24/7',
            'accent' => '#075fb8',
            'require_otp' => false,
        ],
        'ewallet' => [
            'code' => 'WALLET',
            'gateway_name' => 'Thanh toán Ví điện tử',
            'provider' => 'Hỗ trợ Ví MoMo & ZaloPay • Bảo mật OTP',
            'accent' => '#a50064',
            'require_otp' => true,
        ],
        'card' => [
            'code' => 'VNP',
            'gateway_name' => 'Thanh toán Thẻ ATM / Quốc tế',
            'provider' => 'Cổng thanh toán VNPay • NAPAS / Visa / Mastercard',
            'accent' => '#005baa',
            'require_otp' => true,
        ],
    ];

    public function __construct(private ?OrderRepository $orders = null, private ?CartService $cart = null)
    {
        $this->orders = $orders ?? new OrderRepository();
        $this->cart = $cart ?? new CartService();
    }

    /**
     * @return array<string, mixed>
     */
    public static function gatewayProfile(string $paymentMethod): array
    {
        return self::GATEWAY_PROFILES[$paymentMethod] ?? self::GATEWAY_PROFILES['bank_transfer'];
    }

    public static function signPayload(int $orderId, float $amount, string $method): string
    {
        $secret = (string) Env::get('APP_KEY', 'skymode-sandbox-secret-2026');
        if ($secret === '') {
            $secret = 'skymode-sandbox-secret-2026';
        }
        $data = sprintf('%d|%.2f|%s', $orderId, $amount, $method);
        return hash_hmac('sha256', $data, $secret);
    }

    public static function verifySignature(int $orderId, float $amount, string $method, string $signature): bool
    {
        if ($signature === '') {
            return false;
        }
        return hash_equals(self::signPayload($orderId, $amount, $method), $signature);
    }

    public static function generateTransactionId(string $paymentMethod, int $orderId): string
    {
        $profile = self::gatewayProfile($paymentMethod);
        $prefix = (string) ($profile['code'] ?? 'SBX');
        $rand = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        return sprintf('SBX-%s-%s-%04d-%s', $prefix, date('Ymd'), $orderId, $rand);
    }

    /**
     * @return array{ok: bool, order?: array<string, mixed>, profile?: array<string, mixed>, signature?: string, error?: string}
     */
    public function prepareSession(int $orderId, int $userId, bool $isAdmin = false): array
    {
        $order = $this->orders->findById($orderId);
        if ($order === null) {
            return ['ok' => false, 'error' => 'Không tìm thấy đơn hàng cần thanh toán.'];
        }
        if (!$isAdmin && (int) $order['user_id'] !== $userId) {
            return ['ok' => false, 'error' => 'Bạn không có quyền truy cập giao dịch này.'];
        }
        if ((string) ($order['status'] ?? '') === 'cancelled') {
            return ['ok' => false, 'error' => 'Đơn hàng này đã bị hủy, không thể thanh toán.'];
        }

        $method = (string) ($order['payment_method'] ?? 'cod');
        if (!Order::isOnlinePaymentMethod($method)) {
            return ['ok' => false, 'error' => 'Đơn hàng thanh toán COD không cần qua cổng thanh toán trực tuyến.'];
        }

        return [
            'ok' => true,
            'order' => $order,
            'profile' => self::gatewayProfile($method),
            'signature' => self::signPayload($orderId, (float) $order['total_amount'], $method),
        ];
    }

    /**
     * @return array{
     *     ok: bool,
     *     outcome: string,
     *     order_id?: int,
     *     total_amount?: float,
     *     payment_method?: string,
     *     payment_status?: string,
     *     transaction_id?: string,
     *     message?: string
     * }
     */
    public function processCallback(
        int $orderId,
        int $userId,
        bool $isAdmin,
        string $action,
        string $signature,
        string $otp = '',
        string $channel = '',
    ): array {
        $prep = $this->prepareSession($orderId, $userId, $isAdmin);
        if (!$prep['ok']) {
            return [
                'ok' => false,
                'outcome' => 'invalid',
                'message' => (string) ($prep['error'] ?? 'Giao dịch không hợp lệ.'),
            ];
        }

        $order = $prep['order'];
        $method = (string) ($order['payment_method'] ?? 'bank_transfer');
        $amount = (float) ($order['total_amount'] ?? 0);

        if (!self::verifySignature($orderId, $amount, $method, $signature)) {
            return [
                'ok' => false,
                'outcome' => 'invalid',
                'message' => 'Phiên giao dịch không hợp lệ hoặc đã hết hạn.',
            ];
        }

        if ((string) ($order['payment_status'] ?? 'unpaid') === 'paid') {
            return [
                'ok' => true,
                'outcome' => 'paid',
                'order_id' => $orderId,
                'total_amount' => $amount,
                'payment_method' => $method,
                'payment_status' => 'paid',
                'transaction_id' => (string) ($order['payment_transaction_id'] ?? ''),
                'message' => 'Đơn hàng đã được thanh toán trước đó.',
            ];
        }

        $txnId = self::generateTransactionId($method, $orderId);
        if ($channel !== '') {
            $cleanChannel = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $channel) ?: '');
            if ($cleanChannel !== '') {
                $txnId = 'SBX-' . substr($cleanChannel, 0, 6) . '-' . date('Ymd') . '-' . sprintf('%04d', $orderId);
            }
        }

        if ($action === 'success') {
            $profile = self::gatewayProfile($method);
            $requiresOtp = (bool) ($profile['require_otp'] ?? false);
            if ($requiresOtp && trim($otp) !== self::DEMO_OTP) {
                return [
                    'ok' => false,
                    'outcome' => 'otp_error',
                    'order_id' => $orderId,
                    'message' => 'Mã OTP xác thực không chính xác. Vui lòng kiểm tra và thử lại.',
                ];
            }

            $confirm = $this->orders->confirmOnlinePaymentAndDeductStock($orderId, $txnId);
            if (!$confirm['ok']) {
                return [
                    'ok' => false,
                    'outcome' => 'failed',
                    'order_id' => $orderId,
                    'payment_status' => 'unpaid',
                    'message' => (string) ($confirm['error'] ?? 'Không đủ tồn kho để hoàn tất thanh toán.'),
                ];
            }

            if ((int) Session::get('pending_online_order_id', 0) === $orderId) {
                $this->cart->completeCheckout();
                Session::remove('pending_online_order_id');
            }

            return [
                'ok' => true,
                'outcome' => 'paid',
                'order_id' => $orderId,
                'total_amount' => $amount,
                'payment_method' => $method,
                'payment_status' => 'paid',
                'transaction_id' => $txnId,
                'message' => 'Thanh toán thành công! Đơn hàng của bạn đang được xử lý.',
            ];
        }

        if ($action === 'cancel') {
            $this->orders->deleteUnpaidPendingOrder($orderId, $userId, $isAdmin);
            if ((int) Session::get('pending_online_order_id', 0) === $orderId) {
                Session::remove('pending_online_order_id');
            }

            return [
                'ok' => true,
                'outcome' => 'cancelled',
                'order_id' => $orderId,
                'payment_status' => 'unpaid',
                'message' => 'Bạn đã hủy giao dịch thanh toán. Sản phẩm vẫn được giữ nguyên trong giỏ hàng.',
            ];
        }

        // Trường hợp thanh toán bị từ chối
        $this->orders->updatePaymentResult($orderId, 'failed', $txnId, false);

        return [
            'ok' => false,
            'outcome' => 'failed',
            'order_id' => $orderId,
            'payment_status' => 'failed',
            'transaction_id' => $txnId,
            'message' => 'Giao dịch không thành công. Vui lòng kiểm tra lại thông tin thanh toán và thử lại.',
        ];
    }
}
