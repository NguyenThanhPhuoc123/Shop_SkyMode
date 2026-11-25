<?php

declare(strict_types=1);

namespace App\Models;

final class Product
{
    public function __construct(
        public readonly int $id,
        public readonly ?int $categoryId,
        public readonly string $name,
        public readonly string $slug,
        public readonly float $price,
        public readonly ?string $size,
        public readonly ?string $color,
        public readonly ?string $description,
        public readonly ?string $content,
        public readonly ?string $mainImage,
        public readonly int $stockQuantity,
        public readonly ?string $createdAt = null,
        public readonly ?string $categoryName = null
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            categoryId: isset($row['category_id']) ? (int) $row['category_id'] : null,
            name: (string) ($row['name'] ?? ''),
            slug: (string) ($row['slug'] ?? ''),
            price: (float) ($row['price'] ?? 0),
            size: isset($row['size']) ? (string) $row['size'] : null,
            color: isset($row['color']) ? (string) $row['color'] : null,
            description: isset($row['description']) ? (string) $row['description'] : null,
            content: isset($row['content']) ? (string) $row['content'] : null,
            mainImage: isset($row['main_image']) ? (string) $row['main_image'] : null,
            stockQuantity: (int) ($row['stock_quantity'] ?? 0),
            createdAt: isset($row['created_at']) ? (string) $row['created_at'] : null,
            categoryName: isset($row['cat_name']) ? (string) $row['cat_name'] : null
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->categoryId,
            'name' => $this->name,
            'slug' => $this->slug,
            'price' => $this->price,
            'size' => $this->size,
            'color' => $this->color,
            'description' => $this->description,
            'content' => $this->content,
            'main_image' => $this->mainImage,
            'stock_quantity' => $this->stockQuantity,
            'created_at' => $this->createdAt,
            'cat_name' => $this->categoryName,
        ];
    }
}
