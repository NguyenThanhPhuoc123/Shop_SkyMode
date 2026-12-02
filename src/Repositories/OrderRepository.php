<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use Throwable;

final class OrderRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @param array<string, array<string, mixed>> $cartItems
     */
    public function createWithDetails(
        int $userId,
        float $totalAmount,
        string $fullName,
        string $phone,
        string $address,
        string $note,
        array $cartItems,
        ?string $couponCode = null,
        float $discountAmount = 0.0,
        string $paymentMethod = 'cod',
    ): int {
        $this->pdo->beginTransaction();

        try {
            // 1. Kiểm tra & trừ tồn kho theo từng sản phẩm (gom tổng số lượng nếu mua nhiều size cùng 1 sản phẩm)
            $qtyByProduct = [];
            foreach ($cartItems as $item) {
                $pid = (int) $item['product_id'];
                $qtyByProduct[$pid] = ($qtyByProduct[$pid] ?? 0) + (int) $item['quantity'];
            }

            $lockStmt = $this->pdo->prepare('SELECT id, name, stock_quantity FROM products WHERE id = ? FOR UPDATE');
            $deductStmt = $this->pdo->prepare('UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?');

            foreach ($qtyByProduct as $pid => $neededQty) {
                $lockStmt->execute([$pid]);
                $prod = $lockStmt->fetch();
                if (!is_array($prod)) {
                    throw new \RuntimeException('Sản phẩm không còn tồn tại trong hệ thống.');
                }
                $available = (int) ($prod['stock_quantity'] ?? 0);
                if ($available < $neededQty) {
                    throw new \RuntimeException(
                        sprintf(
                            'Sản phẩm "%s" chỉ còn %d sản phẩm trong kho (bạn đang chọn %d).',
                            (string) $prod['name'],
                            $available,
                            $neededQty,
                        ),
                    );
                }
                $deductStmt->execute([$neededQty, $pid]);
            }

            // 2. Tạo đơn hàng
            $stmt = $this->pdo->prepare(
                'INSERT INTO orders (user_id, total_amount, coupon_code, discount_amount, payment_method, full_name, phone, address, note)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            );
            $stmt->execute([
                $userId,
                $totalAmount,
                $couponCode,
                $discountAmount,
                $paymentMethod,
                $fullName,
                $phone,
                $address,
                $note,
            ]);
            $orderId = (int) $this->pdo->lastInsertId();

            // 3. Lưu chi tiết đơn hàng kèm size & màu đã chọn
            $detailStmt = $this->pdo->prepare(
                'INSERT INTO order_details (order_id, product_id, selected_size, selected_color, quantity, price)
                 VALUES (?, ?, ?, ?, ?, ?)',
            );
            foreach ($cartItems as $item) {
                $detailStmt->execute([
                    $orderId,
                    (int) $item['product_id'],
                    (string) ($item['size'] ?? ''),
                    (string) ($item['color'] ?? ''),
                    (int) $item['quantity'],
                    (float) $item['price'],
                ]);
            }

            // 4. Tăng lượt sử dụng coupon nếu có
            if ($couponCode !== null && $couponCode !== '') {
                $couponStmt = $this->pdo->prepare(
                    'UPDATE coupons SET used_count = used_count + 1 WHERE UPPER(code) = UPPER(?)',
                );
                $couponStmt->execute([$couponCode]);
            }

            $this->pdo->commit();
            return $orderId;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public function paginateByUser(int $userId, int $limit, int $offset): array
    {
        $countStmt = $this->pdo->prepare('SELECT COUNT(*) FROM orders WHERE user_id = ?');
        $countStmt->execute([$userId]);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?');
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
        ];
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public function adminPaginate(?string $status, int $limit, int $offset): array
    {
        $params = [];
        $where = '';
        if ($status !== null && $status !== '') {
            $where = ' WHERE o.status = ?';
            $params[] = $status;
        }

        $countSql = 'SELECT COUNT(*) FROM orders o' . $where;
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql =
            'SELECT o.*, u.full_name AS customer_name, u.avatar AS customer_avatar
                FROM orders o
                LEFT JOIN users u ON o.user_id = u.id' .
            $where .
            ' ORDER BY o.created_at DESC LIMIT ? OFFSET ?';
        $stmt = $this->pdo->prepare($sql);

        $index = 1;
        foreach ($params as $value) {
            $stmt->bindValue($index++, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue($index++, $limit, PDO::PARAM_INT);
        $stmt->bindValue($index, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findWithUserById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT o.*, u.full_name AS account_full_name
             FROM orders o
             LEFT JOIN users u ON o.user_id = u.id
             WHERE o.id = ?
             LIMIT 1',
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getDetails(int $orderId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT od.*, p.name, p.main_image AS image
             FROM order_details od
             JOIN products p ON od.product_id = p.id
             WHERE od.order_id = ?',
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    public function cancelPendingByUser(int $orderId, int $userId): void
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "UPDATE orders SET status = 'cancelled' WHERE id = ? AND status = 'pending' AND user_id = ?",
            );
            $stmt->execute([$orderId, $userId]);

            if ($stmt->rowCount() > 0) {
                $this->restoreStockForOrder($orderId);
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function updateStatus(int $orderId, string $status): void
    {
        $this->pdo->beginTransaction();
        try {
            $curStmt = $this->pdo->prepare('SELECT status FROM orders WHERE id = ? FOR UPDATE');
            $curStmt->execute([$orderId]);
            $currentStatus = $curStmt->fetchColumn();

            if ($currentStatus === false) {
                $this->pdo->rollBack();
                return;
            }

            $stmt = $this->pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
            $stmt->execute([$status, $orderId]);

            if ($currentStatus !== 'cancelled' && $status === 'cancelled') {
                $this->restoreStockForOrder($orderId);
            } elseif ($currentStatus === 'cancelled' && $status !== 'cancelled') {
                $this->deductStockForOrder($orderId);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function restoreStockForOrder(int $orderId): void
    {
        $details = $this->getDetails($orderId);
        $stmt = $this->pdo->prepare('UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?');
        foreach ($details as $d) {
            $stmt->execute([(int) $d['quantity'], (int) $d['product_id']]);
        }
    }

    private function deductStockForOrder(int $orderId): void
    {
        $details = $this->getDetails($orderId);
        $stmt = $this->pdo->prepare(
            'UPDATE products SET stock_quantity = GREATEST(0, stock_quantity - ?) WHERE id = ?',
        );
        foreach ($details as $d) {
            $stmt->execute([(int) $d['quantity'], (int) $d['product_id']]);
        }
    }

    public function completedRevenueTotal(): float
    {
        return (float) ($this->pdo
            ->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'completed'")
            ->fetchColumn() ?:
        0);
    }

    public function countPending(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
    }

    public function countAll(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    }

    /**
     * @return array<int, array{date: string, daily_total: float}>
     */
    public function revenueLast7Days(): array
    {
        $sql = "SELECT DATE_FORMAT(created_at, '%d/%m') AS date, SUM(total_amount) AS daily_total
                FROM orders
                WHERE status = 'completed' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                GROUP BY DATE(created_at)
                ORDER BY MIN(created_at) ASC";

        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * @return array<int, array{status: string, count: int}>
     */
    public function countsByStatus(): array
    {
        return $this->pdo->query('SELECT status, COUNT(*) AS count FROM orders GROUP BY status')->fetchAll();
    }
}
