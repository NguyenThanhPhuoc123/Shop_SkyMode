<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Session;
use App\Models\Order;
use App\Repositories\CategoryRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Repositories\UserRepository;

final class OrderService
{
    public function __construct(
        private ?OrderRepository $orders = null,
        private ?ProductRepository $products = null,
        private ?CategoryRepository $categories = null,
        private ?UserRepository $users = null,
        private ?CartService $cart = null,
    ) {
        $this->orders = $orders ?? new OrderRepository();
        $this->products = $products ?? new ProductRepository();
        $this->categories = $categories ?? new CategoryRepository();
        $this->users = $users ?? new UserRepository();
        $this->cart = $cart ?? new CartService();
    }

    /**
     * @return array{ok: bool, order_id?: int, total_amount?: float, payment_method?: string, error?: string}
     */
    public function placeOrder(
        int $userId,
        string $fullName,
        string $phone,
        string $address,
        string $note,
        string $paymentMethod = 'cod',
    ): array {
        $items = $this->cart->checkoutItems();
        if ($items === []) {
            return ['ok' => false, 'error' => 'Không có sản phẩm nào được chọn để thanh toán.'];
        }

        $safeMethod = array_key_exists($paymentMethod, Order::PAYMENT_METHODS) ? $paymentMethod : 'cod';
        $isOnline = Order::isOnlinePaymentMethod($safeMethod);
        $subtotal = $this->cart->checkoutSubtotal();
        $couponService = new CouponService();
        $couponEval = $couponService->evaluateCartCoupon($this->cart, $subtotal);
        $finalTotal = $couponEval['final_total'];

        // Nếu người dùng từng tạo đơn thanh toán online nhưng quay lại đặt mới mà chưa trả tiền, dọn đơn chờ cũ tránh trùng lặp
        $previousPendingOnlineId = (int) Session::get('pending_online_order_id', 0);
        if ($previousPendingOnlineId > 0) {
            $this->orders->deleteUnpaidPendingOrder($previousPendingOnlineId, $userId, false);
            Session::remove('pending_online_order_id');
        }

        try {
            $orderId = $this->orders->createWithDetails(
                $userId,
                $finalTotal,
                $fullName,
                $phone,
                $address,
                $note,
                $items,
                $couponEval['code'],
                $couponEval['discount'],
                $safeMethod,
                !$isOnline,
            );

            if ($isOnline) {
                // Thanh toán trực tuyến: giữ nguyên giỏ hàng & chưa trừ kho cho đến khi thanh toán thành công
                Session::set('pending_online_order_id', $orderId);
            } else {
                $this->cart->completeCheckout();
            }

            return [
                'ok' => true,
                'order_id' => $orderId,
                'total_amount' => $finalTotal,
                'payment_method' => $safeMethod,
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{orders: array<int, array<string, mixed>>, total_pages: int, page: int}
     */
    public function userOrders(int $userId, int $page, int $limit = 5): array
    {
        $safePage = max(1, $page);
        $offset = ($safePage - 1) * $limit;
        $result = $this->orders->paginateByUser($userId, $limit, $offset);

        return [
            'orders' => $result['items'],
            'total_pages' => (int) ceil($result['total'] / $limit),
            'page' => $safePage,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function customerOrderDetails(int $orderId, int $userId, bool $isAdmin): array
    {
        $order = $this->orders->findById($orderId);
        if ($order === null) {
            return [];
        }
        if (!$isAdmin && (int) $order['user_id'] !== $userId) {
            return [];
        }

        return $this->orders->getDetails($orderId);
    }

    public function cancelUserOrder(int $orderId, int $userId): void
    {
        $this->orders->cancelPendingByUser($orderId, $userId);
    }

    /**
     * @return array{orders: array<int, array<string, mixed>>, total_pages: int, page: int, status_filter: string}
     */
    public function adminOrders(?string $statusFilter, int $page, int $limit = 8): array
    {
        $safeStatus = $statusFilter !== null && in_array($statusFilter, Order::STATUSES, true) ? $statusFilter : '';
        $safePage = max(1, $page);
        $offset = ($safePage - 1) * $limit;
        $result = $this->orders->adminPaginate($safeStatus !== '' ? $safeStatus : null, $limit, $offset);

        return [
            'orders' => $result['items'],
            'total_pages' => (int) ceil($result['total'] / $limit),
            'page' => $safePage,
            'status_filter' => $safeStatus,
        ];
    }

    /**
     * @return array{order: array<string, mixed>|null, items: array<int, array<string, mixed>>}
     */
    public function adminOrderDetail(int $orderId): array
    {
        return [
            'order' => $this->orders->findById($orderId),
            'items' => $this->orders->getDetails($orderId),
        ];
    }

    /**
     * @return array{order: array<string, mixed>|null, details: array<int, array<string, mixed>>}
     */
    public function invoiceData(int $orderId): array
    {
        return [
            'order' => $this->orders->findWithUserById($orderId),
            'details' => $this->orders->getDetails($orderId),
        ];
    }

    public function updateStatus(int $orderId, string $status): bool
    {
        if (!in_array($status, Order::STATUSES, true)) {
            return false;
        }
        $this->orders->updateStatus($orderId, $status);
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboardStats(): array
    {
        $revenue7Days = $this->orders->revenueLast7Days();
        $statusNames = [
            'pending' => 'Chờ duyệt',
            'processing' => 'Đang xử lý',
            'shipped' => 'Đang giao',
            'completed' => 'Hoàn thành',
            'cancelled' => 'Đã hủy',
        ];

        $statusLabels = [];
        $statusCounts = [];
        foreach ($this->orders->countsByStatus() as $row) {
            $statusKey = (string) $row['status'];
            $statusLabels[] = $statusNames[$statusKey] ?? $statusKey;
            $statusCounts[] = (int) $row['count'];
        }

        $topProducts = $this->products->topSelling(5);
        $categoryData = $this->categories->productCountsByCategory();

        return [
            'revenue_total' => $this->orders->completedRevenueTotal(),
            'pending_count' => $this->orders->countPending(),
            'product_count' => $this->products->countAll(),
            'user_count' => $this->users->countCustomers(),
            'order_count' => $this->orders->countAll(),
            'dates' => array_column($revenue7Days, 'date'),
            'totals' => array_map('floatval', array_column($revenue7Days, 'daily_total')),
            'status_labels' => $statusLabels,
            'status_counts' => $statusCounts,
            'top_labels' => array_column($topProducts, 'name'),
            'top_counts' => array_map('intval', array_column($topProducts, 'sold')),
            'category_labels' => array_column($categoryData, 'name'),
            'category_counts' => array_map('intval', array_column($categoryData, 'total')),
        ];
    }
}
