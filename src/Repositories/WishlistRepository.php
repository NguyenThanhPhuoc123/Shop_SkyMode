<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class WishlistRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @return array<int, int>
     */
    public function productIdsByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare('SELECT product_id FROM wishlists WHERE user_id = ?');
        $stmt->execute([$userId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function countByUser(int $userId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM wishlists WHERE user_id = ?');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    public function exists(int $userId, int $productId): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM wishlists WHERE user_id = ? AND product_id = ? LIMIT 1');
        $stmt->execute([$userId, $productId]);
        return $stmt->fetchColumn() !== false;
    }

    public function add(int $userId, int $productId): void
    {
        $stmt = $this->pdo->prepare('INSERT IGNORE INTO wishlists (user_id, product_id) VALUES (?, ?)');
        $stmt->execute([$userId, $productId]);
    }

    public function remove(int $userId, int $productId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM wishlists WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$userId, $productId]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listProductsByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, c.name AS cat_name, w.created_at AS wishlisted_at
             FROM wishlists w
             JOIN products p ON p.id = w.product_id
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE w.user_id = ?
             ORDER BY w.created_at DESC',
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }
}
