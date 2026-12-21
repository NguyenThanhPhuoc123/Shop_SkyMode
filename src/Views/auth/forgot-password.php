<?php require dirname(__DIR__) . '/layouts/header.php'; ?>

<style>
    body { background-color: #f5fbff; }
    .auth-reset-container { max-width: 470px; margin: 72px auto; }
    .auth-reset-card { border: none; border-radius: 16px; box-shadow: 0 12px 32px rgba(7, 95, 184, 0.08); }
    .auth-reset-icon {
        width: 58px; height: 58px; border-radius: 50%;
        background: linear-gradient(135deg, #e0f2fe, #dbeafe);
        color: #075fb8; display: inline-flex; align-items: center; justify-content: center;
        font-size: 1.4rem; margin-bottom: 12px;
    }
    .btn-skymode { background-color: #075fb8; border: none; color: #fff; padding: 12px; border-radius: 10px; transition: 0.25s; }
    .btn-skymode:hover { background-color: #054a91; color: #fff; }
    .step-badge {
        display: inline-block; font-size: 0.75rem; font-weight: 700;
        color: #075fb8; background: #e8f3ff; padding: 4px 12px; border-radius: 999px;
    }
</style>

<div class="container">
    <div class="auth-reset-container">
        <div class="card auth-reset-card p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="auth-reset-icon">
                    <i class="fa-solid fa-key"></i>
                </div>
                <div><span class="step-badge mb-2">Bước 1 / 2</span></div>
                <h3 class="fw-bold mt-2 mb-1">QUÊN MẬT KHẨU</h3>
                <p class="text-muted small mb-0">
                    Nhập địa chỉ email đã đăng ký tài khoản SkyMode để nhận mã OTP 6 chữ số đặt lại mật khẩu.
                </p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger py-2 small">
                    <i class="fa-solid fa-circle-exclamation me-1"></i><?= $e($error) ?>
                </div>
            <?php endif; ?>

            <form action="<?= $e($url('/forgot-password')) ?>" method="POST">
                <div class="mb-4">
                    <label class="form-label small fw-bold">Email đã đăng ký</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white text-muted"><i class="fa-regular fa-envelope"></i></span>
                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            value="<?= $e($email ?? '') ?>"
                            placeholder="example@gmail.com"
                            autocomplete="email"
                            required
                        >
                    </div>
                </div>

                <button type="submit" class="btn btn-skymode w-100 fw-bold mb-3">
                    <i class="fa-solid fa-paper-plane me-2"></i>NHẬN MÃ XÁC NHẬN OTP
                </button>

                <div class="d-flex justify-content-between align-items-center small pt-2 border-top">
                    <a href="<?= $e($url('/login')) ?>" class="text-decoration-none fw-semibold" style="color: #075fb8;">
                        <i class="fa-solid fa-arrow-left me-1"></i>Quay lại đăng nhập
                    </a>
                    <a href="<?= $e($url('/reset-password')) ?>" class="text-decoration-none text-muted">
                        Đã có mã OTP?
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
