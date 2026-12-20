<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Coupon;
use App\Services\ChatService;
use App\Services\FlashSaleService;
use App\Services\ProductService;
use App\Services\SePayService;
use RuntimeException;

final class Group1FeatureUnitTest
{
    public function testSizeAndColorOptionParsing(): void
    {
        $sizes = ProductService::parseOptions('S, M, L, XL', true);
        $this->assertSame(['S', 'M', 'L', 'XL'], $sizes, 'Comma-separated sizes should parse cleanly');

        $shoeSizes = ProductService::parseOptions('36-40', true);
        $this->assertSame(['36', '37', '38', '39', '40'], $shoeSizes, 'Numeric size range should expand');

        $freeSize = ProductService::parseOptions('Free size', true);
        $this->assertSame(['Free size'], $freeSize, 'Single size should remain intact');

        $colors = ProductService::parseOptions('Xanh dương / Trắng, Đen', false);
        $this->assertSame(['Xanh dương', 'Trắng', 'Đen'], $colors, 'Multiple colors should parse cleanly');
    }

    public function testCouponDiscountCalculation(): void
    {
        $percentCoupon = Coupon::fromArray([
            'id' => 1,
            'code' => 'SKYMODE10',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'min_order_amount' => 300000,
            'is_active' => 1,
        ]);
        $this->assertSame(45000.0, $percentCoupon->calculateDiscount(450000), '10% of 450,000 should be 45,000');

        $fixedCoupon = Coupon::fromArray([
            'id' => 2,
            'code' => 'GIAM50K',
            'discount_type' => 'fixed',
            'discount_value' => 50000,
            'min_order_amount' => 0,
            'is_active' => 1,
        ]);
        $this->assertSame(50000.0, $fixedCoupon->calculateDiscount(500000), 'Fixed 50k on 500k should be 50,000');
        $this->assertSame(30000.0, $fixedCoupon->calculateDiscount(30000), 'Fixed discount must not exceed subtotal');
    }

    public function testProductDiscountPriceCalculation(): void
    {
        $this->assertSame(
            424500.0,
            ProductService::effectivePrice(['price' => 849000, 'discount_percent' => 50], true),
            '50% off 849,000 should be 424,500',
        );
        $this->assertSame(
            399200.0,
            ProductService::effectivePrice(['price' => 499000, 'discount_percent' => 20], true),
            '20% off 499,000 should be 399,200',
        );
        $this->assertSame(
            249000.0,
            ProductService::effectivePrice(['price' => 249000, 'discount_percent' => 0], true),
            '0% discount keeps original price',
        );
        $this->assertSame(
            849000.0,
            ProductService::effectivePrice(['price' => 849000, 'discount_percent' => 50], false),
            'Disabled Flash Sale must revert to original price',
        );
    }

    public function testFlashSaleToggleAndExpiration(): void
    {
        $tmpFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'skymode_flash_sale_test_' . uniqid('', true) . '.json';
        try {
            FlashSaleService::setStoragePath($tmpFile);

            // Default active when file does not exist
            $this->assertSame(true, FlashSaleService::isActive(), 'Flash Sale should default to active');

            // Admin disables Flash Sale
            FlashSaleService::saveConfig(false, 'FLASH SALE', '');
            $this->assertSame(false, FlashSaleService::isActive(), 'Flash Sale should be inactive when disabled');
            $this->assertSame(
                0,
                ProductService::activeDiscountPercent(['price' => 500000, 'discount_percent' => 30]),
                'Active discount must be 0 when Flash Sale is disabled',
            );
            $this->assertSame(
                500000.0,
                ProductService::effectivePrice(['price' => 500000, 'discount_percent' => 30]),
                'Effective price must revert to original when Flash Sale is disabled',
            );

            // Admin enables with future deadline
            $future = date('Y-m-d H:i:s', time() + 3600);
            FlashSaleService::saveConfig(true, 'SIÊU SALE', $future);
            $this->assertSame(true, FlashSaleService::isActive(), 'Flash Sale with future deadline should be active');
            $this->assertSame(
                350000.0,
                ProductService::effectivePrice(['price' => 500000, 'discount_percent' => 30]),
                'Active Flash Sale should apply discount',
            );

            // Admin sets past deadline -> auto-expires
            $past = date('Y-m-d H:i:s', time() - 60);
            FlashSaleService::saveConfig(true, 'SIÊU SALE', $past);
            $this->assertSame(false, FlashSaleService::isActive(), 'Flash Sale past deadline must auto-expire');
            $this->assertSame(true, FlashSaleService::isExpired(), 'Expired flag should be true when past deadline');
            $this->assertSame(
                500000.0,
                ProductService::effectivePrice(['price' => 500000, 'discount_percent' => 30]),
                'Expired Flash Sale must revert to original price',
            );
        } finally {
            FlashSaleService::setStoragePath(null);
            if (is_file($tmpFile)) {
                @unlink($tmpFile);
            }
        }
    }

    public function testRelatedProductRanking(): void
    {
        $target = [
            'id' => 1,
            'category_id' => 2,
            'cat_gender' => 'nu',
            'name' => 'Đầm midi trắng xanh',
            'color' => 'Trắng xanh',
            'price' => 690000,
            'stock_quantity' => 10,
        ];

        $candidates = [
            // Same product -> must be excluded
            $target,
            // Same category + same gender + similar price + in stock -> very high score
            [
                'id' => 2,
                'category_id' => 2,
                'cat_gender' => 'nu',
                'name' => 'Chân váy chữ A xanh nhạt',
                'color' => 'Xanh nhạt',
                'price' => 620000,
                'stock_quantity' => 15,
            ],
            // Different category, but co-purchased twice + in stock
            [
                'id' => 3,
                'category_id' => 6,
                'cat_gender' => 'nu',
                'name' => 'Túi xách công sở mini',
                'color' => 'Xanh biển',
                'price' => 650000,
                'stock_quantity' => 8,
            ],
            // Same category, but out of stock -> penalized
            [
                'id' => 4,
                'category_id' => 2,
                'cat_gender' => 'nu',
                'name' => 'Váy lụa dự tiệc',
                'color' => 'Đỏ',
                'price' => 1200000,
                'stock_quantity' => 0,
            ],
            // Completely different category, gender, price
            [
                'id' => 5,
                'category_id' => 1,
                'cat_gender' => 'nam',
                'name' => 'Áo polo nam basic',
                'color' => 'Đen',
                'price' => 250000,
                'stock_quantity' => 20,
            ],
        ];

        $ranked = ProductService::rankRelatedProducts([$target], $candidates, [3 => 2], 3);
        $ids = array_map(static fn(array $p): int => (int) $p['id'], $ranked);

        $this->assertSame(3, count($ranked), 'Should respect requested related product limit');
        $this->assertSame(false, in_array(1, $ids, true), 'Target product must be excluded from recommendations');
        $this->assertSame(2, $ids[0], 'Same category + gender + similar price in-stock item should rank first');
        $this->assertSame(3, $ids[1], 'Frequently co-purchased item should rank second');
        $this->assertSame(
            'Cùng danh mục',
            $ranked[0]['match_reason'] ?? '',
            'Same-category item should have proper match reason',
        );
        $this->assertSame(
            'Thường mua cùng',
            $ranked[1]['match_reason'] ?? '',
            'Co-purchased item should be labeled accordingly',
        );
        $this->assertSame(4, $ids[2], 'Same category out-of-stock item still beats totally unrelated item');
    }

    public function testSizeStockDistributionAndNormalization(): void
    {
        $dist = ProductService::distributeStockAcrossSizes(['S', 'M', 'L'], 10);
        $this->assertSame(
            ['S' => 4, 'M' => 3, 'L' => 3],
            $dist,
            'Remainder should distribute left-to-right across sizes',
        );

        $normalized = ProductService::normalizeSizeStocksInput(
            ['S', 'M', 'L'],
            ['s' => '5', 'm' => '0', 'l' => '12'],
            20,
        );
        $this->assertSame(
            ['S' => 5, 'M' => 0, 'L' => 12],
            $normalized,
            'Per-size stock input should normalize case-insensitively',
        );

        $fallback = ProductService::normalizeSizeStocksInput(['38', '39', '40'], [], 9);
        $this->assertSame(
            ['38' => 3, '39' => 3, '40' => 3],
            $fallback,
            'Empty size_stocks input should distribute fallback stock evenly',
        );
    }

    public function testChatServiceValidationHistoryAndFallback(): void
    {
        $chat = new ChatService();
        $chat->clearHistory();
        $this->assertSame([], $chat->history(), 'History should be empty after clearHistory');

        $emptyRes = $chat->ask('   ');
        $this->assertSame(400, $emptyRes['status'], 'Blank chat message should return 400');

        $tooLongMsg = str_repeat('a', ChatService::MAX_MESSAGE_LENGTH + 1);
        $longRes = $chat->ask($tooLongMsg);
        $this->assertSame(400, $longRes['status'], 'Message exceeding max length should return 400');

        $catalog = [
            'categories' => [['name' => 'ÁO NỮ', 'gender' => 'nu']],
            'coupons' => [
                [
                    'code' => 'SKYMODE10',
                    'discount_type' => 'percent',
                    'discount_value' => '10',
                    'min_order_amount' => '300000',
                ],
            ],
            'flash_sale_active' => true,
            'products' => [
                [
                    'name' => 'Áo Sơ-mi Test Sale',
                    'slug' => 'ao-so-mi-test-sale',
                    'cat_name' => 'ÁO NỮ',
                    'price' => 500000,
                    'discount_percent' => 30,
                    'size' => 'S, M',
                    'size_stocks' => ['S' => 0, 'M' => 4],
                    'color' => 'Trắng',
                    'description' => 'Áo sơ mi thoáng mát',
                ],
            ],
        ];

        $oosReply = $chat->buildStoreFallbackReply('Dự báo thời tiết hôm nay?', $catalog);
        $this->assertSame(
            true,
            str_contains($oosReply, 'SkyMode là cửa hàng thời trang'),
            'Fallback should politely reject out-of-scope weather queries',
        );

        $couponReply = $chat->buildStoreFallbackReply('Shop có mã giảm giá nào không?', $catalog);
        $this->assertSame(true, str_contains($couponReply, 'SKYMODE10'), 'Fallback should list active coupon codes');

        $saleReply = $chat->buildStoreFallbackReply('Hiện có sản phẩm nào giảm giá?', $catalog);
        $this->assertSame(
            true,
            str_contains($saleReply, '350,000đ') && str_contains($saleReply, '/product-detail?slug=ao-so-mi-test-sale'),
            'Fallback should show effective discounted price and product link',
        );
        $this->assertSame(true, str_contains($saleReply, 'size còn: M'), 'Fallback should list only in-stock sizes');
    }

    public function testSePayTransactionMatchingAndBoundarySafety(): void
    {
        $txs = [
            // Outgoing transfer must be ignored
            [
                'id' => 'TX-OUT',
                'transferType' => 'out',
                'amount_in' => 250000,
                'transaction_content' => 'SKYMODEDH12',
                'transaction_date' => '2026-12-20 20:00:00',
            ],
            // Underpayment must be rejected
            [
                'id' => 'TX-UNDER',
                'transferType' => 'in',
                'amount_in' => 249000,
                'transaction_content' => 'SKYMODEDH12',
                'transaction_date' => '2026-12-20 20:01:00',
            ],
            // Different order ID sharing prefix (SKYMODEDH120 vs SKYMODEDH12) must NOT match
            [
                'id' => 'TX-OTHER',
                'transferType' => 'in',
                'amount_in' => 250000,
                'transaction_content' => 'MBVCB SKYMODEDH120 FT261220',
                'transaction_date' => '2026-12-20 20:02:00',
            ],
        ];

        $this->assertSame(
            null,
            SePayService::matchTransaction($txs, 'SKYMODEDH12', 250000),
            'Outgoing, underpaid, and prefix-colliding transactions must not verify payment',
        );

        // Real incoming transfer with bank formatting (spaces/hyphens/lowercase) should match cleanly
        $txs[] = [
            'id' => 'TX-REAL-999',
            'transferType' => 'in',
            'amount_in' => 254150,
            'transaction_content' => 'MBVCB.123456.chuyen tien skymode-dh-12',
            'transaction_date' => '2026-12-20 20:05:10',
        ];

        $matched = SePayService::matchTransaction($txs, 'SKYMODEDH12', 254150);
        $this->assertSame(true, is_array($matched), 'Valid incoming bank transaction must match');
        $this->assertSame('TX-REAL-999', $matched['id'] ?? '', 'Matched transaction ID should be returned');
    }

    private function assertSame(mixed $expected, mixed $actual, string $message): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException(
                sprintf('%s (expected %s, got %s)', $message, var_export($expected, true), var_export($actual, true)),
            );
        }
    }
}
