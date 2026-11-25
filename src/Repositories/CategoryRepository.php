<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class CategoryRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allOrderedByName(): array
    {
        return $this->pdo->query('SELECT * FROM categories ORDER BY name ASC')->fetchAll();
    }

    /**
     * Lấy toàn bộ danh mục kèm ảnh đại diện từ sản phẩm mới nhất và số lượng sản phẩm.
     *
     * @return array<int, array<string, mixed>>
     */
    public function allWithPreview(): array
    {
        $sql = 'SELECT c.*,
                       (SELECT p.main_image FROM products p WHERE p.category_id = c.id ORDER BY p.id DESC LIMIT 1) AS preview_image,
                       (SELECT COUNT(*) FROM products p2 WHERE p2.category_id = c.id) AS product_count
                FROM categories c
                ORDER BY c.name ASC';
        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        return $this->pdo->query('SELECT * FROM categories ORDER BY id DESC')->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM categories WHERE slug = ? LIMIT 1');
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public function paginate(string $search, int $limit, int $offset): array
    {
        $like = '%' . $search . '%';

        $countStmt = $this->pdo->prepare('SELECT COUNT(*) FROM categories WHERE name LIKE ?');
        $countStmt->execute([$like]);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare('SELECT * FROM categories WHERE name LIKE ? ORDER BY id DESC LIMIT ? OFFSET ?');
        $stmt->bindValue(1, $like, PDO::PARAM_STR);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
        ];
    }

    public function create(string $name, string $slug, string $gender = 'unisex'): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO categories (name, slug, gender) VALUES (?, ?, ?)');
        $stmt->execute([$name, $slug, $gender]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, string $name, string $slug, string $gender = 'unisex'): void
    {
        $stmt = $this->pdo->prepare('UPDATE categories SET name = ?, slug = ?, gender = ? WHERE id = ?');
        $stmt->execute([$name, $slug, $gender, $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM categories WHERE id = ?');
        $stmt->execute([$id]);
    }

    /**
     * @return array<int, array{name: string, total: int}>
     */
    public function productCountsByCategory(): array
    {
        $sql = 'SELECT c.name, COUNT(p.id) AS total
                FROM categories c
                LEFT JOIN products p ON p.category_id = c.id
                GROUP BY c.id
                ORDER BY total DESC, c.name ASC';

        return $this->pdo->query($sql)->fetchAll();
    }
}
