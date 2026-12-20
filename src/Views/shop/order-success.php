<?php
require dirname(__DIR__) . '/layouts/header.php';
use App\Models\Order;
?>

<div class="container my-5 py-5 text-center">
    <div class="row justify-content-center">
        <div class="col-md-7">
            <div class="p-5 bg-white rounded-5 shadow-lg">
                <div class="mb-4">
                    <div class="display-1 text-success"><i class="fa-solid fa-circle-check"></i></div>
                </div>
                <h2 class="fw-bold mb-2">Đặt hàng thành công!</h2>
                <p class="text-muted mb-4">Cảm ơn bạn đã tin tưởng SkyMode. Đơn hàng của bạn đang được chúng tôi chuẩn bị và sẽ sớm gửi đến bạn.</p>

                <?php if (!empty($last_order)): ?>
                <div class="p-3 rounded-4 mb-4 text-start" style="background:#f5fbff;border:1px solid #d7e8f8;">
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">Mã đơn hàng:</span>
                        <strong>#<?= (int) ($last_order['order_id'] ?? 0) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">Phương thức thanh toán:</span>
                        <strong class="text-accent"><?= $e(Order::paymentMethodLabel((string) ($last_order['payment_method'] ?? 'cod'))) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between small">
                        <span class="text-muted">Tổng thanh toán:</span>
                        <strong class="text-dark"><?= number_format((float) ($last_order['total_amount'] ?? 0)) ?>đ</strong>
                    </div>

                    <?php if (($last_order['payment_method'] ?? '') === 'bank_transfer' && ($last_order['payment_status'] ?? '') === 'paid'): ?>
                    <div class="mt-3 pt-3 border-top">
                        <div class="d-flex align-items-center justify-content-between small mb-1">
                            <span class="text-muted">Trạng thái thanh toán:</span>
                            <span class="badge bg-success"><i class="fa-solid fa-check-double me-1"></i>Đã thanh toán thực tế (SePay VietQR)</span>
                        </div>
                        <?php if (!empty($last_order['payment_ref'])): ?>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">Nội dung đối soát:</span>
                            <strong class="text-accent"><?= $e((string) $last_order['payment_ref']) ?></strong>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($last_order['payment_tx_id'])): ?>
                        <div class="d-flex justify-content-between small">
                            <span class="text-muted">Mã giao dịch ngân hàng:</span>
                            <strong><?= $e((string) $last_order['payment_tx_id']) ?></strong>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="d-grid gap-3">
                    <a href="<?= $e($url('/my-orders')) ?>" class="btn btn-dark py-3 rounded-4 fw-bold">THEO DÕI ĐƠN HÀNG</a>
                    <a href="<?= $e($url('/')) ?>" class="btn btn-outline-dark py-3 rounded-4 fw-bold">QUAY LẠI TRANG CHỦ</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
<script>
    const duration = 4 * 1000;
    const animationEnd = Date.now() + duration;
    const defaults = { startVelocity: 30, spread: 360, ticks: 60, zIndex: 0 };
    function randomInRange(min, max) { return Math.random() * (max - min) + min; }

    const interval = setInterval(function() {
      const timeLeft = animationEnd - Date.now();
      if (timeLeft <= 0) return clearInterval(interval);
      const particleCount = 45 * (timeLeft / duration);
      confetti({ ...defaults, particleCount, origin: { x: randomInRange(0.1, 0.3), y: Math.random() - 0.2 } });
      confetti({ ...defaults, particleCount, origin: { x: randomInRange(0.7, 0.9), y: Math.random() - 0.2 } });
    }, 250);

    Swal.fire({
        title: 'Thành công!',
        text: 'Đơn hàng đã được ghi nhận vào hệ thống.',
        icon: 'success',
        timer: 2600,
        showConfirmButton: false,
        borderRadius: '20px'
    });
</script>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
