<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Session;

final class CartService
{
    /**
     * @return array<string, array{key: string, product_id: int, name: string, price: float, image: string, size: string, color: string, quantity: int, max_stock: int}>
     */
    public function items(): array
    {
        $raw = Session::get('cart', []);
        if (!is_array($raw)) {
            return [];
        }

        $normalized = [];
        foreach ($raw as $key => $item) {
            if (!is_array($item)) {
                continue;
            }
            $productId = (int) ($item['product_id'] ?? (is_numeric($key) ? $key : 0));
            $size = trim((string) ($item['size'] ?? ''));
            $color = trim((string) ($item['color'] ?? ''));
            $itemKey = (string) ($item['key'] ?? self::makeKey($productId, $size, $color));

            $normalized[$itemKey] = [
                'key' => $itemKey,
                'product_id' => $productId,
                'name' => (string) ($item['name'] ?? ''),
                'price' => (float) ($item['price'] ?? 0),
                'image' => (string) ($item['image'] ?? ''),
                'size' => $size,
                'color' => $color,
                'quantity' => max(1, (int) ($item['quantity'] ?? 1)),
                'max_stock' => (int) ($item['max_stock'] ?? 999),
            ];
        }

        return $normalized;
    }

    public static function makeKey(int $productId, string $size = '', string $color = ''): string
    {
        $s = trim($size);
        $c = trim($color);
        return $productId . '__' . rawurlencode($s) . '__' . rawurlencode($c);
    }

    public function isEmpty(): bool
    {
        return $this->items() === [];
    }

    /**
     * Lấy tồn kho của đúng size được chọn (hoặc null nếu sản phẩm không chia tồn kho theo size).
     *
     * @param array<string, mixed> $product
     */
    public static function resolveSizeStock(array $product, string $size): ?int
    {
        $sizeStocks = $product['size_stocks'] ?? null;
        if (!is_array($sizeStocks) || $sizeStocks === []) {
            return null;
        }

        $target = mb_strtolower(trim($size), 'UTF-8');
        if ($target === '') {
            foreach ($sizeStocks as $qty) {
                if ((int) $qty > 0) {
                    return max(0, (int) $qty);
                }
            }
            $first = reset($sizeStocks);
            return max(0, (int) ($first !== false ? $first : 0));
        }

        foreach ($sizeStocks as $sz => $qty) {
            if (mb_strtolower(trim((string) $sz), 'UTF-8') === $target) {
                return max(0, (int) $qty);
            }
        }

        return 0;
    }

    /**
     * @param array<string, mixed> $product
     * @return array{ok: bool, total_items: int, error?: string}
     */
    public function addProduct(array $product, int $quantity = 1, string $size = '', string $color = ''): array
    {
        $qty = max(1, $quantity);
        $productId = (int) $product['id'];
        $selectedSize = $this->resolveSize($product, $size);
        $selectedColor = $this->resolveColor($product, $color);

        $sizeStock = self::resolveSizeStock($product, $selectedSize);
        $hasPerSize = $sizeStock !== null;
        $stock = $hasPerSize
            ? $sizeStock
            : (isset($product['stock_quantity'])
                ? (int) $product['stock_quantity']
                : 999);
        $sizeLabel = $selectedSize !== '' ? " (Size {$selectedSize})" : '';

        if ($stock <= 0) {
            return [
                'ok' => false,
                'total_items' => $this->totalItems(),
                'error' => $hasPerSize ? "Sản phẩm{$sizeLabel} hiện đã hết hàng." : 'Sản phẩm này hiện đã hết hàng.',
            ];
        }

        $cart = $this->items();
        $currentQty = $hasPerSize
            ? $this->quantityForProductSize($cart, $productId, $selectedSize)
            : $this->quantityForProduct($cart, $productId);

        if ($currentQty + $qty > $stock) {
            $remaining = max(0, $stock - $currentQty);
            return [
                'ok' => false,
                'total_items' => $this->totalItems(),
                'error' =>
                    $remaining > 0
                        ? "Kho{$sizeLabel} chỉ còn {$stock} sản phẩm (bạn có thể thêm tối đa {$remaining} nữa)."
                        : "Bạn đã chọn tối đa số lượng tồn kho{$sizeLabel} ({$stock}) của sản phẩm này.",
            ];
        }

        $effectivePrice = ProductService::effectivePrice($product);
        $key = self::makeKey($productId, $selectedSize, $selectedColor);
        if (isset($cart[$key])) {
            $cart[$key]['quantity'] += $qty;
            $cart[$key]['price'] = $effectivePrice;
            $cart[$key]['max_stock'] = $stock;
        } else {
            $cart[$key] = [
                'key' => $key,
                'product_id' => $productId,
                'name' => (string) $product['name'],
                'price' => $effectivePrice,
                'image' => (string) ($product['main_image'] ?? ''),
                'size' => $selectedSize,
                'color' => $selectedColor,
                'quantity' => $qty,
                'max_stock' => $stock,
            ];
        }

        Session::set('cart', $cart);
        return [
            'ok' => true,
            'total_items' => $this->totalItems(),
        ];
    }

    /**
     * Thiết lập phiên thanh toán riêng chỉ cho 1 sản phẩm khi nhấn "Đặt hàng ngay"
     * (không ảnh hưởng tới các sản phẩm đang có sẵn trong giỏ hàng).
     *
     * @param array<string, mixed> $product
     * @return array{ok: bool, error?: string}
     */
    public function setBuyNowItem(array $product, int $quantity = 1, string $size = '', string $color = ''): array
    {
        $qty = max(1, $quantity);
        $productId = (int) $product['id'];
        $selectedSize = $this->resolveSize($product, $size);
        $selectedColor = $this->resolveColor($product, $color);

        $sizeStock = self::resolveSizeStock($product, $selectedSize);
        $hasPerSize = $sizeStock !== null;
        $stock = $hasPerSize
            ? $sizeStock
            : (isset($product['stock_quantity'])
                ? (int) $product['stock_quantity']
                : 999);
        $sizeLabel = $selectedSize !== '' ? " (Size {$selectedSize})" : '';

        if ($stock <= 0) {
            return [
                'ok' => false,
                'error' => $hasPerSize ? "Sản phẩm{$sizeLabel} hiện đã hết hàng." : 'Sản phẩm này hiện đã hết hàng.',
            ];
        }
        if ($qty > $stock) {
            return ['ok' => false, 'error' => "Kho{$sizeLabel} chỉ còn {$stock} sản phẩm."];
        }

        $key = self::makeKey($productId, $selectedSize, $selectedColor);

        Session::set('checkout_mode', 'buy_now');
        Session::set('checkout_buy_now', [
            'key' => 'buy_now__' . $key,
            'product_id' => $productId,
            'name' => (string) $product['name'],
            'price' => ProductService::effectivePrice($product),
            'image' => (string) ($product['main_image'] ?? ''),
            'size' => $selectedSize,
            'color' => $selectedColor,
            'quantity' => $qty,
            'max_stock' => $stock,
        ]);
        Session::set('checkout_include_buy_now', true);
        Session::set('checkout_extra_cart_keys', []);
        Session::remove('checkout_selected_keys');

        return ['ok' => true];
    }

    /**
     * Lưu danh sách các key sản phẩm được tick chọn trong giỏ hàng để tiến hành thanh toán.
     *
     * @param array<int, string> $keys
     * @return array{ok: bool, selected_count: int, error?: string}
     */
    public function setSelectedCartKeys(array $keys): array
    {
        $cart = $this->items();
        $validKeys = [];

        foreach ($keys as $key) {
            $k = (string) $key;
            if (isset($cart[$k])) {
                $validKeys[] = $k;
            }
        }
        $validKeys = array_values(array_unique($validKeys));

        if ($validKeys === []) {
            return [
                'ok' => false,
                'selected_count' => 0,
                'error' => 'Vui lòng chọn ít nhất 1 sản phẩm để thanh toán.',
            ];
        }

        Session::set('checkout_mode', 'cart_selected');
        Session::set('checkout_selected_keys', $validKeys);
        Session::remove('checkout_buy_now');
        Session::remove('checkout_include_buy_now');
        Session::remove('checkout_extra_cart_keys');

        return [
            'ok' => true,
            'selected_count' => count($validKeys),
        ];
    }

    /**
     * Đồng bộ các sản phẩm được tick/bỏ tick trực tiếp ngay trên trang /checkout.
     *
     * @param array<int, string> $cartKeys
     * @return array{ok: bool, error?: string}
     */
    public function syncCheckoutSelection(bool $includeBuyNow, array $cartKeys): array
    {
        $cart = $this->items();
        $validCartKeys = [];
        foreach ($cartKeys as $k) {
            $str = (string) $k;
            if (isset($cart[$str])) {
                $validCartKeys[] = $str;
            }
        }
        $validCartKeys = array_values(array_unique($validCartKeys));

        $mode = $this->checkoutMode();
        if ($mode === 'buy_now') {
            $hasBuyNow = is_array(Session::get('checkout_buy_now'));
            $effectiveBuyNow = $hasBuyNow && $includeBuyNow;
            if (!$effectiveBuyNow && $validCartKeys === []) {
                return ['ok' => false, 'error' => 'Vui lòng giữ chọn ít nhất 1 sản phẩm để thanh toán.'];
            }
            Session::set('checkout_include_buy_now', $effectiveBuyNow);
            Session::set('checkout_extra_cart_keys', $validCartKeys);
            return ['ok' => true];
        }

        if ($validCartKeys === []) {
            return ['ok' => false, 'error' => 'Vui lòng chọn ít nhất 1 sản phẩm để thanh toán.'];
        }
        Session::set('checkout_mode', 'cart_selected');
        Session::set('checkout_selected_keys', $validCartKeys);
        return ['ok' => true];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buyNowItem(): ?array
    {
        if ($this->checkoutMode() !== 'buy_now') {
            return null;
        }
        $item = Session::get('checkout_buy_now');
        return is_array($item) && !empty($item['product_id']) ? $item : null;
    }

    public function isBuyNowIncluded(): bool
    {
        return (bool) Session::get('checkout_include_buy_now', true);
    }

    /**
     * @return array<int, string>
     */
    public function selectedCartKeysForCheckout(): array
    {
        $mode = $this->checkoutMode();
        $cart = $this->items();

        if ($mode === 'buy_now') {
            $extra = Session::get('checkout_extra_cart_keys', []);
            return is_array($extra)
                ? array_values(
                    array_filter(array_map('strval', $extra), static fn(string $k): bool => isset($cart[$k])),
                )
                : [];
        }

        if ($mode === 'cart_selected') {
            $sel = Session::get('checkout_selected_keys', []);
            return is_array($sel)
                ? array_values(array_filter(array_map('strval', $sel), static fn(string $k): bool => isset($cart[$k])))
                : [];
        }

        return array_keys($cart);
    }

    public function checkoutMode(): string
    {
        $mode = (string) Session::get('checkout_mode', 'cart_all');
        return in_array($mode, ['buy_now', 'cart_selected', 'cart_all'], true) ? $mode : 'cart_all';
    }

    /**
     * Trả về đúng danh sách sản phẩm sẽ được thanh toán ở bước /checkout.
     *
     * @return array<string, array{key: string, product_id: int, name: string, price: float, image: string, size: string, color: string, quantity: int, max_stock: int}>
     */
    public function checkoutItems(): array
    {
        $mode = $this->checkoutMode();
        $cart = $this->items();

        if ($mode === 'buy_now') {
            $result = [];
            $item = $this->buyNowItem();
            if ($item !== null && $this->isBuyNowIncluded()) {
                $key =
                    (string) ($item['key'] ??
                        'buy_now__' .
                            self::makeKey(
                                (int) $item['product_id'],
                                (string) ($item['size'] ?? ''),
                                (string) ($item['color'] ?? ''),
                            ));
                $result[$key] = $item;
            }
            foreach ($this->selectedCartKeysForCheckout() as $cartKey) {
                if (isset($cart[$cartKey])) {
                    $result[$cartKey] = $cart[$cartKey];
                }
            }
            return $result;
        }

        if ($mode === 'cart_selected') {
            $selected = [];
            foreach ($this->selectedCartKeysForCheckout() as $strKey) {
                if (isset($cart[$strKey])) {
                    $selected[$strKey] = $cart[$strKey];
                }
            }
            return $selected;
        }

        return $cart;
    }

    public function checkoutSubtotal(): float
    {
        return $this->sumItems($this->checkoutItems());
    }

    /**
     * @param array<int, string> $keys
     */
    public function subtotalForKeys(array $keys): float
    {
        $cart = $this->items();
        $subset = [];
        foreach ($keys as $k) {
            $strKey = (string) $k;
            if (isset($cart[$strKey])) {
                $subset[$strKey] = $cart[$strKey];
            }
        }
        return $this->sumItems($subset);
    }

    /**
     * Dọn dẹp sau khi đặt hàng thành công:
     * - buy_now: xóa phiên mua ngay + xóa các sản phẩm giỏ hàng được tick gộp thanh toán (giữ lại các sản phẩm chưa chọn).
     * - cart_selected: chỉ xóa các sản phẩm đã đặt khỏi giỏ hàng, giữ lại các sản phẩm chưa chọn.
     * - cart_all: xóa toàn bộ giỏ hàng.
     */
    public function completeCheckout(): void
    {
        $mode = $this->checkoutMode();

        if ($mode === 'buy_now') {
            $extraKeys = $this->selectedCartKeysForCheckout();
            if ($extraKeys !== []) {
                $cart = $this->items();
                foreach ($extraKeys as $k) {
                    unset($cart[$k]);
                }
                Session::set('cart', $cart);
            }
            Session::remove('checkout_buy_now');
            Session::remove('checkout_include_buy_now');
            Session::remove('checkout_extra_cart_keys');
            Session::remove('checkout_mode');
            $this->clearCoupon();
            return;
        }

        if ($mode === 'cart_selected') {
            $selectedKeys = $this->selectedCartKeysForCheckout();
            $cart = $this->items();
            foreach ($selectedKeys as $k) {
                unset($cart[$k]);
            }
            Session::set('cart', $cart);
            Session::remove('checkout_selected_keys');
            Session::remove('checkout_mode');
            $this->clearCoupon();
            return;
        }

        $this->clear();
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function updateQuantity(
        string $itemKey,
        int $delta,
        ?int $liveStock = null,
        bool $perSizeStock = false,
    ): array {
        $cart = $this->items();
        if (!isset($cart[$itemKey])) {
            return ['ok' => false, 'error' => 'Không tìm thấy sản phẩm trong giỏ.'];
        }

        $item = $cart[$itemKey];
        $newQty = (int) $item['quantity'] + $delta;

        if ($newQty < 1) {
            unset($cart[$itemKey]);
            Session::set('cart', $cart);
            if ($cart === []) {
                $this->clearCoupon();
            }
            return ['ok' => true];
        }

        $maxStock = $liveStock ?? (int) $item['max_stock'];
        $itemSize = (string) ($item['size'] ?? '');
        $otherQty =
            ($perSizeStock
                ? $this->quantityForProductSize($cart, (int) $item['product_id'], $itemSize)
                : $this->quantityForProduct($cart, (int) $item['product_id'])) - (int) $item['quantity'];

        if ($delta > 0 && $otherQty + $newQty > $maxStock) {
            $sizeLabel = $perSizeStock && $itemSize !== '' ? " (Size {$itemSize})" : '';
            return [
                'ok' => false,
                'error' => "Sản phẩm{$sizeLabel} chỉ còn tối đa {$maxStock} sản phẩm trong kho.",
            ];
        }

        $cart[$itemKey]['quantity'] = $newQty;
        $cart[$itemKey]['max_stock'] = $maxStock;
        Session::set('cart', $cart);

        return ['ok' => true];
    }

    public function remove(string $itemKey): void
    {
        $cart = $this->items();
        unset($cart[$itemKey]);
        Session::set('cart', $cart);
        if ($cart === []) {
            $this->clearCoupon();
        }
    }

    public function clear(): void
    {
        Session::remove('cart');
        Session::remove('checkout_buy_now');
        Session::remove('checkout_selected_keys');
        Session::remove('checkout_mode');
        $this->clearCoupon();
    }

    public function setCouponCode(string $code): void
    {
        Session::set('cart_coupon', strtoupper(trim($code)));
    }

    public function couponCode(): ?string
    {
        $code = Session::get('cart_coupon');
        return is_string($code) && trim($code) !== '' ? trim($code) : null;
    }

    public function clearCoupon(): void
    {
        Session::remove('cart_coupon');
    }

    public function totalItems(): int
    {
        $total = 0;
        foreach ($this->items() as $item) {
            $total += (int) ($item['quantity'] ?? 0);
        }
        return $total;
    }

    public function totalAmount(): float
    {
        return $this->sumItems($this->items());
    }

    /**
     * @param array<string, array<string, mixed>> $items
     */
    private function sumItems(array $items): float
    {
        $total = 0.0;
        foreach ($items as $item) {
            $total += (float) ($item['price'] ?? 0) * (int) ($item['quantity'] ?? 0);
        }
        return $total;
    }

    /**
     * @param array<string, mixed> $product
     */
    private function resolveSize(array $product, string $size): string
    {
        $selectedSize = trim($size);
        if ($selectedSize !== '') {
            return $selectedSize;
        }

        $sizeStocks = $product['size_stocks'] ?? null;
        if (is_array($sizeStocks) && $sizeStocks !== []) {
            foreach ($sizeStocks as $sz => $qty) {
                if ((int) $qty > 0) {
                    return (string) $sz;
                }
            }
            $firstKey = array_key_first($sizeStocks);
            if ($firstKey !== null) {
                return (string) $firstKey;
            }
        }

        $sizeOptions = ProductService::parseOptions((string) ($product['size'] ?? ''), true);
        return $sizeOptions[0] ?? '';
    }

    /**
     * @param array<string, mixed> $product
     */
    private function resolveColor(array $product, string $color): string
    {
        $selectedColor = trim($color);
        if ($selectedColor !== '') {
            return $selectedColor;
        }
        $colorOptions = ProductService::parseOptions((string) ($product['color'] ?? ''), false);
        return $colorOptions[0] ?? '';
    }

    /**
     * @param array<string, array<string, mixed>> $cart
     */
    private function quantityForProduct(array $cart, int $productId): int
    {
        $sum = 0;
        foreach ($cart as $item) {
            if ((int) ($item['product_id'] ?? 0) === $productId) {
                $sum += (int) ($item['quantity'] ?? 0);
            }
        }
        return $sum;
    }

    /**
     * @param array<string, array<string, mixed>> $cart
     */
    private function quantityForProductSize(array $cart, int $productId, string $size): int
    {
        $target = mb_strtolower(trim($size), 'UTF-8');
        $sum = 0;
        foreach ($cart as $item) {
            if ((int) ($item['product_id'] ?? 0) !== $productId) {
                continue;
            }
            $itemSize = mb_strtolower(trim((string) ($item['size'] ?? '')), 'UTF-8');
            if ($itemSize === $target) {
                $sum += (int) ($item['quantity'] ?? 0);
            }
        }
        return $sum;
    }
}
