<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Logger;
use App\Repositories\OrderRepository;

/**
 * Xác thực giao dịch chuyển khoản VietQR thực tế qua SePay API.
 * Hỗ trợ cơ chế kiểm tra chủ động (outbound cURL) nên hoạt động ổn định
 * trên cả localhost XAMPP lẫn shared hosting InfinityFree (không bị chặn webhook).
 */
final class SePayService
{
    private const SEPAY_TRANSACTIONS_URL = 'https://my.sepay.vn/userapi/transactions/list';
    private const CACHE_TTL_SECONDS = 3;

    public function __construct(private ?OrderRepository $orders = null)
    {
        $this->orders = $orders ?? new OrderRepository();
    }

    /**
     * @return array{bank_code: string, account_number: string, account_name: string, timeout_minutes: int, configured: bool}
     */
    public function bankInfo(): array
    {
        return [
            'bank_code' => $this->bankCode(),
            'account_number' => $this->accountNumber(),
            'account_name' => $this->accountName(),
            'timeout_minutes' => $this->timeoutMinutes(),
            'configured' => $this->isConfigured(),
        ];
    }

    public function apiToken(): string
    {
        $token = trim((string) Config::get('app.sepay.api_token', ''));
        if ($token === '' || strtoupper($token) === 'YOUR_SEPAY_API_TOKEN') {
            return '';
        }
        return $token;
    }

    public function isConfigured(): bool
    {
        return $this->apiToken() !== '';
    }

    public function bankCode(): string
    {
        return strtoupper(trim((string) Config::get('app.sepay.bank_code', 'MB'))) ?: 'MB';
    }

    public function accountNumber(): string
    {
        return trim((string) Config::get('app.sepay.account_number', '0971186973')) ?: '0971186973';
    }

    public function accountName(): string
    {
        return trim((string) Config::get('app.sepay.account_name', 'SKYMODE FASHION')) ?: 'SKYMODE FASHION';
    }

    public function webhookSecret(): string
    {
        return trim((string) Config::get('app.sepay.webhook_secret', ''));
    }

    public function timeoutMinutes(): int
    {
        return max(5, (int) Config::get('app.sepay.timeout_minutes', 15));
    }

    public static function referenceForOrder(int $orderId): string
    {
        return 'SKYMODEDH' . $orderId;
    }

    public function qrImageUrl(int $orderId, float $amount): string
    {
        $cleanAmount = max(0, (int) round($amount));
        $ref = self::referenceForOrder($orderId);

        return sprintf(
            'https://img.vietqr.io/image/%s-%s-compact2.png?amount=%d&addInfo=%s&accountName=%s',
            rawurlencode($this->bankCode()),
            rawurlencode($this->accountNumber()),
            $cleanAmount,
            rawurlencode($ref),
            rawurlencode($this->accountName()),
        );
    }

    /**
     * @param array<string, mixed> $order
     */
    public function remainingSeconds(array $order): int
    {
        $createdRaw = (string) ($order['created_at'] ?? '');
        $createdTs = $createdRaw !== '' ? strtotime($createdRaw) : false;
        if ($createdTs === false) {
            return $this->timeoutMinutes() * 60;
        }
        $deadline = $createdTs + $this->timeoutMinutes() * 60;
        return max(0, $deadline - time());
    }

    /**
     * Khớp giao dịch tiền vào từ danh sách giao dịch SePay theo mã đơn & số tiền chính xác.
     * Bảo vệ ranh giới số (ví dụ SKYMODEDH1 không khớp nhầm SKYMODEDH10).
     *
     * @param array<int, array<string, mixed>> $transactions
     * @return array{id: string, amount_in: float, transaction_date: string, content: string}|null
     */
    public static function matchTransaction(array $transactions, string $expectedRef, float $expectedAmount): ?array
    {
        $normRef = self::normalizeToken($expectedRef);
        $requiredAmount = (float) max(1, (int) floor($expectedAmount));
        if ($normRef === '') {
            return null;
        }

        $pattern = '/' . preg_quote($normRef, '/') . '(?![0-9])/';

        foreach ($transactions as $tx) {
            if (!is_array($tx)) {
                continue;
            }
            $amountIn = (float) ($tx['amount_in'] ?? ($tx['transferAmount'] ?? 0));
            $transferType = strtolower((string) ($tx['transferType'] ?? 'in'));
            if ($transferType !== 'in' || $amountIn < $requiredAmount) {
                continue;
            }

            $rawContent = (string) ($tx['transaction_content'] ?? ($tx['content'] ?? ($tx['description'] ?? '')));
            $normContent = self::normalizeToken($rawContent);
            if ($normContent === '' || preg_match($pattern, $normContent) !== 1) {
                continue;
            }

            $txId = (string) ($tx['id'] ?? ($tx['reference_number'] ?? ($tx['referenceCode'] ?? 'SEPAY_' . time())));
            $txDate = (string) ($tx['transaction_date'] ?? ($tx['transactionDate'] ?? date('Y-m-d H:i:s')));

            return [
                'id' => $txId,
                'amount_in' => $amountIn,
                'transaction_date' => $txDate,
                'content' => $rawContent,
            ];
        }

        return null;
    }

    /**
     * Chuẩn hóa nội dung chuyển khoản về chữ in hoa liền mạch để chịu được khoảng trắng/dấu gạch ngang của ngân hàng.
     */
    public static function normalizeToken(string $text): string
    {
        $upper = strtoupper(trim($text));
        return preg_replace('/[^A-Z0-9]+/', '', $upper) ?? '';
    }

    /**
     * Kiểm tra trạng thái thanh toán thật của đơn hàng VietQR.
     *
     * @param array<string, mixed> $order
     * @return array<string, mixed>
     */
    public function verifyOrderPayment(array $order, bool $forceRefresh = false): array
    {
        $orderId = (int) ($order['id'] ?? 0);
        $paymentStatus = (string) ($order['payment_status'] ?? 'unpaid');
        $orderStatus = (string) ($order['status'] ?? 'pending');
        $paymentRef = trim((string) ($order['payment_ref'] ?? '')) ?: self::referenceForOrder($orderId);

        if ($paymentStatus === 'paid') {
            return [
                'status' => 'paid',
                'order_id' => $orderId,
                'payment_ref' => $paymentRef,
                'tx_id' => (string) ($order['payment_tx_id'] ?? ''),
                'paid_at' => (string) ($order['paid_at'] ?? ''),
                'message' => 'Thanh toán chuyển khoản VietQR đã được xác nhận thành công!',
            ];
        }

        if ($orderStatus === 'cancelled' || $paymentStatus === 'expired') {
            return [
                'status' => 'expired',
                'order_id' => $orderId,
                'payment_ref' => $paymentRef,
                'remaining_seconds' => 0,
                'message' => 'Đơn hàng đã hủy hoặc hết thời gian chờ thanh toán VietQR.',
            ];
        }

        $remaining = $this->remainingSeconds($order);
        if ($remaining <= 0) {
            $this->orders->expireUnpaidOrder($orderId);
            return [
                'status' => 'expired',
                'order_id' => $orderId,
                'payment_ref' => $paymentRef,
                'remaining_seconds' => 0,
                'message' => 'Mã VietQR đã hết hạn thanh toán. Đơn hàng đã tự động hủy và hoàn lại tồn kho.',
            ];
        }

        if (!$this->isConfigured()) {
            return [
                'status' => 'unconfigured',
                'order_id' => $orderId,
                'payment_ref' => $paymentRef,
                'remaining_seconds' => $remaining,
                'message' =>
                    'Hệ thống chưa cấu hình SEPAY_API_TOKEN trong tệp .env nên chưa thể tự động đối soát giao dịch ngân hàng.',
            ];
        }

        $fetched = $this->fetchRecentTransactions($forceRefresh);
        if (!$fetched['ok']) {
            return [
                'status' => 'pending',
                'order_id' => $orderId,
                'payment_ref' => $paymentRef,
                'remaining_seconds' => $remaining,
                'warning' => $fetched['error'] ?? 'Đang tạm thời kết nối lại cổng SePay...',
                'message' => 'Đang chờ ngân hàng ghi nhận giao dịch chuyển khoản của bạn...',
            ];
        }

        $matched = self::matchTransaction($fetched['transactions'], $paymentRef, (float) ($order['total_amount'] ?? 0));

        if ($matched !== null) {
            $this->orders->markAsPaid($orderId, $matched['id'], $matched['transaction_date']);
            Logger::info('SePay VietQR payment verified', [
                'order_id' => $orderId,
                'tx_id' => $matched['id'],
                'amount_in' => $matched['amount_in'],
            ]);

            return [
                'status' => 'paid',
                'order_id' => $orderId,
                'payment_ref' => $paymentRef,
                'tx_id' => $matched['id'],
                'paid_at' => $matched['transaction_date'],
                'amount_in' => $matched['amount_in'],
                'message' => 'Ngân hàng đã xác nhận nhận đủ tiền! Đơn hàng đang được xử lý.',
            ];
        }

        return [
            'status' => 'pending',
            'order_id' => $orderId,
            'payment_ref' => $paymentRef,
            'remaining_seconds' => $remaining,
            'message' => 'Chưa ghi nhận tiền vào. Vui lòng quét mã VietQR với đúng số tiền và nội dung chuyển khoản.',
        ];
    }

    /**
     * Xử lý Webhook từ SePay (dự phòng khi chạy trên VPS/domain cho phép inbound webhook).
     *
     * @param array<string, mixed> $payload
     * @return array{ok: bool, http_status: int, message: string, order_id?: int}
     */
    public function handleWebhook(array $payload, ?string $authorizationHeader): array
    {
        $secret = $this->webhookSecret();
        if ($secret !== '') {
            $auth = trim((string) $authorizationHeader);
            $expectedBearer = 'Bearer ' . $secret;
            $expectedApiKey = 'Apikey ' . $secret;
            if (!hash_equals($expectedBearer, $auth) && !hash_equals($expectedApiKey, $auth)) {
                return ['ok' => false, 'http_status' => 401, 'message' => 'Unauthorized webhook secret'];
            }
        }

        if (strtolower((string) ($payload['transferType'] ?? '')) !== 'in') {
            return ['ok' => true, 'http_status' => 200, 'message' => 'Ignored non-incoming transaction'];
        }

        $content = self::normalizeToken((string) ($payload['content'] ?? ($payload['description'] ?? '')));
        if (preg_match('/SKYMODEDH([0-9]+)/', $content, $m) !== 1) {
            return ['ok' => true, 'http_status' => 200, 'message' => 'No SkyMode order code found'];
        }

        $orderId = (int) $m[1];
        $order = $this->orders->findById($orderId);
        if ($order === null) {
            return ['ok' => true, 'http_status' => 200, 'message' => 'Order not found'];
        }

        $matched = self::matchTransaction(
            [$payload],
            self::referenceForOrder($orderId),
            (float) ($order['total_amount'] ?? 0),
        );
        if ($matched === null) {
            return ['ok' => true, 'http_status' => 200, 'message' => 'Amount or reference mismatch'];
        }

        $this->orders->markAsPaid($orderId, $matched['id'], $matched['transaction_date']);
        return [
            'ok' => true,
            'http_status' => 200,
            'message' => 'Payment confirmed',
            'order_id' => $orderId,
        ];
    }

    /**
     * Gọi SePay REST API lấy danh sách giao dịch gần nhất (có cache 3 giây tránh quá tải rate-limit).
     *
     * @return array{ok: bool, transactions: array<int, array<string, mixed>>, error?: string}
     */
    private function fetchRecentTransactions(bool $forceRefresh = false): array
    {
        $cacheDir = (string) Config::get('app.paths.cache', dirname(__DIR__, 2) . '/storage/cache');
        $cacheFile = $cacheDir . '/sepay_tx_cache.json';

        if (!$forceRefresh && is_file($cacheFile)) {
            $raw = @file_get_contents($cacheFile);
            $cached = is_string($raw) ? json_decode($raw, true) : null;
            if (
                is_array($cached) &&
                isset($cached['fetched_at'], $cached['transactions']) &&
                is_array($cached['transactions']) &&
                time() - (int) $cached['fetched_at'] < self::CACHE_TTL_SECONDS
            ) {
                return ['ok' => true, 'transactions' => $cached['transactions']];
            }
        }

        if (!function_exists('curl_init')) {
            return ['ok' => false, 'transactions' => [], 'error' => 'Máy chủ PHP chưa bật ext-curl.'];
        }

        $url = self::SEPAY_TRANSACTIONS_URL . '?account_number=' . rawurlencode($this->accountNumber()) . '&limit=20';

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiToken(),
                'Content-Type: application/json',
                'Accept: application/json',
            ],
        ]);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if (!is_string($response) || $response === '') {
            Logger::error('SePay API connection failed: ' . $curlErr);
            return ['ok' => false, 'transactions' => [], 'error' => 'Không thể kết nối máy chủ SePay.'];
        }

        $decoded = json_decode($response, true);
        if ($httpCode < 200 || $httpCode >= 300 || !is_array($decoded)) {
            Logger::error('SePay API HTTP error', ['http_code' => $httpCode, 'body' => substr($response, 0, 240)]);
            return [
                'ok' => false,
                'transactions' => [],
                'error' => 'SePay từ chối truy vấn (HTTP ' . $httpCode . '). Vui lòng kiểm tra SEPAY_API_TOKEN.',
            ];
        }

        $transactions = is_array($decoded['transactions'] ?? null) ? $decoded['transactions'] : [];
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }
        @file_put_contents(
            $cacheFile,
            json_encode(
                ['fetched_at' => time(), 'transactions' => $transactions],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
            ),
        );

        return ['ok' => true, 'transactions' => $transactions];
    }
}
