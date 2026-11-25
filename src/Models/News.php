<?php

declare(strict_types=1);

namespace App\Models;

final class News
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly string $slug,
        public readonly ?string $summary,
        public readonly ?string $content,
        public readonly ?string $thumbnail,
        public readonly ?int $authorId,
        public readonly ?string $createdAt = null,
        public readonly ?string $authorName = null
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            title: (string) ($row['title'] ?? ''),
            slug: (string) ($row['slug'] ?? ''),
            summary: isset($row['summary']) ? (string) $row['summary'] : null,
            content: isset($row['content']) ? (string) $row['content'] : null,
            thumbnail: isset($row['thumbnail']) ? (string) $row['thumbnail'] : null,
            authorId: isset($row['author_id']) ? (int) $row['author_id'] : null,
            createdAt: isset($row['created_at']) ? (string) $row['created_at'] : null,
            authorName: isset($row['author_name']) ? (string) $row['author_name'] : null
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'summary' => $this->summary,
            'content' => $this->content,
            'thumbnail' => $this->thumbnail,
            'author_id' => $this->authorId,
            'created_at' => $this->createdAt,
            'author_name' => $this->authorName,
        ];
    }
}
