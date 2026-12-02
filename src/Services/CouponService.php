<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Session;
use App\Models\Coupon;
use App\Repositories\CouponRepository;

final class CouponService
{
    public function __construct(private ?CouponRepository $coupons = null)
    {
        $this->coupons = $coupons ?? new CouponRepository();
    }

    /**
     * @return array{ok: bool, coupon?: Coupon, discount: float, message: string}
     */
    public function validateForSubtotal(string $code, float $subtotal): array
    {
        $cleanCode = strtoupper(trim($code));
        if ($cleanCode === '') {
            return ['ok' => false, 'discount' => 0.0, 'message' => 'Vui lòng nhập mã giảm giá.'];
        }

        $row = $this->coupons->findByCode($cleanCode);
        if ($row === null) {
            return ['ok' => false, 'discount' => 0.0, 'message' => 'Mã giảm giá không tồn tại.'];
        }

        $coupon = Coupon::fromArray($row);
        if (!$coupon->isActive) {
            return ['ok' => false, 'discount' => 0.0, 'message' => 'Mã giảm giá này đang tạm ngưng áp dụng.'];
        }

        if ($coupon->expiresAt !== null && strtotime($coupon->expiresAt) < time()) {
            return ['ok' => false, 'discount' => 0.0, 'message' => 'Mã giảm giá đã hết hạn sử dụng.'];
        }

        if ($coupon->maxUses !== null && $coupon->usedCount >= $coupon->maxUses) {
            return ['ok' => false, 'discount' => 0.0, 'message' => 'Mã giảm giá đã hết lượt sử dụng.'];
        }

        if ($subtotal < $coupon->minOrderAmount) {
            $minFormatted = number_format($coupon->minOrderAmount);
            return [
                'ok' => false,
                'discount' => 0.0,
                'message' => "Mã {$coupon->code} chỉ áp dụng cho đơn từ {$minFormatted}đ trở lên.",
            ];
        }

        $discount = $coupon->calculateDiscount($subtotal);
        return [
            'ok' => true,
            'coupon' => $coupon,
            'discount' => $discount,
            'message' => sprintf('Áp dụng mã %s thành công (-%sđ).', $coupon->code, number_format($discount)),
        ];
    }

    /**
     * @return array{code: ?string, discount: float, final_total: float, notice: string}
     */
    public function evaluateCartCoupon(CartService $cart, ?float $overrideSubtotal = null): array
    {
        $subtotal = $overrideSubtotal ?? $cart->totalAmount();
        $code = $cart->couponCode();
        if ($code === null) {
            return [
                'code' => null,
                'discount' => 0.0,
                'final_total' => $subtotal,
                'notice' => '',
            ];
        }

        $check = $this->validateForSubtotal($code, $subtotal);
        if (!$check['ok']) {
            $cart->clearCoupon();
            return [
                'code' => null,
                'discount' => 0.0,
                'final_total' => $subtotal,
                'notice' => $check['message'],
            ];
        }

        $discount = $check['discount'];
        return [
            'code' => $code,
            'discount' => $discount,
            'final_total' => max(0.0, $subtotal - $discount),
            'notice' => '',
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function availableCoupons(): array
    {
        return $this->coupons->activeAvailable();
    }

    /**
     * @return array{coupons: array<int, array<string, mixed>>, total_pages: int, page: int, search: string}
     */
    public function adminList(string $search, int $page, int $limit = 10): array
    {
        $safePage = max(1, $page);
        $offset = ($safePage - 1) * $limit;
        $result = $this->coupons->adminPaginate($search, $limit, $offset);

        return [
            'coupons' => $result['items'],
            'total_pages' => (int) ceil($result['total'] / $limit),
            'page' => $safePage,
            'search' => $search,
        ];
    }

    /**
     * @param array<string, mixed> $input
     */
    public function adminSave(array $input): void
    {
        $id = (int) ($input['id'] ?? 0);
        $code = strtoupper(trim((string) ($input['code'] ?? '')));
        $discountType = (string) ($input['discount_type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent';
        $discountValue = (float) (preg_replace('/[^0-9.]/', '', (string) ($input['discount_value'] ?? '0')) ?: '0');
        $minOrder = (float) (preg_replace('/[^0-9.]/', '', (string) ($input['min_order_amount'] ?? '0')) ?: '0');
        $maxUsesRaw = trim((string) ($input['max_uses'] ?? ''));
        $maxUses = $maxUsesRaw !== '' ? max(1, (int) $maxUsesRaw) : null;
        $expiresRaw = trim((string) ($input['expires_at'] ?? ''));
        $expiresAt =
            $expiresRaw !== '' ? str_replace('T', ' ', $expiresRaw) . (strlen($expiresRaw) === 16 ? ':00' : '') : null;
        $isActive = !empty($input['is_active']) ? 1 : 0;

        $data = [
            'code' => $code,
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'min_order_amount' => $minOrder,
            'max_uses' => $maxUses,
            'expires_at' => $expiresAt,
            'is_active' => $isActive,
        ];

        if ($id > 0) {
            $this->coupons->update($id, $data);
            Session::set('success', 'Cập nhật mã giảm giá thành công!');
            return;
        }

        $this->coupons->create($data);
        Session::set('success', 'Tạo mã giảm giá mới thành công!');
    }

    public function delete(int $id): void
    {
        $this->coupons->delete($id);
        Session::set('success', 'Đã xóa mã giảm giá!');
    }
}
