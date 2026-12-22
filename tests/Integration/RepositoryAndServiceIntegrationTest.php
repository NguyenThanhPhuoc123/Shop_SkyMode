<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database;
use App\Core\SchemaBootstrapper;
use App\Core\Session;
use App\Models\Category;
use App\Models\News;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Review;
use App\Models\User;
use App\Repositories\CategoryRepository;
use App\Repositories\CouponRepository;
use App\Repositories\NewsRepository;
use App\Repositories\OrderRepository;
use App\Repositories\PasswordResetRepository;
use App\Repositories\ProductRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\UserRepository;
use App\Repositories\WishlistRepository;
use App\Services\AuthService;
use App\Services\CartService;
use App\Services\CategoryService;
use App\Services\CouponService;
use App\Services\NewsService;
use App\Services\OrderService;
use App\Services\PasswordResetService;
use App\Services\PaymentSandboxService;
use App\Services\ProductService;
use App\Services\ReviewService;
use App\Services\UserService;
use App\Services\WishlistService;
use RuntimeException;

final class RepositoryAndServiceIntegrationTest
{
    public function testCategoryProductAndRecommendationIntegration(): void
    {
        $pdo = Database::connection();
        $catRepo = new CategoryRepository($pdo);
        $prodRepo = new ProductRepository($pdo);
        $catService = new CategoryService($catRepo);
        $prodService = new ProductService($prodRepo, $catRepo);

        $suffix = (string) hrtime(true);
        $catId = null;
        $prodId1 = null;
        $prodId2 = null;

        try {
            $catSlug = 'int-cat-' . $suffix;
            $catService->save(0, 'Int Test Cat ' . $suffix, $catSlug, 'nam');
            $createdCat = $catRepo->findBySlug($catSlug);
            $this->assertTrue($createdCat !== null, 'Created category should be found by slug');
            $catId = (int) $createdCat['id'];

            $catService->save($catId, 'Int Test Cat Updated ' . $suffix, $catSlug, 'nu');
            $catList = $catService->adminList('Int Test Cat Updated ' . $suffix, 1, 10);
            $this->assertTrue(count($catList['categories']) >= 1, 'Category adminList should find updated category');
            $grouped = $catService->groupedByGender();
            $this->assertTrue(
                isset($grouped['nam'], $grouped['nu'], $grouped['unisex']),
                'Grouped categories should contain all 3 genders',
            );
            $this->assertTrue($catService->allOrdered() !== [], 'allOrdered should return categories');

            $slug1 = 'int-prod-1-' . $suffix;
            $slug2 = 'int-prod-2-' . $suffix;
            $prodService->adminSave(
                [
                    'category_id' => $catId,
                    'name' => 'Int Shirt One ' . $suffix,
                    'slug' => $slug1,
                    'price' => '450000',
                    'discount_percent' => 20,
                    'size' => 'S, M',
                    'color' => 'Xanh dương',
                    'description' => 'Desc 1',
                    'size_stocks' => ['S' => 4, 'M' => 1],
                ],
                null,
                null,
            );
            $prodService->adminSave(
                [
                    'category_id' => $catId,
                    'name' => 'Int Shirt Two ' . $suffix,
                    'slug' => $slug2,
                    'price' => '420000',
                    'discount_percent' => 0,
                    'size' => 'S, M',
                    'color' => 'Xanh nhạt',
                    'description' => 'Desc 2',
                    'size_stocks' => ['S' => 3, 'M' => 2],
                ],
                null,
                null,
            );

            $d1 = $prodService->detailBySlug($slug1);
            $d2 = $prodService->detailBySlug($slug2);
            $this->assertTrue($d1 !== null && $d2 !== null, 'Both test products should be found by slug');
            $prodId1 = (int) $d1['product']['id'];
            $prodId2 = (int) $d2['product']['id'];

            // Update product 1
            $prodService->adminSave(
                [
                    'id' => $prodId1,
                    'category_id' => $catId,
                    'name' => 'Int Shirt One Edited ' . $suffix,
                    'slug' => $slug1,
                    'price' => '460000',
                    'discount_percent' => 10,
                    'size' => 'S, M',
                    'color' => 'Xanh dương',
                    'description' => 'Desc 1 edited',
                    'size_stocks' => ['S' => 5, 'M' => 2],
                ],
                null,
                null,
            );

            $foundById = $prodService->findById($prodId1);
            $this->assertSame(
                7,
                (int) ($foundById['stock_quantity'] ?? -1),
                'Total stock must equal sum of size stocks',
            );
            $this->assertSame(
                ['S' => 5, 'M' => 2],
                $foundById['size_stocks'] ?? [],
                'Size stocks should match saved values',
            );

            $catalog = $prodService->listCatalog($catId, 'Int Shirt One', 100000, 1000000, 1, 6, 'nu', true);
            $this->assertTrue(
                count($catalog['products']) === 1,
                'Filtered catalog should match updated discounted product',
            );

            $byCat = $prodService->listByCategorySlug($catSlug, 0, 0, 1, 9);
            $this->assertTrue(
                $byCat !== null && count($byCat['products']) === 2,
                'Category page should list both products',
            );

            $adminProds = $prodService->adminList($suffix, 1, 10);
            $this->assertTrue(count($adminProds['products']) >= 2, 'Admin product list should return created products');

            $related = $prodService->relatedForProduct($d1['product'], 4);
            $this->assertTrue($related !== [], 'Related products should return recommendations');

            $cart = new CartService();
            $cart->clear();
            $cart->addProduct($foundById, 1, 'S', 'Xanh dương');
            $relatedCart = $prodService->relatedForCart($cart->items(), 4);
            $this->assertTrue($relatedCart !== [], 'Related products for cart should return items');
            $cart->clear();

            $this->assertTrue($prodService->latest(4) !== [], 'Latest products should not be empty');
            $this->assertTrue($prodService->countOnSale() >= 0, 'countOnSale should return integer');
            $this->assertTrue(is_array($prodService->onSale(4)), 'onSale should return array');
            $this->assertTrue(is_array($prodService->getDemoImages($prodId1)), 'getDemoImages should return array');
            $this->assertTrue($prodRepo->topSelling(3) !== [], 'topSelling should return rows');
            $this->assertTrue(
                count($prodRepo->findByIdsWithCategory([$prodId1, $prodId2])) === 2,
                'findByIdsWithCategory should return 2 items',
            );
        } finally {
            Session::destroy();
            if ($prodId1 !== null) {
                $prodService->deleteProduct($prodId1);
            }
            if ($prodId2 !== null) {
                $prodService->deleteProduct($prodId2);
            }
            if ($catId !== null) {
                $catService->delete($catId);
            }
        }
    }

    public function testOrderCouponReviewAndWishlistEndToEnd(): void
    {
        $pdo = Database::connection();
        $userRepo = new UserRepository($pdo);
        $prodRepo = new ProductRepository($pdo);
        $couponRepo = new CouponRepository($pdo);
        $orderRepo = new OrderRepository($pdo);
        $reviewRepo = new ReviewRepository($pdo);
        $wishlistRepo = new WishlistRepository($pdo);

        $authService = new AuthService($userRepo);
        $couponService = new CouponService($couponRepo);
        $orderService = new OrderService(
            $orderRepo,
            $prodRepo,
            new CategoryRepository($pdo),
            $userRepo,
            new CartService(),
        );
        $reviewService = new ReviewService($reviewRepo);
        $wishlistService = new WishlistService($wishlistRepo);

        $suffix = (string) hrtime(true);
        $email = 'intuser_' . $suffix . '@example.com';
        $couponCode = 'INT' . substr($suffix, -6);

        $userId = null;
        $prodId = null;
        $couponId = null;
        $orderId1 = null;
        $orderId2 = null;

        try {
            // 1. Register & Auth flow
            $regOk = $authService->register('Int Tester', $email, 'Secret123!', '0912345678', 'HCM');
            $this->assertSame(true, $regOk['ok'], 'Registration should succeed');
            $regDup = $authService->register('Int Tester', $email, 'Secret123!', '0912345678', 'HCM');
            $this->assertSame(false, $regDup['ok'], 'Duplicate email registration should fail');

            $loginFail = $authService->attemptLogin($email, 'WrongPass');
            $this->assertSame(false, $loginFail['ok'], 'Wrong password login must fail');
            $loginOk = $authService->attemptLogin($email, 'Secret123!');
            $this->assertSame(true, $loginOk['ok'], 'Valid login must succeed');

            $userRow = $userRepo->findByEmail($email);
            $this->assertTrue($userRow !== null, 'Created user should exist');
            $userId = (int) $userRow['id'];

            $updMsg = $authService->updateProfile('Int Tester Updated', '0987654321', 'Ha Noi', null);
            $this->assertTrue($updMsg !== '', 'Profile update should return success message');

            // 2. Create test product with per-size stock
            $prodId = $prodRepo->create([
                'category_id' => 1,
                'name' => 'Int Order Shirt ' . $suffix,
                'slug' => 'int-order-shirt-' . $suffix,
                'price' => 300000,
                'discount_percent' => 0,
                'size' => 'S, M, L',
                'color' => 'Trắng',
                'description' => 'Test product',
                'main_image' => 'default.png',
                'stock_quantity' => 5,
            ]);
            $prodRepo->syncSizeStocks($prodId, ['S' => 3, 'M' => 2, 'L' => 0]);
            $prod = $prodRepo->findById($prodId);
            $this->assertTrue($prod !== null, 'Test product should load');

            // 3. Wishlist toggle flow
            $wOn = $wishlistService->toggle($userId, $prodId);
            $this->assertSame(true, $wOn['favorited'], 'Wishlist toggle should favorite item');
            $this->assertTrue(
                in_array($prodId, $wishlistService->productIds($userId), true),
                'Wishlist IDs should include product',
            );
            $this->assertTrue(
                count($wishlistService->listProducts($userId)) === 1,
                'Wishlist listProducts should contain 1 item',
            );
            $wOff = $wishlistService->toggle($userId, $prodId);
            $this->assertSame(false, $wOff['favorited'], 'Second wishlist toggle should unfavorite');
            $this->assertSame(0, $wishlistService->count($userId), 'Wishlist count should return to 0');

            // 4. Coupon create, validate & evaluate
            $couponService->adminSave([
                'code' => $couponCode,
                'discount_type' => 'percent',
                'discount_value' => '10',
                'min_order_amount' => '250000',
                'max_uses' => '5',
                'is_active' => 1,
            ]);
            $couponRow = $couponRepo->findByCode($couponCode);
            $this->assertTrue($couponRow !== null, 'Saved coupon should exist');
            $couponId = (int) $couponRow['id'];

            $couponList = $couponService->adminList($couponCode, 1, 10);
            $this->assertTrue(count($couponList['coupons']) === 1, 'Coupon adminList should find created coupon');
            $this->assertTrue(
                $couponService->availableCoupons() !== [],
                'availableCoupons should include active coupon',
            );

            $lowCheck = $couponService->validateForSubtotal($couponCode, 100000);
            $this->assertSame(false, $lowCheck['ok'], 'Coupon below minimum order amount should fail');

            // 5. Place online order with coupon & size M (qty 2):
            // Chưa thanh toán online thành công -> CHƯA trừ giỏ hàng, CHƯA trừ tồn kho, CHƯA tăng lượt coupon
            $cart = new CartService();
            $cart->clear();
            $cart->addProduct($prod, 2, 'M', 'Trắng');
            $cart->setCouponCode($couponCode);
            $eval = $couponService->evaluateCartCoupon($cart);
            $this->assertSame(60000.0, $eval['discount'], '10% of 600,000 should be 60,000');
            $this->assertSame(540000.0, $eval['final_total'], 'Final total should be 540,000');

            $sandbox = new PaymentSandboxService($orderRepo, $cart);

            // 5a. Đặt đơn Ví điện tử -> nhập sai OTP -> hủy thanh toán: giỏ & tồn kho phải còn nguyên (không tăng kho ảo)
            $placedCancelled = $orderService->placeOrder(
                $userId,
                'Int Tester',
                '0912345678',
                'HCM',
                'Test cancel online',
                'ewallet',
            );
            $this->assertSame(true, $placedCancelled['ok'], 'Unpaid online order creation should succeed');
            $cancelOrderId = (int) $placedCancelled['order_id'];
            $this->assertSame(1, count($cart->items()), 'Cart must remain intact before online payment succeeds');
            $unpaidProd = $prodRepo->findById($prodId);
            $this->assertSame(
                ['S' => 3, 'M' => 2, 'L' => 0],
                $unpaidProd['size_stocks'] ?? [],
                'Stock must not decrement before online payment succeeds',
            );
            $this->assertSame(
                0,
                (int) ($couponRepo->findByCode($couponCode)['used_count'] ?? -1),
                'Coupon usage must not increment before online payment succeeds',
            );

            $cancelSig = PaymentSandboxService::signPayload($cancelOrderId, 540000.0, 'ewallet');
            $badOtpRes = $sandbox->processCallback($cancelOrderId, $userId, false, 'success', $cancelSig, '000000');
            $this->assertSame(
                'otp_error',
                $badOtpRes['outcome'],
                'Wrong OTP must fail without deducting stock or cart',
            );
            $this->assertSame(1, count($cart->items()), 'Cart must stay intact after wrong OTP');

            $cancelRes = $sandbox->processCallback($cancelOrderId, $userId, false, 'cancel', $cancelSig);
            $this->assertSame('cancelled', $cancelRes['outcome'], 'Cancel callback should delete unpaid online order');
            $this->assertSame(
                null,
                $orderRepo->findById($cancelOrderId),
                'Cancelled unpaid online order should be deleted',
            );
            $this->assertSame(1, count($cart->items()), 'Cart must stay intact after cancelling unpaid online payment');
            $afterCancelProd = $prodRepo->findById($prodId);
            $this->assertSame(
                ['S' => 3, 'M' => 2, 'L' => 0],
                $afterCancelProd['size_stocks'] ?? [],
                'Cancelling unpaid online order must not inflate stock',
            );

            // 5b. Đặt lại đơn VietQR -> kiểm tra pending chưa trừ kho -> xác nhận thanh toán thành công mới trừ kho & xóa giỏ
            $placed1 = $orderService->placeOrder(
                $userId,
                'Int Tester',
                '0912345678',
                'HCM',
                'Giao nhanh',
                'bank_transfer',
            );
            $this->assertSame(true, $placed1['ok'], 'Order placement should succeed');
            $orderId1 = (int) $placed1['order_id'];

            $this->assertSame(1, count($cart->items()), 'Cart must remain intact while VietQR is unpaid');
            $beforePayP = $prodRepo->findById($prodId);
            $this->assertSame(
                ['S' => 3, 'M' => 2, 'L' => 0],
                $beforePayP['size_stocks'] ?? [],
                'Size M stock must remain 2 before VietQR payment succeeds',
            );
            $this->assertTrue(
                $orderService->adminOrders('pending', 1, 8)['orders'] !== [],
                'Admin pending orders should include new unpaid online order',
            );

            $paySig = PaymentSandboxService::signPayload($orderId1, 540000.0, 'bank_transfer');
            $paidRes = $sandbox->processCallback($orderId1, $userId, false, 'success', $paySig);
            $this->assertSame('paid', $paidRes['outcome'], 'Online payment confirmation should succeed');
            $this->assertSame([], $cart->items(), 'Cart must be cleared once online payment succeeds');

            $afterP = $prodRepo->findById($prodId);
            $this->assertSame(
                ['S' => 3, 'M' => 0, 'L' => 0],
                $afterP['size_stocks'] ?? [],
                'Size M stock must decrement to 0 after online payment succeeds',
            );
            $this->assertSame(3, (int) ($afterP['stock_quantity'] ?? -1), 'Total stock must sync to 3');

            $afterCoupon = $couponRepo->findByCode($couponCode);
            $this->assertSame(1, (int) ($afterCoupon['used_count'] ?? 0), 'Coupon usage should increment to 1');

            // 6. Order queries & Review gated by completed status
            $userOrders = $orderService->userOrders($userId, 1, 5);
            $this->assertSame(1, count($userOrders['orders']), 'User should see 1 order');
            $this->assertSame(
                [],
                $orderService->customerOrderDetails($orderId1, $userId + 999999, false),
                'Non-owner must not view order details',
            );
            $this->assertSame(
                1,
                count($orderService->customerOrderDetails($orderId1, $userId, false)),
                'Owner should view 1 detail item',
            );
            $this->assertTrue(
                $orderService->adminOrderDetail($orderId1)['order'] !== null,
                'Admin order detail should load',
            );
            $this->assertTrue($orderService->invoiceData($orderId1)['order'] !== null, 'Invoice data should load');
            $stats = $orderService->dashboardStats();
            $this->assertTrue(
                isset($stats['revenue_total'], $stats['dates'], $stats['status_labels']),
                'Dashboard stats should be populated',
            );

            $authUser = ['id' => $userId, 'role' => 'user'];
            $beforeRev = $reviewService->forProduct($prodId, $authUser);
            $this->assertSame(false, $beforeRev['can_review'], 'Pending order user must not be allowed to review');
            $blockedSub = $reviewService->submit($prodId, $authUser, 5, 'Great');
            $this->assertSame(false, $blockedSub['ok'], 'Review submission before completion must be rejected');

            $this->assertSame(
                true,
                $orderService->updateStatus($orderId1, 'completed'),
                'Admin status update to completed should succeed',
            );
            $afterRev = $reviewService->forProduct($prodId, $authUser);
            $this->assertSame(true, $afterRev['can_review'], 'Completed purchase user can review');
            $subOk = $reviewService->submit($prodId, $authUser, 5, 'Chất vải rất đẹp');
            $this->assertSame(true, $subOk['ok'], 'Review submission after completion should succeed');
            $summaries = $reviewService->summariesForProductList([['id' => $prodId]]);
            $this->assertSame(5.0, (float) ($summaries[$prodId]['avg'] ?? 0), 'Review average should be 5.0');

            // 7. Second order on Size S -> cancel & restore stock -> toggle admin cancel/processing
            $cart->clear();
            $prodLatest = $prodRepo->findById($prodId);
            $cart->addProduct($prodLatest, 1, 'S', 'Trắng');
            $placed2 = $orderService->placeOrder($userId, 'Int Tester', '0912345678', 'HCM', '', 'cod');
            $this->assertSame(true, $placed2['ok'], 'Second order on Size S should succeed');
            $orderId2 = (int) $placed2['order_id'];

            $orderService->cancelUserOrder($orderId2, $userId);
            $restored = $prodRepo->findById($prodId);
            $this->assertSame(
                3,
                (int) ($restored['size_stocks']['S'] ?? -1),
                'Cancelling order must restore Size S stock to 3',
            );

            // Re-activate order 2 via admin status -> deducts Size S to 2, then cancel again -> restores to 3
            $orderService->updateStatus($orderId2, 'processing');
            $reDeducted = $prodRepo->findById($prodId);
            $this->assertSame(
                2,
                (int) ($reDeducted['size_stocks']['S'] ?? -1),
                'Uncancelling order must deduct Size S stock',
            );
            $orderService->updateStatus($orderId2, 'cancelled');
            $reRestored = $prodRepo->findById($prodId);
            $this->assertSame(
                3,
                (int) ($reRestored['size_stocks']['S'] ?? -1),
                'Re-cancelling order must restore Size S stock',
            );
        } finally {
            Session::destroy();
            if ($orderId1 !== null) {
                $pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$orderId1]);
            }
            if ($orderId2 !== null) {
                $pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$orderId2]);
            }
            if ($couponId !== null) {
                $couponService->delete($couponId);
            }
            if ($prodId !== null) {
                $prodRepo->delete($prodId);
            }
            if ($userId !== null) {
                $userRepo->delete($userId);
            }
        }
    }

    public function testNewsUserServiceAndModels(): void
    {
        $pdo = Database::connection();
        $newsRepo = new NewsRepository($pdo);
        $userRepo = new UserRepository($pdo);
        $newsService = new NewsService($newsRepo);
        $userService = new UserService($userRepo);

        $suffix = (string) hrtime(true);
        $newsId = null;
        $userId = null;

        try {
            $uEmail = 'adm_int_' . $suffix . '@example.com';
            $userService->adminSave(
                [
                    'full_name' => 'Admin Created User ' . $suffix,
                    'email' => $uEmail,
                    'phone' => '0900112233',
                    'role' => 'user',
                    'password' => 'Pass123!',
                ],
                null,
            );
            $uRow = $userRepo->findByEmail($uEmail);
            $this->assertTrue($uRow !== null, 'Admin created user should exist');
            $userId = (int) $uRow['id'];

            $userService->adminSave(
                [
                    'id' => $userId,
                    'full_name' => 'Admin Updated User ' . $suffix,
                    'email' => $uEmail,
                    'phone' => '0900112244',
                    'role' => 'admin',
                    'password' => 'NewPass123!',
                ],
                null,
            );
            $uList = $userService->adminList($uEmail, 1, 10);
            $this->assertSame(1, count($uList['users']), 'User adminList should find updated user');

            $nSlug = 'int-news-' . $suffix;
            $newsService->adminSave(
                [
                    'title' => 'Int News Title ' . $suffix,
                    'slug' => $nSlug,
                    'summary' => 'Summary text',
                    'content' => '<p>Body</p>',
                ],
                null,
                $userId,
            );
            $detail = $newsService->detailBySlug($nSlug);
            $this->assertTrue($detail !== null, 'Created news article should load by slug');
            $newsId = (int) $detail['article']['id'];

            $newsService->adminSave(
                [
                    'id' => $newsId,
                    'title' => 'Int News Updated ' . $suffix,
                    'slug' => $nSlug,
                    'summary' => 'Summary updated',
                    'content' => '<p>Body updated</p>',
                ],
                null,
                $userId,
            );
            $this->assertTrue(
                $newsService->storefrontList(1, 6)['all_news'] !== [],
                'Storefront news list should not be empty',
            );
            $this->assertTrue($newsService->latest(3) !== [], 'Latest news should not be empty');
            $this->assertTrue(
                count($newsService->adminList('Int News Updated ' . $suffix, 1, 8)['news_list']) === 1,
                'Admin news list should find updated article',
            );

            // Models serialization sanity checks
            $prodModel = Product::fromArray([
                'id' => 1,
                'name' => 'Test',
                'slug' => 'test',
                'price' => 100000,
                'stock_quantity' => 5,
            ]);
            $this->assertSame('Test', $prodModel->toArray()['name'], 'Product model roundtrip');

            $userModel = User::fromArray($uRow);
            $this->assertSame($uEmail, $userModel->toSessionArray()['email'], 'User model session array');

            $catModel = Category::fromArray(['id' => 1, 'name' => 'Áo', 'slug' => 'ao']);
            $this->assertSame('ao', $catModel->toArray()['slug'], 'Category model roundtrip');

            $ordModel = Order::fromArray([
                'id' => 1,
                'user_id' => 1,
                'total_amount' => 50000,
                'full_name' => 'A',
                'phone' => '09',
                'address' => 'HCM',
                'status' => 'pending',
            ]);
            $this->assertSame('pending', $ordModel->toArray()['status'], 'Order model roundtrip');
            $this->assertSame('Chuyển khoản VietQR', Order::paymentMethodLabel('bank_transfer'), 'Order payment label');

            $odModel = OrderDetail::fromArray([
                'id' => 1,
                'order_id' => 1,
                'product_id' => 2,
                'quantity' => 2,
                'price' => 100000,
            ]);
            $this->assertSame(2, $odModel->toArray()['quantity'], 'OrderDetail model roundtrip');

            $newsModel = News::fromArray($detail['article']);
            $this->assertSame($nSlug, $newsModel->toArray()['slug'], 'News model roundtrip');

            $revModel = Review::fromArray([
                'id' => 1,
                'product_id' => 2,
                'user_id' => 1,
                'rating' => 7,
                'comment' => 'Ok',
            ]);
            $this->assertSame(5, $revModel->rating, 'Review rating should clamp to 5');

            $imgModel = ProductImage::fromArray(['id' => 1, 'product_id' => 2, 'image_path' => 'a.jpg']);
            $this->assertSame('a.jpg', $imgModel->toArray()['image_path'], 'ProductImage model roundtrip');
        } finally {
            Session::destroy();
            if ($newsId !== null) {
                $newsService->delete($newsId);
            }
            if ($userId !== null) {
                $userService->delete($userId);
            }
        }
    }

    public function testForgotPasswordOtpResetFlow(): void
    {
        $pdo = Database::connection();
        SchemaBootstrapper::migrate($pdo);

        $userRepo = new UserRepository($pdo);
        $resetRepo = new PasswordResetRepository($pdo);
        $authService = new AuthService($userRepo);
        $resetService = new PasswordResetService($userRepo, $resetRepo, true);

        $suffix = (string) hrtime(true);
        $email = 'reset_test_' . $suffix . '@example.com';
        $userId = null;

        try {
            // 1. Unknown email must fail
            $unknown = $resetService->requestReset('nonexistent_' . $suffix . '@example.com');
            $this->assertSame(false, $unknown['ok'], 'Unknown email password reset should fail');

            // 2. Register user & request OTP
            $reg = $authService->register('Reset Tester', $email, 'OldPass123!', '0911223344', 'HCM');
            $this->assertSame(true, $reg['ok'], 'Test user registration should succeed');
            $userRow = $userRepo->findByEmail($email);
            $this->assertTrue($userRow !== null, 'Registered user must exist');
            $userId = (int) $userRow['id'];

            $req = $resetService->requestReset($email);
            $this->assertSame(true, $req['ok'], 'OTP generation for valid user should succeed');
            $otp = (string) ($req['otp'] ?? '');
            $this->assertSame(6, strlen($otp), 'Generated OTP must be 6 digits');

            // 3. Wrong OTP must fail and increment attempts
            $wrongOtp = $otp === '000000' ? '999999' : '000000';
            $badOtpRes = $resetService->resetPassword($email, $wrongOtp, 'NewPass456!', 'NewPass456!');
            $this->assertSame(false, $badOtpRes['ok'], 'Wrong OTP must be rejected');

            // 4. Mismatched confirm password must fail
            $mismatchRes = $resetService->resetPassword($email, $otp, 'NewPass456!', 'Different789!');
            $this->assertSame(false, $mismatchRes['ok'], 'Mismatched password confirmation must fail');

            // 5. Valid OTP + valid password succeeds
            $okRes = $resetService->resetPassword($email, $otp, 'NewPass456!', 'NewPass456!');
            $this->assertSame(true, $okRes['ok'], 'Valid OTP password reset must succeed');

            // 6. Reusing the same OTP must be rejected (single-use)
            $reuseRes = $resetService->resetPassword($email, $otp, 'Another789!', 'Another789!');
            $this->assertSame(false, $reuseRes['ok'], 'Used OTP must not be reusable');

            // 7. Old password fails login, new password succeeds
            $oldLogin = $authService->attemptLogin($email, 'OldPass123!');
            $this->assertSame(false, $oldLogin['ok'], 'Old password must no longer work');
            $newLogin = $authService->attemptLogin($email, 'NewPass456!');
            $this->assertSame(true, $newLogin['ok'], 'New password must log in successfully');
        } finally {
            Session::destroy();
            if ($userId !== null) {
                $resetRepo->deleteByUserId($userId);
                $userRepo->delete($userId);
            }
        }
    }

    private function assertTrue(bool $cond, string $message): void
    {
        if (!$cond) {
            throw new RuntimeException($message);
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
