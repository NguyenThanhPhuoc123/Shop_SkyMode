<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý loại sản phẩm - Admin 2026</title>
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
                <h3 class="fw-bold">Loại sản phẩm</h3>
                <div class="d-flex gap-3">
                    <div class="position-relative">
                        <i class="fa fa-search position-absolute" style="left: 15px; top: 13px; color: #ccc;"></i>
                        <form action="<?= $e($url('/admin/categories')) ?>" method="GET">
                            <input type="text" name="search" class="form-control search-input shadow-sm" placeholder="Tìm loại hàng..." value="<?= $e($search) ?>">
                        </form>
                    </div>
                    <button class="btn btn-add shadow-sm" data-bs-toggle="modal" data-bs-target="#catModal" onclick="resetForm()">
                        <i class="fa fa-plus-circle me-2"></i> Thêm mới
                    </button>
                </div>
            </div>

            <div class="card main-card p-3">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Tên loại sản phẩm</th>
                                <th>Phân nhóm</th>
                                <th>Đường dẫn (Slug)</th>
                                <th class="text-end">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $genderLabels = [
                                'nam' => ['Đồ Nam', 'background:#eaf5ff;color:#075fb8;'],
                                'nu' => ['Đồ Nữ', 'background:#fff1f2;color:#e11d48;'],
                                'unisex' => ['Chung / Phụ kiện', 'background:#f3f4f6;color:#475467;'],
                            ];
                            foreach ($categories as $c):
                                $gKey = (string) ($c['gender'] ?? 'unisex');
                                [$gText, $gStyle] = $genderLabels[$gKey] ?? $genderLabels['unisex'];
                            ?>
                            <tr>
                                <td><?= (int) $c['id'] ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="cat-icon me-3"><i class="fa fa-tag"></i></div>
                                        <div class="fw-bold text-dark"><?= $e($c['name']) ?></div>
                                    </div>
                                </td>
                                <td><span class="badge rounded-pill" style="<?= $gStyle ?>"><?= $e($gText) ?></span></td>
                                <td><code class="text-muted small"><?= $e($c['slug']) ?></code></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-light rounded-3 me-1" onclick='editCat(<?= json_encode($c, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                        <i class="fa fa-pencil text-primary"></i>
                                    </button>
                                    <button class="btn btn-sm btn-light rounded-3" onclick="confirmDelete(<?= (int) $c['id'] ?>)">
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

<div class="modal fade" id="catModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 30px;">
            <div class="modal-header border-0 px-4 pt-4">
                <h5 class="fw-bold" id="modalTitle">Thêm loại sản phẩm</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="catForm" action="<?= $e($url('/admin/categories/save')) ?>" method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="id" id="cat_id">
                    <div class="mb-3">
                        <label class="small fw-bold mb-1">Tên loại sản phẩm</label>
                        <input type="text" name="name" id="cat_name" class="form-control rounded-3 py-2" placeholder="Ví dụ: Áo nữ" required onkeyup="createSlug(this.value)">
                    </div>
                    <div class="mb-3">
                        <label class="small fw-bold mb-1">Slug (Tự động)</label>
                        <input type="text" name="slug" id="cat_slug" class="form-control rounded-3 py-2 bg-light" placeholder="ao-nu" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="small fw-bold mb-1">Phân nhóm Nam / Nữ</label>
                        <select name="gender" id="cat_gender" class="form-select rounded-3 py-2">
                            <option value="nam">Đồ Nam</option>
                            <option value="nu">Đồ Nữ</option>
                            <option value="unisex" selected>Phụ kiện &amp; Chung (Unisex)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4">
                    <button type="submit" class="btn btn-add w-100 py-3">LƯU THÔNG TIN</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const deleteCategoryUrl = <?= json_encode($url('/admin/categories/delete?delete=')) ?>;

<?php if (!empty($msg)): ?>
Swal.fire({ icon: 'success', title: 'Thành công!', text: <?= json_encode($msg) ?>, timer: 2500, timerProgressBar: true, showConfirmButton: false, background: '#fff' });
<?php endif; ?>

function confirmDelete(id) {
    Swal.fire({
        title: 'Xác nhận xóa?',
        text: "Các sản phẩm thuộc loại này sẽ bị ảnh hưởng!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Đồng ý',
        cancelButtonText: 'Hủy bỏ',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) window.location.href = deleteCategoryUrl + id;
    });
}

function createSlug(val) {
    let slug = val.toLowerCase()
        .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
        .replace(/[đĐ]/g, 'd')
        .replace(/([^0-9a-z-\s])/g, '')
        .replace(/(\s+)/g, '-')
        .replace(/-+/g, '-')
        .replace(/^-+|-+$/g, '');
    document.getElementById('cat_slug').value = slug;
}

function editCat(cat) {
    document.getElementById('modalTitle').innerText = 'Chỉnh sửa loại sản phẩm';
    document.getElementById('cat_id').value = cat.id;
    document.getElementById('cat_name').value = cat.name;
    document.getElementById('cat_slug').value = cat.slug;
    document.getElementById('cat_gender').value = cat.gender || 'unisex';
    new bootstrap.Modal(document.getElementById('catModal')).show();
}

function resetForm() {
    document.getElementById('catForm').reset();
    document.getElementById('cat_id').value = '';
    document.getElementById('cat_gender').value = 'unisex';
    document.getElementById('modalTitle').innerText = 'Thêm loại sản phẩm mới';
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
