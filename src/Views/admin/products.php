<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý sản phẩm - Admin 2026</title>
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
                <h3 class="fw-bold">Sản phẩm Thời trang</h3>
                <div class="d-flex gap-3">
                    <form action="<?= $e($url('/admin/products')) ?>" method="GET">
                        <input type="text" name="search" class="form-control rounded-pill px-4 shadow-sm" placeholder="Tìm kiếm..." value="<?= $e($search) ?>">
                    </form>
                    <button class="btn btn-add shadow-sm" data-bs-toggle="modal" data-bs-target="#prodModal" onclick="resetForm()">
                        <i class="fa fa-plus-circle me-2"></i> Thêm mới
                    </button>
                </div>
            </div>

            <?php
            $fsConfig = $flash_sale ?? ['enabled' => true, 'title' => 'FLASH SALE', 'ends_at' => ''];
            $fsActive = !empty($flash_sale_active);
            $fsExpired = !empty($flash_sale_expired);
            $saleCount = (int) ($sale_product_count ?? 0);
            ?>
            <div class="card main-card p-4 mb-4" style="border-left: 5px solid <?= $fsActive ? '#dc2626' : '#94a3b8' ?>;">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-3 mb-3 border-bottom">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="fw-bold fs-5"><i class="fa-solid fa-bolt text-danger me-1"></i>Điều khiển FLASH SALE</span>
                            <?php if ($fsActive): ?>
                                <span class="badge rounded-pill bg-danger px-3 py-2">ĐANG BẬT</span>
                            <?php elseif ($fsExpired): ?>
                                <span class="badge rounded-pill bg-warning text-dark px-3 py-2">ĐÃ HẾT GIỜ</span>
                            <?php else: ?>
                                <span class="badge rounded-pill bg-secondary px-3 py-2">ĐANG TẮT</span>
                            <?php endif; ?>
                        </div>
                        <div class="small text-muted">
                            Hiện có <strong><?= $saleCount ?></strong> sản phẩm đã cài mức giảm %.
                            <?= $fsActive
                                ? 'Khung FLASH SALE và giá khuyến mãi đang hiển thị trên cửa hàng.'
                                : 'Đang tạm ẩn khung FLASH SALE và tự động bán theo giá gốc (mức % đã cài vẫn được giữ nguyên).' ?>
                        </div>
                    </div>
                    <form action="<?= $e($url('/admin/flash-sale/toggle')) ?>" method="POST" class="m-0">
                        <button type="submit" class="btn <?= $fsActive ? 'btn-outline-danger' : 'btn-danger' ?> fw-bold rounded-pill px-4 py-2 shadow-sm">
                            <i class="fa-solid <?= $fsActive ? 'fa-power-off' : 'fa-bolt' ?> me-2"></i>
                            <?= $fsActive ? 'Tắt Flash Sale ngay' : 'Bật Flash Sale ngay' ?>
                        </button>
                    </form>
                </div>

                <form action="<?= $e($url('/admin/flash-sale/save')) ?>" method="POST" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-muted mb-1">Trạng thái</label>
                        <div class="form-check form-switch fs-6 pt-1">
                            <input class="form-check-input" type="checkbox" role="switch" id="fs_enabled" name="enabled" value="1" <?= !empty($fsConfig['enabled']) ? 'checked' : '' ?>>
                            <label class="form-check-label fw-semibold" for="fs_enabled">Kích hoạt Flash Sale</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-muted mb-1" for="fs_title">Tiêu đề hiển thị</label>
                        <input type="text" class="form-control rounded-3" id="fs_title" name="title" value="<?= $e($fsConfig['title'] ?? 'FLASH SALE') ?>" placeholder="VD: FLASH SALE">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-muted mb-1" for="fs_ends_at">Thời gian tự kết thúc (để trống = chạy theo ngày)</label>
                        <div class="input-group">
                            <input type="datetime-local" class="form-control rounded-start-3" id="fs_ends_at" name="ends_at" value="<?= $e($flash_sale_ends_input ?? '') ?>">
                            <button type="button" class="btn btn-outline-secondary rounded-end-3" onclick="document.getElementById('fs_ends_at').value=''" title="Xóa thời gian hẹn giờ"><i class="fa-solid fa-xmark"></i></button>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100 fw-bold rounded-3 py-2">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Lưu cài đặt
                        </button>
                    </div>
                </form>
            </div>

            <div class="card main-card p-3">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Sản phẩm</th>
                                <th>Danh mục</th>
                                <th>Giá bán</th>
                                <th>Kích thước</th>
                                <th>Tồn kho</th>
                                <th class="text-end">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $p): ?>
                            <tr>
                                <td><?= (int) $p['id'] ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="<?= $e($uploadUrl($p['main_image'])) ?>" class="prod-img me-3" alt="<?= $e($p['name']) ?>">
                                        <div><div class="fw-bold"><?= $e($p['name']) ?></div><small class="text-muted"><?= $e($p['color']) ?></small></div>
                                    </div>
                                </td>
                                <td><span class="badge bg-light text-dark"><?= $e($p['cat_name'] ?? '') ?></span></td>
                                <td>
                                    <?php
                                    $disc = (int) ($p['discount_percent'] ?? 0);
                                    $saleP = \App\Services\ProductService::effectivePrice($p, true);
                                    ?>
                                    <?php if ($disc > 0): ?>
                                        <div class="fw-bold <?= $fsActive ? 'text-danger' : 'text-secondary' ?>">
                                            <?= number_format($saleP) ?>đ
                                            <span class="badge rounded-pill <?= $fsActive ? 'bg-danger' : 'bg-secondary' ?> text-white ms-1">-<?= $disc ?>%</span>
                                        </div>
                                        <small class="text-muted text-decoration-line-through"><?= number_format((float) $p['price']) ?>đ</small>
                                        <?php if (!$fsActive): ?>
                                            <div><small class="text-muted fst-italic">(Tạm tắt Flash Sale)</small></div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="fw-bold text-primary"><?= number_format((float) $p['price']) ?>đ</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $e($p['size']) ?></td>
                                <td>
                                    <span class="badge rounded-pill <?= (int) ($p['stock_quantity'] ?? 0) > 0 ? 'bg-light text-dark' : 'bg-danger text-white' ?>">
                                        Tổng: <?= (int) ($p['stock_quantity'] ?? 0) ?>
                                    </span>
                                    <?php if (!empty($p['size_stocks']) && is_array($p['size_stocks'])): ?>
                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                        <?php foreach ($p['size_stocks'] as $szName => $szQty): ?>
                                            <span class="badge border <?= (int) $szQty > 0 ? 'bg-white text-dark border-primary-subtle' : 'bg-danger-subtle text-danger border-danger-subtle' ?>" style="font-size: 0.7rem;">
                                                <?= $e($szName) ?>: <?= (int) $szQty ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-light rounded-3 me-1" onclick='editProd(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                        <i class="fa fa-pencil text-primary"></i>
                                    </button>
                                    <button class="btn btn-sm btn-light rounded-3" onclick="confirmDelete(<?= (int) $p['id'] ?>)">
                                        <i class="fa fa-trash-alt text-danger"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if ($total_pages > 1): ?>
            <nav class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= $i === (int) $page ? 'active' : '' ?>">
                        <a class="page-link" href="<?= $e($url('/admin/products?page=' . $i . '&search=' . urlencode((string) $search))) ?>"><?= $i ?></a>
                    </li>
                    <?php endfor; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </main>
    </div>
</div>

<div class="modal fade" id="prodModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 30px;">
            <div class="modal-header border-0 px-4 pt-4">
                <h5 class="fw-bold" id="modalTitle">Sản phẩm</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="prodForm" action="<?= $e($url('/admin/products/save')) ?>" method="POST" enctype="multipart/form-data" onsubmit="cleanPriceBeforeSubmit()">
                <div class="modal-body p-4">
                    <input type="hidden" name="id" id="prod_id">
                    <div class="row g-3">
                        <div class="col-md-4 text-center">
                            <label class="fw-bold small d-block mb-2">Ảnh đại diện</label>
                            <img src="<?= $e($uploadUrl('default.png')) ?>" id="mainPreview" style="width: 100%; height: 200px; object-fit: cover; border-radius: 20px; cursor: pointer;" onclick="document.getElementById('mainInput').click()" alt="Preview">
                            <input type="file" name="main_image" id="mainInput" hidden onchange="previewMain(this)">
                        </div>
                        <div class="col-md-8">
                            <div class="row g-2">
                                <div class="col-12"><input type="text" name="name" id="name" class="form-control rounded-3" placeholder="Tên sản phẩm" required onkeyup="createSlug(this.value)"></div>
                                <input type="hidden" name="slug" id="slug">
                                <div class="col-md-4">
                                    <select name="category_id" id="category_id" class="form-select rounded-3">
                                        <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"><?= $e($c['name']) ?></option><?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4"><input type="text" name="price" id="price" class="form-control rounded-3" placeholder="Giá gốc" inputmode="numeric" oninput="formatPriceInput(this)"></div>
                                <div class="col-md-4"><input type="number" min="0" max="90" name="discount_percent" id="discount_percent" class="form-control rounded-3" placeholder="Giảm giá (%)" value="0"></div>
                                <div class="col-md-4"><input type="text" name="size" id="size" class="form-control rounded-3" placeholder="Kích thước (VD: S, M, L)" oninput="renderSizeStockInputs()"></div>
                                <div class="col-md-4"><input type="text" name="color" id="color" class="form-control rounded-3" placeholder="Màu sắc"></div>
                                <div class="col-md-4"><input type="number" min="0" name="stock_quantity" id="stock_quantity" class="form-control rounded-3" placeholder="Tổng tồn kho" value="20"></div>
                                <div class="col-12 d-none" id="size-stocks-panel">
                                    <div class="p-3 rounded-3 border bg-light">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="small fw-bold text-primary"><i class="fa-solid fa-layer-group me-1"></i>Tồn kho riêng theo từng Size</span>
                                            <small class="text-muted" id="size-stock-sum-hint"></small>
                                        </div>
                                        <div class="row g-2" id="size-stocks-inputs"></div>
                                    </div>
                                </div>
                                <div class="col-12"><textarea name="description" id="description" class="form-control rounded-3" placeholder="Mô tả ngắn"></textarea></div>
                            </div>
                        </div>
                        <div class="col-12 mt-3">
                            <label class="fw-bold small mb-2">Ảnh demo (Tối đa 5 ảnh)</label>
                            <input type="file" name="demo_images[]" id="demoInput" class="form-control rounded-3 mb-2" multiple accept="image/*" onchange="previewDemos(this)">
                            <div id="demoContainer" class="d-flex flex-wrap"></div>
                            <div id="existingDemos" class="d-flex flex-wrap mt-2"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4"><button type="submit" class="btn btn-add w-100 py-3">LƯU SẢN PHẨM</button></div>
            </form>
        </div>
    </div>
</div>

<script>
const uploadsPrefix = <?= json_encode($baseUrl . '/uploads/') ?>;
const demoImagesUrl = <?= json_encode($url('/admin/products/demo-images?id=')) ?>;
const deleteProductUrl = <?= json_encode($url('/admin/products/delete?delete=')) ?>;
const deleteImgUrl = <?= json_encode($url('/admin/products/delete?delete_img=')) ?>;

<?php if (!empty($msg)): ?>
Swal.fire({ icon: 'success', title: 'Thành công!', text: <?= json_encode($msg) ?>, timer: 2000, showConfirmButton: false, borderRadius: '25px' });
<?php endif; ?>

function formatMoneyValue(value) {
    const raw = String(value || '').replace(/[^0-9]/g, '');
    return raw ? new Intl.NumberFormat('vi-VN').format(raw) : '';
}
function formatDbMoney(value) {
    const num = Math.round(Number(value));
    if (!Number.isFinite(num) || num <= 0) {
        return formatMoneyValue(value);
    }
    return new Intl.NumberFormat('vi-VN').format(num);
}
function formatPriceInput(input) { input.value = formatMoneyValue(input.value); }
function cleanPriceBeforeSubmit() {
    const price = document.getElementById('price');
    if (price) price.value = String(price.value || '').replace(/[^0-9]/g, '');
}
function previewMain(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) { document.getElementById('mainPreview').src = e.target.result; };
        reader.readAsDataURL(input.files[0]);
    }
}
function previewDemos(input) {
    const container = document.getElementById('demoContainer');
    container.innerHTML = '';
    if (input.files) {
        Array.from(input.files).slice(0, 5).forEach(file => {
            const reader = new FileReader();
            reader.onload = function(e) { container.innerHTML += `<div class="demo-img-wrapper"><img src="${e.target.result}"></div>`; };
            reader.readAsDataURL(file);
        });
    }
}
function parseSizeTokens(raw) {
    const text = String(raw || '').trim();
    if (!text) return [];
    const rangeMatch = text.match(/^(\d{2})\s*[-–]\s*(\d{2})$/);
    if (rangeMatch) {
        const start = parseInt(rangeMatch[1], 10);
        const end = parseInt(rangeMatch[2], 10);
        if (start <= end && end - start <= 15) {
            const arr = [];
            for (let i = start; i <= end; i++) arr.push(String(i));
            return arr;
        }
    }
    const seen = new Set();
    return text
        .split(/[,\/|]+/)
        .map(s => s.trim())
        .filter(s => {
            if (!s || seen.has(s.toLowerCase())) return false;
            seen.add(s.toLowerCase());
            return true;
        });
}

function syncTotalStockFromSizes() {
    const inputs = Array.from(document.querySelectorAll('.size-stock-input'));
    const totalInput = document.getElementById('stock_quantity');
    const hint = document.getElementById('size-stock-sum-hint');
    if (!totalInput) return;

    if (inputs.length === 0) {
        totalInput.readOnly = false;
        if (hint) hint.innerText = '';
        return;
    }

    let sum = 0;
    inputs.forEach(inp => {
        sum += Math.max(0, parseInt(inp.value, 10) || 0);
    });
    totalInput.value = sum;
    totalInput.readOnly = true;
    if (hint) hint.innerText = `Tổng cộng: ${sum} sản phẩm`;
}

function renderSizeStockInputs(presetMap = null) {
    const panel = document.getElementById('size-stocks-panel');
    const container = document.getElementById('size-stocks-inputs');
    const sizeField = document.getElementById('size');
    const totalField = document.getElementById('stock_quantity');
    if (!panel || !container || !sizeField) return;

    const currentValues = {};
    if (presetMap && typeof presetMap === 'object') {
        Object.entries(presetMap).forEach(([k, v]) => {
            currentValues[String(k).trim().toLowerCase()] = Math.max(0, parseInt(v, 10) || 0);
        });
    } else {
        container.querySelectorAll('.size-stock-input').forEach(inp => {
            currentValues[String(inp.dataset.size || '').trim().toLowerCase()] = Math.max(0, parseInt(inp.value, 10) || 0);
        });
    }

    const sizes = parseSizeTokens(sizeField.value);
    container.innerHTML = '';

    if (sizes.length === 0) {
        panel.classList.add('d-none');
        syncTotalStockFromSizes();
        return;
    }

    panel.classList.remove('d-none');
    const totalFallback = Math.max(0, parseInt(totalField ? totalField.value : '0', 10) || 0);
    const hasAnyPreset = Object.keys(currentValues).length > 0;
    const baseQty = Math.floor(totalFallback / sizes.length);
    const remQty = totalFallback % sizes.length;

    sizes.forEach((sz, idx) => {
        const norm = sz.toLowerCase();
        const qty = hasAnyPreset
            ? (currentValues[norm] ?? 0)
            : (baseQty + (idx < remQty ? 1 : 0));

        const col = document.createElement('div');
        col.className = 'col-6 col-sm-4 col-md-3';

        const grp = document.createElement('div');
        grp.className = 'input-group input-group-sm';

        const lbl = document.createElement('span');
        lbl.className = 'input-group-text fw-bold bg-white';
        lbl.textContent = sz;

        const inp = document.createElement('input');
        inp.type = 'number';
        inp.min = '0';
        inp.className = 'form-control size-stock-input fw-bold text-center';
        inp.name = `size_stocks[${sz}]`;
        inp.dataset.size = sz;
        inp.value = String(qty);
        inp.addEventListener('input', syncTotalStockFromSizes);

        grp.appendChild(lbl);
        grp.appendChild(inp);
        col.appendChild(grp);
        container.appendChild(col);
    });

    syncTotalStockFromSizes();
}

function editProd(p) {
    resetForm();
    document.getElementById('modalTitle').innerText = 'Chỉnh sửa sản phẩm';
    document.getElementById('prod_id').value = p.id;
    document.getElementById('name').value = p.name;
    document.getElementById('slug').value = p.slug;
    document.getElementById('price').value = formatDbMoney(p.price);
    document.getElementById('discount_percent').value = p.discount_percent ?? 0;
    document.getElementById('size').value = p.size || '';
    document.getElementById('color').value = p.color || '';
    document.getElementById('stock_quantity').value = p.stock_quantity ?? 0;
    renderSizeStockInputs(p.size_stocks || null);
    document.getElementById('category_id').value = p.category_id;
    document.getElementById('description').value = p.description || '';
    document.getElementById('mainPreview').src = uploadsPrefix + encodeURIComponent(p.main_image || 'default.png');

    fetch(demoImagesUrl + p.id)
        .then(res => res.json())
        .then(data => {
            const container = document.getElementById('existingDemos');
            data.forEach(img => {
                container.innerHTML += `
                <div class="demo-img-wrapper" id="img-box-${img.id}">
                    <img src="${uploadsPrefix}${encodeURIComponent(img.image_path)}">
                    <div class="remove-img" onclick="removeExistingImg(${img.id})">×</div>
                </div>`;
            });
        });

    new bootstrap.Modal(document.getElementById('prodModal')).show();
}
function removeExistingImg(id) {
    Swal.fire({ title: 'Xóa ảnh này?', icon: 'warning', showCancelButton: true }).then(res => {
        if(res.isConfirmed) {
            fetch(deleteImgUrl + id).then(() => { document.getElementById('img-box-' + id).remove(); });
        }
    });
}
function resetForm() {
    document.getElementById('prodForm').reset();
    document.getElementById('prod_id').value = '';
    document.getElementById('mainPreview').src = uploadsPrefix + 'default.png';
    document.getElementById('demoContainer').innerHTML = '';
    document.getElementById('existingDemos').innerHTML = '';
    const totalInput = document.getElementById('stock_quantity');
    if (totalInput) totalInput.readOnly = false;
    renderSizeStockInputs(null);
}
function createSlug(val) {
    document.getElementById('slug').value = val.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[đĐ]/g, 'd').replace(/([^0-9a-z-\s])/g, '').replace(/(\s+)/g, '-').replace(/-+/g, '-').replace(/^-+|-+$/g, '');
}
function confirmDelete(id) {
    Swal.fire({ title: 'Xóa sản phẩm này?', icon: 'error', showCancelButton: true }).then(res => { if(res.isConfirmed) window.location.href = deleteProductUrl + id; });
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
