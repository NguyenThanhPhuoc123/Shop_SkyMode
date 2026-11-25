<?php

declare(strict_types=1);

namespace App\Models;

final class ProductImage
{
    public function __construct(
        public readonly int $id,
        public readonly int $productId,
        public readonly string $imagePath
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            productId: (int) ($row['product_id'] ?? 0),
            imagePath: (string) ($row['image_path'] ?? '')
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->productId,
            'image_path' => $this->imagePath,
        ];
    }
}
