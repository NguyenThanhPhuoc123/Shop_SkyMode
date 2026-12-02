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

    private function assertSame(mixed $expected, mixed $actual, string $message): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException(
                sprintf('%s (expected %s, got %s)', $message, var_export($expected, true), var_export($actual, true)),
            );
        }
    }
}
