<?php
require dirname(__DIR__) . '/layouts/header.php';
$orderId = (int) ($order['id'] ?? 0);
$amount = (float) ($order['total_amount'] ?? 0);
$isConfigured = !empty($bank_info['configured']);
$remaining = max(0, (int) ($remaining_seconds ?? 900));
$isCancelled = ((string) ($order['status'] ?? '')) === 'cancelled' || ((string) ($order['payment_status'] ?? '')) === 'expired';
?>

<style>
    .vietqr-gate-card {
        background: #fff;
        border: 1px solid #d7e8f8;
        border-radius: 26px;
        box-shadow: 0 22px 54px rgba(7, 95, 184, 0.08);
        overflow: hidden;
    }
    .vietqr-gate-head {
        background: linear-gradient(135deg, #075fb8 0%, #0ea5e9 100%);
        color: #fff;
        padding: 24px 28px;
    }
    .vietqr-code-frame {
        background: #f5fbff;
        border: 2px dashed #93c5fd;
        border-radius: 22px;
        padding: 18px;
        display: inline-block;
    }
    .vietqr-code-frame img {
        width: 245px;
        max-width: 100%;
        border-radius: 14px;
        background: #fff;
        padding: 8px;
        box-shadow: 0 10px 26px rgba(15, 23, 42, 0.08);
    }
    .bank-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 12px 14px;
        border-radius: 14px;
        background: #f8fbff;
        border: 1px solid #e2eefb;
        margin-bottom: 10px;
    }
    .pulse-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #075fb8;
        display: inline-block;
        animation: pulseRing 1.4s infinite ease-in-out;
    }
    @keyframes pulseRing {
        0% { transform: scale(0.9); box-shadow: 0 0 0 0 rgba(7, 95, 184, 0.65); }
        70% { transform: scale(1.1); box-shadow: 0 0 0 10px rgba(7, 95, 184, 0); }
        100% { transform: scale(0.9); box-shadow: 0 0 0 0 rgba(7, 95, 184, 0); }
    }
    @media (max-width: 575.98px) {
        .vietqr-gate-head { padding: 18px 16px; }
        .vietqr-code-frame { padding: 12px; }
        .vietqr-code-frame img { width: 215px; }
        .bank-row { flex-wrap: wrap; }
    }
</style>

<div class="container my-4 my-md-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="vietqr-gate-card">
                <div class="vietqr-gate-head d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <div class="small text-uppercase fw-bold opacity-75 mb-1">
                            <i class="fa-solid fa-shield-halved me-1"></i>Cổng thanh toán VietQR xác thực tự động (SePay)
                        </div>
                        <h3 class="fw-bold m-0">Quét mã để hoàn tất đơn hàng #<?= $orderId ?></h3>
                    </div>
                    <div class="bg-white text-dark rounded-4 px-3 py-2 text-center shadow-sm" style="min-width: 138px;">
                        <div class="small text-muted" style="font-size: 0.72rem;">Thời gian còn lại</div>
                        <div class="fs-4 fw-bold text-danger" id="vietqr-countdown">--:--</div>
                    </div>
                </div>

                <div class="p-3 p-md-4">
                    <?php if ($isCancelled): ?>
                        <div class="alert alert-danger rounded-4 mb-4">
                            <i class="fa-solid fa-circle-xmark me-2"></i>
                            Đơn hàng #<?= $orderId ?> đã bị hủy hoặc hết hạn thanh toán VietQR. Vui lòng đặt lại đơn mới.
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="<?= $e($url('/products')) ?>" class="btn btn-main px-4 py-2">Tiếp tục mua sắm</a>
                            <a href="<?= $e($url('/my-orders')) ?>" class="btn btn-outline-dark px-4 py-2">Xem đơn hàng của tôi</a>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning rounded-4 mb-4 border-0" style="background:#fff7ed;color:#9a3412;">
                            <i class="fa-solid fa-triangle-exclamation me-2"></i>
                            <strong>Đơn hàng chưa thanh toán:</strong> Bạn bắt buộc quét mã VietQR và chuyển khoản <strong>đúng số tiền</strong> cùng <strong>đúng nội dung chuyển khoản</strong> bên dưới. Hệ thống chỉ xác nhận thanh toán thành công khi ngân hàng báo tiền đã vào tài khoản.
                        </div>

                        <?php if (!$isConfigured): ?>
                        <div class="alert alert-danger rounded-4 mb-4">
                            <i class="fa-solid fa-key me-2"></i>
                            <strong>Chưa kết nối SePay API Token:</strong> Quản trị viên cần thêm <code>SEPAY_API_TOKEN</code> (lấy miễn phí tại <strong>my.sepay.vn → API Access</strong>) vào tệp <code>.env</code> để kích hoạt xác thực giao dịch ngân hàng tự động.
                        </div>
                        <?php endif; ?>

                        <div class="row g-4 align-items-center">
                            <div class="col-md-5 text-center">
                                <div class="vietqr-code-frame">
                                    <img src="<?= $e($qr_url) ?>" alt="Mã VietQR đơn hàng #<?= $orderId ?>">
                                    <div class="small fw-bold text-accent mt-2">
                                        <i class="fa-solid fa-qrcode me-1"></i>Quét bằng App Ngân hàng / MoMo / ZaloPay
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-7">
                                <h6 class="fw-bold text-uppercase text-muted small mb-3">Thông tin chuyển khoản chính xác</h6>

                                <div class="bank-row">
                                    <div>
                                        <div class="small text-muted">Ngân hàng</div>
                                        <div class="fw-bold text-dark"><?= $e($bank_info['bank_code']) ?> Bank (Quân Đội)</div>
                                    </div>
                                    <span class="badge bg-light text-accent">NAPAS 24/7</span>
                                </div>

                                <div class="bank-row">
                                    <div>
                                        <div class="small text-muted">Số tài khoản</div>
                                        <div class="fw-bold fs-5 text-accent"><?= $e($bank_info['account_number']) ?></div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-3 fw-bold" onclick="copyText('<?= $e($bank_info['account_number']) ?>', 'số tài khoản')">
                                        <i class="fa-regular fa-copy me-1"></i>Sao chép
                                    </button>
                                </div>

                                <div class="bank-row">
                                    <div>
                                        <div class="small text-muted">Chủ tài khoản</div>
                                        <div class="fw-bold text-dark"><?= $e($bank_info['account_name']) ?></div>
                                    </div>
                                </div>

                                <div class="bank-row">
                                    <div>
                                        <div class="small text-muted">Số tiền cần chuyển</div>
                                        <div class="fw-bold fs-5 text-danger"><?= number_format($amount) ?> VNĐ</div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-3 fw-bold" onclick="copyText('<?= (int) round($amount) ?>', 'số tiền')">
                                        <i class="fa-regular fa-copy me-1"></i>Sao chép
                                    </button>
                                </div>

                                <div class="bank-row" style="background:#eff6ff;border-color:#93c5fd;">
                                    <div>
                                        <div class="small text-muted">Nội dung chuyển khoản (Bắt buộc giữ nguyên)</div>
                                        <div class="fw-bold fs-5 text-accent"><?= $e($payment_ref) ?></div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-main rounded-3 fw-bold" onclick="copyText('<?= $e($payment_ref) ?>', 'nội dung chuyển khoản')">
                                        <i class="fa-regular fa-copy me-1"></i>Sao chép
                                    </button>
                                </div>

                                <div id="vietqr-status-box" class="d-flex align-items-center gap-2 p-3 rounded-4 mt-3" style="background:#f8fafc;border:1px solid #e2e8f0;">
                                    <span class="pulse-dot" id="vietqr-pulse"></span>
                                    <span class="small fw-semibold text-dark" id="vietqr-status-text">
                                        Đang tự động kiểm tra giao dịch ngân hàng mỗi 4 giây...
                                    </span>
                                </div>

                                <div class="d-flex flex-wrap gap-2 mt-3">
                                    <button type="button" id="btn-check-now" class="btn btn-main flex-grow-1 py-2 fw-bold" onclick="checkPaymentNow(true)">
                                        <i class="fa-solid fa-rotate me-2"></i>Tôi đã chuyển khoản — Kiểm tra ngay
                                    </button>
                                    <button type="button" class="btn btn-outline-danger py-2 px-3 fw-bold" onclick="cancelUnpaidOrder()">
                                        <i class="fa-solid fa-xmark me-1"></i>Hủy đơn
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (!$isCancelled): ?>
<script>
const vietqrStatusUrl = <?= json_encode($url('/api/payment/vietqr-status?order_id=' . $orderId)) ?>;
const orderCancelUrl = <?= json_encode($url('/orders/cancel?cancel=' . $orderId)) ?>;
let remainingSec = <?= $remaining ?>;
let isPaidOrDone = false;
let isChecking = false;

function copyText(text, label) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text);
    }
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: 'Đã sao chép ' + label,
        showConfirmButton: false,
        timer: 1400,
        iconColor: '#075fb8'
    });
}

function renderCountdown() {
    const el = document.getElementById('vietqr-countdown');
    if (!el) return;
    const mins = Math.floor(Math.max(0, remainingSec) / 60);
    const secs = Math.max(0, remainingSec) % 60;
    el.innerText = String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
}

function setStatusUI(text, type) {
    const box = document.getElementById('vietqr-status-box');
    const txt = document.getElementById('vietqr-status-text');
    const dot = document.getElementById('vietqr-pulse');
    if (!box || !txt) return;
    txt.innerText = text;
    if (type === 'paid') {
        box.style.background = '#ecfdf3';
        box.style.borderColor = '#abefc6';
        txt.style.color = '#067647';
        if (dot) dot.style.background = '#16a34a';
    } else if (type === 'error') {
        box.style.background = '#fef2f2';
        box.style.borderColor = '#fecaca';
        txt.style.color = '#b91c1c';
        if (dot) dot.style.background = '#dc2626';
    }
}

function checkPaymentNow(manual) {
    if (isPaidOrDone || isChecking) return;
    isChecking = true;
    const btn = document.getElementById('btn-check-now');
    if (manual && btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i>Đang đối soát ngân hàng...';
    }

    const url = manual ? vietqrStatusUrl + '&force=1' : vietqrStatusUrl;
    fetch(url, { cache: 'no-store' })
        .then(res => res.json())
        .then(data => {
            if (typeof data.remaining_seconds === 'number') {
                remainingSec = data.remaining_seconds;
                renderCountdown();
            }

            if (data.status === 'paid') {
                isPaidOrDone = true;
                setStatusUI('Thanh toán thành công! Đang chuyển tới trang xác nhận đơn hàng...', 'paid');
                Swal.fire({
                    icon: 'success',
                    title: 'Đã nhận thanh toán!',
                    text: 'Ngân hàng đã xác nhận giao dịch chuyển khoản thành công.',
                    timer: 1800,
                    showConfirmButton: false
                }).then(() => {
                    window.location.href = data.redirect_url || <?= json_encode($url('/order-success?order_id=' . $orderId)) ?>;
                });
                return;
            }

            if (data.status === 'expired') {
                isPaidOrDone = true;
                setStatusUI(data.message || 'Mã QR đã hết hạn thanh toán.', 'error');
                Swal.fire({
                    icon: 'warning',
                    title: 'Hết thời gian thanh toán',
                    text: data.message || 'Đơn hàng chưa thanh toán đã tự động hủy và hoàn lại tồn kho.',
                    confirmButtonColor: '#075fb8'
                }).then(() => location.reload());
                return;
            }

            if (data.status === 'unconfigured') {
                setStatusUI(data.message, 'error');
                if (manual) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Chưa cấu hình SePay',
                        text: data.message,
                        confirmButtonColor: '#075fb8'
                    });
                }
                return;
            }

            setStatusUI(data.warning || data.message || 'Đang chờ ngân hàng báo tiền vào...', 'pending');
            if (manual) {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'info',
                    title: 'Chưa thấy giao dịch mới — nếu vừa chuyển hãy đợi vài giây',
                    showConfirmButton: false,
                    timer: 2600
                });
            }
        })
        .catch(() => {
            setStatusUI('Đang kết nối lại hệ thống kiểm tra giao dịch...', 'pending');
        })
        .finally(() => {
            isChecking = false;
            if (manual && btn && !isPaidOrDone) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-rotate me-2"></i>Tôi đã chuyển khoản — Kiểm tra ngay';
            }
        });
}

function cancelUnpaidOrder() {
    Swal.fire({
        title: 'Hủy giao dịch VietQR?',
        text: 'Đơn hàng chưa thanh toán sẽ bị hủy và hoàn lại sản phẩm về kho.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Đồng ý hủy',
        cancelButtonText: 'Tiếp tục quét mã'
    }).then(r => {
        if (r.isConfirmed) window.location.href = orderCancelUrl;
    });
}

renderCountdown();
setInterval(() => {
    if (isPaidOrDone) return;
    if (remainingSec > 0) {
        remainingSec--;
        renderCountdown();
        if (remainingSec === 0) checkPaymentNow(true);
    }
}, 1000);

setInterval(() => checkPaymentNow(false), 4000);
checkPaymentNow(false);
</script>
<?php endif; ?>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
