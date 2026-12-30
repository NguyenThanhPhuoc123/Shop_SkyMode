<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hệ thống quản trị đơn hàng | SkyMode</title>
    <link rel="icon" type="image/jpeg" href="<?= $e($uploadUrl('logo.jpg')) ?>?v=20261122">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .st-pending { background: #fff4e5; color: #ff9800; }
        .st-processing { background: #e3f2fd; color: #2196f3; }
        .st-shipped { background: #f3e5f5; color: #9c27b0; }
        .st-completed { background: #e8f5e9; color: #4caf50; }
        .st-cancelled { background: #ffebee; color: #f44336; }
        .customer-box { display: flex; align-items: center; gap: 15px; }
    </style>
    <link rel="stylesheet" href="<?= $e($asset('css/admin-refresh.css?v=20261230avatar1')) ?>">
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <main class="col-md-9 col-lg-10 ms-sm-auto main-content">
            <div class="dashboard-header d-flex justify-content-between align-items-end">
                <div>
                    <h1 class="page-title">Quản lý <span style="color: var(--accent);">Đơn hàng</span></h1>
                    <p class="text-muted m-0">Theo dõi và vận hành các yêu cầu từ khách hàng 2026</p>
                </div>
                <div class="filter-box">
                    <select class="form-select status-select shadow-sm px-4 py-2" data-base-url="<?= $e($url('/admin/orders?status=')) ?>" onchange="location.href=this.dataset.baseUrl + encodeURIComponent(this.value)">
                        <option value="">Tất cả trạng thái</option>
                        <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Chờ xác nhận</option>
                        <option value="processing" <?= $status_filter === 'processing' ? 'selected' : '' ?>>Đang xử lý</option>
                        <option value="shipped" <?= $status_filter === 'shipped' ? 'selected' : '' ?>>Đang giao hàng</option>
                        <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Đã hoàn thành</option>
                        <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Đã hủy đơn</option>
                    </select>
                </div>
            </div>

            <div class="glass-card">
                <div class="table-responsive">
                    <table class="table align-middle m-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Mã đơn</th>
                                <th>Khách hàng</th>
                                <th>Giá trị</th>
                                <th>Thời gian</th>
                                <th>Trạng thái</th>
                                <th class="text-end pe-4">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $o): ?>
                            <tr>
                                <td class="ps-4 fw-bold"><?= (int) $o['id'] ?></td>
                                <td>
                                    <div class="customer-box">
                                        <?php if ($hasAvatar($o['customer_avatar'] ?? null)): ?>
                                            <img src="<?= $e($uploadUrl($o['customer_avatar'])) ?>" class="cust-avatar" alt="Avatar">
                                        <?php else: ?>
                                            <span class="cust-avatar user-avatar-fallback" aria-label="Avatar"><i class="fa-solid fa-user"></i></span>
                                        <?php endif; ?>
                                        <div>
                                            <div class="fw-bold"><?= $e($o['customer_name'] ?? $o['full_name']) ?></div>
                                            <div class="small text-muted"><?= $e($o['phone']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <h6 class="fw-bold text-dark m-0"><?= number_format((float) $o['total_amount']) ?>đ</h6>
                                    <div class="small text-muted"><?= $e(\App\Models\Order::paymentMethodLabel($o['payment_method'] ?? 'cod')) ?></div>
                                    <?php
                                        $pSt = (string) ($o['payment_status'] ?? 'unpaid');
                                        $pCls = $pSt === 'paid' ? 'bg-success' : ($pSt === 'failed' ? 'bg-danger' : 'bg-warning text-dark');
                                    ?>
                                    <div class="mt-1">
                                        <span class="badge <?= $pCls ?>" style="font-size:0.72rem;"><?= $e(\App\Models\Order::paymentStatusLabel($pSt)) ?></span>
                                        <?php if (!empty($o['payment_transaction_id'])): ?>
                                            <code class="small ms-1"><?= $e((string) $o['payment_transaction_id']) ?></code>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($o['coupon_code'])): ?>
                                        <small class="text-success fw-bold"><i class="fa-solid fa-ticket me-1"></i><?= $e($o['coupon_code']) ?> (-<?= number_format((float) ($o['discount_amount'] ?? 0)) ?>đ)</small>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted"><?= date('H:i - d/m/Y', strtotime((string) $o['created_at'])) ?></td>
                                <td><span class="badge-status st-<?= $e($o['status']) ?>"><?= $e($o['status']) ?></span></td>
                                <td class="text-end pe-4">
                                    <button class="action-circle me-2" onclick="showOrder(<?= (int) $o['id'] ?>)">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                    <button class="action-circle me-2" data-print-url="<?= $e($url('/admin/orders/print?id=' . (int) $o['id'])) ?>" onclick="window.open(this.dataset.printUrl)">
                                        <i class="fa-solid fa-print"></i>
                                    </button>
                                    <select class="status-select" onchange="updateStatus(<?= (int) $o['id'] ?>, this.value)">
                                        <option value="pending" <?= $o['status'] === 'pending' ? 'selected' : '' ?>>Chờ duyệt</option>
                                        <option value="processing" <?= $o['status'] === 'processing' ? 'selected' : '' ?>>Xử lý</option>
                                        <option value="shipped" <?= $o['status'] === 'shipped' ? 'selected' : '' ?>>Giao hàng</option>
                                        <option value="completed" <?= $o['status'] === 'completed' ? 'selected' : '' ?>>Thành công</option>
                                        <option value="cancelled" <?= $o['status'] === 'cancelled' ? 'selected' : '' ?>>Hủy bỏ</option>
                                    </select>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if ($total_pages > 1): ?>
            <nav class="mt-5">
                <ul class="pagination justify-content-center">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= $i === (int) $page ? 'active' : '' ?>">
                        <a class="page-link shadow-sm" href="<?= $e($url('/admin/orders?page=' . $i . '&status=' . urlencode((string) $status_filter))) ?>"><?= $i ?></a>
                    </li>
                    <?php endfor; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </main>
    </div>
</div>

<div class="modal fade" id="orderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow-lg p-3">
            <div class="modal-header border-0 pb-0">
                <h4 class="fw-bold" id="orderCode">Chi tiết đơn hàng</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <p class="small text-muted mb-1">Địa chỉ nhận hàng:</p>
                        <div class="p-3 bg-light rounded-4 fw-bold" id="orderAddress"></div>
                    </div>
                    <div class="col-md-6">
                        <p class="small text-muted mb-1">Ghi chú từ khách:</p>
                        <div class="p-3 bg-light rounded-4 italic" id="orderNote"></div>
                    </div>
                </div>
                <div class="item-scroll" id="orderItems"></div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const orderAjaxUrl = <?= json_encode($url('/admin/orders/ajax')) ?>;
const uploadsPrefix = <?= json_encode($baseUrl . '/uploads/') ?>;

function showOrder(id) {
    fetch(orderAjaxUrl + '?action=get_detail&id=' + id)
    .then(res => res.json())
    .then(data => {
        document.getElementById('orderCode').innerText = 'Hóa đơn #' + id;
        document.getElementById('orderAddress').innerText = data.order.address;
        document.getElementById('orderNote').innerText = data.order.note || 'Không có ghi chú';
        let h = '';
        data.items.forEach(i => {
            const variant = [i.selected_size ? 'Size ' + i.selected_size : '', i.selected_color || ''].filter(Boolean).join(' • ');
            h += `
            <div class="d-flex align-items-center mb-3 p-3 bg-white border rounded-4">
                <img src="${uploadsPrefix}${encodeURIComponent(i.image)}" style="width: 70px; height: 70px; object-fit: cover; border-radius: 15px;" class="me-3">
                <div class="flex-grow-1">
                    <div class="fw-bold">${i.name}</div>
                    ${variant ? `<div class="small text-accent fw-bold">${variant}</div>` : ''}
                    <div class="text-muted small">Số lượng: ${i.quantity} x ${new Intl.NumberFormat().format(i.price)}đ</div>
                </div>
                <div class="fw-bold text-accent">${new Intl.NumberFormat().format(i.price * i.quantity)}đ</div>
            </div>`;
        });
        document.getElementById('orderItems').innerHTML = h;
        new bootstrap.Modal(document.getElementById('orderModal')).show();
    });
}

function updateStatus(id, status) {
    const d = new URLSearchParams();
    d.append('id', id);
    d.append('status', status);
    fetch(orderAjaxUrl + '?action=update_status', { method: 'POST', body: d })
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success') {
            Swal.fire({ icon: 'success', title: 'Cập nhật thành công', showConfirmButton: false, timer: 1000 }).then(() => location.reload());
        }
    });
}
</script>
</body>
</html>
