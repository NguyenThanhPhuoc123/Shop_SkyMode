<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class PasswordResetRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function invalidateActiveForUser(int $userId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL',
        );
        $stmt->execute([$userId]);
    }

    public function createToken(int $userId, string $email, string $tokenHash, string $expiresAt): int
    {
        $this->invalidateActiveForUser($userId);

        $stmt = $this->pdo->prepare(
            'INSERT INTO password_resets (user_id, email, token_hash, attempts, expires_at)
             VALUES (?, ?, ?, 0, ?)',
        );
        $stmt->execute([$userId, $email, $tokenHash, $expiresAt]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findLatestActiveByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM password_resets
             WHERE email = ? AND used_at IS NULL
             ORDER BY id DESC
             LIMIT 1',
        );
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function incrementAttempts(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE password_resets SET attempts = attempts + 1 WHERE id = ?');
        $stmt->execute([$id]);
    }

    public function markUsed(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?');
        $stmt->execute([$id]);
    }

    public function deleteByUserId(int $userId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM password_resets WHERE user_id = ?');
        $stmt->execute([$userId]);
    }
}
