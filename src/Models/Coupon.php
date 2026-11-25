<?php

declare(strict_types=1);

namespace App\Models;

final class Coupon
{
    public function __construct(
        public readonly int $id,
        public readonly string $code,
        public readonly string $discountType,
        public readonly float $discountValue,
        public readonly float $minOrderAmount,
        public readonly ?int $maxUses,
        public readonly int $usedCount,
        public readonly ?string $expiresAt,
        public readonly bool $isActive,
        public readonly ?string $createdAt = null
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            code: strtoupper((string) ($row['code'] ?? '')),
            discountType: (string) ($row['discount_type'] ?? 'percent'),
            discountValue: (float) ($row['discount_value'] ?? 0),
            minOrderAmount: (float) ($row['min_order_amount'] ?? 0),
            maxUses: isset($row['max_uses']) && $row['max_uses'] !== '' ? (int) $row['max_uses'] : null,
            usedCount: (int) ($row['used_count'] ?? 0),
            expiresAt: !empty($row['expires_at']) ? (string) $row['expires_at'] : null,
            isActive: (bool) ($row['is_active'] ?? true),
            createdAt: isset($row['created_at']) ? (string) $row['created_at'] : null
        );
    }

    public function calculateDiscount(float $subtotal): float
    {
        if ($subtotal <= 0) {
            return 0.0;
        }

        if ($this->discountType === 'percent') {
            $pct = max(0.0, min(100.0, $this->discountValue));
            return round($subtotal * ($pct / 100.0));
        }

        return min($subtotal, max(0.0, $this->discountValue));
    }
}
