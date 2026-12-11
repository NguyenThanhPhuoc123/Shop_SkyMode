<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\CartService;
use RuntimeException;

final class CartServiceTest
{
    public function testVariantKeysStockLimitsAndCouponState(): void
    {
        $cart = new CartService();
        $cart->clear();

        $product = [
            'id' => 1,
            'name' => 'Áo sơ mi lụa xanh',
            'price' => 450000,
            'size' => 'S, M, L',
            'color' => 'Xanh dương',
            'main_image' => 'fashion_ao_so_mi.jpg',
            'stock_quantity' => 4,
        ];

        $res1 = $cart->addProduct($product, 2, 'M', 'Xanh dương');
        $this->assertSame(true, $res1['ok'], 'Adding 2x Size M should succeed');
        $this->assertSame(2, $res1['total_items'], 'Total items should be 2');

        $res2 = $cart->addProduct($product, 2, 'L', 'Xanh dương');
        $this->assertSame(true, $res2['ok'], 'Adding 2x Size L should succeed up to stock 4');
        $this->assertSame(4, $res2['total_items'], 'Total items should be 4 across both sizes');
        $this->assertSame(2, count($cart->items()), 'Different sizes should be separate cart rows');
        $this->assertSame(1800000.0, $cart->totalAmount(), 'Total amount should be 1,800,000');

        // Exceeding stock limit across variants should be rejected
        $resOver = $cart->addProduct($product, 1, 'S', 'Xanh dương');
        $this->assertSame(false, $resOver['ok'], 'Adding beyond stock limit must fail');

        // Coupon storage & clear
        $cart->setCouponCode('skymode10');
        $this->assertSame('SKYMODE10', $cart->couponCode(), 'Coupon code should be stored uppercase');

        $keyM = CartService::makeKey(1, 'M', 'Xanh dương');
        $upd = $cart->updateQuantity($keyM, -2, 4);
        $this->assertSame(true, $upd['ok'], 'Decrementing to 0 removes item');
        $this->assertSame(2, $cart->totalItems(), 'Remaining items should be 2');

        $keyL = CartService::makeKey(1, 'L', 'Xanh dương');
        $cart->remove($keyL);
        $this->assertSame(true, $cart->isEmpty(), 'Cart should be empty after removing all variants');
        $this->assertSame(null, $cart->couponCode(), 'Coupon should auto-clear when cart becomes empty');
    }

    public function testOutOfStockProductRejected(): void
    {
        $cart = new CartService();
        $cart->clear();

        $res = $cart->addProduct(
            [
                'id' => 99,
                'name' => 'Sản phẩm hết hàng',
                'price' => 300000,
                'stock_quantity' => 0,
            ],
            1,
        );

        $this->assertSame(false, $res['ok'], 'Out-of-stock product must be rejected');
    }

    public function testBuyNowDoesNotAffectExistingCart(): void
    {
        $cart = new CartService();
        $cart->clear();

        $prodA = [
            'id' => 1,
            'name' => 'Áo A',
            'price' => 200000,
            'size' => 'M',
            'color' => 'Trắng',
            'main_image' => 'a.jpg',
            'stock_quantity' => 10,
        ];
        $prodB = [
            'id' => 2,
            'name' => 'Áo B',
            'price' => 350000,
            'size' => 'L',
            'color' => 'Xanh',
            'main_image' => 'b.jpg',
            'stock_quantity' => 5,
        ];

        $cart->addProduct($prodA, 1, 'M', 'Trắng');
        $buyNow = $cart->setBuyNowItem($prodB, 2, 'L', 'Xanh');
        $this->assertSame(true, $buyNow['ok'], 'Buy-now should succeed');
        $this->assertSame('buy_now', $cart->checkoutMode(), 'Mode should be buy_now');
        $this->assertSame(1, count($cart->checkoutItems()), 'Checkout should contain only the buy-now item');
        $this->assertSame(700000.0, $cart->checkoutSubtotal(), 'Checkout subtotal should be 700,000');

        $cart->completeCheckout();
        $this->assertSame(1, $cart->totalItems(), 'Existing cart item must remain untouched after buy-now checkout');
    }

    public function testSelectedCartCheckoutOnlyRemovesCheckedItems(): void
    {
        $cart = new CartService();
        $cart->clear();

        $prodA = [
            'id' => 1,
            'name' => 'Áo A',
            'price' => 200000,
            'size' => 'M',
            'color' => 'Trắng',
            'main_image' => 'a.jpg',
            'stock_quantity' => 10,
        ];
        $prodB = [
            'id' => 2,
            'name' => 'Áo B',
            'price' => 350000,
            'size' => 'L',
            'color' => 'Xanh',
            'main_image' => 'b.jpg',
            'stock_quantity' => 5,
        ];

        $cart->addProduct($prodA, 1, 'M', 'Trắng');
        $cart->addProduct($prodB, 1, 'L', 'Xanh');

        $keyA = CartService::makeKey(1, 'M', 'Trắng');
        $sel = $cart->setSelectedCartKeys([$keyA]);
        $this->assertSame(true, $sel['ok'], 'Selecting item A should succeed');
        $this->assertSame(1, count($cart->checkoutItems()), 'Checkout should only include item A');
        $this->assertSame(200000.0, $cart->checkoutSubtotal(), 'Subtotal should only be item A');

        $cart->completeCheckout();
        $this->assertSame(1, count($cart->items()), 'Unchecked item B must remain in cart');
        $this->assertSame(350000.0, $cart->totalAmount(), 'Remaining cart amount should be item B');
    }

    public function testBuyNowCanMergeSelectedCartItemsOnCheckout(): void
    {
        $cart = new CartService();
        $cart->clear();

        $prodA = [
            'id' => 1,
            'name' => 'Áo A',
            'price' => 200000,
            'size' => 'M',
            'color' => 'Trắng',
            'main_image' => 'a.jpg',
            'stock_quantity' => 10,
        ];
        $prodB = [
            'id' => 2,
            'name' => 'Áo B',
            'price' => 350000,
            'size' => 'L',
            'color' => 'Xanh',
            'main_image' => 'b.jpg',
            'stock_quantity' => 5,
        ];
        $prodC = [
            'id' => 3,
            'name' => 'Áo C',
            'price' => 500000,
            'size' => 'S',
            'color' => 'Đen',
            'main_image' => 'c.jpg',
            'stock_quantity' => 5,
        ];

        $cart->addProduct($prodA, 1, 'M', 'Trắng');
        $cart->addProduct($prodB, 1, 'L', 'Xanh');
        $cart->setBuyNowItem($prodC, 1, 'S', 'Đen');

        // User ticks prodA from cart on /checkout page to pay together with prodC
        $keyA = CartService::makeKey(1, 'M', 'Trắng');
        $sync = $cart->syncCheckoutSelection(true, [$keyA]);
        $this->assertSame(true, $sync['ok'], 'Syncing buy-now + cart item A should succeed');
        $this->assertSame(2, count($cart->checkoutItems()), 'Checkout should have both prodC and prodA');
        $this->assertSame(700000.0, $cart->checkoutSubtotal(), 'Combined subtotal should be 700,000');

        $cart->completeCheckout();
        $this->assertSame(1, count($cart->items()), 'Only unchecked prodB should remain in cart');
        $this->assertSame(350000.0, $cart->totalAmount(), 'Remaining cart should be prodB');
    }

    public function testPerSizeStockIsolationAndSameSizeColorSharing(): void
    {
        $cart = new CartService();
        $cart->clear();

        $product = [
            'id' => 10,
            'name' => 'Áo sơ mi phân size',
            'price' => 400000,
            'size' => 'S, M, L',
            'color' => 'Trắng, Đen',
            'main_image' => 'shirt.jpg',
            'stock_quantity' => 5,
            'size_stocks' => ['S' => 3, 'M' => 2, 'L' => 0],
        ];

        // Size L has 0 stock -> rejected even though total stock is 5
        $resL = $cart->addProduct($product, 1, 'L', 'Trắng');
        $this->assertSame(false, $resL['ok'], 'Out-of-stock size L must be rejected');

        // Size M has 2 -> 1 White + 1 Black should succeed (shared size M stock)
        $resM1 = $cart->addProduct($product, 1, 'M', 'Trắng');
        $this->assertSame(true, $resM1['ok'], 'Adding 1x Size M White should succeed');
        $resM2 = $cart->addProduct($product, 1, 'M', 'Đen');
        $this->assertSame(true, $resM2['ok'], 'Adding 1x Size M Black should succeed up to Size M stock 2');

        // Adding another Size M exceeds Size M stock (2), even though Size S still has 3
        $resM3 = $cart->addProduct($product, 1, 'M', 'Trắng');
        $this->assertSame(false, $resM3['ok'], 'Exceeding Size M stock must be rejected');

        // Size S has independent stock of 3 -> adding 2 must succeed
        $resS = $cart->addProduct($product, 2, 'S', 'Trắng');
        $this->assertSame(true, $resS['ok'], 'Size S should have independent stock from Size M');

        // Updating Size M qty up must fail; updating Size S qty +1 (to 3) must succeed
        $keyM = CartService::makeKey(10, 'M', 'Trắng');
        $updM = $cart->updateQuantity($keyM, 1, 2, true);
        $this->assertSame(false, $updM['ok'], 'Updating Size M beyond 2 total across colors must fail');

        $keyS = CartService::makeKey(10, 'S', 'Trắng');
        $updS = $cart->updateQuantity($keyS, 1, 3, true);
        $this->assertSame(true, $updS['ok'], 'Updating Size S up to 3 must succeed');

        // Quick-add without explicit size skips exhausted first size and picks first in-stock size
        $cart->clear();
        $productExhaustedFirst = [
            'id' => 11,
            'name' => 'Áo hết size đầu',
            'price' => 350000,
            'size' => 'S, M',
            'color' => 'Xanh',
            'main_image' => 'shirt2.jpg',
            'stock_quantity' => 2,
            'size_stocks' => ['S' => 0, 'M' => 2],
        ];
        $quickRes = $cart->addProduct($productExhaustedFirst, 1);
        $this->assertSame(true, $quickRes['ok'], 'Quick-add should pick in-stock Size M automatically');
        $items = $cart->items();
        $firstItem = reset($items);
        $this->assertSame('M', $firstItem['size'] ?? '', 'Auto-resolved size must be first in-stock size M');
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
