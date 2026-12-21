<?php require dirname(__DIR__) . '/layouts/header.php'; ?>

<style>
    body { background-color: #f5fbff; }
    .login-container { max-width: 450px; margin: 80px auto; }
    .card { border: none; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
    .btn-login { background-color: #075fb8; border: none; color: white; padding: 12px; transition: 0.3s; }
    .btn-login:hover { background-color: #bc8a5f; color: white; }
    .form-control:focus { border-color: #075fb8; box-shadow: 0 0 0 0.2rem rgba(7,95,184,.18); }
</style>

<div class="container">
    <div class="login-container">
        <div class="card p-4 p-md-5">
            <div class="text-center mb-4">
                <h3 class="fw-bold">ĐĂNG NHẬP</h3>
                <p class="text-muted small">Chào mừng bạn trở lại với SkyMode</p>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success py-2 small">
                    <i class="fa-solid fa-circle-check me-1"></i><?= $e($success) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger py-2 small"><?= $e($error) ?></div>
            <?php endif; ?>

            <form action="<?= $e($url('/login')) ?>" method="POST">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Email</label>
                    <input type="email" name="email" class="form-control" placeholder="example@gmail.com" required>
                </div>
                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label small fw-bold mb-0">Mật khẩu</label>
                        <a href="<?= $e($url('/forgot-password')) ?>" class="small text-decoration-none fw-semibold" style="color: #075fb8;">Quên mật khẩu?</a>
                    </div>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn btn-login w-100 fw-bold mb-3">ĐĂNG NHẬP</button>
                <div class="text-center">
                    <span class="small text-muted">Chưa có tài khoản?</span>
                    <a href="<?= $e($url('/register')) ?>" class="small fw-bold text-decoration-none" style="color: #075fb8;">Đăng ký ngay</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
