<div class="col-md-3 col-lg-2 px-0 sidebar d-none d-md-block position-fixed">
    <div class="admin-logo fw-bold">
        <span class="text-accent">SKY</span><span>ADMIN</span>
    </div>
    <div class="nav flex-column mt-3">
        <a href="<?= $e($url('/admin')) ?>" class="nav-link <?= in_array($currentPath, ['/admin', '/admin/index.php'], true) ? 'active' : '' ?>">
            <i class="fa-solid fa-chart-simple"></i> Tổng quan
        </a>
        <a href="<?= $e($url('/admin/categories')) ?>" class="nav-link <?= str_starts_with($currentPath, '/admin/categories') ? 'active' : '' ?>">
            <i class="fa-solid fa-layer-group"></i> Danh mục
        </a>
        <a href="<?= $e($url('/admin/products')) ?>" class="nav-link <?= str_starts_with($currentPath, '/admin/products') ? 'active' : '' ?>">
            <i class="fa-solid fa-shirt"></i> Sản phẩm
        </a>
        <a href="<?= $e($url('/admin/orders')) ?>" class="nav-link <?= str_starts_with($currentPath, '/admin/orders') ? 'active' : '' ?>">
            <i class="fa-solid fa-receipt"></i> Đơn hàng
        </a>
        <a href="<?= $e($url('/admin/coupons')) ?>" class="nav-link <?= str_starts_with($currentPath, '/admin/coupons') ? 'active' : '' ?>">
            <i class="fa-solid fa-ticket"></i> Mã giảm giá
        </a>
        <a href="<?= $e($url('/admin/news')) ?>" class="nav-link <?= str_starts_with($currentPath, '/admin/news') ? 'active' : '' ?>">
            <i class="fa-solid fa-newspaper"></i> Tin tức
        </a>
        <a href="<?= $e($url('/admin/users')) ?>" class="nav-link <?= str_starts_with($currentPath, '/admin/users') ? 'active' : '' ?>">
            <i class="fa-solid fa-user-shield"></i> Tài khoản
        </a>
    </div>
    <div class="sidebar-footer position-absolute bottom-0 w-100">
        <a href="<?= $e($url('/')) ?>" target="_blank" class="btn btn-web w-100 mb-2 py-2 small fw-bold"><i class="fa-solid fa-store me-2"></i>Xem website</a>
        <a href="<?= $e($url('/logout')) ?>" class="btn btn-add w-100 py-2 small fw-bold"><i class="fa-solid fa-right-from-bracket me-2"></i>Đăng xuất</a>
    </div>
</div>
