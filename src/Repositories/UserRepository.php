<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class UserRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        return $stmt->fetchColumn() !== false;
    }

    public function countCustomers(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public function adminPaginate(string $search, int $limit, int $offset): array
    {
        $like = '%' . $search . '%';

        $countStmt = $this->pdo->prepare('SELECT COUNT(*) FROM users WHERE full_name LIKE ? OR email LIKE ?');
        $countStmt->execute([$like, $like]);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare(
            'SELECT * FROM users WHERE full_name LIKE ? OR email LIKE ? ORDER BY id DESC LIMIT ? OFFSET ?'
        );
        $stmt->bindValue(1, $like, PDO::PARAM_STR);
        $stmt->bindValue(2, $like, PDO::PARAM_STR);
        $stmt->bindValue(3, $limit, PDO::PARAM_INT);
        $stmt->bindValue(4, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
        ];
    }

    public function create(
        string $fullName,
        string $email,
        string $passwordHash,
        ?string $phone,
        ?string $address,
        string $role = 'user',
        string $avatar = 'default-avatar.png'
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (full_name, email, password, phone, address, role, avatar)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$fullName, $email, $passwordHash, $phone, $address, $role, $avatar]);
        return (int) $this->pdo->lastInsertId();
    }

    public function updateProfile(
        int $id,
        string $fullName,
        ?string $phone,
        ?string $address,
        string $avatar
    ): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET full_name = ?, phone = ?, address = ?, avatar = ? WHERE id = ?'
        );
        return $stmt->execute([$fullName, $phone, $address, $avatar, $id]);
    }

    public function adminUpdate(
        int $id,
        string $fullName,
        string $email,
        ?string $phone,
        string $role,
        ?string $avatar = null
    ): void {
        if ($avatar !== null) {
            $stmt = $this->pdo->prepare(
                'UPDATE users SET full_name = ?, email = ?, phone = ?, role = ?, avatar = ? WHERE id = ?'
            );
            $stmt->execute([$fullName, $email, $phone, $role, $avatar, $id]);
            return;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE users SET full_name = ?, email = ?, phone = ?, role = ? WHERE id = ?'
        );
        $stmt->execute([$fullName, $email, $phone, $role, $id]);
    }

    public function updatePassword(int $id, string $passwordHash): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
        $stmt->execute([$passwordHash, $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$id]);
    }
}
