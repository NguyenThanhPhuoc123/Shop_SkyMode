<?php require dirname(__DIR__) . '/layouts/header.php'; ?>

<style>
    :root { --accent: #075fb8; --bg-soft: #f5fbff; }
    body { background-color: var(--bg-soft); }
    .cart-container { background: #fff; border-radius: 30px; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,0.05); }
    .cart-header { background: #1a1a1a; color: #fff; padding: 22px 32px; }
    .cart-items-list { max-height: 520px; overflow-y: auto; padding: 0 24px; }
    .cart-items-list::-webkit-scrollbar { width: 4px; }
    .cart-items-list::-webkit-scrollbar-thumb { background: var(--accent); border-radius: 10px; }
    .cart-item { display: flex; align-items: center; gap: 16px; padding: 22px 0; border-bottom: 1px solid #f1f1f1; transition: 0.25s; }
    .cart-item:last-child { border-bottom: none; }
    .cart-item.unselected { opacity: 0.55; }
    .cart-checkbox { width: 20px; height: 20px; accent-color: var(--accent); cursor: pointer; flex-shrink: 0; }
    .item-img { width: 92px; height: 92px; border-radius: 18px; object-fit: cover; flex-shrink: 0; }
    .item-info { flex: 1; min-width: 0; }
    .item-name { font-weight: 700; font-size: 1.02rem; margin-bottom: 4px; color: #333; }
    .item-price { color: var(--accent); font-weight: 600; }
    .qty-control { display: flex; align-items: center; background: #f9f9f9; border-radius: 12px; padding: 5px; }
    .qty-btn { width: 34px; height: 34px; border: none; background: #fff; border-radius: 10px; display: flex; align-items: center; justify-content: center; transition: 0.3s; }
    .qty-btn:hover { background: var(--accent); color: #fff; }
    .qty-val { width: 44px; text-align: center; font-weight: 700; border: none; background: none; }
    .summary-box { background: #fcfcfc; border-radius: 25px; padding: 32px; height: fit-content; border: 1px solid #f1f1f1; }
    .summary-item { display: flex; justify-content: space-between; margin-bottom: 14px; font-size: 0.95rem; }
    .total-price { font-size: 1.5rem; font-weight: 800; color: #1a1a1a; margin-top: 16px; border-top: 2px solid #eee; padding-top: 16px; }
    .btn-checkout { background: var(--accent); color: #fff; border: none; padding: 18px; border-radius: 15px; width: 100%; font-weight: 700; letter-spacing: 0.5px; transition: 0.3s; }
    .btn-checkout:hover { background: #000; transform: translateY(-2px); box-shadow: 0 10px 20px rgba(0,0,0,0.15); }
    .empty-cart { padding: 100px 0; text-align: center; }
    .cart-item-actions { display: flex; align-items: center; gap: 12px; flex-shrink: 0; }
    @media (max-width: 767.98px) {
        .cart-container { border-radius: 20px; }
        .cart-header { padding: 15px 16px; flex-wrap: wrap; gap: 6px; }
        .cart-header .h5 { font-size: 1rem; }
        .cart-items-list { max-height: none; overflow-y: visible; padding: 0 14px; }
        .cart-item { flex-wrap: wrap; align-items: flex-start; gap: 10px 12px; padding: 16px 0; }
        .cart-checkbox { margin-top: 4px; }
        .item-img { width: 72px; height: 72px; border-radius: 14px; }
        .item-info { flex: 1 1 calc(100% - 120px); }
        .item-name { font-size: 0.94rem; line-height: 1.35; }
        .cart-item-actions { width: 100%; padding-left: 32px; justify-content: space-between; }
        .qty-btn { width: 36px; height: 36px; }
        .summary-box { position: static !important; padding: 20px 16px; border-radius: 20px; }
        .total-price { font-size: 1.25rem; }
        .btn-checkout { padding: 15px; }
        .empty-cart { padding: 60px 16px; }
    }
</style>

<div class="container my-5">
    <?php if (!empty($flash_error)): ?>
        <div class="alert alert-danger rounded-4 mb-4"><?= $e($flash_error) ?></div>
    <?php endif; ?>

    <?php if (empty($cart)): ?>
        <div class="empty-cart card border-0 shadow-sm rounded-4">
            <i class="fa-solid fa-bag-shopping fa-4x mb-4 text-muted"></i>
            <h3 class="fw-bold">Giỏ hàng của bạn đang trống</h3>
            <p class="text-muted mb-4">Hãy chọn cho mình những món thời trang tuyệt vời nhất.</p>
            <a href="<?= $e($url('/')) ?>" class="btn btn-dark rounded-pill px-5 py-3 fw-bold">TIẾP TỤC MUA SẮM</a>
        </div>
    <?php else: ?>
        <div class="row g-5">
            <div class="col-lg-8">
                <div class="cart-container shadow-sm bg-white">
                    <div class="cart-header d-flex justify-content-between align-items-center">
                        <label class="d-flex align-items-center gap-3 m-0" style="cursor:pointer;">
                            <input type="checkbox" id="select-all-cart" class="cart-checkbox" checked onchange="toggleSelectAll(this)">
                            <span class="h5 m-0 fw-bold">Chọn tất cả (<?= count($cart) ?>)</span>
                        </label>
                        <span class="small opacity-75">Đã chọn: <strong id="selected-count-label"><?= count($cart) ?></strong> sản phẩm</span>
                    </div>

                    <div class="cart-items-list">
                        <?php foreach ($cart as $key => $item):
                            $lineTotal = (float) $item['price'] * (int) $item['quantity'];
                        ?>
                        <div class="cart-item" data-item-row="<?= $e($key) ?>">
                            <input
                                type="checkbox"
                                class="cart-checkbox cart-select-item"
                                value="<?= $e($key) ?>"
                                data-line-total="<?= $lineTotal ?>"
                                data-qty="<?= (int) $item['quantity'] ?>"
                                checked
                                onchange="recalcSelectedSummary()"
                            >
                            <img src="<?= $e($uploadUrl($item['image'])) ?>" class="item-img shadow-sm" alt="<?= $e($item['name']) ?>">
                            <div class="item-info">
                                <div class="item-name"><?= $e($item['name']) ?></div>
                                <?php if (!empty($item['size']) || !empty($item['color'])): ?>
                                <div class="d-flex flex-wrap gap-1 mb-1">
                                    <?php if (!empty($item['size'])): ?>
                                        <span class="badge bg-light text-accent">Size: <?= $e($item['size']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($item['color'])): ?>
                                        <span class="badge bg-light text-accent">Màu: <?= $e($item['color']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                                <div class="item-price"><?= number_format((float) $item['price']) ?>đ</div>
                            </div>
                            <div class="cart-item-actions">
                                <div class="qty-control">
                                    <button class="qty-btn" data-key="<?= $e($key) ?>" onclick="updateQty(this.dataset.key, -1)" aria-label="Giảm số lượng"><i class="fa fa-minus"></i></button>
                                    <input type="text" class="qty-val" value="<?= (int) $item['quantity'] ?>" readonly>
                                    <button class="qty-btn" data-key="<?= $e($key) ?>" onclick="updateQty(this.dataset.key, 1)" aria-label="Tăng số lượng"><i class="fa fa-plus"></i></button>
                                </div>
                                <button class="btn btn-light rounded-circle" data-key="<?= $e($key) ?>" onclick="removeItem(this.dataset.key)" style="width: 40px; height: 40px; flex-shrink:0;" aria-label="Xóa sản phẩm">
                                    <i class="fa-solid fa-xmark text-danger"></i>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="summary-box shadow-sm sticky-top" style="top: 100px;">
                    <h5 class="fw-bold mb-3">Mã giảm giá / Voucher</h5>
                    <?php if (!empty($coupon_notice)): ?>
                        <div class="alert alert-warning py-2 small rounded-3"><?= $e($coupon_notice) ?></div>
                    <?php endif; ?>

                    <?php if (!empty($coupon_code)): ?>
                        <div class="d-flex align-items-center justify-content-between p-2 px-3 mb-3 rounded-3" style="background:#ecfdf3;border:1px solid #abefc6;">
                            <div class="small fw-bold text-success"><i class="fa-solid fa-ticket me-2"></i><?= $e($coupon_code) ?> (-<?= number_format((float) $discount_amount) ?>đ)</div>
                            <button type="button" class="btn btn-sm text-danger p-0 fw-bold" onclick="removeCoupon()">Gỡ</button>
                        </div>
                    <?php else: ?>
                        <div class="input-group mb-2">
                            <input type="text" id="coupon-input" class="form-control text-uppercase" placeholder="Nhập mã giảm giá...">
                            <button class="btn btn-main px-3" type="button" onclick="applyCoupon()">Áp dụng</button>
                        </div>
                        <?php if (!empty($available_coupons)): ?>
                        <div class="d-flex flex-wrap gap-1 mb-3">
                            <?php foreach (array_slice($available_coupons, 0, 3) as $cp): ?>
                                <button type="button" class="coupon-pill" data-code="<?= $e($cp['code']) ?>" onclick="quickApplyCoupon(this.dataset.code)">
                                    <i class="fa-solid fa-tag"></i> <?= $e($cp['code']) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <h5 class="fw-bold mt-4 mb-3">Hóa đơn thanh toán</h5>
                    <div class="summary-item">
                        <span class="text-muted">Đã chọn:</span>
                        <span class="fw-bold"><span id="summary-selected-qty"><?= count($cart) ?></span> mục</span>
                    </div>
                    <div class="summary-item">
                        <span class="text-muted">Tạm tính:</span>
                        <span class="fw-bold" id="cart-subtotal"><?= number_format((float) $subtotal) ?>đ</span>
                    </div>
                    <?php if ((float) $discount_amount > 0): ?>
                    <div class="summary-item text-success">
                        <span>Giảm giá (<?= $e($coupon_code) ?>):</span>
                        <span class="fw-bold">-<?= number_format((float) $discount_amount) ?>đ</span>
                    </div>
                    <?php endif; ?>
                    <div class="summary-item">
                        <span class="text-muted">Vận chuyển:</span>
                        <span class="fw-bold text-success">Miễn phí</span>
                    </div>
                    <div class="total-price d-flex justify-content-between align-items-center mb-4">
                        <span class="fs-6 fw-bold">Tổng cộng:</span>
                        <span id="grand-total"><?= number_format((float) $total_money) ?>đ</span>
                    </div>

                    <?php if ($authUser !== null): ?>
                        <button class="btn-checkout" id="btn-proceed-checkout" onclick="processCheckout()">
                            THANH TOÁN (<span id="btn-selected-count"><?= count($cart) ?></span>)
                        </button>
                    <?php else: ?>
                        <div class="alert alert-warning rounded-4 small border-0 mb-4">
                            Vui lòng <strong>đăng nhập</strong> để tiến hành thanh toán đơn hàng này.
                        </div>
                        <a href="<?= $e($url('/login')) ?>" class="btn btn-dark w-100 py-3 rounded-4 fw-bold">ĐĂNG NHẬP NGAY</a>
                    <?php endif; ?>

                    <div class="mt-4 text-center">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/b/b5/PayPal.svg" width="60" class="opacity-25 mx-2" alt="PayPal">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/5/5e/Visa_Inc._logo.svg" width="50" class="opacity-25 mx-2" alt="Visa">
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Gợi ý sản phẩm liên quan / mua kèm -->
    <?php if (!empty($related_products)): ?>
    <section id="cart-related-section" class="mt-5 pt-4">
        <div class="section-title">
            <div>
                <span class="section-eyebrow mb-2"><i class="fa-solid fa-wand-magic-sparkles"></i> Gợi ý phối đồ</span>
                <h3 class="fw-bold mb-0"><?= empty($cart) ? 'Sản phẩm nổi bật dành cho bạn' : 'Có thể bạn cũng thích' ?></h3>
            </div>
            <a href="<?= $e($url('/products')) ?>" class="fw-bold text-accent">Xem tất cả <i class="fa-solid fa-arrow-right-long ms-1"></i></a>
        </div>
        <div class="row g-2 g-sm-3 g-lg-4">
            <?php foreach ($related_products as $rel):
                $relId = (int) $rel['id'];
                $relFav = in_array($relId, $wishlistIds ?? [], true);
                $relStock = (int) ($rel['stock_quantity'] ?? 0);
                $relDisc = \App\Services\ProductService::activeDiscountPercent($rel, !empty($flash_sale_active));
                $relSalePrice = \App\Services\ProductService::effectivePrice($rel, !empty($flash_sale_active));
                $relRev = $related_review_summaries[$relId] ?? null;
            ?>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="card prod-card h-100">
                    <div class="prod-img-box">
                        <a href="<?= $e($url('/product-detail?slug=' . urlencode((string) $rel['slug']))) ?>">
                            <img src="<?= $e($uploadUrl($rel['main_image'])) ?>" alt="<?= $e($rel['name']) ?>">
                        </a>
                        <?php if ($relStock <= 0): ?>
                            <div class="watermark stock-out-badge">Hết hàng</div>
                        <?php elseif ($relDisc > 0): ?>
                            <div class="discount-badge">-<?= $relDisc ?>%</div>
                        <?php endif; ?>
                        <button type="button" class="wishlist-btn <?= $relFav ? 'active' : '' ?>" data-wishlist-id="<?= $relId ?>" onclick="toggleWishlist(<?= $relId ?>, this)" title="Yêu thích">
                            <i class="<?= $relFav ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                        </button>
                        <?php if ($relStock > 0): ?>
                        <button class="add-to-cart border-0" type="button" title="Thêm vào giỏ" data-id="<?= $relId ?>" data-name="<?= $e($rel['name']) ?>" onclick="quickAddRelatedFromCart(Number(this.dataset.id), this.dataset.name)">
                            <i class="fa-solid fa-cart-plus"></i>
                        </button>
                        <?php endif; ?>
                    </div>
                    <div class="card-body text-center">
                        <?php if (!empty($rel['match_reason'])): ?>
                            <div class="mb-2"><span class="related-reason-pill"><?= $e($rel['match_reason']) ?></span></div>
                        <?php endif; ?>
                        <?php if ($relDisc > 0): ?>
                            <div class="price-wrap mb-2">
                                <span class="price-sale fs-5"><?= number_format($relSalePrice) ?>đ</span>
                                <span class="price-old"><?= number_format((float) $rel['price']) ?>đ</span>
                            </div>
                        <?php else: ?>
                            <div class="price-text fs-5 mb-2"><?= number_format((float) $rel['price']) ?>đ</div>
                        <?php endif; ?>
                        <a href="<?= $e($url('/product-detail?slug=' . urlencode((string) $rel['slug']))) ?>" class="text-dark">
                            <h6 class="fw-bold mb-1"><?= $e($rel['name']) ?></h6>
                        </a>
                        <?php if ($relRev !== null && $relRev['count'] > 0): ?>
                            <div class="rating-mini mt-1"><i class="fa-solid fa-star"></i> <?= number_format((float) $relRev['avg'], 1) ?> <span class="text-muted fw-normal">(<?= (int) $relRev['count'] ?>)</span></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</div>

<script>
const cartAddUrl = <?= json_encode($url('/api/cart/add')) ?>;
const cartActionUrl = <?= json_encode($url('/api/cart/action')) ?>;
const couponApplyUrl = <?= json_encode($url('/api/cart/coupon/apply')) ?>;
const couponRemoveUrl = <?= json_encode($url('/api/cart/coupon/remove')) ?>;
const selectCheckoutUrl = <?= json_encode($url('/api/cart/checkout-selection')) ?>;
const appliedDiscount = <?= (float) $discount_amount ?>;

function formatVnd(num) {
    return new Intl.NumberFormat('vi-VN').format(Math.max(0, Math.round(num))) + 'đ';
}

function getSelectedKeys() {
    return Array.from(document.querySelectorAll('.cart-select-item:checked')).map(cb => cb.value);
}

function toggleSelectAll(master) {
    document.querySelectorAll('.cart-select-item').forEach(cb => {
        cb.checked = master.checked;
    });
    recalcSelectedSummary();
}

function recalcSelectedSummary() {
    const checkboxes = Array.from(document.querySelectorAll('.cart-select-item'));
    let selectedCount = 0;
    let subtotal = 0;

    checkboxes.forEach(cb => {
        const row = cb.closest('.cart-item');
        if (cb.checked) {
            selectedCount++;
            subtotal += parseFloat(cb.dataset.lineTotal || '0');
            if (row) row.classList.remove('unselected');
        } else {
            if (row) row.classList.add('unselected');
        }
    });

    const master = document.getElementById('select-all-cart');
    if (master) {
        master.checked = checkboxes.length > 0 && selectedCount === checkboxes.length;
    }

    const lblTop = document.getElementById('selected-count-label');
    const lblSide = document.getElementById('summary-selected-qty');
    const lblBtn = document.getElementById('btn-selected-count');
    const lblSub = document.getElementById('cart-subtotal');
    const lblGrand = document.getElementById('grand-total');

    if (lblTop) lblTop.innerText = selectedCount;
    if (lblSide) lblSide.innerText = selectedCount;
    if (lblBtn) lblBtn.innerText = selectedCount;
    if (lblSub) lblSub.innerText = formatVnd(subtotal);

    const effectiveDiscount = subtotal > 0 ? Math.min(subtotal, appliedDiscount) : 0;
    if (lblGrand) lblGrand.innerText = formatVnd(subtotal - effectiveDiscount);
}

function updateQty(key, delta) {
    const params = new URLSearchParams();
    params.append('action', 'update');
    params.append('key', key);
    params.append('delta', delta);

    fetch(cartActionUrl, { method: 'POST', body: params })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            location.reload();
        } else {
            Swal.fire({ icon: 'warning', title: 'Giới hạn tồn kho', text: data.message || 'Không thể cập nhật.', confirmButtonColor: '#075fb8' });
        }
    });
}

function removeItem(key) {
    Swal.fire({
        title: 'Bỏ sản phẩm này?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Đồng ý',
        confirmButtonColor: '#075fb8'
    }).then(res => {
        if (res.isConfirmed) {
            const params = new URLSearchParams();
            params.append('action', 'remove');
            params.append('key', key);
            fetch(cartActionUrl, { method: 'POST', body: params })
            .then(res => res.json())
            .then(data => { if (data.status === 'success') location.reload(); });
        }
    });
}

function quickApplyCoupon(code) {
    const input = document.getElementById('coupon-input');
    if (input) input.value = code;
    applyCoupon();
}

function applyCoupon() {
    const input = document.getElementById('coupon-input');
    const code = input ? input.value.trim() : '';
    const selectedKeys = getSelectedKeys();
    const params = new URLSearchParams();
    params.append('code', code);
    params.append('context', 'cart');
    params.append('selected_keys', JSON.stringify(selectedKeys));

    fetch(couponApplyUrl, { method: 'POST', body: params })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            Swal.fire({ icon: 'success', title: 'Áp dụng thành công', text: data.message, showConfirmButton: false, timer: 1400, iconColor: '#075fb8' })
                .then(() => location.reload());
        } else {
            Swal.fire({ icon: 'warning', title: 'Mã chưa hợp lệ', text: data.message || 'Không thể áp dụng mã.', confirmButtonColor: '#075fb8' });
        }
    });
}

function removeCoupon() {
    fetch(couponRemoveUrl, { method: 'POST' })
    .then(res => res.json())
    .then(() => location.reload());
}

function processCheckout() {
    const selectedKeys = getSelectedKeys();
    if (selectedKeys.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Chưa chọn sản phẩm',
            text: 'Vui lòng tick chọn ít nhất 1 sản phẩm trong giỏ hàng để thanh toán.',
            confirmButtonColor: '#075fb8'
        });
        return;
    }

    Swal.fire({
        title: 'Thanh toán ' + selectedKeys.length + ' sản phẩm đã chọn?',
        text: 'Các sản phẩm không được tick sẽ vẫn giữ nguyên trong giỏ hàng.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'TIẾN HÀNH THANH TOÁN',
        cancelButtonText: 'Quay lại',
        confirmButtonColor: '#075fb8'
    }).then(res => {
        if (!res.isConfirmed) return;
        const params = new URLSearchParams();
        params.append('selected_keys', JSON.stringify(selectedKeys));
        fetch(selectCheckoutUrl, { method: 'POST', body: params })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success' && data.redirect) {
                window.location.href = data.redirect;
            } else {
                Swal.fire({ icon: 'warning', title: 'Thông báo', text: data.message || 'Không thể chuyển sang thanh toán.', confirmButtonColor: '#075fb8' });
            }
        });
    });
}
function quickAddRelatedFromCart(id, name) {
    const params = new URLSearchParams();
    params.append('id', id);
    params.append('quantity', '1');

    fetch(cartAddUrl, { method: 'POST', body: params })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'Đã thêm ' + name + ' vào giỏ',
                showConfirmButton: false,
                timer: 1200,
                iconColor: '#075fb8'
            }).then(() => location.reload());
        } else {
            Swal.fire({ icon: 'warning', title: 'Không thể thêm', text: data.message || 'Vui lòng thử lại.', confirmButtonColor: '#075fb8' });
        }
    });
}
</script>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
