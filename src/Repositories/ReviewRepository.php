<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class ReviewRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByProduct(int $productId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT r.*, u.full_name AS user_name, u.avatar AS user_avatar
             FROM reviews r
             JOIN users u ON r.user_id = u.id
             WHERE r.product_id = ?
             ORDER BY r.created_at DESC',
        );
        $stmt->execute([$productId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array{avg: float, count: int}
     */
    public function summaryForProduct(int $productId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(AVG(rating), 0) AS avg_rating, COUNT(*) AS total_reviews
             FROM reviews WHERE product_id = ?',
        );
        $stmt->execute([$productId]);
        $row = $stmt->fetch();

        return [
            'avg' => round((float) ($row['avg_rating'] ?? 0), 1),
            'count' => (int) ($row['total_reviews'] ?? 0),
        ];
    }

    /**
     * @param array<int, int> $productIds
     * @return array<int, array{avg: float, count: int}>
     */
    public function summariesForProducts(array $productIds): array
    {
        $ids = array_values(
            array_unique(array_filter(array_map('intval', $productIds), static fn(int $id): bool => $id > 0)),
        );
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT product_id, COALESCE(AVG(rating), 0) AS avg_rating, COUNT(*) AS total_reviews
             FROM reviews
             WHERE product_id IN ({$placeholders})
             GROUP BY product_id",
        );
        $stmt->execute($ids);

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['product_id']] = [
                'avg' => round((float) $row['avg_rating'], 1),
                'count' => (int) $row['total_reviews'],
            ];
        }
        return $map;
    }

    public function hasCompletedPurchase(int $userId, int $productId): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT 1
             FROM orders o
             JOIN order_details od ON od.order_id = o.id
             WHERE o.user_id = ? AND od.product_id = ? AND o.status = 'completed'
             LIMIT 1",
        );
        $stmt->execute([$userId, $productId]);
        return $stmt->fetchColumn() !== false;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByUserAndProduct(int $userId, int $productId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM reviews WHERE user_id = ? AND product_id = ? LIMIT 1');
        $stmt->execute([$userId, $productId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function upsert(int $productId, int $userId, int $rating, string $comment): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO reviews (product_id, user_id, rating, comment)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), created_at = CURRENT_TIMESTAMP',
        );
        $stmt->execute([$productId, $userId, max(1, min(5, $rating)), trim($comment)]);
    }
}
