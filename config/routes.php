<?php

declare(strict_types=1);

use App\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Controllers\Admin\CouponController as AdminCouponController;
use App\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Controllers\Admin\NewsController as AdminNewsController;
use App\Controllers\Admin\OrderController as AdminOrderController;
use App\Controllers\Admin\ProductController as AdminProductController;
use App\Controllers\Admin\UserController as AdminUserController;
use App\Controllers\AuthController;
use App\Controllers\CartController;
use App\Controllers\ChatController;
use App\Controllers\CheckoutController;
use App\Controllers\ContactController;
use App\Controllers\HomeController;
use App\Controllers\NewsController;
use App\Controllers\OrderController;
use App\Controllers\ProductController;
use App\Controllers\ReviewController;
use App\Controllers\UploadController;
use App\Controllers\WishlistController;
use App\Core\Router;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;

return static function (Router $router): void {
    // Public media serving from storage/uploads
    $router->get('/uploads/{filename}', [UploadController::class, 'show']);

    // Storefront pages (clean URLs + legacy .php aliases)
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/index.php', [HomeController::class, 'index']);

    $router->get('/products', [ProductController::class, 'index']);
    $router->get('/products.php', [ProductController::class, 'index']);

    $router->get('/category', [ProductController::class, 'category']);
    $router->get('/category.php', [ProductController::class, 'category']);

    $router->get('/product-detail', [ProductController::class, 'detail']);
    $router->get('/product-detail.php', [ProductController::class, 'detail']);

    $router->get('/news', [NewsController::class, 'index']);
    $router->get('/news.php', [NewsController::class, 'index']);

    $router->get('/news-detail', [NewsController::class, 'detail']);
    $router->get('/news-detail.php', [NewsController::class, 'detail']);

    $router->get('/contact', [ContactController::class, 'index']);
    $router->get('/contact.php', [ContactController::class, 'index']);

    // Wishlist & Product Reviews
    $router->get('/wishlist', [WishlistController::class, 'index'], [AuthMiddleware::class]);
    $router->post('/api/wishlist/toggle', [WishlistController::class, 'toggle']);
    $router->post('/api/reviews', [ReviewController::class, 'store'], [AuthMiddleware::class]);

    // Cart, Coupons & AJAX cart endpoints
    $router->get('/cart', [CartController::class, 'index']);
    $router->get('/cart.php', [CartController::class, 'index']);

    $router->post('/api/cart/add', [CartController::class, 'add']);
    $router->post('/ajax_cart.php', [CartController::class, 'add']);

    $router->post('/api/cart/action', [CartController::class, 'action']);
    $router->post('/handle_cart_actions.php', [CartController::class, 'action']);

    $router->post('/api/cart/coupon/apply', [CartController::class, 'applyCoupon']);
    $router->post('/api/cart/coupon/remove', [CartController::class, 'removeCoupon']);
    $router->post('/api/cart/checkout-selection', [CartController::class, 'prepareSelectedCheckout']);
    $router->post('/api/checkout/buy-now', [CheckoutController::class, 'buyNow']);
    $router->post('/api/checkout/sync-items', [CheckoutController::class, 'syncSelection']);

    // Checkout & Order Success
    $router->get('/checkout', [CheckoutController::class, 'index']);
    $router->get('/checkout.php', [CheckoutController::class, 'index']);

    $router->post('/checkout', [CheckoutController::class, 'store']);
    $router->post('/process_order.php', [CheckoutController::class, 'store']);

    $router->get('/order-success', [CheckoutController::class, 'success']);
    $router->get('/ordersuccess.php', [CheckoutController::class, 'success']);

    // Payment Gateway Sandbox (VNPay / MoMo / VietQR Simulator)
    $router->get('/payment/sandbox', [CheckoutController::class, 'sandbox'], [AuthMiddleware::class]);
    $router->post('/payment/sandbox/confirm', [CheckoutController::class, 'confirmSandbox'], [AuthMiddleware::class]);

    // Customer Orders (protected)
    $router->get('/my-orders', [OrderController::class, 'index'], [AuthMiddleware::class]);
    $router->get('/my-orders.php', [OrderController::class, 'index'], [AuthMiddleware::class]);

    $router->get('/api/orders/detail', [OrderController::class, 'detail'], [AuthMiddleware::class]);
    $router->get('/get_order_detail.php', [OrderController::class, 'detail'], [AuthMiddleware::class]);

    $router->get('/orders/cancel', [OrderController::class, 'cancel'], [AuthMiddleware::class]);
    $router->get('/handle_order.php', [OrderController::class, 'cancel'], [AuthMiddleware::class]);

    // Authentication & Profile
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->get('/login.php', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->post('/login.php', [AuthController::class, 'login']);

    $router->get('/register', [AuthController::class, 'showRegister']);
    $router->get('/register.php', [AuthController::class, 'showRegister']);
    $router->post('/register', [AuthController::class, 'register']);
    $router->post('/register.php', [AuthController::class, 'register']);

    $router->get('/forgot-password', [AuthController::class, 'showForgotPassword']);
    $router->get('/forgot-password.php', [AuthController::class, 'showForgotPassword']);
    $router->post('/forgot-password', [AuthController::class, 'requestPasswordReset']);
    $router->post('/forgot-password.php', [AuthController::class, 'requestPasswordReset']);

    $router->get('/reset-password', [AuthController::class, 'showResetPassword']);
    $router->get('/reset-password.php', [AuthController::class, 'showResetPassword']);
    $router->post('/reset-password', [AuthController::class, 'resetPassword']);
    $router->post('/reset-password.php', [AuthController::class, 'resetPassword']);

    $router->get('/logout', [AuthController::class, 'logout']);
    $router->get('/logout.php', [AuthController::class, 'logout']);

    $router->get('/profile', [AuthController::class, 'showProfile'], [AuthMiddleware::class]);
    $router->get('/profile.php', [AuthController::class, 'showProfile'], [AuthMiddleware::class]);
    $router->post('/profile', [AuthController::class, 'updateProfile'], [AuthMiddleware::class]);
    $router->post('/profile.php', [AuthController::class, 'updateProfile'], [AuthMiddleware::class]);

    // AI Chatbot API (hỗ trợ cả /api/assistant/* tránh bộ lọc từ khóa 'chat' trên shared hosting)
    $router->post('/api/chat', [ChatController::class, 'reply']);
    $router->post('/chat_api.php', [ChatController::class, 'reply']);
    $router->get('/api/chat/history', [ChatController::class, 'history']);
    $router->post('/api/chat/clear', [ChatController::class, 'clear']);
    $router->post('/api/assistant/reply', [ChatController::class, 'reply']);
    $router->get('/api/assistant/history', [ChatController::class, 'history']);
    $router->post('/api/assistant/clear', [ChatController::class, 'clear']);

    // Admin routes (protected by AdminMiddleware)
    $admin = [AdminMiddleware::class];

    $router->get('/admin', [AdminDashboardController::class, 'index'], $admin);
    $router->get('/admin/index.php', [AdminDashboardController::class, 'index'], $admin);

    // Admin Categories
    $router->get('/admin/categories', [AdminCategoryController::class, 'index'], $admin);
    $router->get('/admin/categories.php', [AdminCategoryController::class, 'index'], $admin);
    $router->post('/admin/categories/save', [AdminCategoryController::class, 'save'], $admin);
    $router->post('/admin/process_category.php', [AdminCategoryController::class, 'save'], $admin);
    $router->get('/admin/categories/delete', [AdminCategoryController::class, 'delete'], $admin);
    $router->get('/admin/process_category.php', [AdminCategoryController::class, 'delete'], $admin);

    // Admin Products & Flash Sale
    $router->get('/admin/products', [AdminProductController::class, 'index'], $admin);
    $router->get('/admin/products.php', [AdminProductController::class, 'index'], $admin);
    $router->post('/admin/products/save', [AdminProductController::class, 'save'], $admin);
    $router->post('/admin/process_product.php', [AdminProductController::class, 'save'], $admin);
    $router->post('/admin/flash-sale/save', [AdminProductController::class, 'saveFlashSale'], $admin);
    $router->post('/admin/flash-sale/toggle', [AdminProductController::class, 'toggleFlashSale'], $admin);
    $router->get('/admin/products/delete', [AdminProductController::class, 'handleGetAction'], $admin);
    $router->get('/admin/process_product.php', [AdminProductController::class, 'handleGetAction'], $admin);
    $router->get('/admin/products/demo-images', [AdminProductController::class, 'demoImages'], $admin);
    $router->get('/admin/get_demo_images.php', [AdminProductController::class, 'demoImages'], $admin);

    // Admin Orders
    $router->get('/admin/orders', [AdminOrderController::class, 'index'], $admin);
    $router->get('/admin/orders.php', [AdminOrderController::class, 'index'], $admin);
    $router->get('/admin/orders/print', [AdminOrderController::class, 'printOrder'], $admin);
    $router->get('/admin/print_order.php', [AdminOrderController::class, 'printOrder'], $admin);
    $router->get('/admin/orders/ajax', [AdminOrderController::class, 'ajax'], $admin);
    $router->post('/admin/orders/ajax', [AdminOrderController::class, 'ajax'], $admin);
    $router->get('/admin/process_orders_ajax.php', [AdminOrderController::class, 'ajax'], $admin);
    $router->post('/admin/process_orders_ajax.php', [AdminOrderController::class, 'ajax'], $admin);

    // Admin Coupons
    $router->get('/admin/coupons', [AdminCouponController::class, 'index'], $admin);
    $router->post('/admin/coupons/save', [AdminCouponController::class, 'save'], $admin);
    $router->get('/admin/coupons/delete', [AdminCouponController::class, 'delete'], $admin);

    // Admin News
    $router->get('/admin/news', [AdminNewsController::class, 'index'], $admin);
    $router->get('/admin/news.php', [AdminNewsController::class, 'index'], $admin);
    $router->post('/admin/news/save', [AdminNewsController::class, 'save'], $admin);
    $router->post('/admin/process_news.php', [AdminNewsController::class, 'save'], $admin);
    $router->get('/admin/news/delete', [AdminNewsController::class, 'delete'], $admin);
    $router->get('/admin/process_news.php', [AdminNewsController::class, 'delete'], $admin);

    // Admin Users
    $router->get('/admin/users', [AdminUserController::class, 'index'], $admin);
    $router->get('/admin/users.php', [AdminUserController::class, 'index'], $admin);
    $router->post('/admin/users/save', [AdminUserController::class, 'save'], $admin);
    $router->post('/admin/process_user.php', [AdminUserController::class, 'save'], $admin);
    $router->get('/admin/users/delete', [AdminUserController::class, 'delete'], $admin);
    $router->get('/admin/process_user.php', [AdminUserController::class, 'delete'], $admin);
};
