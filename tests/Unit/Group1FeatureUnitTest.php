<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Coupon;
use App\Services\FlashSaleService;
use App\Services\ProductService;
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

    private function assertSame(mixed $expected, mixed $actual, string $message): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException(
                sprintf('%s (expected %s, got %s)', $message, var_export($expected, true), var_export($actual, true)),
            );
        }
    }
}
