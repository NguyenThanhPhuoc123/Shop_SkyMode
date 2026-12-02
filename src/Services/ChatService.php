<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Logger;
use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use Throwable;

final class ChatService
{
    private const COOLDOWN_SECONDS = 120;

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

        $apiKey = trim((string) Config::get('app.gemini.api_key', ''));
        if ($apiKey === '' || $apiKey === 'YOUR_GEMINI_API_KEY') {
            return ['status' => 500, 'payload' => ['error' => 'Chưa cấu hình GEMINI_API_KEY trong file .env.']];
        }

        $catalog = $this->loadStoreCatalog();
        $primaryModel = trim((string) Config::get('app.gemini.model', 'gemini-3.8-flash'));
        $candidates = $this->prioritizeHealthyModels($this->buildModelCandidates($primaryModel));
        $systemPrompt = $this->buildSystemPrompt($catalog);

        $lastError = 'Hệ thống AI đang gặp sự cố kết nối tạm thời.';
        $hadTemporaryIssue = false;

        foreach ($candidates as $model) {
            $payload = $this->buildPayload($model, $systemPrompt, $trimmed);
            $startedAt = microtime(true);
            $call = $this->callGeminiEndpoint($model, $apiKey, $payload);

            if ($call['ok']) {
                $elapsedMs = (int) round((microtime(true) - $startedAt) * 1000);
                Logger::info('Gemini reply ok (' . $model . ')', ['elapsed_ms' => $elapsedMs]);
                $this->clearModelCooldown($model);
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
            return [
                'status' => 200,
                'payload' => [
                    'reply' => $this->buildStoreFallbackReply($trimmed, $catalog),
                ],
            ];
        }

        return ['status' => 502, 'payload' => ['error' => $lastError]];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayload(string $model, string $systemPrompt, string $message): array
    {
        $generationConfig = [
            'temperature' => 0.7,
            'maxOutputTokens' => 512,
        ];

        // Giảm độ trễ thinking cho dòng Gemini 3.8 để phản hồi nhanh hơn
        if (str_starts_with($model, 'gemini-3.8')) {
            $generationConfig['thinkingConfig'] = [
                'thinkingLevel' => 'low',
            ];
        }

        return [
            'systemInstruction' => [
                'parts' => [
                    [
                        'text' => $systemPrompt,
                    ],
                ],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [['text' => $message]],
                ],
            ],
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
     * @return array{categories: array<int, array<string, mixed>>, products: array<int, array<string, mixed>>}
     */
    private function loadStoreCatalog(): array
    {
        try {
            $categories = (new CategoryRepository())->allOrderedByName();
            $products = (new ProductRepository())->latest(30);
            return [
                'categories' => $categories,
                'products' => $products,
            ];
        } catch (Throwable) {
            return [
                'categories' => [],
                'products' => [],
            ];
        }
    }

    /**
     * @param array{categories: array<int, array<string, mixed>>, products: array<int, array<string, mixed>>} $catalog
     */
    private function buildSystemPrompt(array $catalog): string
    {
        $prompt =
            'Bạn là trợ lý tư vấn khách hàng của cửa hàng thời trang SkyMode (địa chỉ: 117 Tân Hải, TP.HCM; hotline: 0971186973; hỗ trợ giao hàng nhanh, đổi trả linh hoạt, thanh toán COD/chuyển khoản/ví điện tử). Hãy trả lời bằng tiếng Việt, thân thiện, ngắn gọn (2-4 câu). Chỉ cung cấp thông tin sản phẩm, giá cả và chính sách dựa trên dữ liệu cửa hàng bên dưới, không tự bịa thêm.';

        if (!empty($catalog['categories'])) {
            $catNames = array_map(static fn(array $c): string => (string) ($c['name'] ?? ''), $catalog['categories']);
            $prompt .= "\nDanh mục hiện có: " . implode(', ', array_filter($catNames)) . '.';
        }

        if (!empty($catalog['products'])) {
            $lines = [];
            foreach ($catalog['products'] as $p) {
                $disc = ProductService::activeDiscountPercent($p);
                $salePrice = ProductService::effectivePrice($p);
                $priceTxt =
                    $disc > 0
                        ? sprintf(
                            '%sđ (giảm %d%% từ %sđ)',
                            number_format($salePrice),
                            $disc,
                            number_format((float) ($p['price'] ?? 0)),
                        )
                        : number_format((float) ($p['price'] ?? 0)) . 'đ';
                $lines[] = sprintf(
                    '- %s | Giá: %s | Size: %s | Màu: %s',
                    (string) ($p['name'] ?? ''),
                    $priceTxt,
                    (string) ($p['size'] ?? 'Liên hệ'),
                    (string) ($p['color'] ?? 'Đa dạng'),
                );
            }
            $prompt .= "\nDanh sách sản phẩm hiện có:\n" . implode("\n", $lines);
        }

        return $prompt;
    }

    /**
     * @param array{categories: array<int, array<string, mixed>>, products: array<int, array<string, mixed>>} $catalog
     */
    private function buildStoreFallbackReply(string $message, array $catalog): string
    {
        $lower = mb_strtolower($message, 'UTF-8');
        $matchedProducts = [];

        foreach ($catalog['products'] as $p) {
            $haystack = mb_strtolower(
                (string) ($p['name'] ?? '') .
                    ' ' .
                    (string) ($p['color'] ?? '') .
                    ' ' .
                    (string) ($p['description'] ?? ''),
                'UTF-8',
            );

            $keywords = array_filter(
                preg_split('/\s+/u', $lower) ?: [],
                static fn(string $w): bool => mb_strlen($w, 'UTF-8') >= 2,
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
            $lines = array_map(static function (array $item): string {
                $p = $item['product'];
                return sprintf(
                    '• %s (%sđ, size %s, màu %s)',
                    (string) ($p['name'] ?? ''),
                    number_format((float) ($p['price'] ?? 0)),
                    (string) ($p['size'] ?? 'chuẩn'),
                    (string) ($p['color'] ?? 'đa dạng'),
                );
            }, $top);

            return "Hiện máy chủ AI đang hơi quá tải, mình tra nhanh các mẫu phù hợp tại SkyMode cho bạn:\n" .
                implode("\n", $lines) .
                "\nBạn có thể bấm vào mục Sản phẩm để xem ảnh chi tiết và đặt hàng ngay nhé!";
        }

        $catNames = !empty($catalog['categories'])
            ? implode(
                ', ',
                array_map(static fn(array $c): string => (string) ($c['name'] ?? ''), $catalog['categories']),
            )
            : 'Áo nữ, Váy đầm, Quần jeans, Áo khoác, Giày dép, Túi xách, Phụ kiện';

        return "Hiện máy chủ Gemini đang phản hồi chậm tạm thời. Bạn có thể tham khảo các danh mục của SkyMode gồm: {$catNames}, hoặc liên hệ hotline 0971186973 để được tư vấn nhanh nhất nhé!";
    }
}
