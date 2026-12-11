<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class ProductRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function latest(int $limit = 8): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, c.name AS cat_name, c.gender AS cat_gender
             FROM products p
             LEFT JOIN categories c ON p.category_id = c.id
             ORDER BY p.created_at DESC, p.id DESC
             LIMIT ?',
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $this->attachSizeStocks($stmt->fetchAll());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function onSale(int $limit = 8): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM products WHERE discount_percent > 0 ORDER BY discount_percent DESC, id DESC LIMIT ?',
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countAll(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    }

    public function countOnSale(): int
    {
        return (int) $this->pdo
            ->query('SELECT COUNT(*) FROM products WHERE COALESCE(discount_percent, 0) > 0')
            ->fetchColumn();
    }

    /**
     * @return array{min_p: float, max_p: float}
     */
    public function priceRange(?int $categoryId = null): array
    {
        if ($categoryId !== null) {
            $stmt = $this->pdo->prepare(
                'SELECT MIN(price) AS min_p, MAX(price) AS max_p FROM products WHERE category_id = ?',
            );
            $stmt->execute([$categoryId]);
            $row = $stmt->fetch();
        } else {
            $row = $this->pdo->query('SELECT MIN(price) AS min_p, MAX(price) AS max_p FROM products')->fetch();
        }

        return [
            'min_p' => (float) ($row['min_p'] ?? 0),
            'max_p' => (float) ($row['max_p'] ?? 100000000),
        ];
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public function filterPaginate(
        ?int $categoryId,
        string $search,
        float $minPrice,
        float $maxPrice,
        int $limit,
        int $offset,
        ?string $gender = null,
        bool $onlyOnSale = false,
        bool $flashSaleActive = true,
    ): array {
        $effectiveExpr = $flashSaleActive
            ? 'ROUND(p.price * (100 - COALESCE(p.discount_percent, 0)) / 100)'
            : 'p.price';
        $where = " WHERE {$effectiveExpr} BETWEEN ? AND ?";
        $params = [$minPrice, $maxPrice];

        if ($categoryId !== null && $categoryId > 0) {
            $where .= ' AND p.category_id = ?';
            $params[] = $categoryId;
        }
        if ($gender !== null && in_array($gender, ['nam', 'nu', 'unisex'], true)) {
            $where .= ' AND c.gender = ?';
            $params[] = $gender;
        }
        if ($onlyOnSale) {
            $where .= $flashSaleActive ? ' AND COALESCE(p.discount_percent, 0) > 0' : ' AND 1 = 0';
        }
        if ($search !== '') {
            $where .= ' AND p.name LIKE ?';
            $params[] = '%' . $search . '%';
        }

        $countSql =
            'SELECT COUNT(*)
                     FROM products p
                     LEFT JOIN categories c ON p.category_id = c.id' . $where;
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql =
            'SELECT p.*, c.name AS cat_name, c.gender AS cat_gender
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id' .
            $where .
            ' ORDER BY p.id DESC LIMIT ? OFFSET ?';
        $stmt = $this->pdo->prepare($sql);

        $index = 1;
        foreach ($params as $value) {
            $stmt->bindValue($index++, $value);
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
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public function adminPaginate(string $search, int $limit, int $offset): array
    {
        $like = '%' . $search . '%';

        $countStmt = $this->pdo->prepare('SELECT COUNT(*) FROM products WHERE name LIKE ?');
        $countStmt->execute([$like]);
        $total = (int) $countStmt->fetchColumn();

        $sql = 'SELECT p.*, c.name AS cat_name
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE p.name LIKE ?
                ORDER BY p.id DESC
                LIMIT ? OFFSET ?';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(1, $like, PDO::PARAM_STR);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $this->attachSizeStocks($stmt->fetchAll()),
            'total' => $total,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }
        $row['size_stocks'] = $this->getSizeStocks($id);
        return $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBySlugWithCategory(string $slug): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, c.name AS cat_name, c.slug AS cat_slug, c.gender AS cat_gender
             FROM products p
             LEFT JOIN categories c ON p.category_id = c.id
             WHERE p.slug = ?
             LIMIT 1',
        );
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }
        $row['size_stocks'] = $this->getSizeStocks((int) $row['id']);
        return $row;
    }

    /**
     * @return array<string, int> Map size_name => stock_quantity
     */
    public function getSizeStocks(int $productId): array
    {
        if ($productId <= 0) {
            return [];
        }
        $stmt = $this->pdo->prepare(
            'SELECT size_name, stock_quantity FROM product_size_stocks WHERE product_id = ? ORDER BY id ASC',
        );
        $stmt->execute([$productId]);

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $name = trim((string) ($row['size_name'] ?? ''));
            if ($name !== '') {
                $map[$name] = max(0, (int) ($row['stock_quantity'] ?? 0));
            }
        }
        return $map;
    }

    /**
     * @param array<int, int> $productIds
     * @return array<int, array<string, int>>
     */
    public function getSizeStocksForProducts(array $productIds): array
    {
        $cleanIds = array_values(
            array_unique(array_filter(array_map('intval', $productIds), static fn(int $id): bool => $id > 0)),
        );
        if ($cleanIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT product_id, size_name, stock_quantity
             FROM product_size_stocks
             WHERE product_id IN ({$placeholders})
             ORDER BY id ASC",
        );
        $stmt->execute($cleanIds);

        $grouped = [];
        foreach ($stmt->fetchAll() as $row) {
            $pid = (int) ($row['product_id'] ?? 0);
            $name = trim((string) ($row['size_name'] ?? ''));
            if ($pid > 0 && $name !== '') {
                $grouped[$pid][$name] = max(0, (int) ($row['stock_quantity'] ?? 0));
            }
        }
        return $grouped;
    }

    /**
     * @param array<int, array<string, mixed>> $products
     * @return array<int, array<string, mixed>>
     */
    private function attachSizeStocks(array $products): array
    {
        if ($products === []) {
            return [];
        }
        $ids = array_map(static fn(array $p): int => (int) ($p['id'] ?? 0), $products);
        $grouped = $this->getSizeStocksForProducts($ids);

        return array_map(static function (array $p) use ($grouped): array {
            $pid = (int) ($p['id'] ?? 0);
            $p['size_stocks'] = $grouped[$pid] ?? [];
            return $p;
        }, $products);
    }

    /**
     * Đồng bộ bảng tồn kho theo từng size và cập nhật tổng tồn kho trên bảng products.
     *
     * @param array<string, int> $sizeStocks
     */
    public function syncSizeStocks(int $productId, array $sizeStocks): int
    {
        $del = $this->pdo->prepare('DELETE FROM product_size_stocks WHERE product_id = ?');
        $del->execute([$productId]);

        if ($sizeStocks === []) {
            return 0;
        }

        $ins = $this->pdo->prepare(
            'INSERT INTO product_size_stocks (product_id, size_name, stock_quantity) VALUES (?, ?, ?)',
        );
        $total = 0;
        foreach ($sizeStocks as $sizeName => $qty) {
            $cleanName = trim((string) $sizeName);
            if ($cleanName === '') {
                continue;
            }
            $safeQty = max(0, (int) $qty);
            $ins->execute([$productId, $cleanName, $safeQty]);
            $total += $safeQty;
        }

        $upd = $this->pdo->prepare('UPDATE products SET stock_quantity = ? WHERE id = ?');
        $upd->execute([$total, $productId]);

        return $total;
    }

    /**
     * @param array<int, int> $ids
     * @return array<int, array<string, mixed>>
     */
    public function findByIdsWithCategory(array $ids): array
    {
        $cleanIds = array_values(
            array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)),
        );
        if ($cleanIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT p.*, c.name AS cat_name, c.slug AS cat_slug, c.gender AS cat_gender
             FROM products p
             LEFT JOIN categories c ON p.category_id = c.id
             WHERE p.id IN ({$placeholders})",
        );
        $stmt->execute($cleanIds);
        return $stmt->fetchAll();
    }

    /**
     * @param array<int, int> $excludeIds
     * @return array<int, array<string, mixed>>
     */
    public function candidatesForRelated(array $excludeIds, int $limit = 60): array
    {
        $cleanExclude = array_values(
            array_unique(array_filter(array_map('intval', $excludeIds), static fn(int $id): bool => $id > 0)),
        );

        $where = '';
        if ($cleanExclude !== []) {
            $placeholders = implode(',', array_fill(0, count($cleanExclude), '?'));
            $where = " WHERE p.id NOT IN ({$placeholders})";
        }

        $sql =
            'SELECT p.*, c.name AS cat_name, c.slug AS cat_slug, c.gender AS cat_gender
             FROM products p
             LEFT JOIN categories c ON p.category_id = c.id' .
            $where .
            ' ORDER BY (p.stock_quantity > 0) DESC, p.created_at DESC, p.id DESC LIMIT ?';

        $stmt = $this->pdo->prepare($sql);
        $idx = 1;
        foreach ($cleanExclude as $id) {
            $stmt->bindValue($idx++, $id, PDO::PARAM_INT);
        }
        $stmt->bindValue($idx, max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Đếm số đơn hàng (không bị hủy) có chứa đồng thời sản phẩm gốc và sản phẩm khác.
     *
     * @param array<int, int> $productIds
     * @return array<int, int> Map product_id => số đơn mua kèm
     */
    public function coPurchasedCounts(array $productIds): array
    {
        $cleanIds = array_values(
            array_unique(array_filter(array_map('intval', $productIds), static fn(int $id): bool => $id > 0)),
        );
        if ($cleanIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $sql = "SELECT od2.product_id, COUNT(DISTINCT od2.order_id) AS freq
                FROM order_details od1
                INNER JOIN orders o ON o.id = od1.order_id AND o.status <> 'cancelled'
                INNER JOIN order_details od2 ON od2.order_id = od1.order_id
                WHERE od1.product_id IN ({$placeholders})
                  AND od2.product_id NOT IN ({$placeholders})
                GROUP BY od2.product_id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([...$cleanIds, ...$cleanIds]);

        $counts = [];
        foreach ($stmt->fetchAll() as $row) {
            $pid = (int) ($row['product_id'] ?? 0);
            if ($pid > 0) {
                $counts[$pid] = (int) ($row['freq'] ?? 0);
            }
        }

        return $counts;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getImages(int $productId): array
    {
        $stmt = $this->pdo->prepare('SELECT id, image_path FROM product_images WHERE product_id = ? ORDER BY id ASC');
        $stmt->execute([$productId]);
        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO products (category_id, name, slug, price, discount_percent, size, color, description, main_image, stock_quantity)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        );
        $stmt->execute([
            $data['category_id'],
            $data['name'],
            $data['slug'],
            $data['price'],
            (int) ($data['discount_percent'] ?? 0),
            $data['size'],
            $data['color'],
            $data['description'],
            $data['main_image'],
            (int) ($data['stock_quantity'] ?? 0),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data, ?string $mainImage = null): void
    {
        if ($mainImage !== null) {
            $stmt = $this->pdo->prepare(
                'UPDATE products
                 SET category_id = ?, name = ?, slug = ?, price = ?, discount_percent = ?, size = ?, color = ?, description = ?, main_image = ?, stock_quantity = ?
                 WHERE id = ?',
            );
            $stmt->execute([
                $data['category_id'],
                $data['name'],
                $data['slug'],
                $data['price'],
                (int) ($data['discount_percent'] ?? 0),
                $data['size'],
                $data['color'],
                $data['description'],
                $mainImage,
                (int) ($data['stock_quantity'] ?? 0),
                $id,
            ]);
            return;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE products
             SET category_id = ?, name = ?, slug = ?, price = ?, discount_percent = ?, size = ?, color = ?, description = ?, stock_quantity = ?
             WHERE id = ?',
        );
        $stmt->execute([
            $data['category_id'],
            $data['name'],
            $data['slug'],
            $data['price'],
            (int) ($data['discount_percent'] ?? 0),
            $data['size'],
            $data['color'],
            $data['description'],
            (int) ($data['stock_quantity'] ?? 0),
            $id,
        ]);
    }

    public function addImage(int $productId, string $imagePath): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO product_images (product_id, image_path) VALUES (?, ?)');
        $stmt->execute([$productId, $imagePath]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM products WHERE id = ?');
        $stmt->execute([$id]);
    }

    public function deleteImage(int $imageId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM product_images WHERE id = ?');
        $stmt->execute([$imageId]);
    }

    /**
     * @return array<int, array{name: string, sold: int}>
     */
    public function topSelling(int $limit = 5): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.name, COALESCE(SUM(od.quantity), 0) AS sold
             FROM products p
             LEFT JOIN order_details od ON od.product_id = p.id
             GROUP BY p.id
             ORDER BY sold DESC, p.id DESC
             LIMIT ?',
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
