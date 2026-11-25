<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Session;
use App\Repositories\NewsRepository;

final class NewsService
{
    public function __construct(
        private ?NewsRepository $news = null,
        private ?UploadService $uploads = null
    ) {
        $this->news = $news ?? new NewsRepository();
        $this->uploads = $uploads ?? new UploadService();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function latest(int $limit = 3): array
    {
        return $this->news->latest($limit);
    }

    /**
     * @return array<string, mixed>
     */
    public function storefrontList(int $page, int $limit = 6): array
    {
        $safePage = max(1, $page);
        $offset = ($safePage - 1) * $limit;

        $featured = $this->news->featured(3);
        $result = $this->news->paginate($limit, $offset);

        return [
            'first' => $featured[0] ?? null,
            'next_two' => array_slice($featured, 1),
            'all_news' => $result['items'],
            'total_pages' => (int) ceil($result['total'] / $limit),
            'page' => $safePage,
        ];
    }

    /**
     * @return array{article: array<string, mixed>, recent_news: array<int, array<string, mixed>>}|null
     */
    public function detailBySlug(string $slug): ?array
    {
        $article = $this->news->findBySlug($slug);
        if ($article === null) {
            return null;
        }

        return [
            'article' => $article,
            'recent_news' => $this->news->recentExcludingSlug($slug, 4),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function adminList(string $search, int $page, int $limit = 8): array
    {
        $safePage = max(1, $page);
        $offset = ($safePage - 1) * $limit;
        $result = $this->news->adminPaginate($search, $limit, $offset);

        return [
            'news_list' => $result['items'],
            'total_pages' => (int) ceil($result['total'] / $limit),
            'page' => $safePage,
            'search' => $search,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $thumbnailFile
     */
    public function adminSave(array $input, ?array $thumbnailFile, int $authorId): void
    {
        $id = (int) ($input['id'] ?? 0);
        $title = (string) ($input['title'] ?? '');
        $slug = (string) ($input['slug'] ?? '');
        $summary = (string) ($input['summary'] ?? '');
        $content = (string) ($input['content'] ?? '');

        $uploadedThumb = $this->uploads->storeSingle($thumbnailFile);

        if ($id > 0) {
            $this->news->update($id, $title, $slug, $summary, $content, $uploadedThumb);
            Session::set('success', 'Cập nhật bài viết thành công!');
            return;
        }

        $this->news->create($title, $slug, $summary, $content, $uploadedThumb ?? 'default-news.png', $authorId);
        Session::set('success', 'Đã đăng tin mới!');
    }

    public function delete(int $id): void
    {
        $this->news->delete($id);
        Session::set('success', 'Đã xóa bài viết!');
    }
}
