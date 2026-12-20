<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Env;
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
            'gateway_name' => 'VietQR Sandbox Gateway',
            'provider' => 'MB Bank • NAPAS 24/7 (Sandbox)',
            'accent' => '#075fb8',
            'require_otp' => false,
        ],
        'ewallet' => [
            'code' => 'WALLET',
            'gateway_name' => 'MoMo / ZaloPay Sandbox',
            'provider' => 'Ví điện tử giả lập (MoMo / ZaloPay Test)',
            'accent' => '#a50064',
            'require_otp' => true,
        ],
        'card' => [
            'code' => 'VNP',
            'gateway_name' => 'VNPay / NAPAS Sandbox',
            'provider' => 'Thẻ ATM nội địa NAPAS / Visa / Mastercard (Test)',
            'accent' => '#005baa',
            'require_otp' => true,
        ],
    ];

    public function __construct(private ?OrderRepository $orders = null)
    {
        $this->orders = $orders ?? new OrderRepository();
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
            return ['ok' => false, 'outcome' => 'invalid', 'message' => 'Chữ ký bảo mật phiên Sandbox không hợp lệ.'];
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
                    'message' => 'Mã OTP Sandbox không đúng. Vui lòng nhập mã test: ' . self::DEMO_OTP,
                ];
            }

            $this->orders->updatePaymentResult($orderId, 'paid', $txnId, true);

            return [
                'ok' => true,
                'outcome' => 'paid',
                'order_id' => $orderId,
                'total_amount' => $amount,
                'payment_method' => $method,
                'payment_status' => 'paid',
                'transaction_id' => $txnId,
                'message' => 'Thanh toán Sandbox thành công! Đơn hàng đã chuyển sang trạng thái Đang xử lý.',
            ];
        }

        if ($action === 'cancel') {
            $this->orders->updatePaymentResult($orderId, 'failed', $txnId, false);
            $this->orders->cancelPendingByUser($orderId, (int) $order['user_id']);

            return [
                'ok' => true,
                'outcome' => 'cancelled',
                'order_id' => $orderId,
                'payment_status' => 'failed',
                'transaction_id' => $txnId,
                'message' => 'Bạn đã hủy giao dịch thanh toán. Đơn hàng đã được hủy và hoàn lại tồn kho.',
            ];
        }

        // Mặc định: giả lập thanh toán thất bại (giữ đơn ở trạng thái chờ để khách thử lại)
        $this->orders->updatePaymentResult($orderId, 'failed', $txnId, false);

        return [
            'ok' => false,
            'outcome' => 'failed',
            'order_id' => $orderId,
            'payment_status' => 'failed',
            'transaction_id' => $txnId,
            'message' =>
                'Giả lập thanh toán thất bại (Mã lỗi Sandbox 51: Tài khoản không đủ số dư hoặc ngân hàng từ chối). Bạn có thể thử lại hoặc hủy giao dịch.',
        ];
    }
}
