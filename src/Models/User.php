<?php

declare(strict_types=1);

namespace App\Models;

final class User
{
    public function __construct(
        public readonly int $id,
        public readonly string $fullName,
        public readonly string $email,
        public readonly string $password,
        public readonly ?string $phone,
        public readonly ?string $address,
        public readonly string $avatar,
        public readonly string $role,
        public readonly ?string $createdAt = null
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            fullName: (string) ($row['full_name'] ?? ''),
            email: (string) ($row['email'] ?? ''),
            password: (string) ($row['password'] ?? ''),
            phone: isset($row['phone']) ? (string) $row['phone'] : null,
            address: isset($row['address']) ? (string) $row['address'] : null,
            avatar: (string) ($row['avatar'] ?? 'default-avatar.png'),
            role: (string) ($row['role'] ?? 'user'),
            createdAt: isset($row['created_at']) ? (string) $row['created_at'] : null
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toSessionArray(): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->fullName,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'avatar' => $this->avatar,
            'role' => $this->role,
            'created_at' => $this->createdAt,
        ];
    }
}
