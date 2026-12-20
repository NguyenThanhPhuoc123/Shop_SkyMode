<?php

declare(strict_types=1);

namespace App\Models;

final class Order
{
    public const STATUSES = ['pending', 'processing', 'shipped', 'completed', 'cancelled'];

    public const PAYMENT_METHODS = [
        'cod' => 'Thanh toán khi nhận hàng',
        'bank_transfer' => 'Chuyển khoản VietQR',
        'ewallet' => 'Ví điện tử (MoMo / ZaloPay)',
        'card' => 'Thẻ Tín dụng / Ghi nợ / NAPAS',
    ];

    public const PAYMENT_STATUSES = [
        'unpaid' => 'Chưa thanh toán',
        'paid' => 'Đã thanh toán',
        'failed' => 'Thanh toán thất bại',
        'refunded' => 'Đã hoàn tiền',
    ];

    public static function paymentMethodLabel(?string $method): string
    {
        $key = (string) ($method ?: 'cod');
        return self::PAYMENT_METHODS[$key] ?? self::PAYMENT_METHODS['cod'];
    }

    public static function isOnlinePaymentMethod(?string $method): bool
    {
        return in_array((string) $method, ['bank_transfer', 'ewallet', 'card'], true);
    }

    public static function paymentStatusLabel(?string $status): string
    {
        $key = (string) ($status ?: 'unpaid');
        return self::PAYMENT_STATUSES[$key] ?? self::PAYMENT_STATUSES['unpaid'];
    }

    public function __construct(
        public readonly int $id,
        public readonly int $userId,
        public readonly float $totalAmount,
        public readonly string $fullName,
        public readonly string $phone,
        public readonly string $address,
        public readonly ?string $note,
        public readonly string $status,
        public readonly ?string $createdAt = null,
        public readonly ?string $customerName = null,
        public readonly ?string $customerAvatar = null,
    ) {}

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            userId: (int) ($row['user_id'] ?? 0),
            totalAmount: (float) ($row['total_amount'] ?? 0),
            fullName: (string) ($row['full_name'] ?? ''),
            phone: (string) ($row['phone'] ?? ''),
            address: (string) ($row['address'] ?? ''),
            note: isset($row['note']) ? (string) $row['note'] : null,
            status: (string) ($row['status'] ?? 'pending'),
            createdAt: isset($row['created_at']) ? (string) $row['created_at'] : null,
            customerName: isset($row['customer_name']) ? (string) $row['customer_name'] : null,
            customerAvatar: isset($row['customer_avatar']) ? (string) $row['customer_avatar'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'total_amount' => $this->totalAmount,
            'full_name' => $this->fullName,
            'phone' => $this->phone,
            'address' => $this->address,
            'note' => $this->note,
            'status' => $this->status,
            'created_at' => $this->createdAt,
            'customer_name' => $this->customerName,
            'customer_avatar' => $this->customerAvatar,
        ];
    }
}
