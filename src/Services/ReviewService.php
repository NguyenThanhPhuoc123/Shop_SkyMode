<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ReviewRepository;

final class ReviewService
{
    public function __construct(private ?ReviewRepository $reviews = null)
    {
        $this->reviews = $reviews ?? new ReviewRepository();
    }

    /**
     * @param array<string, mixed>|null $authUser
     * @return array{reviews: array<int, array<string, mixed>>, summary: array{avg: float, count: int}, can_review: bool, user_review: ?array<string, mixed>}
     */
    public function forProduct(int $productId, ?array $authUser): array
    {
        $canReview = false;
        $userReview = null;

        if ($authUser !== null) {
            $userId = (int) $authUser['id'];
            $isAdmin = ($authUser['role'] ?? '') === 'admin';
            $canReview = $isAdmin || $this->reviews->hasCompletedPurchase($userId, $productId);
            $userReview = $this->reviews->findByUserAndProduct($userId, $productId);
        }

        return [
            'reviews' => $this->reviews->listByProduct($productId),
            'summary' => $this->reviews->summaryForProduct($productId),
            'can_review' => $canReview,
            'user_review' => $userReview,
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $products
     * @return array<int, array{avg: float, count: int}>
     */
    public function summariesForProductList(array $products): array
    {
        $ids = array_map(static fn(array $p): int => (int) ($p['id'] ?? 0), $products);
        return $this->reviews->summariesForProducts($ids);
    }

    /**
     * @param array<string, mixed> $authUser
     * @return array{ok: bool, message: string}
     */
    public function submit(int $productId, array $authUser, int $rating, string $comment): array
    {
        if ($productId <= 0) {
            return ['ok' => false, 'message' => 'Sản phẩm không hợp lệ.'];
        }
        if ($rating < 1 || $rating > 5) {
            return ['ok' => false, 'message' => 'Vui lòng chọn số sao từ 1 đến 5.'];
        }

        $userId = (int) $authUser['id'];
        $isAdmin = ($authUser['role'] ?? '') === 'admin';
        if (!$isAdmin && !$this->reviews->hasCompletedPurchase($userId, $productId)) {
            return [
                'ok' => false,
                'message' => 'Chỉ khách hàng đã hoàn thành đơn hàng chứa sản phẩm này mới có thể đánh giá.',
            ];
        }

        $cleanComment = trim($comment);
        if ($cleanComment === '') {
            return ['ok' => false, 'message' => 'Vui lòng nhập nội dung nhận xét của bạn.'];
        }

        $this->reviews->upsert($productId, $userId, $rating, $cleanComment);
        return ['ok' => true, 'message' => 'Cảm ơn bạn đã gửi đánh giá sản phẩm!'];
    }
}
