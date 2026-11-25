<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\WishlistRepository;

final class WishlistService
{
    public function __construct(private ?WishlistRepository $wishlists = null)
    {
        $this->wishlists = $wishlists ?? new WishlistRepository();
    }

    /**
     * @return array{favorited: bool, count: int}
     */
    public function toggle(int $userId, int $productId): array
    {
        if ($this->wishlists->exists($userId, $productId)) {
            $this->wishlists->remove($userId, $productId);
            $favorited = false;
        } else {
            $this->wishlists->add($userId, $productId);
            $favorited = true;
        }

        return [
            'favorited' => $favorited,
            'count' => $this->wishlists->countByUser($userId),
        ];
    }

    /**
     * @return array<int, int>
     */
    public function productIds(int $userId): array
    {
        return $this->wishlists->productIdsByUser($userId);
    }

    public function count(int $userId): int
    {
        return $this->wishlists->countByUser($userId);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listProducts(int $userId): array
    {
        return $this->wishlists->listProductsByUser($userId);
    }
}
