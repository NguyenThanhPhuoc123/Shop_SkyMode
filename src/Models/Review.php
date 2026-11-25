<?php

declare(strict_types=1);

namespace App\Models;

final class Review
{
    public function __construct(
        public readonly int $id,
        public readonly int $productId,
        public readonly int $userId,
        public readonly int $rating,
        public readonly ?string $comment,
        public readonly ?string $createdAt = null,
        public readonly ?string $userName = null,
        public readonly ?string $userAvatar = null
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
            userId: (int) ($row['user_id'] ?? 0),
            rating: max(1, min(5, (int) ($row['rating'] ?? 5))),
            comment: isset($row['comment']) ? (string) $row['comment'] : null,
            createdAt: isset($row['created_at']) ? (string) $row['created_at'] : null,
            userName: isset($row['user_name']) ? (string) $row['user_name'] : null,
            userAvatar: isset($row['user_avatar']) ? (string) $row['user_avatar'] : null
        );
    }
}
