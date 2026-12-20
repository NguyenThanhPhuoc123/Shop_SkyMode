<?php
require dirname(__DIR__) . '/layouts/header.php';
use App\Models\Order;

$orderId = (int) ($order['id'] ?? 0);
$amount = (float) ($order['total_amount'] ?? 0);
$method = (string) ($order['payment_method'] ?? 'bank_transfer');
$accent = (string) ($profile['accent'] ?? '#075fb8');
$gatewayName = (string) ($profile['gateway_name'] ?? 'Cổng thanh toán SkyMode');
$provider = (string) ($profile['provider'] ?? 'Thanh toán trực tuyến an toàn');
$requireOtp = !empty($profile['require_otp']);
$addInfo = rawurlencode('SKYMODE DH' . $orderId);
?>

<style>
    body { background: #f3f7fc; }
    .sandbox-shell { max-width: 880px; margin: 0 auto; }
    .sandbox-banner {
        background: linear-gradient(135deg, #0b1727 0%, <?= $e($accent) ?> 100%);
        color: #fff;
        border-radius: 22px 22px 0 0;
        padding: 24px 28px;
    }
    .sandbox-card {
        background: #fff;
        border-radius: 0 0 22px 22px;
        box-shadow: 0 20px 50px rgba(11, 23, 39, 0.08);
        padding: 28px;
    }
    .sandbox-summary-box {
        background: #f6faff;
        border: 1px solid #d7e8f8;
        border-radius: 16px;
        padding: 18px;
    }
    .sandbox-amount {
        font-size: 1.75rem;
        font-weight: 900;
        color: <?= $e($accent) ?>;
    }
    .sandbox-timer {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.15);
        font-weight: 800;
        font-variant-numeric: tabular-nums;
    }
    .channel-pill {
        border: 1.5px solid #d7e8f8;
        border-radius: 12px;
        padding: 10px 16px;
        background: #fff;
        font-weight: 700;
        font-size: 0.92rem;
        cursor: pointer;
        transition: 0.18s ease;
    }
    .channel-pill.active {
        border-color: <?= $e($accent) ?>;
        color: <?= $e($accent) ?>;
        background: #f5faff;
    }
    .btn-sbx-success {
        background: #16a34a;
        color: #fff;
        border: none;
        border-radius: 12px;
        padding: 14px 20px;
        font-weight: 800;
    }
    .btn-sbx-success:hover { background: #15803d; color: #fff; }
    @media (max-width: 575.98px) {
        .sandbox-banner, .sandbox-card { padding: 18px 16px; }
        .sandbox-amount { font-size: 1.45rem; }
    }
</style>

<div class="container my-4 my-md-5">
    <div class="sandbox-shell">
        <div class="sandbox-banner">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h3 class="fw-bold mb-1"><?= $e($gatewayName) ?></h3>
                    <div class="small opacity-75"><?= $e($provider) ?></div>
                </div>
                <span class="sandbox-timer">
                    <i class="fa-regular fa-clock"></i> <span id="sbx-countdown">15:00</span>
                </span>
            </div>
        </div>

        <div class="sandbox-card">
            <?php if ($sandbox_error !== ''): ?>
                <div class="alert alert-danger rounded-4 mb-4">
                    <i class="fa-solid fa-circle-exclamation me-2"></i><?= $e($sandbox_error) ?>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <div class="col-md-5">
                    <div class="sandbox-summary-box h-100">
                        <div class="small text-uppercase fw-bold text-muted mb-2">Thông tin giao dịch</div>
                        <div class="sandbox-amount mb-3"><?= number_format($amount) ?>đ</div>

                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Đơn vị thụ hưởng</span>
                            <strong class="text-dark">SKYMODE FASHION</strong>
                        </div>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Mã đơn hàng</span>
                            <strong class="text-dark">#<?= $orderId ?></strong>
                        </div>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Phương thức</span>
                            <strong class="text-accent text-end"><?= $e(Order::paymentMethodLabel($method)) ?></strong>
                        </div>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Khách hàng</span>
                            <strong class="text-dark text-end"><?= $e((string) ($order['full_name'] ?? '')) ?></strong>
                        </div>
                        <div class="d-flex justify-content-between small">
                            <span class="text-muted">Trạng thái</span>
                            <span class="badge bg-warning-subtle text-warning-emphasis"><?= $e(Order::paymentStatusLabel((string) ($order['payment_status'] ?? 'unpaid'))) ?></span>
                        </div>

                        <hr class="my-3">
                        <div class="small text-muted" style="font-size:0.8rem;line-height:1.5;">
                            <i class="fa-solid fa-lock text-success me-1"></i>
                            Giao dịch được bảo mật mã hóa SSL 256-bit.
                        </div>
                    </div>
                </div>

                <div class="col-md-7">
                    <form id="sandboxForm" method="POST" action="<?= $e($url('/payment/sandbox/confirm')) ?>">
                        <input type="hidden" name="order_id" value="<?= $orderId ?>">
                        <input type="hidden" name="signature" value="<?= $e((string) $signature) ?>">
                        <input type="hidden" name="sandbox_action" id="sandbox-action-input" value="success">
                        <input type="hidden" name="channel" id="sandbox-channel-input" value="<?= $method === 'ewallet' ? 'MOMO' : ($method === 'card' ? 'VNPAY' : 'VIETQR') ?>">

                        <?php if ($method === 'bank_transfer'): ?>
                            <div class="text-center p-3 rounded-4 border bg-light mb-3">
                                <div class="fw-bold text-dark mb-2">Quét mã VietQR bằng ứng dụng Ngân hàng</div>
                                <img
                                    src="https://img.vietqr.io/image/MB-0971186973-compact2.png?amount=<?= (int) round($amount) ?>&addInfo=<?= $addInfo ?>&accountName=SKYMODE%20FASHION"
                                    alt="VietQR SkyMode"
                                    style="width:200px;max-width:100%;border-radius:14px;border:1px solid #d7e8f8;background:#fff;padding:6px;"
                                >
                                <div class="small text-muted mt-2">
                                    Ngân hàng: <strong class="text-dark">MB Bank</strong> • STK: <strong class="text-dark">0971186973</strong>
                                </div>
                                <div class="small text-muted mt-1">
                                    Nội dung chuyển khoản: <strong class="text-accent">SKYMODE DH<?= $orderId ?></strong>
                                </div>
                            </div>

                        <?php elseif ($method === 'ewallet'): ?>
                            <div class="mb-3">
                                <label class="form-label fw-bold small">Chọn ví điện tử</label>
                                <div class="d-flex gap-2 flex-wrap">
                                    <button type="button" class="channel-pill active" onclick="pickChannel(this, 'MOMO')"><i class="fa-solid fa-wallet me-1"></i> Ví MoMo</button>
                                    <button type="button" class="channel-pill" onclick="pickChannel(this, 'ZALOPAY')"><i class="fa-solid fa-mobile-screen-button me-1"></i> ZaloPay</button>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold small">Số điện thoại liên kết ví</label>
                                <input type="text" class="form-control" value="<?= $e((string) ($order['phone'] ?: '0971186973')) ?>" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold small">Mã xác thực OTP</label>
                                <input type="text" name="otp" id="sbx-otp" class="form-control fw-bold" maxlength="6" placeholder="Nhập mã OTP 6 chữ số (<?= $e((string) $demo_otp) ?>)">
                            </div>

                        <?php else: ?>
                            <div class="mb-2">
                                <label class="form-label fw-bold small m-0">Thông tin thẻ thanh toán</label>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-12">
                                    <input type="text" id="sbx-card-no" class="form-control" placeholder="Số thẻ (VD: 9704 1985 2619 1432 198)">
                                </div>
                                <div class="col-7">
                                    <input type="text" id="sbx-card-name" class="form-control" placeholder="Tên chủ thẻ (VD: NGUYEN VAN A)">
                                </div>
                                <div class="col-5">
                                    <input type="text" id="sbx-card-exp" class="form-control" placeholder="MM/YY (07/29)">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold small">Mã xác thực OTP ngân hàng</label>
                                <input type="text" name="otp" id="sbx-otp" class="form-control fw-bold" maxlength="6" placeholder="Nhập mã OTP 6 chữ số (<?= $e((string) $demo_otp) ?>)">
                            </div>
                        <?php endif; ?>

                        <div class="d-grid gap-2 mt-3">
                            <button type="button" class="btn btn-sbx-success" onclick="submitSandbox('success')">
                                <i class="fa-solid fa-circle-check me-2"></i>Xác nhận thanh toán
                            </button>
                            <button type="button" class="btn btn-outline-secondary rounded-3 py-2 fw-bold" onclick="submitSandbox('cancel')">
                                <i class="fa-solid fa-arrow-left me-1"></i>Hủy thanh toán
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const requireOtp = <?= $requireOtp ? 'true' : 'false' ?>;

function pickChannel(btn, code) {
    document.querySelectorAll('.channel-pill').forEach(el => el.classList.remove('active'));
    btn.classList.add('active');
    const input = document.getElementById('sandbox-channel-input');
    if (input) input.value = code;
}

function submitSandbox(action) {
    const form = document.getElementById('sandboxForm');
    const actionInput = document.getElementById('sandbox-action-input');
    if (!form || !actionInput) return;

    if (action === 'success' && requireOtp) {
        const otpEl = document.getElementById('sbx-otp');
        if (otpEl && otpEl.value.trim() === '') {
            Swal.fire({
                icon: 'info',
                title: 'Chưa nhập mã OTP',
                text: 'Vui lòng nhập mã xác thực OTP để hoàn tất thanh toán.',
                confirmButtonColor: '#075fb8'
            });
            return;
        }
    }

    if (action === 'cancel') {
        Swal.fire({
            icon: 'warning',
            title: 'Hủy thanh toán?',
            text: 'Bạn có chắc muốn hủy giao dịch này không?',
            showCancelButton: true,
            confirmButtonText: 'Đồng ý hủy',
            cancelButtonText: 'Tiếp tục thanh toán',
            confirmButtonColor: '#dc2626'
        }).then(res => {
            if (res.isConfirmed) {
                actionInput.value = 'cancel';
                form.submit();
            }
        });
        return;
    }

    actionInput.value = action;
    form.submit();
}

(function initSandboxTimer() {
    let remaining = 15 * 60;
    const el = document.getElementById('sbx-countdown');
    if (!el) return;
    setInterval(() => {
        if (remaining <= 0) return;
        remaining--;
        const m = String(Math.floor(remaining / 60)).padStart(2, '0');
        const s = String(remaining % 60).padStart(2, '0');
        el.textContent = m + ':' + s;
    }, 1000);
})();
</script>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
