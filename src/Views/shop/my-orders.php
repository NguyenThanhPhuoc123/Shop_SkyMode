<?php require dirname(__DIR__) . '/layouts/header.php'; ?>

<style>
    .page-title { font-weight: 800; letter-spacing: -1px; color: var(--text); margin-bottom: 34px; }
</style>

<div class="container my-5 pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <h1 class="page-title text-center">Đơn hàng <span style="color: var(--accent);">của bạn</span></h1>

            <?php if (!empty($flash_info)): ?>
                <div class="alert alert-info rounded-4 mb-4"><i class="fa-solid fa-circle-info me-2"></i><?= $e($flash_info) ?></div>
            <?php endif; ?>
            <?php if (!empty($flash_error)): ?>
                <div class="alert alert-danger rounded-4 mb-4"><i class="fa-solid fa-circle-exclamation me-2"></i><?= $e($flash_error) ?></div>
            <?php endif; ?>

            <?php foreach ($orders as $o):
                $p = 0; $txt = ''; $st_class = '';
                if ($o['status'] === 'pending') { $p = 15; $txt = 'Chờ duyệt'; $st_class = 'st-pending'; }
                elseif ($o['status'] === 'processing') { $p = 45; $txt = 'Xử lý'; $st_class = 'st-processing'; }
                elseif ($o['status'] === 'shipped') { $p = 75; $txt = 'Đang giao'; $st_class = 'st-shipped'; }
                elseif ($o['status'] === 'completed') { $p = 100; $txt = 'Hoàn thành'; $st_class = 'st-completed'; }
                elseif ($o['status'] === 'cancelled') { $p = 0; $txt = 'Đã hủy'; $st_class = 'st-cancelled'; }
            ?>
            <div class="order-item mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                    <div class="d-flex align-items-center gap-2 gap-sm-3 flex-wrap">
                        <div class="bg-dark text-white rounded-4 px-3 py-2 fw-bold">#<?= (int) $o['id'] ?></div>
                        <span class="status-pill <?= $st_class ?>"><?= $e($txt) ?></span>
                        <span class="badge bg-light text-accent"><i class="fa-regular fa-credit-card me-1"></i><?= $e(\App\Models\Order::paymentMethodLabel($o['payment_method'] ?? 'cod')) ?></span>
                        <?php
                            $payStatus = (string) ($o['payment_status'] ?? 'unpaid');
                            $payBadge = $payStatus === 'paid' ? 'bg-success text-white' : ($payStatus === 'failed' ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning-emphasis');
                        ?>
                        <span class="badge <?= $payBadge ?>"><?= $e(\App\Models\Order::paymentStatusLabel($payStatus)) ?></span>
                        <?php if (!empty($o['payment_transaction_id'])): ?>
                            <code class="small text-muted"><?= $e((string) $o['payment_transaction_id']) ?></code>
                        <?php endif; ?>
                    </div>
                    <div class="text-sm-end">
                        <small class="text-muted d-block mb-1">
                            Tổng cộng<?php if (!empty($o['coupon_code'])): ?> <span class="badge bg-light text-success ms-1"><i class="fa-solid fa-ticket me-1"></i><?= $e($o['coupon_code']) ?> (-<?= number_format((float) ($o['discount_amount'] ?? 0)) ?>đ)</span><?php endif; ?>
                        </small>
                        <h4 class="fw-bold m-0" style="color: var(--accent);"><?= number_format((float) $o['total_amount']) ?> VNĐ</h4>
                    </div>
                </div>

                <?php if ($o['status'] !== 'cancelled'): ?>
                <div class="tracking-line">
                    <div class="tracking-fill" style="width: <?= $p ?>%;">
                        <div class="truck-marker"><i class="fa-solid fa-truck-fast"></i></div>
                    </div>
                    <div class="point-dot dot-active" style="left: 0;">ĐẶT HÀNG</div>
                    <div class="point-dot <?= $p >= 45 ? 'dot-active' : '' ?>" style="left: 45%;">XỬ LÝ</div>
                    <div class="point-dot <?= $p >= 75 ? 'dot-active' : '' ?>" style="left: 75%;">GIAO HÀNG</div>
                    <div class="point-dot <?= $p === 100 ? 'dot-active' : '' ?>" style="left: 100%;">THÀNH CÔNG</div>
                </div>
                <?php endif; ?>

                <div class="d-flex justify-content-between align-items-center mt-5 pt-3 border-top border-light">
                    <small class="text-muted italic">Ngày đặt: <?= date('H:i, d/m/Y', strtotime((string) $o['created_at'])) ?></small>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <?php if ($o['status'] === 'pending' && \App\Models\Order::isOnlinePaymentMethod($o['payment_method'] ?? 'cod') && ($o['payment_status'] ?? 'unpaid') !== 'paid'): ?>
                        <a href="<?= $e($url('/payment/sandbox?order_id=' . (int) $o['id'])) ?>" class="btn btn-sm btn-main rounded-pill px-3 fw-bold">
                            <i class="fa-regular fa-credit-card me-1"></i>Thanh toán ngay
                        </a>
                        <?php endif; ?>
                        <button class="btn-circle text-primary" onclick="viewDetail(<?= (int) $o['id'] ?>)"><i class="fa-solid fa-expand"></i></button>
                        <?php if ($o['status'] === 'pending'): ?>
                        <button class="btn-circle text-danger" onclick="cancelOrder(<?= (int) $o['id'] ?>)"><i class="fa-solid fa-trash-can"></i></button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

            <?php if ($total_pages > 1): ?>
            <nav class="mt-5">
                <ul class="pagination justify-content-center">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?= $i === (int) $page ? 'active' : '' ?>"><a class="page-link shadow-sm" href="<?= $e($url('/my-orders?page=' . $i)) ?>"><?= $i ?></a></li>
                    <?php endfor; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
const orderDetailBase = <?= json_encode($url('/api/orders/detail?id=')) ?>;
const orderCancelBase = <?= json_encode($url('/orders/cancel?cancel=')) ?>;
const uploadsPrefix = <?= json_encode($baseUrl . '/uploads/') ?>;

function viewDetail(id) {
    fetch(orderDetailBase + id)
    .then(res => res.json())
    .then(data => {
        let html = '<div class="px-2">';
        data.forEach(item => {
            const variant = [item.selected_size ? 'Size ' + item.selected_size : '', item.selected_color || ''].filter(Boolean).join(' • ');
            html += `
            <div class="d-flex align-items-center mb-4 pb-4 border-bottom border-light">
                <img src="${uploadsPrefix}${encodeURIComponent(item.image)}" style="width: 70px; height: 70px; object-fit: cover; border-radius: 20px;" class="me-3 shadow-sm">
                <div class="flex-grow-1 text-start">
                    <h6 class="fw-bold m-0" style="font-size: 0.9rem;">${item.name}</h6>
                    ${variant ? `<div class="small text-accent fw-bold">${variant}</div>` : ''}
                    <small class="text-muted">Số lượng: ${item.quantity} × ${new Intl.NumberFormat().format(item.price)}đ</small>
                </div>
                <div class="fw-bold" style="color: var(--accent);">${new Intl.NumberFormat().format(item.price * item.quantity)}đ</div>
            </div>`;
        });
        html += '</div>';
        Swal.fire({
            title: '<span class="fw-bold">CHI TIẾT ĐƠN HÀNG</span>',
            html: html,
            showConfirmButton: false,
            showCloseButton: true,
            width: Math.min(500, window.innerWidth - 24) + 'px',
            background: '#fff',
            borderRadius: '40px',
            customClass: { popup: 'p-4 shadow-lg' }
        });
    });
}

function cancelOrder(id) {
    Swal.fire({
        title: 'Bạn muốn hủy đơn?',
        text: "Hành động này sẽ không thể khôi phục.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#eee',
        confirmButtonText: 'Đồng ý hủy',
        cancelButtonText: '<span style="color:#000">Quay lại</span>',
        borderRadius: '30px'
    }).then((result) => { if (result.isConfirmed) window.location.href = orderCancelBase + id; });
}
</script>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
