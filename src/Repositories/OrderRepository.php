<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Order;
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
     * Xác định đơn hàng này đã thực hiện trừ tồn kho (và tăng lượt coupon) hay chưa:
     * - COD: trừ kho ngay khi đặt hàng.
     * - Thanh toán trực tuyến (VietQR / Ví / Thẻ): chỉ trừ kho khi thanh toán thành công (payment_status = 'paid').
     *
     * @param array<string, mixed> $order
     */
    private static function hasStockBeenDeducted(array $order): bool
    {
        $method = (string) ($order['payment_method'] ?? 'cod');
        if (!Order::isOnlinePaymentMethod($method)) {
            return true;
        }

        return (string) ($order['payment_status'] ?? 'unpaid') === 'paid';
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
        bool $deductStockAndCoupon = true,
    ): int {
        $this->pdo->beginTransaction();

        try {
            // 1. Kiểm tra tồn kho (và chỉ trừ kho ngay khi $deductStockAndCoupon = true, tức đơn COD)
            $this->validateAndOptionallyDeductItems($cartItems, $deductStockAndCoupon);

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

            // 4. Tăng lượt sử dụng coupon nếu đơn đã xác nhận trừ kho (COD); đơn online tăng khi thanh toán thành công
            if ($deductStockAndCoupon && $couponCode !== null && $couponCode !== '') {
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
     * Xác nhận thanh toán trực tuyến thành công trong 1 Transaction duy nhất:
     * - Khóa đơn hàng (FOR UPDATE), đảm bảo idempotent nếu đã paid.
     * - Kiểm tra & trừ tồn kho theo từng sản phẩm và từng Size (FOR UPDATE).
     * - Tăng lượt sử dụng mã giảm giá (nếu có).
     * - Cập nhật payment_status = 'paid', payment_transaction_id, paid_at và status = 'processing'.
     *
     * @return array{ok: bool, already_paid?: bool, error?: string}
     */
    public function confirmOnlinePaymentAndDeductStock(int $orderId, string $transactionId): array
    {
        $this->pdo->beginTransaction();
        try {
            $orderStmt = $this->pdo->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
            $orderStmt->execute([$orderId]);
            $order = $orderStmt->fetch();

            if (!is_array($order)) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy đơn hàng cần thanh toán.'];
            }

            if ((string) ($order['status'] ?? '') === 'cancelled') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Đơn hàng này đã bị hủy, không thể thanh toán.'];
            }

            if ((string) ($order['payment_status'] ?? 'unpaid') === 'paid') {
                $this->pdo->commit();
                return ['ok' => true, 'already_paid' => true];
            }

            $details = $this->getDetails($orderId);
            $items = [];
            foreach ($details as $idx => $d) {
                $items[(string) $idx] = [
                    'product_id' => (int) ($d['product_id'] ?? 0),
                    'size' => (string) ($d['selected_size'] ?? ''),
                    'quantity' => (int) ($d['quantity'] ?? 1),
                ];
            }

            if ($items !== []) {
                $this->validateAndOptionallyDeductItems($items, true);
            }

            $couponCode = trim((string) ($order['coupon_code'] ?? ''));
            if ($couponCode !== '') {
                $couponStmt = $this->pdo->prepare(
                    'UPDATE coupons SET used_count = used_count + 1 WHERE UPPER(code) = UPPER(?)',
                );
                $couponStmt->execute([$couponCode]);
            }

            $updStmt = $this->pdo->prepare(
                "UPDATE orders
                 SET payment_status = 'paid',
                     payment_transaction_id = ?,
                     paid_at = NOW(),
                     status = CASE WHEN status = 'pending' THEN 'processing' ELSE status END
                 WHERE id = ?",
            );
            $updStmt->execute([$transactionId, $orderId]);

            $this->pdo->commit();
            return ['ok' => true, 'already_paid' => false];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Khóa mức dòng (FOR UPDATE) kiểm tra tồn kho theo từng sản phẩm & từng Size;
     * chỉ thực hiện trừ kho khi $deduct = true.
     *
     * @param array<string, array<string, mixed>> $items
     */
    private function validateAndOptionallyDeductItems(array $items, bool $deduct): void
    {
        $grouped = [];
        foreach ($items as $item) {
            $pid = (int) $item['product_id'];
            $sizeKey = trim((string) ($item['size'] ?? ''));
            $qty = max(1, (int) $item['quantity']);
            $grouped[$pid]['total'] = ($grouped[$pid]['total'] ?? 0) + $qty;
            $grouped[$pid]['by_size'][$sizeKey] = ($grouped[$pid]['by_size'][$sizeKey] ?? 0) + $qty;
        }

        $lockProdStmt = $this->pdo->prepare('SELECT id, name, stock_quantity FROM products WHERE id = ? FOR UPDATE');
        $lockSizesStmt = $this->pdo->prepare(
            'SELECT id, size_name, stock_quantity FROM product_size_stocks WHERE product_id = ? ORDER BY id ASC FOR UPDATE',
        );
        $deductProdStmt = $this->pdo->prepare('UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?');
        $deductSizeStmt = $this->pdo->prepare(
            'UPDATE product_size_stocks SET stock_quantity = stock_quantity - ? WHERE id = ?',
        );
        $syncTotalStmt = $this->pdo->prepare(
            'UPDATE products
             SET stock_quantity = COALESCE((SELECT SUM(stock_quantity) FROM product_size_stocks WHERE product_id = ?), 0)
             WHERE id = ?',
        );

        foreach ($grouped as $pid => $info) {
            $lockProdStmt->execute([$pid]);
            $prod = $lockProdStmt->fetch();
            if (!is_array($prod)) {
                throw new \RuntimeException('Sản phẩm không còn tồn tại trong hệ thống.');
            }

            $lockSizesStmt->execute([$pid]);
            $sizeRows = $lockSizesStmt->fetchAll();

            if ($sizeRows !== []) {
                $sizeMap = [];
                foreach ($sizeRows as $sr) {
                    $norm = mb_strtolower(trim((string) $sr['size_name']), 'UTF-8');
                    $sizeMap[$norm] = $sr;
                }

                foreach ($info['by_size'] as $sizeName => $neededQty) {
                    $normReq = mb_strtolower($sizeName, 'UTF-8');
                    $targetRow = $normReq !== '' ? $sizeMap[$normReq] ?? null : $sizeRows[0];
                    if ($targetRow === null) {
                        throw new \RuntimeException(
                            sprintf(
                                'Sản phẩm "%s" hiện không còn phân loại Size %s.',
                                (string) $prod['name'],
                                $sizeName,
                            ),
                        );
                    }

                    $available = (int) ($targetRow['stock_quantity'] ?? 0);
                    if ($available < $neededQty) {
                        throw new \RuntimeException(
                            sprintf(
                                'Sản phẩm "%s" (Size %s) chỉ còn %d sản phẩm trong kho (bạn đang chọn %d).',
                                (string) $prod['name'],
                                (string) $targetRow['size_name'],
                                $available,
                                $neededQty,
                            ),
                        );
                    }
                    if ($deduct) {
                        $deductSizeStmt->execute([$neededQty, (int) $targetRow['id']]);
                    }
                }

                if ($deduct) {
                    $syncTotalStmt->execute([$pid, $pid]);
                }
            } else {
                $neededQty = (int) $info['total'];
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
                if ($deduct) {
                    $deductProdStmt->execute([$neededQty, $pid]);
                }
            }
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
            $selStmt = $this->pdo->prepare(
                'SELECT id, status, payment_method, payment_status FROM orders WHERE id = ? AND user_id = ? FOR UPDATE',
            );
            $selStmt->execute([$orderId, $userId]);
            $order = $selStmt->fetch();

            if (!is_array($order) || (string) ($order['status'] ?? '') !== 'pending') {
                $this->pdo->commit();
                return;
            }

            $stmt = $this->pdo->prepare(
                "UPDATE orders SET status = 'cancelled' WHERE id = ? AND status = 'pending' AND user_id = ?",
            );
            $stmt->execute([$orderId, $userId]);

            if ($stmt->rowCount() > 0 && self::hasStockBeenDeducted($order)) {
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

    public function deleteUnpaidPendingOrder(int $orderId, int $userId, bool $isAdmin = false): bool
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'SELECT id, user_id, status, payment_method, payment_status, coupon_code FROM orders WHERE id = ? FOR UPDATE',
            );
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();

            if (!is_array($order)) {
                $this->pdo->rollBack();
                return false;
            }
            if (!$isAdmin && (int) $order['user_id'] !== $userId) {
                $this->pdo->rollBack();
                return false;
            }
            if (
                (string) ($order['status'] ?? '') !== 'pending' ||
                (string) ($order['payment_status'] ?? '') === 'paid'
            ) {
                $this->pdo->rollBack();
                return false;
            }

            if (self::hasStockBeenDeducted($order)) {
                $this->restoreStockForOrder($orderId);

                $couponCode = trim((string) ($order['coupon_code'] ?? ''));
                if ($couponCode !== '') {
                    $couponStmt = $this->pdo->prepare(
                        'UPDATE coupons SET used_count = GREATEST(0, used_count - 1) WHERE UPPER(code) = UPPER(?)',
                    );
                    $couponStmt->execute([$couponCode]);
                }
            }

            $delStmt = $this->pdo->prepare('DELETE FROM orders WHERE id = ?');
            $delStmt->execute([$orderId]);

            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function updatePaymentResult(
        int $orderId,
        string $paymentStatus,
        ?string $transactionId = null,
        bool $markProcessingIfPending = false,
    ): void {
        $allowed = ['unpaid', 'paid', 'failed', 'refunded'];
        if (!in_array($paymentStatus, $allowed, true)) {
            return;
        }

        if ($paymentStatus === 'paid') {
            $sql = $markProcessingIfPending
                ? "UPDATE orders
                   SET payment_status = 'paid',
                       payment_transaction_id = ?,
                       paid_at = NOW(),
                       status = CASE WHEN status = 'pending' THEN 'processing' ELSE status END
                   WHERE id = ?"
                : "UPDATE orders
                   SET payment_status = 'paid',
                       payment_transaction_id = ?,
                       paid_at = NOW()
                   WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$transactionId, $orderId]);
            return;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE orders SET payment_status = ?, payment_transaction_id = COALESCE(?, payment_transaction_id) WHERE id = ?',
        );
        $stmt->execute([$paymentStatus, $transactionId, $orderId]);
    }

    public function updateStatus(int $orderId, string $status): void
    {
        $this->pdo->beginTransaction();
        try {
            $curStmt = $this->pdo->prepare(
                'SELECT status, payment_method, payment_status FROM orders WHERE id = ? FOR UPDATE',
            );
            $curStmt->execute([$orderId]);
            $order = $curStmt->fetch();

            if (!is_array($order)) {
                $this->pdo->rollBack();
                return;
            }

            $currentStatus = (string) ($order['status'] ?? '');
            $stmt = $this->pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
            $stmt->execute([$status, $orderId]);

            if (self::hasStockBeenDeducted($order)) {
                if ($currentStatus !== 'cancelled' && $status === 'cancelled') {
                    $this->restoreStockForOrder($orderId);
                } elseif ($currentStatus === 'cancelled' && $status !== 'cancelled') {
                    $this->deductStockForOrder($orderId);
                }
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
        $this->adjustStockForOrder($orderId, true);
    }

    private function deductStockForOrder(int $orderId): void
    {
        $this->adjustStockForOrder($orderId, false);
    }

    private function adjustStockForOrder(int $orderId, bool $isRestore): void
    {
        $details = $this->getDetails($orderId);
        $hasSizesStmt = $this->pdo->prepare('SELECT COUNT(*) FROM product_size_stocks WHERE product_id = ?');
        $sizeUpdateStmt = $this->pdo->prepare(
            $isRestore
                ? 'UPDATE product_size_stocks SET stock_quantity = stock_quantity + ? WHERE product_id = ? AND LOWER(size_name) = LOWER(?)'
                : 'UPDATE product_size_stocks SET stock_quantity = GREATEST(0, stock_quantity - ?) WHERE product_id = ? AND LOWER(size_name) = LOWER(?)',
        );
        $syncTotalStmt = $this->pdo->prepare(
            'UPDATE products
             SET stock_quantity = COALESCE((SELECT SUM(stock_quantity) FROM product_size_stocks WHERE product_id = ?), 0)
             WHERE id = ?',
        );
        $prodStmt = $this->pdo->prepare(
            $isRestore
                ? 'UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?'
                : 'UPDATE products SET stock_quantity = GREATEST(0, stock_quantity - ?) WHERE id = ?',
        );

        $affectedSizeProducts = [];
        foreach ($details as $d) {
            $pid = (int) $d['product_id'];
            $qty = max(0, (int) $d['quantity']);
            $selectedSize = trim((string) ($d['selected_size'] ?? ''));
            if ($pid <= 0 || $qty <= 0) {
                continue;
            }

            $hasSizesStmt->execute([$pid]);
            $hasSizeStocks = (int) $hasSizesStmt->fetchColumn() > 0;

            if ($hasSizeStocks && $selectedSize !== '') {
                $sizeUpdateStmt->execute([$qty, $pid, $selectedSize]);
                $affectedSizeProducts[$pid] = true;
            } else {
                $prodStmt->execute([$qty, $pid]);
            }
        }

        foreach (array_keys($affectedSizeProducts) as $pid) {
            $syncTotalStmt->execute([$pid, $pid]);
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
