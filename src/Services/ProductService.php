<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Session;
use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;

final class ProductService
{
    public function __construct(
        private ?ProductRepository $products = null,
        private ?CategoryRepository $categories = null,
        private ?UploadService $uploads = null,
    ) {
        $this->products = $products ?? new ProductRepository();
        $this->categories = $categories ?? new CategoryRepository();
        $this->uploads = $uploads ?? new UploadService();
    }

    /**
     * Lấy % giảm giá đang có hiệu lực (trả về 0 nếu Admin tắt Flash Sale hoặc đã hết giờ).
     *
     * @param array<string, mixed> $product
     */
    public static function activeDiscountPercent(array $product, ?bool $flashSaleActive = null): int
    {
        $isActive = $flashSaleActive ?? FlashSaleService::isActive();
        if (!$isActive) {
            return 0;
        }
        return max(0, min(90, (int) ($product['discount_percent'] ?? 0)));
    }

    /**
     * Tính giá bán thực tế sau khi áp dụng % giảm giá của sản phẩm.
     *
     * @param array<string, mixed> $product
     */
    public static function effectivePrice(array $product, ?bool $flashSaleActive = null): float
    {
        $base = (float) ($product['price'] ?? 0);
        $discount = self::activeDiscountPercent($product, $flashSaleActive);
        if ($discount <= 0) {
            return $base;
        }
        return round(($base * (100 - $discount)) / 100);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function latest(int $limit = 8): array
    {
        return $this->products->latest($limit);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function onSale(int $limit = 8): array
    {
        if (!FlashSaleService::isActive()) {
            return [];
        }
        return $this->products->onSale($limit);
    }

    public function countOnSale(): int
    {
        return $this->products->countOnSale();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        return $this->products->findById($id);
    }

    /**
     * @return array{product: array<string, mixed>, images: array<int, array<string, mixed>>}|null
     */
    public function detailBySlug(string $slug): ?array
    {
        $product = $this->products->findBySlugWithCategory($slug);
        if ($product === null) {
            return null;
        }

        return [
            'product' => $product,
            'images' => $this->products->getImages((int) $product['id']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function listCatalog(
        ?int $categoryId,
        string $search,
        float $minPrice,
        float $maxPrice,
        int $page,
        int $limit = 6,
        ?string $gender = null,
        bool $onlyOnSale = false,
    ): array {
        $safePage = max(1, $page);
        $offset = ($safePage - 1) * $limit;
        $safeGender = $gender !== null && in_array($gender, ['nam', 'nu', 'unisex'], true) ? $gender : null;

        $range = $this->products->priceRange(null);
        $dbMin = $range['min_p'];
        $dbMax = $range['max_p'];
        $effectiveMax = $maxPrice <= 0 ? $dbMax : $maxPrice;

        $flashSaleActive = FlashSaleService::isActive();
        $result = $this->products->filterPaginate(
            $categoryId,
            $search,
            $minPrice,
            $effectiveMax,
            $limit,
            $offset,
            $safeGender,
            $onlyOnSale,
            $flashSaleActive,
        );
        $categoryService = new CategoryService($this->categories);

        return [
            'products' => $result['items'],
            'total_pages' => (int) ceil($result['total'] / $limit),
            'page' => $safePage,
            'categories' => $this->categories->allOrderedByName(),
            'category_groups' => $categoryService->groupedByGender(),
            'cat_id' => $categoryId ? (string) $categoryId : '',
            'gender' => $safeGender ?? '',
            'only_sale' => $onlyOnSale,
            'flash_sale_active' => $flashSaleActive,
            'search' => $search,
            'min_price' => $minPrice,
            'max_price' => $effectiveMax,
            'db_min' => $dbMin,
            'db_max' => $dbMax,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function listByCategorySlug(
        string $slug,
        float $minPrice,
        float $maxPrice,
        int $page,
        int $limit = 9,
    ): ?array {
        $category = $this->categories->findBySlug($slug);
        if ($category === null) {
            return null;
        }

        $catId = (int) $category['id'];
        $safePage = max(1, $page);
        $offset = ($safePage - 1) * $limit;

        $range = $this->products->priceRange($catId);
        $dbMin = $range['min_p'];
        $dbMax = $range['max_p'];
        $effectiveMax = $maxPrice <= 0 ? $dbMax : $maxPrice;

        $flashSaleActive = FlashSaleService::isActive();
        $result = $this->products->filterPaginate(
            $catId,
            '',
            $minPrice,
            $effectiveMax,
            $limit,
            $offset,
            null,
            false,
            $flashSaleActive,
        );
        $categoryService = new CategoryService($this->categories);

        return [
            'category' => $category,
            'slug' => $slug,
            'products' => $result['items'],
            'total_pages' => (int) ceil($result['total'] / $limit),
            'page' => $safePage,
            'all_categories' => $this->categories->allOrderedByName(),
            'category_groups' => $categoryService->groupedByGender(),
            'min_price' => $minPrice,
            'max_price' => $effectiveMax,
            'db_min' => $dbMin,
            'db_max' => $dbMax,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function adminList(string $search, int $page, int $limit = 10): array
    {
        $safePage = max(1, $page);
        $offset = ($safePage - 1) * $limit;
        $result = $this->products->adminPaginate($search, $limit, $offset);

        return [
            'products' => $result['items'],
            'categories' => $this->categories->all(),
            'total_pages' => (int) ceil($result['total'] / $limit),
            'page' => $safePage,
            'search' => $search,
        ];
    }

    /**
     * Tách chuỗi size hoặc màu sắc (ví dụ "S, M, L" hoặc "36-42") thành danh sách lựa chọn.
     *
     * @return array<int, string>
     */
    public static function parseOptions(?string $raw, bool $expandNumericRange = false): array
    {
        $text = trim((string) ($raw ?? ''));
        if ($text === '') {
            return [];
        }

        if ($expandNumericRange && preg_match('/^(\d{2})\s*[-–]\s*(\d{2})$/', $text, $m)) {
            $start = (int) $m[1];
            $end = (int) $m[2];
            if ($start <= $end && $end - $start <= 15) {
                $opts = [];
                for ($i = $start; $i <= $end; $i++) {
                    $opts[] = (string) $i;
                }
                return $opts;
            }
        }

        $parts = preg_split('/[,\/|]+/u', $text) ?: [$text];
        $cleaned = [];
        foreach ($parts as $part) {
            $item = trim($part);
            if ($item !== '') {
                $cleaned[] = $item;
            }
        }

        return array_values(array_unique($cleaned));
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $mainImageFile
     * @param array<string, mixed>|null $demoImageFiles
     */
    public function adminSave(array $input, ?array $mainImageFile, ?array $demoImageFiles): void
    {
        $id = (int) ($input['id'] ?? 0);
        $cleanPrice = (float) (preg_replace('/[^0-9]/', '', (string) ($input['price'] ?? '0')) ?: '0');
        $discountPercent = max(0, min(90, (int) ($input['discount_percent'] ?? 0)));
        $stockQty = max(0, (int) ($input['stock_quantity'] ?? 0));

        $data = [
            'category_id' => !empty($input['category_id']) ? (int) $input['category_id'] : null,
            'name' => (string) ($input['name'] ?? ''),
            'slug' => (string) ($input['slug'] ?? ''),
            'price' => $cleanPrice,
            'discount_percent' => $discountPercent,
            'size' => (string) ($input['size'] ?? ''),
            'color' => (string) ($input['color'] ?? ''),
            'description' => (string) ($input['description'] ?? ''),
            'stock_quantity' => $stockQty,
        ];

        $uploadedMain = $this->uploads->storeSingle($mainImageFile);

        if ($id > 0) {
            $this->products->update($id, $data, $uploadedMain);
            $productId = $id;
            Session::set('success', 'Cập nhật thành công!');
        } else {
            $data['main_image'] = $uploadedMain ?? 'default.png';
            $productId = $this->products->create($data);
            Session::set('success', 'Thêm thành công!');
        }

        foreach ($this->uploads->storeMultiple($demoImageFiles) as $demoPath) {
            $this->products->addImage($productId, $demoPath);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getDemoImages(int $productId): array
    {
        return $this->products->getImages($productId);
    }

    public function deleteProduct(int $id): void
    {
        $this->products->delete($id);
        Session::set('success', 'Đã xóa sản phẩm!');
    }

    public function deleteDemoImage(int $imageId): void
    {
        $this->products->deleteImage($imageId);
    }
}
