<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;

/**
 * Quản lý trạng thái Bật / Tắt và thời gian kết thúc của chương trình FLASH SALE.
 * Lưu trong storage/cache/flash_sale.json để đọc/ghi tức thì và ổn định.
 */
final class FlashSaleService
{
    private static ?string $customStoragePath = null;

    /** @var array{enabled: bool, title: string, ends_at: string}|null */
    private static ?array $cachedConfig = null;

    public static function setStoragePath(?string $path): void
    {
        self::$customStoragePath = $path;
        self::$cachedConfig = null;
    }

    public static function resetCache(): void
    {
        self::$cachedConfig = null;
    }

    private static function storagePath(): string
    {
        if (self::$customStoragePath !== null) {
            return self::$customStoragePath;
        }
        $cacheDir = (string) Config::get('app.paths.cache', dirname(__DIR__, 2) . '/storage/cache');
        return $cacheDir . '/flash_sale.json';
    }

    /**
     * @return array{enabled: bool, title: string, ends_at: string}
     */
    public static function getConfig(): array
    {
        if (self::$cachedConfig !== null) {
            return self::$cachedConfig;
        }

        $defaults = [
            'enabled' => true,
            'title' => 'FLASH SALE',
            'ends_at' => '',
        ];

        $path = self::storagePath();
        if (!is_file($path)) {
            return self::$cachedConfig = $defaults;
        }

        $raw = @file_get_contents($path);
        if (!is_string($raw) || $raw === '') {
            return self::$cachedConfig = $defaults;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return self::$cachedConfig = $defaults;
        }

        $title = trim((string) ($decoded['title'] ?? 'FLASH SALE'));
        if ($title === '') {
            $title = 'FLASH SALE';
        }

        $endsAt = trim((string) ($decoded['ends_at'] ?? ''));

        return self::$cachedConfig = [
            'enabled' => (bool) ($decoded['enabled'] ?? true),
            'title' => $title,
            'ends_at' => $endsAt,
        ];
    }

    /**
     * @return array{enabled: bool, title: string, ends_at: string}
     */
    public static function saveConfig(bool $enabled, string $title = 'FLASH SALE', string $endsAt = ''): array
    {
        $cleanTitle = trim($title);
        if ($cleanTitle === '') {
            $cleanTitle = 'FLASH SALE';
        }

        $cleanEndsAt = self::normalizeDateTime($endsAt);

        $config = [
            'enabled' => $enabled,
            'title' => $cleanTitle,
            'ends_at' => $cleanEndsAt,
        ];

        $path = self::storagePath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        @file_put_contents($path, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
        self::$cachedConfig = $config;

        return $config;
    }

    /**
     * Kiểm tra Flash Sale có đang thực sự hoạt động hay không
     * (đã bật và chưa vượt quá thời gian kết thúc nếu có cấu hình).
     */
    public static function isActive(?int $nowTs = null): bool
    {
        $config = self::getConfig();
        if (!$config['enabled']) {
            return false;
        }

        if ($config['ends_at'] !== '') {
            $endTs = strtotime($config['ends_at']);
            $now = $nowTs ?? time();
            if ($endTs !== false && $now >= $endTs) {
                return false;
            }
        }

        return true;
    }

    /**
     * Kiểm tra Flash Sale đang ở trạng thái bật nhưng đã quá giờ kết thúc.
     */
    public static function isExpired(?int $nowTs = null): bool
    {
        $config = self::getConfig();
        if (!$config['enabled'] || $config['ends_at'] === '') {
            return false;
        }
        $endTs = strtotime($config['ends_at']);
        $now = $nowTs ?? time();
        return $endTs !== false && $now >= $endTs;
    }

    /**
     * Trả về timestamp kết thúc để JS đếm ngược.
     * Nếu Admin không đặt ngày giờ cụ thể -> đếm ngược đến 23:59:59 hôm nay.
     */
    public static function effectiveEndTimestamp(?int $nowTs = null): int
    {
        $config = self::getConfig();
        if ($config['ends_at'] !== '') {
            $endTs = strtotime($config['ends_at']);
            if ($endTs !== false) {
                return $endTs;
            }
        }

        $now = $nowTs ?? time();
        return (int) strtotime(date('Y-m-d 23:59:59', $now));
    }

    /**
     * Trả về chuỗi định dạng cho input datetime-local (YYYY-MM-DDTHH:MM).
     */
    public static function endsAtInputValue(): string
    {
        $endsAt = self::getConfig()['ends_at'];
        if ($endsAt === '') {
            return '';
        }
        $ts = strtotime($endsAt);
        return $ts !== false ? date('Y-m-d\TH:i', $ts) : '';
    }

    private static function normalizeDateTime(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }
        $ts = strtotime($trimmed);
        return $ts !== false ? date('Y-m-d H:i:s', $ts) : '';
    }
}
