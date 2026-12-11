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
     * Gợi ý sản phẩm liên quan cho trang chi tiết sản phẩm.
     *
     * @param array<string, mixed> $product
     * @return array<int, array<string, mixed>>
     */
    public function relatedForProduct(array $product, int $limit = 4): array
    {
        $productId = (int) ($product['id'] ?? 0);
        if ($productId <= 0) {
            return [];
        }

        $candidates = $this->products->candidatesForRelated([$productId], 60);
        if ($candidates === []) {
            return [];
        }

        $coPurchased = $this->products->coPurchasedCounts([$productId]);
        return self::rankRelatedProducts([$product], $candidates, $coPurchased, $limit);
    }

    /**
     * Gợi ý sản phẩm liên quan / mua kèm cho trang giỏ hàng.
     *
     * @param array<string, array<string, mixed>> $cartItems
     * @return array<int, array<string, mixed>>
     */
    public function relatedForCart(array $cartItems, int $limit = 4): array
    {
        $cartProductIds = [];
        foreach ($cartItems as $item) {
            $pid = (int) ($item['product_id'] ?? 0);
            if ($pid > 0) {
                $cartProductIds[] = $pid;
            }
        }
        $cartProductIds = array_values(array_unique($cartProductIds));

        if ($cartProductIds === []) {
            $latest = $this->products->latest($limit);
            return array_map(static function (array $p): array {
                $p['match_reason'] = 'Hàng mới về';
                return $p;
            }, $latest);
        }

        $references = $this->products->findByIdsWithCategory($cartProductIds);
        $candidates = $this->products->candidatesForRelated($cartProductIds, 60);
        if ($candidates === []) {
            return [];
        }

        $coPurchased = $this->products->coPurchasedCounts($cartProductIds);
        return self::rankRelatedProducts($references, $candidates, $coPurchased, $limit);
    }

    /**
     * Thuật toán xếp hạng sản phẩm liên quan đa tiêu chí:
     * - Lịch sử mua kèm trong đơn hàng (co-purchase)
     * - Cùng danh mục (category_id)
     * - Cùng nhóm giới tính (nam / nu / unisex)
     * - Tương đồng phân khúc giá
     * - Tương đồng từ khóa màu sắc / tên sản phẩm
     * - Ưu tiên sản phẩm còn hàng
     *
     * @param array<int, array<string, mixed>> $referenceProducts
     * @param array<int, array<string, mixed>> $candidates
     * @param array<int, int> $coPurchasedCounts
     * @return array<int, array<string, mixed>>
     */
    public static function rankRelatedProducts(
        array $referenceProducts,
        array $candidates,
        array $coPurchasedCounts = [],
        int $limit = 4,
    ): array {
        if ($candidates === [] || $limit <= 0) {
            return [];
        }

        $refIds = [];
        $refCategoryIds = [];
        $refGenders = [];
        $refPrices = [];
        $refTokens = [];

        foreach ($referenceProducts as $ref) {
            $rid = (int) ($ref['id'] ?? 0);
            if ($rid > 0) {
                $refIds[$rid] = true;
            }
            $catId = (int) ($ref['category_id'] ?? 0);
            if ($catId > 0) {
                $refCategoryIds[$catId] = true;
            }
            $gender = strtolower(trim((string) ($ref['cat_gender'] ?? '')));
            if ($gender !== '') {
                $refGenders[$gender] = true;
            }
            $price = (float) ($ref['price'] ?? 0);
            if ($price > 0) {
                $refPrices[] = $price;
            }
            foreach (
                self::extractStyleTokens((string) ($ref['name'] ?? '') . ' ' . (string) ($ref['color'] ?? ''))
                as $tok
            ) {
                $refTokens[$tok] = true;
            }
        }

        $scored = [];
        foreach ($candidates as $cand) {
            $cid = (int) ($cand['id'] ?? 0);
            if ($cid <= 0 || isset($refIds[$cid])) {
                continue;
            }

            $score = 0;
            $coFreq = (int) ($coPurchasedCounts[$cid] ?? 0);
            if ($coFreq > 0) {
                $score += min(45, $coFreq * 25);
            }

            $candCatId = (int) ($cand['category_id'] ?? 0);
            $sameCategory = $candCatId > 0 && isset($refCategoryIds[$candCatId]);
            if ($sameCategory) {
                $score += 50;
            }

            $candGender = strtolower(trim((string) ($cand['cat_gender'] ?? '')));
            $sameStrictGender = in_array($candGender, ['nam', 'nu'], true) && isset($refGenders[$candGender]);
            if ($sameStrictGender) {
                $score += 20;
            } elseif ($candGender === 'unisex' && isset($refGenders['unisex'])) {
                $score += 8;
            }

            $minPriceRatio = null;
            $candPrice = (float) ($cand['price'] ?? 0);
            if ($candPrice > 0 && $refPrices !== []) {
                foreach ($refPrices as $rp) {
                    $ratio = abs($candPrice - $rp) / max($rp, 1.0);
                    if ($minPriceRatio === null || $ratio < $minPriceRatio) {
                        $minPriceRatio = $ratio;
                    }
                }
                if ($minPriceRatio !== null && $minPriceRatio <= 0.25) {
                    $score += 18;
                } elseif ($minPriceRatio !== null && $minPriceRatio <= 0.5) {
                    $score += 10;
                }
            }

            $candTokens = self::extractStyleTokens(
                (string) ($cand['name'] ?? '') . ' ' . (string) ($cand['color'] ?? ''),
            );
            $sharedTokens = 0;
            foreach ($candTokens as $tok) {
                if (isset($refTokens[$tok])) {
                    $sharedTokens++;
                }
            }
            $score += min(12, $sharedTokens * 6);

            $inStock = (int) ($cand['stock_quantity'] ?? 0) > 0;
            $score += $inStock ? 12 : -20;

            if ($coFreq > 0) {
                $reason = 'Thường mua cùng';
            } elseif ($sameCategory) {
                $reason = 'Cùng danh mục';
            } elseif ($sameStrictGender && $minPriceRatio !== null && $minPriceRatio <= 0.35) {
                $reason = 'Cùng phong cách';
            } elseif ($minPriceRatio !== null && $minPriceRatio <= 0.25) {
                $reason = 'Tầm giá tương đương';
            } else {
                $reason = 'Có thể bạn thích';
            }

            $cand['match_reason'] = $reason;
            $scored[] = [
                'score' => $score,
                'in_stock' => $inStock ? 1 : 0,
                'id' => $cid,
                'product' => $cand,
            ];
        }

        usort($scored, static function (array $a, array $b): int {
            if ($a['score'] !== $b['score']) {
                return $b['score'] <=> $a['score'];
            }
            if ($a['in_stock'] !== $b['in_stock']) {
                return $b['in_stock'] <=> $a['in_stock'];
            }
            return $b['id'] <=> $a['id'];
        });

        return array_map(static fn(array $row): array => $row['product'], array_slice($scored, 0, $limit));
    }

    /**
     * @return array<int, string>
     */
    private static function extractStyleTokens(string $text): array
    {
        $lower = mb_strtolower(trim($text), 'UTF-8');
        if ($lower === '') {
            return [];
        }

        $stopWords = ['và', 'cho', 'của', 'mẫu', 'bộ', 'set', 'cái', 'chiếc', 'size', 'free'];
        $parts = preg_split('/[\s,\/|()\-]+/u', $lower) ?: [];
        $tokens = [];

        foreach ($parts as $part) {
            if (mb_strlen($part, 'UTF-8') >= 2 && !in_array($part, $stopWords, true)) {
                $tokens[] = $part;
            }
        }

        return array_values(array_unique($tokens));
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
     * Chia đều tổng tồn kho ban đầu cho từng Size (phần dư ưu tiên cộng vào các size đầu tiên).
     *
     * @param array<int, string> $sizes
     * @return array<string, int>
     */
    public static function distributeStockAcrossSizes(array $sizes, int $totalStock): array
    {
        $cleanSizes = array_values(array_filter(array_map('trim', $sizes), static fn(string $s): bool => $s !== ''));
        if ($cleanSizes === []) {
            return [];
        }

        $safeTotal = max(0, $totalStock);
        $count = count($cleanSizes);
        $base = intdiv($safeTotal, $count);
        $remainder = $safeTotal % $count;

        $result = [];
        foreach ($cleanSizes as $idx => $sz) {
            $result[$sz] = $base + ($idx < $remainder ? 1 : 0);
        }
        return $result;
    }

    /**
     * Chuẩn hóa dữ liệu tồn kho từng size từ form Admin.
     *
     * @param array<int, string> $sizes
     * @param mixed $rawSizeStocks
     * @return array<string, int>
     */
    public static function normalizeSizeStocksInput(
        array $sizes,
        mixed $rawSizeStocks,
        int $fallbackTotalStock = 0,
    ): array {
        $cleanSizes = array_values(array_filter(array_map('trim', $sizes), static fn(string $s): bool => $s !== ''));
        if ($cleanSizes === []) {
            return [];
        }

        $parsedMap = [];
        if (is_array($rawSizeStocks)) {
            foreach ($rawSizeStocks as $k => $v) {
                $key = mb_strtolower(trim((string) $k), 'UTF-8');
                if ($key !== '' && $v !== '' && $v !== null) {
                    $parsedMap[$key] = max(0, (int) $v);
                }
            }
        }

        if ($parsedMap === []) {
            return self::distributeStockAcrossSizes($cleanSizes, $fallbackTotalStock);
        }

        $result = [];
        foreach ($cleanSizes as $sz) {
            $norm = mb_strtolower($sz, 'UTF-8');
            $result[$sz] = $parsedMap[$norm] ?? 0;
        }
        return $result;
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
        $rawSize = (string) ($input['size'] ?? '');
        $sizes = self::parseOptions($rawSize, true);
        $fallbackStock = max(0, (int) ($input['stock_quantity'] ?? 0));
        $sizeStocks = self::normalizeSizeStocksInput($sizes, $input['size_stocks'] ?? null, $fallbackStock);
        $stockQty = $sizeStocks !== [] ? array_sum($sizeStocks) : $fallbackStock;

        $data = [
            'category_id' => !empty($input['category_id']) ? (int) $input['category_id'] : null,
            'name' => (string) ($input['name'] ?? ''),
            'slug' => (string) ($input['slug'] ?? ''),
            'price' => $cleanPrice,
            'discount_percent' => $discountPercent,
            'size' => $rawSize,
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

        $this->products->syncSizeStocks($productId, $sizeStocks);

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
