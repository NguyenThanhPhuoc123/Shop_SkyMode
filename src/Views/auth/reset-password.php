<?php require dirname(__DIR__) . '/layouts/header.php'; ?>

<style>
    body { background-color: #f5fbff; }
    .auth-reset-container { max-width: 490px; margin: 64px auto; }
    .auth-reset-card { border: none; border-radius: 16px; box-shadow: 0 12px 32px rgba(7, 95, 184, 0.08); }
    .auth-reset-icon {
        width: 58px; height: 58px; border-radius: 50%;
        background: linear-gradient(135deg, #dcfce7, #e0f2fe);
        color: #075fb8; display: inline-flex; align-items: center; justify-content: center;
        font-size: 1.4rem; margin-bottom: 12px;
    }
    .btn-skymode { background-color: #075fb8; border: none; color: #fff; padding: 12px; border-radius: 10px; transition: 0.25s; }
    .btn-skymode:hover { background-color: #054a91; color: #fff; }
    .step-badge {
        display: inline-block; font-size: 0.75rem; font-weight: 700;
        color: #15803d; background: #dcfce7; padding: 4px 12px; border-radius: 999px;
    }
    .otp-notice-box {
        background: #f0f9ff; border: 1px dashed #38bdf8; border-radius: 12px; padding: 14px 16px;
    }
    .otp-code-pill {
        font-family: Consolas, monospace; font-size: 1.35rem; font-weight: 700;
        letter-spacing: 5px; color: #0f172a; background: #fff;
        border: 1px solid #bae6fd; border-radius: 8px; padding: 4px 14px;
    }
    .otp-input {
        letter-spacing: 6px; font-weight: 700; font-size: 1.15rem; text-align: center;
    }
</style>

<div class="container">
    <div class="auth-reset-container">
        <div class="card auth-reset-card p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="auth-reset-icon">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <div><span class="step-badge mb-2">Bước 2 / 2</span></div>
                <h3 class="fw-bold mt-2 mb-1">ĐẶT LẠI MẬT KHẨU</h3>
                <p class="text-muted small mb-0">Nhập mã OTP gồm 6 chữ số và tạo mật khẩu mới cho tài khoản của bạn.</p>
            </div>

            <?php if (!empty($info_message)): ?>
                <div class="otp-notice-box mb-3 small">
                    <div class="text-primary fw-semibold">
                        <i class="fa-solid fa-envelope-circle-check me-1"></i><?= $e($info_message) ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger py-2 small">
                    <i class="fa-solid fa-circle-exclamation me-1"></i><?= $e($error) ?>
                </div>
            <?php endif; ?>

            <form action="<?= $e($url('/reset-password')) ?>" method="POST">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Email tài khoản</label>
                    <input
                        type="email"
                        name="email"
                        class="form-control"
                        value="<?= $e($email ?? '') ?>"
                        placeholder="example@gmail.com"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Mã xác nhận OTP (6 chữ số)</label>
                    <input
                        type="text"
                        id="otpInput"
                        name="otp"
                        class="form-control otp-input"
                        inputmode="numeric"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        placeholder="000000"
                        autocomplete="one-time-code"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Mật khẩu mới (tối thiểu 6 ký tự)</label>
                    <div class="input-group">
                        <input
                            type="password"
                            id="newPasswordInput"
                            name="password"
                            class="form-control"
                            minlength="6"
                            placeholder="Nhập mật khẩu mới"
                            required
                        >
                        <button
                            type="button"
                            class="btn btn-outline-secondary"
                            onclick="togglePwd('newPasswordInput', this)"
                            aria-label="Hiện mật khẩu"
                        >
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-bold">Xác nhận mật khẩu mới</label>
                    <div class="input-group">
                        <input
                            type="password"
                            id="confirmPasswordInput"
                            name="password_confirm"
                            class="form-control"
                            minlength="6"
                            placeholder="Nhập lại mật khẩu mới"
                            required
                        >
                        <button
                            type="button"
                            class="btn btn-outline-secondary"
                            onclick="togglePwd('confirmPasswordInput', this)"
                            aria-label="Hiện xác nhận mật khẩu"
                        >
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-skymode w-100 fw-bold mb-3">
                    <i class="fa-solid fa-check-double me-2"></i>XÁC NHẬN ĐẶT LẠI MẬT KHẨU
                </button>

                <div class="d-flex justify-content-between align-items-center small pt-2 border-top">
                    <a href="<?= $e($url('/forgot-password')) ?>" class="text-decoration-none fw-semibold" style="color: #075fb8;">
                        <i class="fa-solid fa-rotate-right me-1"></i>Gửi lại mã mới
                    </a>
                    <a href="<?= $e($url('/login')) ?>" class="text-decoration-none text-muted">
                        Quay lại đăng nhập
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function togglePwd(id, btn) {
    const input = document.getElementById(id);
    if (!input) return;
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    const icon = btn.querySelector('i');
    if (icon) {
        icon.className = isHidden ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
    }
}
</script>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
