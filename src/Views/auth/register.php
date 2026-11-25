<?php require dirname(__DIR__) . '/layouts/header.php'; ?>

<style>
    body { background-color: #f5fbff; }
    .register-container { max-width: 600px; margin: 60px auto; }
    .card { border: none; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
    .btn-register { background-color: #075fb8; border: none; color: white; padding: 12px; }
    .btn-register:hover { background-color: #bc8a5f; color: white; }
</style>

<div class="container">
    <div class="register-container">
        <div class="card p-4 p-md-5">
            <div class="text-center mb-4">
                <h3 class="fw-bold">TẠO TÀI KHOẢN</h3>
                <p class="text-muted small">Trở thành thành viên để nhận nhiều ưu đãi thời trang</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger py-2 small"><?= $e($error) ?></div>
            <?php endif; ?>
            <?php if (!empty($success)): ?>
                <div class="alert alert-success py-2 small"><?= $e($success) ?></div>
                <script>setTimeout(() => { window.location.href = <?= json_encode($url('/login')) ?>; }, 2000);</script>
            <?php endif; ?>

            <form action="<?= $e($url('/register')) ?>" method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-bold">Họ và tên</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-bold">Số điện thoại</label>
                        <input type="text" name="phone" class="form-control" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Mật khẩu</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="mb-4">
                    <label class="form-label small fw-bold">Địa chỉ giao hàng</label>
                    <textarea name="address" class="form-control" rows="2"></textarea>
                </div>
                <button type="submit" class="btn btn-register w-100 fw-bold mb-3">ĐĂNG KÝ TÀI KHOẢN</button>
                <div class="text-center">
                    <span class="small text-muted">Đã có tài khoản?</span>
                    <a href="<?= $e($url('/login')) ?>" class="small fw-bold text-decoration-none" style="color: #075fb8;">Đăng nhập</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
