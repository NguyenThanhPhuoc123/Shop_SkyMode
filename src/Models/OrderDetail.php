<?php

declare(strict_types=1);

namespace App\Models;

final class OrderDetail
{
    public function __construct(
        public readonly int $id,
        public readonly int $orderId,
        public readonly int $productId,
        public readonly int $quantity,
        public readonly float $price,
        public readonly ?string $productName = null,
        public readonly ?string $productImage = null
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            orderId: (int) ($row['order_id'] ?? 0),
            productId: (int) ($row['product_id'] ?? 0),
            quantity: (int) ($row['quantity'] ?? 0),
            price: (float) ($row['price'] ?? 0),
            productName: isset($row['name']) ? (string) $row['name'] : null,
            productImage: isset($row['image']) ? (string) $row['image'] : null
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->orderId,
            'product_id' => $this->productId,
            'quantity' => $this->quantity,
            'price' => $this->price,
            'name' => $this->productName,
            'image' => $this->productImage,
        ];
    }
}
