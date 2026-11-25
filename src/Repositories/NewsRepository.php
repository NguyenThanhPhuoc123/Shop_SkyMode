<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class NewsRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function latest(int $limit = 3): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM news ORDER BY created_at DESC LIMIT ?');
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function featured(int $limit = 3): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM news ORDER BY id DESC LIMIT ?');
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public function paginate(int $limit, int $offset): array
    {
        $total = (int) $this->pdo->query('SELECT COUNT(*) FROM news')->fetchColumn();

        $stmt = $this->pdo->prepare('SELECT * FROM news ORDER BY id DESC LIMIT ? OFFSET ?');
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->bindValue(2, $offset, PDO::PARAM_INT);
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

        $countStmt = $this->pdo->prepare('SELECT COUNT(*) FROM news WHERE title LIKE ?');
        $countStmt->execute([$like]);
        $total = (int) $countStmt->fetchColumn();

        $sql = 'SELECT n.*, u.full_name AS author_name
                FROM news n
                LEFT JOIN users u ON n.author_id = u.id
                WHERE n.title LIKE ?
                ORDER BY n.id DESC
                LIMIT ? OFFSET ?';
        $stmt = $this->pdo->prepare($sql);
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
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT n.*, u.full_name AS author_name
             FROM news n
             LEFT JOIN users u ON n.author_id = u.id
             WHERE n.slug = ?
             LIMIT 1'
        );
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recentExcludingSlug(string $slug, int $limit = 4): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM news WHERE slug != ? ORDER BY id DESC LIMIT ?');
        $stmt->bindValue(1, $slug, PDO::PARAM_STR);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function create(
        string $title,
        string $slug,
        string $summary,
        string $content,
        string $thumbnail,
        int $authorId
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO news (title, slug, summary, content, thumbnail, author_id)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$title, $slug, $summary, $content, $thumbnail, $authorId]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(
        int $id,
        string $title,
        string $slug,
        string $summary,
        string $content,
        ?string $thumbnail = null
    ): void {
        if ($thumbnail !== null) {
            $stmt = $this->pdo->prepare(
                'UPDATE news SET title = ?, slug = ?, summary = ?, content = ?, thumbnail = ? WHERE id = ?'
            );
            $stmt->execute([$title, $slug, $summary, $content, $thumbnail, $id]);
            return;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE news SET title = ?, slug = ?, summary = ?, content = ? WHERE id = ?'
        );
        $stmt->execute([$title, $slug, $summary, $content, $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM news WHERE id = ?');
        $stmt->execute([$id]);
    }
}
