<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class CouponRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByCode(string $code): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM coupons WHERE UPPER(code) = UPPER(?) LIMIT 1');
        $stmt->execute([trim($code)]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function activeAvailable(): array
    {
        $sql = 'SELECT * FROM coupons
                WHERE is_active = 1
                  AND (expires_at IS NULL OR expires_at >= NOW())
                  AND (max_uses IS NULL OR used_count < max_uses)
                ORDER BY id DESC';
        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public function adminPaginate(string $search, int $limit, int $offset): array
    {
        $like = '%' . $search . '%';
        $countStmt = $this->pdo->prepare('SELECT COUNT(*) FROM coupons WHERE code LIKE ?');
        $countStmt->execute([$like]);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare('SELECT * FROM coupons WHERE code LIKE ? ORDER BY id DESC LIMIT ? OFFSET ?');
        $stmt->bindValue(1, $like, PDO::PARAM_STR);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO coupons (code, discount_type, discount_value, min_order_amount, max_uses, expires_at, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
        );
        $stmt->execute([
            strtoupper(trim((string) $data['code'])),
            $data['discount_type'],
            $data['discount_value'],
            $data['min_order_amount'],
            $data['max_uses'],
            $data['expires_at'],
            $data['is_active'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE coupons
             SET code = ?, discount_type = ?, discount_value = ?, min_order_amount = ?, max_uses = ?, expires_at = ?, is_active = ?
             WHERE id = ?',
        );
        $stmt->execute([
            strtoupper(trim((string) $data['code'])),
            $data['discount_type'],
            $data['discount_value'],
            $data['min_order_amount'],
            $data['max_uses'],
            $data['expires_at'],
            $data['is_active'],
            $id,
        ]);
    }

    public function incrementUsage(string $code): void
    {
        $stmt = $this->pdo->prepare('UPDATE coupons SET used_count = used_count + 1 WHERE UPPER(code) = UPPER(?)');
        $stmt->execute([trim($code)]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM coupons WHERE id = ?');
        $stmt->execute([$id]);
    }
}
