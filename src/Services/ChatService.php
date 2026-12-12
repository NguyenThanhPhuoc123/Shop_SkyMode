<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Logger;
use App\Core\Session;
use App\Repositories\CategoryRepository;
use App\Repositories\CouponRepository;
use App\Repositories\ProductRepository;
use Throwable;

final class ChatService
{
    private const COOLDOWN_SECONDS = 120;
    public const MAX_MESSAGE_LENGTH = 500;
    private const MAX_HISTORY_MESSAGES = 8;
    private const HISTORY_SESSION_KEY = 'chat_history';

    /**
     * @return array<int, array{role: string, text: string}>
     */
    public function history(): array
    {
        $raw = Session::get(self::HISTORY_SESSION_KEY, []);
        if (!is_array($raw)) {
            return [];
        }

        $clean = [];
        foreach ($raw as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $role = ($entry['role'] ?? '') === 'model' ? 'model' : 'user';
            $text = trim((string) ($entry['text'] ?? ''));
            if ($text !== '') {
                $clean[] = ['role' => $role, 'text' => $text];
            }
        }

        return array_slice($clean, -self::MAX_HISTORY_MESSAGES);
    }

    public function clearHistory(): void
    {
        Session::remove(self::HISTORY_SESSION_KEY);
    }

    /**
     * @return array{status: int, payload: array<string, string>}
     */
    public function ask(string $message): array
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(45);
        }

        $trimmed = trim($message);
        if ($trimmed === '') {
            return ['status' => 400, 'payload' => ['error' => 'Bạn chưa nhập tin nhắn.']];
        }

        if (mb_strlen($trimmed, 'UTF-8') > self::MAX_MESSAGE_LENGTH) {
            return [
                'status' => 400,
                'payload' => [
                    'error' => sprintf(
                        'Tin nhắn quá dài (tối đa %d ký tự). Vui lòng rút gọn câu hỏi nhé.',
                        self::MAX_MESSAGE_LENGTH,
                    ),
                ],
            ];
        }

        $apiKey = trim((string) Config::get('app.gemini.api_key', ''));
        if ($apiKey === '' || $apiKey === 'YOUR_GEMINI_API_KEY') {
            return ['status' => 500, 'payload' => ['error' => 'Chưa cấu hình GEMINI_API_KEY trong file .env.']];
        }

        $catalog = $this->loadStoreCatalog();
        $primaryModel = trim((string) Config::get('app.gemini.model', 'gemini-3.5-flash-lite'));
        $candidates = $this->prioritizeHealthyModels($this->buildModelCandidates($primaryModel));
        $systemPrompt = $this->buildSystemPrompt($catalog);
        $history = $this->history();

        $lastError = 'Hệ thống AI đang gặp sự cố kết nối tạm thời.';
        $hadTemporaryIssue = false;

        foreach ($candidates as $model) {
            $payload = $this->buildPayload($model, $systemPrompt, $history, $trimmed);
            $startedAt = microtime(true);
            $call = $this->callGeminiEndpoint($model, $apiKey, $payload);

            if ($call['ok']) {
                $elapsedMs = (int) round((microtime(true) - $startedAt) * 1000);
                Logger::info('Gemini reply ok (' . $model . ')', ['elapsed_ms' => $elapsedMs]);
                $this->clearModelCooldown($model);
                $this->appendHistory($trimmed, $call['reply']);
                return ['status' => 200, 'payload' => ['reply' => $call['reply']]];
            }

            $lastError = $call['error'];
            $isTransient = in_array($call['http_code'], [429, 500, 502, 503, 504], true) || $call['curl_failed'];
            if ($isTransient) {
                $hadTemporaryIssue = true;
                $this->markModelCooldown($model, self::COOLDOWN_SECONDS);
            } elseif ($call['http_code'] === 404) {
                $this->markModelCooldown($model, 3600);
            }
        }

        if ($hadTemporaryIssue) {
            Logger::error('Gemini unavailable across candidate models: ' . $lastError);
            $fallback = $this->buildStoreFallbackReply($trimmed, $catalog);
            $this->appendHistory($trimmed, $fallback);
            return [
                'status' => 200,
                'payload' => ['reply' => $fallback],
            ];
        }

        return ['status' => 502, 'payload' => ['error' => $lastError]];
    }

    private function appendHistory(string $userMessage, string $modelReply): void
    {
        $history = $this->history();
        $history[] = ['role' => 'user', 'text' => $userMessage];
        $history[] = ['role' => 'model', 'text' => $modelReply];
        Session::set(self::HISTORY_SESSION_KEY, array_slice($history, -self::MAX_HISTORY_MESSAGES));
    }

    /**
     * @param array<int, array{role: string, text: string}> $history
     * @return array<string, mixed>
     */
    private function buildPayload(string $model, string $systemPrompt, array $history, string $message): array
    {
        $generationConfig = [
            'temperature' => 0.15,
            'maxOutputTokens' => 1536,
        ];

        // Giảm độ trễ thinking cho dòng Gemini 3.8 để phản hồi nhanh hơn
        if (str_starts_with($model, 'gemini-3.8')) {
            $generationConfig['thinkingConfig'] = [
                'thinkingLevel' => 'low',
            ];
        }

        $contents = [];
        $expectedRole = 'user';
        foreach ($history as $turn) {
            if ($turn['role'] !== $expectedRole) {
                continue;
            }
            $contents[] = [
                'role' => $turn['role'],
                'parts' => [['text' => $turn['text']]],
            ];
            $expectedRole = $expectedRole === 'user' ? 'model' : 'user';
        }

        // Đảm bảo luôn kết thúc bằng cặp user-model trước khi thêm câu hỏi user mới
        if ($contents !== [] && $contents[count($contents) - 1]['role'] === 'user') {
            array_pop($contents);
        }

        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $message]],
        ];

        return [
            'systemInstruction' => [
                'parts' => [['text' => $systemPrompt]],
            ],
            'contents' => $contents,
            'generationConfig' => $generationConfig,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function buildModelCandidates(string $primaryModel): array
    {
        $configuredFallbacks = Config::get('app.gemini.fallback_models', []);
        $candidates = [];

        if ($primaryModel !== '') {
            $candidates[] = $primaryModel;
        }

        if (is_array($configuredFallbacks)) {
            foreach ($configuredFallbacks as $m) {
                $name = trim((string) $m);
                if ($name !== '') {
                    $candidates[] = $name;
                }
            }
        }

        foreach (['gemini-3.5-flash-lite', 'gemini-3.8-flash', 'gemini-flash-latest'] as $defaultFallback) {
            $candidates[] = $defaultFallback;
        }

        return array_values(array_unique($candidates));
    }

    /**
     * Đẩy các model vừa bị 503/timeout xuống cuối danh sách (bỏ qua nếu vẫn còn model khỏe).
     *
     * @param array<int, string> $models
     * @return array<int, string>
     */
    private function prioritizeHealthyModels(array $models): array
    {
        $cooldowns = $this->readCooldowns();
        $now = time();
        $healthy = [];
        $cooling = [];

        foreach ($models as $model) {
            $until = (int) ($cooldowns[$model] ?? 0);
            if ($until > $now) {
                $cooling[] = $model;
            } else {
                $healthy[] = $model;
            }
        }

        return $healthy !== [] ? $healthy : $models;
    }

    private function cooldownFilePath(): string
    {
        $cacheDir = (string) Config::get('app.paths.cache', dirname(__DIR__, 2) . '/storage/cache');
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }
        return $cacheDir . '/gemini_cooldown.json';
    }

    /**
     * @return array<string, int>
     */
    private function readCooldowns(): array
    {
        $file = $this->cooldownFilePath();
        if (!is_file($file)) {
            return [];
        }
        $raw = @file_get_contents($file);
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function markModelCooldown(string $model, int $seconds): void
    {
        $cooldowns = $this->readCooldowns();
        $cooldowns[$model] = time() + $seconds;
        @file_put_contents($this->cooldownFilePath(), json_encode($cooldowns), LOCK_EX);
    }

    private function clearModelCooldown(string $model): void
    {
        $cooldowns = $this->readCooldowns();
        if (!isset($cooldowns[$model])) {
            return;
        }
        unset($cooldowns[$model]);
        @file_put_contents($this->cooldownFilePath(), json_encode($cooldowns), LOCK_EX);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{ok: bool, reply: string, error: string, http_code: int, curl_failed: bool}
     */
    private function callGeminiEndpoint(string $model, string $apiKey, array $payload): array
    {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent';

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: ' . $apiKey],
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 10,
        ]);

        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            Logger::error('Gemini cURL error (' . $model . '): ' . $curlError);
            return [
                'ok' => false,
                'reply' => '',
                'error' => 'Không kết nối được Gemini: ' . $curlError,
                'http_code' => $httpCode,
                'curl_failed' => true,
            ];
        }

        $data = json_decode((string) $response, true);
        if (!is_array($data)) {
            return [
                'ok' => false,
                'reply' => '',
                'error' => 'Gemini trả về dữ liệu không hợp lệ.',
                'http_code' => $httpCode,
                'curl_failed' => false,
            ];
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            $apiError = (string) ($data['error']['message'] ?? 'Không có chi tiết lỗi.');
            Logger::error('Gemini API HTTP ' . $httpCode . ' (' . $model . '): ' . $apiError);
            return [
                'ok' => false,
                'reply' => '',
                'error' => 'Gemini API lỗi (HTTP ' . $httpCode . '): ' . $apiError,
                'http_code' => $httpCode,
                'curl_failed' => false,
            ];
        }

        $parts = $data['candidates'][0]['content']['parts'] ?? [];
        $reply = '';
        if (is_array($parts)) {
            foreach ($parts as $part) {
                if (isset($part['text']) && empty($part['thought'])) {
                    $reply .= (string) $part['text'];
                }
            }
        }

        $reply = trim($reply);
        if ($reply === '') {
            Logger::error('Gemini empty text (' . $model . '): ' . substr((string) $response, 0, 500));
            return [
                'ok' => false,
                'reply' => '',
                'error' => 'Gemini chưa trả về nội dung.',
                'http_code' => $httpCode,
                'curl_failed' => false,
            ];
        }

        return [
            'ok' => true,
            'reply' => $reply,
            'error' => '',
            'http_code' => $httpCode,
            'curl_failed' => false,
        ];
    }

    /**
     * @return array{
     *   categories: array<int, array<string, mixed>>,
     *   products: array<int, array<string, mixed>>,
     *   coupons: array<int, array<string, mixed>>,
     *   flash_sale_active: bool
     * }
     */
    private function loadStoreCatalog(): array
    {
        try {
            $categories = (new CategoryRepository())->allOrderedByName();
            $products = (new ProductRepository())->latest(30);
            $coupons = (new CouponRepository())->activeAvailable();
            $flashSaleActive = FlashSaleService::isActive();
            return [
                'categories' => $categories,
                'products' => $products,
                'coupons' => $coupons,
                'flash_sale_active' => $flashSaleActive,
            ];
        } catch (Throwable) {
            return [
                'categories' => [],
                'products' => [],
                'coupons' => [],
                'flash_sale_active' => false,
            ];
        }
    }

    /**
     * @param array{
     *   categories: array<int, array<string, mixed>>,
     *   products: array<int, array<string, mixed>>,
     *   coupons: array<int, array<string, mixed>>,
     *   flash_sale_active: bool
     * } $catalog
     */
    private function buildSystemPrompt(array $catalog): string
    {
        $flashActive = !empty($catalog['flash_sale_active']);
        $prompt =
            "Bạn là trợ lý tư vấn khách hàng của cửa hàng thời trang SkyMode (địa chỉ: 117 Tân Hải, TP.HCM; hotline: 0971186973; hỗ trợ giao hàng nhanh, đổi trả linh hoạt khi không vừa size hoặc lỗi sản phẩm, hỗ trợ 4 hình thức thanh toán: COD khi nhận hàng, chuyển khoản VietQR, ví điện tử MoMo/ZaloPay, thẻ Tín dụng/Ghi nợ/NAPAS).\n" .
            "Quy tắc trả lời:\n" .
            "- Trả lời bằng tiếng Việt, thân thiện, ngắn gọn (2-4 câu).\n" .
            "- Chỉ sử dụng thông tin sản phẩm, danh mục, giá cả, tồn kho từng size, mã giảm giá và chính sách trong dữ liệu bên dưới; tuyệt đối không tự bịa sản phẩm, giá hay mã giảm giá không có.\n" .
            "- Khi đọc giá sản phẩm (ví dụ 209,300đ hoặc 299,000đ), phải giữ chính xác tuyệt đối từng chữ số, không tự nhân thêm hay bớt số 0.\n" .
            "- Nếu câu hỏi không liên quan đến thời trang/mua sắm tại SkyMode, hãy từ chối lịch sự và gợi ý khách xem sản phẩm của shop.\n" .
            '- Khi giới thiệu cụ thể một sản phẩm, hãy gắn liên kết Markdown dạng [Tên sản phẩm](/product-detail?slug=...) để khách bấm xem chi tiết.';

        $prompt .= "\nTrạng thái Flash Sale hiện tại: " . ($flashActive ? 'ĐANG BẬT' : 'ĐANG TẮT') . '.';

        if (!empty($catalog['categories'])) {
            $genderLabels = ['nam' => 'Nam', 'nu' => 'Nữ', 'unisex' => 'Unisex'];
            $catLabels = array_map(static function (array $c) use ($genderLabels): string {
                $name = (string) ($c['name'] ?? '');
                $g = $genderLabels[(string) ($c['gender'] ?? 'unisex')] ?? 'Unisex';
                return $name !== '' ? "{$name} ({$g})" : '';
            }, $catalog['categories']);
            $prompt .= "\nDanh mục hiện có: " . implode(', ', array_filter($catLabels)) . '.';
        }

        if (!empty($catalog['coupons'])) {
            $couponLines = [];
            foreach ($catalog['coupons'] as $cp) {
                $desc =
                    ($cp['discount_type'] ?? '') === 'percent'
                        ? sprintf('giảm %s%%', rtrim(rtrim((string) $cp['discount_value'], '0'), '.'))
                        : sprintf('giảm %sđ', number_format((float) ($cp['discount_value'] ?? 0)));
                $minOrder = (float) ($cp['min_order_amount'] ?? 0);
                $minTxt = $minOrder > 0 ? ' cho đơn từ ' . number_format($minOrder) . 'đ' : '';
                $couponLines[] = sprintf('- %s: %s%s', (string) ($cp['code'] ?? ''), $desc, $minTxt);
            }
            $prompt .= "\nMã giảm giá đang áp dụng:\n" . implode("\n", $couponLines);
        }

        if (!empty($catalog['products'])) {
            $genderLabels = ['nam' => 'Nam', 'nu' => 'Nữ', 'unisex' => 'Unisex'];
            $lines = [];
            foreach ($catalog['products'] as $p) {
                $disc = ProductService::activeDiscountPercent($p, $flashActive);
                $salePrice = ProductService::effectivePrice($p, $flashActive);
                $priceTxt =
                    $disc > 0
                        ? sprintf(
                            '%sđ (giảm %d%% từ %sđ)',
                            number_format($salePrice),
                            $disc,
                            number_format((float) ($p['price'] ?? 0)),
                        )
                        : number_format((float) ($p['price'] ?? 0)) . 'đ';
                $sizeTxt = (string) ($p['size'] ?? 'Liên hệ');
                if (!empty($p['size_stocks']) && is_array($p['size_stocks'])) {
                    $sizeParts = [];
                    foreach ($p['size_stocks'] as $sz => $qty) {
                        $sizeParts[] = (int) $qty > 0 ? "{$sz} (còn {$qty})" : "{$sz} (hết hàng)";
                    }
                    $sizeTxt = implode(', ', $sizeParts);
                }
                $catTxt = trim((string) ($p['cat_name'] ?? ''));
                $gTxt = $genderLabels[(string) ($p['cat_gender'] ?? '')] ?? '';
                $catInfo = $catTxt !== '' ? ($gTxt !== '' ? "{$catTxt} - {$gTxt}" : $catTxt) : 'Thời trang';
                $slug = rawurlencode((string) ($p['slug'] ?? ''));
                $lines[] = sprintf(
                    '- %s | Danh mục: %s | Giá: %s | Size & Tồn kho: %s | Màu: %s | Link: /product-detail?slug=%s',
                    (string) ($p['name'] ?? ''),
                    $catInfo,
                    $priceTxt,
                    $sizeTxt,
                    (string) ($p['color'] ?? 'Đa dạng'),
                    $slug,
                );
            }
            $prompt .= "\nDanh sách sản phẩm hiện có:\n" . implode("\n", $lines);
        }

        return $prompt;
    }

    /**
     * @param array{
     *   categories: array<int, array<string, mixed>>,
     *   products: array<int, array<string, mixed>>,
     *   coupons: array<int, array<string, mixed>>,
     *   flash_sale_active: bool
     * } $catalog
     */
    public function buildStoreFallbackReply(string $message, array $catalog): string
    {
        $lower = mb_strtolower($message, 'UTF-8');
        $flashActive = !empty($catalog['flash_sale_active']);

        // 1. Câu hỏi ngoài phạm vi cửa hàng thời trang
        $outOfScopeKeywords = ['thời tiết', 'iphone', 'điện thoại', 'laptop', 'bóng đá', 'xổ số', 'chứng khoán'];
        foreach ($outOfScopeKeywords as $oos) {
            if (str_contains($lower, $oos)) {
                return 'SkyMode là cửa hàng thời trang nên mình không có thông tin về chủ đề này ạ. Bạn cần tư vấn áo, váy, quần jeans, giày dép hay phụ kiện thì nhắn mình hỗ trợ ngay nhé!';
            }
        }

        // 2. Câu hỏi về mã giảm giá / voucher
        if (str_contains($lower, 'mã giảm') || str_contains($lower, 'voucher') || str_contains($lower, 'coupon')) {
            if (!empty($catalog['coupons'])) {
                $cpLines = array_map(static function (array $cp): string {
                    $val =
                        ($cp['discount_type'] ?? '') === 'percent'
                            ? rtrim(rtrim((string) $cp['discount_value'], '0'), '.') . '%'
                            : number_format((float) ($cp['discount_value'] ?? 0)) . 'đ';
                    $min = number_format((float) ($cp['min_order_amount'] ?? 0));
                    return sprintf('• **%s**: giảm %s cho đơn từ %sđ', (string) $cp['code'], $val, $min);
                }, $catalog['coupons']);
                return "SkyMode hiện đang áp dụng các mã giảm giá sau:\n" .
                    implode("\n", $cpLines) .
                    "\nBạn có thể nhập mã trực tiếp tại trang Giỏ hàng hoặc Thanh toán nhé!";
            }
            return 'Hiện tại SkyMode chưa có mã giảm giá công khai nào khác ngoài các ưu đãi trực tiếp trên sản phẩm. Bạn có thể xem thêm tại mục Sản phẩm nhé!';
        }

        // 3. Câu hỏi về thông tin cửa hàng / chính sách
        if (str_contains($lower, 'địa chỉ') || str_contains($lower, 'ở đâu')) {
            return 'Cửa hàng SkyMode tại địa chỉ **117 Tân Hải, TP.HCM** (hotline **0971186973**). Bạn có thể ghé trực tiếp hoặc đặt online giao hàng nhanh toàn quốc nhé!';
        }
        if (str_contains($lower, 'thanh toán')) {
            return 'SkyMode hỗ trợ 4 hình thức thanh toán: **COD (khi nhận hàng)**, **Chuyển khoản VietQR**, **Ví điện tử (MoMo / ZaloPay)** và **Thẻ Tín dụng / Ghi nợ / NAPAS**.';
        }
        if (str_contains($lower, 'đổi trả') || str_contains($lower, 'không vừa')) {
            return 'SkyMode hỗ trợ đổi size và đổi trả linh hoạt nếu sản phẩm có lỗi hoặc chưa vừa ý. Bạn liên hệ hotline **0971186973** để được hỗ trợ nhanh nhất nhé!';
        }

        // 4. Câu hỏi về sản phẩm giảm giá / Flash Sale
        if (
            str_contains($lower, 'giảm giá') ||
            str_contains($lower, 'flash sale') ||
            str_contains($lower, 'khuyến mãi')
        ) {
            if ($flashActive) {
                $onSale = array_values(
                    array_filter(
                        $catalog['products'],
                        static fn(array $p): bool => ProductService::activeDiscountPercent($p, true) > 0,
                    ),
                );
                if ($onSale !== []) {
                    $lines = array_map(
                        fn(array $p): string => $this->formatFallbackProductLine($p, true),
                        array_slice($onSale, 0, 4),
                    );
                    return "Chương trình Flash Sale tại SkyMode hiện đang diễn ra với các mẫu nổi bật:\n" .
                        implode("\n", $lines);
                }
            }
        }

        // 5. Tra cứu khớp từ khóa sản phẩm & danh mục
        $matchedProducts = [];
        $keywords = array_filter(
            preg_split('/\s+/u', $lower) ?: [],
            static fn(string $w): bool => mb_strlen($w, 'UTF-8') >= 2,
        );

        foreach ($catalog['products'] as $p) {
            $haystack = mb_strtolower(
                (string) ($p['name'] ?? '') .
                    ' ' .
                    (string) ($p['cat_name'] ?? '') .
                    ' ' .
                    (string) ($p['color'] ?? '') .
                    ' ' .
                    (string) ($p['description'] ?? ''),
                'UTF-8',
            );

            $score = 0;
            foreach ($keywords as $word) {
                if (str_contains($haystack, $word)) {
                    $score++;
                }
            }

            if ($score > 0) {
                $matchedProducts[] = ['score' => $score, 'product' => $p];
            }
        }

        usort($matchedProducts, static fn(array $a, array $b): int => $b['score'] <=> $a['score']);

        if ($matchedProducts !== []) {
            $top = array_slice($matchedProducts, 0, 3);
            $lines = array_map(
                fn(array $item): string => $this->formatFallbackProductLine($item['product'], $flashActive),
                $top,
            );

            return "Hiện máy chủ AI đang phản hồi chậm, mình tra nhanh các mẫu phù hợp tại SkyMode cho bạn:\n" .
                implode("\n", $lines);
        }

        $catNames = !empty($catalog['categories'])
            ? implode(
                ', ',
                array_map(static fn(array $c): string => (string) ($c['name'] ?? ''), $catalog['categories']),
            )
            : 'Áo nữ, Váy đầm, Quần jeans, Áo khoác, Giày dép, Túi xách, Phụ kiện';

        return "Hiện máy chủ Gemini đang phản hồi chậm tạm thời. Bạn có thể tham khảo các danh mục của SkyMode gồm: {$catNames}, hoặc liên hệ hotline **0971186973** để được tư vấn nhanh nhất nhé!";
    }

    /**
     * @param array<string, mixed> $product
     */
    private function formatFallbackProductLine(array $product, bool $flashSaleActive): string
    {
        $name = (string) ($product['name'] ?? '');
        $slug = rawurlencode((string) ($product['slug'] ?? ''));
        $disc = ProductService::activeDiscountPercent($product, $flashSaleActive);
        $effPrice = ProductService::effectivePrice($product, $flashSaleActive);
        $priceTxt =
            $disc > 0 ? sprintf('%sđ (giảm %d%%)', number_format($effPrice), $disc) : number_format($effPrice) . 'đ';

        $sizeTxt = (string) ($product['size'] ?? 'chuẩn');
        if (!empty($product['size_stocks']) && is_array($product['size_stocks'])) {
            $availSizes = [];
            foreach ($product['size_stocks'] as $sz => $qty) {
                if ((int) $qty > 0) {
                    $availSizes[] = $sz;
                }
            }
            $sizeTxt = $availSizes !== [] ? implode(', ', $availSizes) : 'hết hàng';
        }

        return sprintf(
            '• [%s](/product-detail?slug=%s) (%s, size còn: %s, màu %s)',
            $name,
            $slug,
            $priceTxt,
            $sizeTxt,
            (string) ($product['color'] ?? 'đa dạng'),
        );
    }
}
