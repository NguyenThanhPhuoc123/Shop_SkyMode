<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SkyMode - Thời trang hiện đại</title>
    <link rel="icon" type="image/jpeg" href="<?= $e($uploadUrl('logo.jpg')) ?>?v=20261122">
    <link rel="shortcut icon" href="<?= $e($uploadUrl('logo.jpg')) ?>?v=20261122">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= $e($asset('css/user-refresh.css?v=20261230avatar1')) ?>">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        window.APP_BASE_URL = <?= json_encode($baseUrl, JSON_UNESCAPED_SLASHES) ?>;
        function toggleWishlist(productId, btn) {
            const params = new URLSearchParams();
            params.append('product_id', productId);
            fetch(<?= json_encode($url('/api/wishlist/toggle')) ?>, { method: 'POST', body: params })
            .then(async res => ({ status: res.status, data: await res.json() }))
            .then(({ status, data }) => {
                if (status === 401 || data.status === 'unauthenticated') {
                    Swal.fire({
                        icon: 'info',
                        title: 'Cần đăng nhập',
                        text: 'Vui lòng đăng nhập để lưu sản phẩm yêu thích.',
                        showCancelButton: true,
                        confirmButtonText: 'Đăng nhập',
                        cancelButtonText: 'Để sau',
                        confirmButtonColor: '#075fb8'
                    }).then(r => { if (r.isConfirmed) window.location.href = <?= json_encode($url('/login')) ?>; });
                    return;
                }
                if (data.status === 'success') {
                    const badge = document.getElementById('wishlist-total');
                    if (badge) badge.innerText = data.count;
                    document.querySelectorAll('[data-wishlist-id="' + productId + '"]').forEach(el => {
                        el.classList.toggle('active', !!data.favorited);
                        const icon = el.querySelector('i');
                        if (icon) {
                            icon.classList.toggle('fa-solid', !!data.favorited);
                            icon.classList.toggle('fa-regular', !data.favorited);
                        }
                    });
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: data.favorited ? 'Đã thêm vào yêu thích' : 'Đã bỏ khỏi yêu thích',
                        showConfirmButton: false,
                        timer: 1400,
                        iconColor: data.favorited ? '#e11d48' : '#075fb8'
                    });
                }
            });
        }
    </script>
</head>
<body>
<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= $e($url('/')) ?>">SKY<span class="text-accent">MODE</span></a>
        <div class="d-flex align-items-center gap-2 order-lg-3 ms-auto ms-lg-0 nav-quick-actions">
            <a href="<?= $e($url('/wishlist')) ?>" class="cart-wrapper text-dark text-decoration-none" aria-label="Yêu thích" title="Sản phẩm yêu thích">
                <i class="fa-regular fa-heart"></i>
                <span class="cart-count" id="wishlist-total"><?= (int) $wishlistCount ?></span>
            </a>
            <a href="<?= $e($url('/cart')) ?>" class="cart-wrapper text-dark text-decoration-none" aria-label="Giỏ hàng" title="Giỏ hàng">
                <i class="fa-solid fa-cart-shopping"></i>
                <span class="cart-count" id="cart-total"><?= (int) $cartCount ?></span>
            </a>
            <?php if ($authUser !== null): ?>
                <div class="dropdown">
                    <?php if ($hasAvatar($authUser['avatar'] ?? null)): ?>
                        <img src="<?= $e($uploadUrl($authUser['avatar'])) ?>" class="user-avatar-nav dropdown-toggle" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false" role="button" alt="Tài khoản">
                    <?php else: ?>
                        <button type="button" class="user-avatar-nav user-avatar-fallback dropdown-toggle" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Tài khoản" title="<?= $e($authUser['full_name'] ?? 'Tài khoản') ?>">
                            <i class="fa-solid fa-user"></i>
                        </button>
                    <?php endif; ?>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenu">
                        <li class="px-3 py-2 border-bottom mb-2">
                            <div class="small text-muted">Xin chào</div>
                            <div class="fw-bold text-dark text-truncate"><?= $e($authUser['full_name'] ?? '') ?></div>
                        </li>
                        <li><a class="dropdown-item" href="<?= $e($url('/profile')) ?>"><i class="fa-regular fa-user me-2"></i>Thông tin cá nhân</a></li>
                        <li><a class="dropdown-item" href="<?= $e($url('/wishlist')) ?>"><i class="fa-regular fa-heart me-2 text-danger"></i>Sản phẩm yêu thích</a></li>
                        <li><a class="dropdown-item" href="<?= $e($url('/my-orders')) ?>"><i class="fa-solid fa-receipt me-2"></i>Đơn hàng của tôi</a></li>
                        <?php if (($authUser['role'] ?? '') === 'admin'): ?>
                            <li><a class="dropdown-item" href="<?= $e($url('/admin')) ?>"><i class="fa-solid fa-screwdriver-wrench me-2"></i>Quản trị hệ thống</a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="<?= $e($url('/logout')) ?>"><i class="fa-solid fa-power-off me-2"></i>Đăng xuất</a></li>
                    </ul>
                </div>
            <?php else: ?>
                <a href="<?= $e($url('/login')) ?>" class="btn btn-login px-3 px-lg-4 py-2">Đăng nhập</a>
            <?php endif; ?>
            <button class="navbar-toggler border-0 shadow-none ms-1" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Mở menu"><span class="navbar-toggler-icon"></span></button>
        </div>
        <div class="collapse navbar-collapse order-lg-2" id="navbarNav">
            <ul class="navbar-nav mx-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link <?= in_array($currentPath, ['/', '/index.php'], true) ? 'active' : '' ?>" href="<?= $e($url('/')) ?>">Trang chủ</a></li>
                <li class="nav-item"><a class="nav-link <?= in_array($currentPath, ['/products', '/products.php', '/category', '/category.php', '/product-detail', '/product-detail.php'], true) ? 'active' : '' ?>" href="<?= $e($url('/products')) ?>">Sản phẩm</a></li>
                <li class="nav-item"><a class="nav-link <?= in_array($currentPath, ['/news', '/news.php', '/news-detail', '/news-detail.php'], true) ? 'active' : '' ?>" href="<?= $e($url('/news')) ?>">Tin tức</a></li>
                <li class="nav-item"><a class="nav-link <?= in_array($currentPath, ['/contact', '/contact.php'], true) ? 'active' : '' ?>" href="<?= $e($url('/contact')) ?>">Liên hệ</a></li>
            </ul>
        </div>
    </div>
</nav>
