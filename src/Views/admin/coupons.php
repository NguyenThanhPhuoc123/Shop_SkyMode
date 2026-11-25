<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý mã giảm giá | SkyMode Admin</title>
    <link rel="icon" type="image/jpeg" href="<?= $e($uploadUrl('logo.jpg')) ?>?v=20261122">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="<?= $e($asset('css/admin-refresh.css?v=20260706fashion1')) ?>">
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <main class="col-md-9 col-lg-10 ms-sm-auto px-md-4 pt-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="fw-bold">Mã giảm giá / Voucher</h3>
                <div class="d-flex gap-3">
                    <form action="<?= $e($url('/admin/coupons')) ?>" method="GET">
                        <input type="text" name="search" class="form-control rounded-pill px-4 shadow-sm" placeholder="Tìm mã voucher..." value="<?= $e($search) ?>">
                    </form>
                    <button class="btn btn-add shadow-sm" data-bs-toggle="modal" data-bs-target="#couponModal" onclick="resetForm()">
                        <i class="fa fa-plus-circle me-2"></i> Tạo mã mới
                    </button>
                </div>
            </div>

            <div class="card main-card p-3">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Mã</th>
                                <th>Mức giảm</th>
                                <th>Đơn tối thiểu</th>
                                <th>Lượt dùng</th>
                                <th>Hạn sử dụng</th>
                                <th>Trạng thái</th>
                                <th class="text-end">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($coupons as $cp): ?>
                            <tr>
                                <td><span class="badge bg-light text-dark fw-bold"><?= $e($cp['code']) ?></span></td>
                                <td class="fw-bold text-primary">
                                    <?= $cp['discount_type'] === 'percent' ? rtrim(rtrim(number_format((float) $cp['discount_value'], 2), '0'), '.') . '%' : number_format((float) $cp['discount_value']) . 'đ' ?>
                                </td>
                                <td><?= number_format((float) $cp['min_order_amount']) ?>đ</td>
                                <td><?= (int) $cp['used_count'] ?><?= $cp['max_uses'] !== null ? ' / ' . (int) $cp['max_uses'] : ' / ∞' ?></td>
                                <td class="small text-muted"><?= !empty($cp['expires_at']) ? date('d/m/Y H:i', strtotime((string) $cp['expires_at'])) : 'Không giới hạn' ?></td>
                                <td>
                                    <?php if (!empty($cp['is_active'])): ?>
                                        <span class="badge rounded-pill" style="background:#ecfdf3;color:#079455;">Đang bật</span>
                                    <?php else: ?>
                                        <span class="badge rounded-pill" style="background:#fff1f3;color:#d92d20;">Tạm tắt</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-light rounded-3 me-1" onclick='editCoupon(<?= json_encode($cp, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                        <i class="fa fa-pencil text-primary"></i>
                                    </button>
                                    <button class="btn btn-sm btn-light rounded-3" onclick="confirmDelete(<?= (int) $cp['id'] ?>)">
                                        <i class="fa fa-trash-alt text-danger"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<div class="modal fade" id="couponModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 26px;">
            <div class="modal-header border-0 px-4 pt-4">
                <h5 class="fw-bold" id="modalTitle">Tạo mã giảm giá</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="couponForm" action="<?= $e($url('/admin/coupons/save')) ?>" method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="id" id="coupon_id">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="small fw-bold mb-1">Mã Voucher</label>
                            <input type="text" name="code" id="code" class="form-control text-uppercase" placeholder="VD: SKYMODE15" required>
                        </div>
                        <div class="col-md-6">
                            <label class="small fw-bold mb-1">Loại giảm giá</label>
                            <select name="discount_type" id="discount_type" class="form-select">
                                <option value="percent">Theo phần trăm (%)</option>
                                <option value="fixed">Số tiền cố định (VNĐ)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="small fw-bold mb-1">Giá trị giảm</label>
                            <input type="number" step="0.01" min="1" name="discount_value" id="discount_value" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="small fw-bold mb-1">Đơn tối thiểu (VNĐ)</label>
                            <input type="number" min="0" name="min_order_amount" id="min_order_amount" class="form-control" value="0">
                        </div>
                        <div class="col-md-6">
                            <label class="small fw-bold mb-1">Số lượt tối đa (để trống = ∞)</label>
                            <input type="number" min="1" name="max_uses" id="max_uses" class="form-control" placeholder="100">
                        </div>
                        <div class="col-12">
                            <label class="small fw-bold mb-1">Ngày hết hạn (để trống = không giới hạn)</label>
                            <input type="datetime-local" name="expires_at" id="expires_at" class="form-control">
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" checked>
                                <label class="form-check-label fw-bold small" for="is_active">Kích hoạt mã giảm giá</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4">
                    <button type="submit" class="btn btn-add w-100 py-3">LƯU MÃ GIẢM GIÁ</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const deleteCouponUrl = <?= json_encode($url('/admin/coupons/delete?delete=')) ?>;

<?php if (!empty($msg)): ?>
Swal.fire({ icon: 'success', title: 'Thành công!', text: <?= json_encode($msg) ?>, timer: 2000, showConfirmButton: false });
<?php endif; ?>

function editCoupon(cp) {
    document.getElementById('modalTitle').innerText = 'Chỉnh sửa mã giảm giá';
    document.getElementById('coupon_id').value = cp.id;
    document.getElementById('code').value = cp.code;
    document.getElementById('discount_type').value = cp.discount_type;
    document.getElementById('discount_value').value = cp.discount_value;
    document.getElementById('min_order_amount').value = cp.min_order_amount;
    document.getElementById('max_uses').value = cp.max_uses ?? '';
    document.getElementById('expires_at').value = cp.expires_at ? cp.expires_at.replace(' ', 'T').slice(0, 16) : '';
    document.getElementById('is_active').checked = Number(cp.is_active) === 1;
    new bootstrap.Modal(document.getElementById('couponModal')).show();
}

function resetForm() {
    document.getElementById('couponForm').reset();
    document.getElementById('coupon_id').value = '';
    document.getElementById('is_active').checked = true;
    document.getElementById('modalTitle').innerText = 'Tạo mã giảm giá mới';
}

function confirmDelete(id) {
    Swal.fire({ title: 'Xóa mã giảm giá này?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Đồng ý', cancelButtonText: 'Hủy' })
    .then(res => { if (res.isConfirmed) window.location.href = deleteCouponUrl + id; });
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
