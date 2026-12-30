<?php
require dirname(__DIR__) . '/layouts/header.php';
$pid = (int) $p['id'];
$stock = (int) ($p['stock_quantity'] ?? 0);
$sizeStocks = is_array($size_stocks ?? null) ? $size_stocks : [];
$hasPerSizeStock = !empty($sizeStocks);
$defaultSize = $size_options[0] ?? '';
if ($hasPerSizeStock && !empty($size_options)) {
    foreach ($size_options as $szOpt) {
        if ((int) ($sizeStocks[$szOpt] ?? 0) > 0) {
            $defaultSize = $szOpt;
            break;
        }
    }
}
$activeStock = $hasPerSizeStock && $defaultSize !== '' ? (int) ($sizeStocks[$defaultSize] ?? 0) : $stock;
$disc = \App\Services\ProductService::activeDiscountPercent($p);
$salePrice = \App\Services\ProductService::effectivePrice($p);
$isFav = in_array($pid, $wishlistIds, true);
$revSummary = $review_data['summary'] ?? ['avg' => 0, 'count' => 0];
$reviews = $review_data['reviews'] ?? [];
$canReview = (bool) ($review_data['can_review'] ?? false);
$userReview = $review_data['user_review'] ?? null;
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.css" />

<div class="breadcrumb-area">
    <div class="container">
        <small class="text-muted">Trang chủ / <?= $e($p['cat_name'] ?? '') ?> / <span class="text-dark fw-bold"><?= $e($p['name']) ?></span></small>
    </div>
</div>

<div class="container mb-5">
    <div class="row g-4 align-items-start">
        <div class="col-lg-6">
            <div class="main-img-box">
                <a href="<?= $e($uploadUrl($p['main_image'])) ?>" data-fancybox="gallery" data-caption="<?= $e($p['name']) ?>">
                    <img src="<?= $e($uploadUrl($p['main_image'])) ?>" id="current-img" alt="<?= $e($p['name']) ?>">
                </a>
                <?php if ($stock <= 0): ?>
                    <div class="watermark stock-out-badge">Hết hàng</div>
                <?php elseif ($disc > 0): ?>
                    <div class="discount-badge">-<?= $disc ?>%</div>
                <?php else: ?>
                    <div class="watermark">Hàng mới</div>
                <?php endif; ?>
                <button type="button" class="wishlist-btn <?= $isFav ? 'active' : '' ?>" data-wishlist-id="<?= $pid ?>" onclick="toggleWishlist(<?= $pid ?>, this)" title="Lưu vào yêu thích">
                    <i class="<?= $isFav ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                </button>
            </div>
            <div class="thumb-list">
                <div class="thumb-item active" data-src="<?= $e($uploadUrl($p['main_image'])) ?>" onclick="changeImg(this)">
                    <img src="<?= $e($uploadUrl($p['main_image'])) ?>" alt="<?= $e($p['name']) ?>">
                </div>
                <?php foreach ($images as $img): ?>
                <div class="thumb-item" data-src="<?= $e($uploadUrl($img['image_path'])) ?>" onclick="changeImg(this)">
                    <a href="<?= $e($uploadUrl($img['image_path'])) ?>" data-fancybox="gallery" style="display:none"></a>
                    <img src="<?= $e($uploadUrl($img['image_path'])) ?>" alt="<?= $e($p['name']) ?>">
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="product-info-box">
                <div class="product-info-panel">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div class="d-flex flex-wrap gap-2">
                            <span class="badge bg-light text-accent px-3 py-2"><?= $e($p['cat_name'] ?? '') ?></span>
                            <?php if ($activeStock > 0): ?>
                                <span id="stock-status-badge" class="badge bg-light text-accent px-3 py-2">
                                    <i class="fa-solid fa-box-open me-1"></i>Còn <?= $activeStock ?> sản phẩm<?= $hasPerSizeStock && $defaultSize !== '' ? ' (Size ' . $e($defaultSize) . ')' : '' ?>
                                </span>
                            <?php else: ?>
                                <span id="stock-status-badge" class="badge stock-out-badge px-3 py-2">
                                    <i class="fa-solid fa-ban me-1"></i><?= $hasPerSizeStock && $defaultSize !== '' ? 'Size ' . $e($defaultSize) . ' tạm hết hàng' : 'Tạm hết hàng' ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <a href="#reviews-section" class="rating-mini">
                            <i class="fa-solid fa-star"></i>
                            <?= $revSummary['count'] > 0 ? number_format((float) $revSummary['avg'], 1) . ' (' . (int) $revSummary['count'] . ' đánh giá)' : 'Chưa có đánh giá' ?>
                        </a>
                    </div>

                    <h1 class="fw-bold mb-2"><?= $e($p['name']) ?></h1>
                    <?php if ($disc > 0): ?>
                        <div class="d-flex flex-wrap align-items-baseline gap-3 my-3">
                            <div class="price-sale" style="font-size:1.95rem;"><?= number_format($salePrice) ?> VNĐ</div>
                            <div class="price-old" style="font-size:1.05rem;"><?= number_format((float) $p['price']) ?> VNĐ</div>
                            <span class="badge rounded-pill" style="background:#dc2626;color:#fff;">-<?= $disc ?>%</span>
                        </div>
                    <?php else: ?>
                        <div class="price-tag"><?= number_format((float) $p['price']) ?> VNĐ</div>
                    <?php endif; ?>

                    <!-- Chọn Size -->
                    <?php if (!empty($size_options)): ?>
                    <div class="mb-3">
                        <div class="small fw-bold text-muted mb-2">Chọn Size: <span class="text-dark" id="selected-size-label"><?= $e($defaultSize) ?></span></div>
                        <div class="d-flex flex-wrap gap-2" id="size-selector">
                            <?php foreach ($size_options as $sz):
                                $szStock = $hasPerSizeStock ? (int) ($sizeStocks[$sz] ?? 0) : $stock;
                                $isOut = $hasPerSizeStock && $szStock <= 0;
                                $isActive = $sz === $defaultSize;
                            ?>
                                <button
                                    type="button"
                                    class="variant-chip <?= $isActive ? 'active' : '' ?> <?= $isOut ? 'variant-out' : '' ?>"
                                    data-size="<?= $e($sz) ?>"
                                    data-stock="<?= $szStock ?>"
                                    onclick="selectSize(this)"
                                >
                                    <?= $e($sz) ?>
                                    <?php if ($hasPerSizeStock): ?>
                                        <span class="variant-stock-tag"><?= $szStock > 0 ? '(' . $szStock . ')' : '(Hết)' ?></span>
                                    <?php endif; ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Chọn Màu sắc -->
                    <?php if (!empty($color_options)): ?>
                    <div class="mb-3">
                        <div class="small fw-bold text-muted mb-2">Chọn Màu sắc: <span class="text-dark" id="selected-color-label"><?= $e($color_options[0]) ?></span></div>
                        <div class="d-flex flex-wrap gap-2" id="color-selector">
                            <?php foreach ($color_options as $idx => $col): ?>
                                <button type="button" class="variant-chip <?= $idx === 0 ? 'active' : '' ?>" data-color="<?= $e($col) ?>" onclick="selectColor(this)"><?= $e($col) ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <h6 class="fw-bold mt-4">Mô tả sản phẩm</h6>
                    <div class="description-scroll">
                        <?= $p['description'] ?>
                        <hr>
                        <?= $p['content'] ?>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-4 product-action-bar">
                        <div class="quantity-input" style="width: 96px;">
                            <input type="number" id="qty-input" class="form-control py-3 text-center fw-bold" value="1" min="1" max="<?= max(1, $activeStock) ?>" <?= $activeStock <= 0 ? 'disabled' : '' ?>>
                        </div>
                        <button type="button" id="btn-add-to-cart" class="btn btn-outline-dark py-3 px-3 flex-grow-1 fw-bold" <?= $activeStock <= 0 ? 'disabled style="opacity:.55;cursor:not-allowed;"' : '' ?> data-id="<?= $pid ?>" data-name="<?= $e($p['name']) ?>" onclick="addToCart(Number(this.dataset.id), this.dataset.name)">
                            <i class="fa-solid fa-cart-plus me-2"></i> Thêm vào giỏ
                        </button>
                        <button type="button" id="btn-order-now" class="btn-buy flex-grow-1" <?= $activeStock <= 0 ? 'disabled style="opacity:.55;cursor:not-allowed;"' : '' ?> data-id="<?= $pid ?>" data-name="<?= $e($p['name']) ?>" onclick="orderNow(Number(this.dataset.id), this.dataset.name)">
                            <i class="fa-solid fa-bag-shopping me-2"></i> <span id="btn-order-now-label"><?= $activeStock > 0 ? 'Đặt hàng ngay' : 'Hết hàng' ?></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Khu vực Đánh giá & Nhận xét -->
    <div id="reviews-section" class="mt-5 pt-4">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="product-info-panel h-100">
                    <span class="section-eyebrow mb-3"><i class="fa-solid fa-star"></i> Đánh giá sản phẩm</span>
                    <div class="d-flex align-items-baseline gap-3 mb-2">
                        <div class="display-4 fw-bold text-accent"><?= $revSummary['count'] > 0 ? number_format((float) $revSummary['avg'], 1) : '0.0' ?></div>
                        <div>
                            <div class="mb-1">
                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                    <i class="fa-solid fa-star <?= $s <= round((float) $revSummary['avg']) ? 'star-filled' : 'star-empty' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <div class="small text-muted"><?= (int) $revSummary['count'] ?> lượt đánh giá</div>
                        </div>
                    </div>
                    <hr>
                    <?php if ($canReview): ?>
                        <h6 class="fw-bold mb-2"><?= $userReview ? 'Cập nhật đánh giá của bạn' : 'Viết đánh giá của bạn' ?></h6>
                        <form id="reviewForm">
                            <input type="hidden" name="product_id" value="<?= $pid ?>">
                            <input type="hidden" name="rating" id="rating-value" value="<?= (int) ($userReview['rating'] ?? 5) ?>">
                            <div class="star-picker mb-2" id="star-picker">
                                <?php $curStar = (int) ($userReview['rating'] ?? 5); ?>
                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                    <button type="button" data-val="<?= $s ?>" onclick="setRating(<?= $s ?>)">
                                        <i class="fa-solid fa-star <?= $s <= $curStar ? 'star-filled' : 'star-empty' ?>"></i>
                                    </button>
                                <?php endfor; ?>
                            </div>
                            <textarea name="comment" id="review-comment" class="form-control mb-3" rows="3" placeholder="Chia sẻ cảm nhận về chất liệu, form dáng, kích cỡ..." required><?= $e($userReview['comment'] ?? '') ?></textarea>
                            <button type="submit" class="btn btn-main w-100 py-2">Gửi đánh giá</button>
                        </form>
                    <?php elseif ($authUser === null): ?>
                        <p class="small text-muted mb-3">Vui lòng đăng nhập và hoàn thành đơn hàng chứa sản phẩm này để gửi đánh giá.</p>
                        <a href="<?= $e($url('/login')) ?>" class="btn btn-outline-dark w-100 py-2">Đăng nhập</a>
                    <?php else: ?>
                        <div class="small text-muted">
                            <i class="fa-solid fa-circle-info text-accent me-1"></i>
                            Chỉ khách hàng đã mua và hoàn thành đơn hàng chứa sản phẩm này mới có thể đánh giá.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="product-info-panel h-100">
                    <h5 class="fw-bold mb-4">Nhận xét từ khách hàng (<?= count($reviews) ?>)</h5>
                    <?php if (empty($reviews)): ?>
                        <div class="text-center py-5 text-muted">
                            <i class="fa-regular fa-comment-dots fa-3x mb-3 opacity-50"></i>
                            <p class="mb-0">Chưa có nhận xét nào cho sản phẩm này. Hãy là người đầu tiên đánh giá!</p>
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($reviews as $rv): ?>
                            <div class="review-card">
                                <div class="d-flex justify-content-between align-items-start gap-3 mb-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <?php if ($hasAvatar($rv['user_avatar'] ?? null)): ?>
                                            <img src="<?= $e($uploadUrl($rv['user_avatar'])) ?>" class="review-avatar" alt="<?= $e($rv['user_name']) ?>">
                                        <?php else: ?>
                                            <span class="review-avatar user-avatar-fallback" aria-label="<?= $e($rv['user_name']) ?>"><i class="fa-solid fa-user"></i></span>
                                        <?php endif; ?>
                                        <div>
                                            <div class="fw-bold"><?= $e($rv['user_name']) ?></div>
                                            <div>
                                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                                    <i class="fa-solid fa-star small <?= $s <= (int) $rv['rating'] ? 'star-filled' : 'star-empty' ?>"></i>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <small class="text-muted"><?= date('d/m/Y', strtotime((string) $rv['created_at'])) ?></small>
                                </div>
                                <p class="mb-0 text-dark" style="line-height:1.6;"><?= nl2br($e($rv['comment'])) ?></p>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Khu vực Gợi ý sản phẩm liên quan -->
    <?php if (!empty($related_products)): ?>
    <section id="related-products-section" class="mt-5 pt-4">
        <div class="section-title">
            <div>
                <span class="section-eyebrow mb-2"><i class="fa-solid fa-sparkles"></i> Gợi ý dành cho bạn</span>
                <h3 class="fw-bold mb-0">Sản phẩm liên quan</h3>
            </div>
            <?php $moreUrl = !empty($p['cat_slug']) ? $url('/category?slug=' . urlencode((string) $p['cat_slug'])) : $url('/products'); ?>
            <a href="<?= $e($moreUrl) ?>" class="fw-bold text-accent">Xem thêm <i class="fa-solid fa-arrow-right-long ms-1"></i></a>
        </div>
        <div class="row g-2 g-sm-3 g-lg-4">
            <?php foreach ($related_products as $rel):
                $relId = (int) $rel['id'];
                $relFav = in_array($relId, $wishlistIds, true);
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
                        <button class="add-to-cart border-0" type="button" title="Thêm nhanh vào giỏ" data-id="<?= $relId ?>" data-name="<?= $e($rel['name']) ?>" onclick="quickAddRelatedToCart(Number(this.dataset.id), this.dataset.name)">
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

<script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.umd.js"></script>
<script>
    Fancybox.bind("[data-fancybox]", {
        Backdrop: { style: { background: "rgba(0, 0, 0, 0.85)" } },
        Thumbs: false,
        Toolbar: { display: { left: ["infobar"], right: ["close"] } }
    });

    const hasPerSizeStock = <?= json_encode($hasPerSizeStock) ?>;
    const sizeStocksMap = <?= json_encode($sizeStocks, JSON_UNESCAPED_UNICODE) ?>;
    let selectedSize = <?= json_encode($defaultSize) ?>;
    let selectedColor = <?= json_encode($color_options[0] ?? '') ?>;

    function syncStockDisplayForSize(sizeName, stockCount) {
        const badge = document.getElementById('stock-status-badge');
        const qtyInput = document.getElementById('qty-input');
        const addBtn = document.getElementById('btn-add-to-cart');
        const buyBtn = document.getElementById('btn-order-now');
        const buyLabel = document.getElementById('btn-order-now-label');

        if (badge) {
            if (stockCount > 0) {
                badge.className = 'badge bg-light text-accent px-3 py-2';
                const suffix = hasPerSizeStock && sizeName ? ` (Size ${sizeName})` : '';
                badge.innerHTML = `<i class="fa-solid fa-box-open me-1"></i>Còn ${stockCount} sản phẩm${suffix}`;
            } else {
                badge.className = 'badge stock-out-badge px-3 py-2';
                const text = hasPerSizeStock && sizeName ? `Size ${sizeName} tạm hết hàng` : 'Tạm hết hàng';
                badge.innerHTML = `<i class="fa-solid fa-ban me-1"></i>${text}`;
            }
        }

        if (qtyInput) {
            qtyInput.max = String(Math.max(1, stockCount));
            qtyInput.disabled = stockCount <= 0;
            const curVal = parseInt(qtyInput.value, 10) || 1;
            if (stockCount > 0 && curVal > stockCount) {
                qtyInput.value = String(stockCount);
            } else if (curVal < 1) {
                qtyInput.value = '1';
            }
        }

        [addBtn, buyBtn].forEach(el => {
            if (!el) return;
            el.disabled = stockCount <= 0;
            el.style.opacity = stockCount <= 0 ? '.55' : '';
            el.style.cursor = stockCount <= 0 ? 'not-allowed' : '';
        });
        if (buyLabel) {
            buyLabel.textContent = stockCount > 0 ? 'Đặt hàng ngay' : 'Hết hàng';
        }
    }

    function selectSize(btn) {
        document.querySelectorAll('#size-selector .variant-chip').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        selectedSize = btn.dataset.size || '';
        const lbl = document.getElementById('selected-size-label');
        if (lbl) lbl.innerText = selectedSize;

        if (hasPerSizeStock) {
            const st = parseInt(btn.dataset.stock ?? sizeStocksMap[selectedSize] ?? '0', 10) || 0;
            syncStockDisplayForSize(selectedSize, st);
        }
    }

    function selectColor(btn) {
        document.querySelectorAll('#color-selector .variant-chip').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        selectedColor = btn.dataset.color || '';
        const lbl = document.getElementById('selected-color-label');
        if (lbl) lbl.innerText = selectedColor;
    }

    function changeImg(el) {
        const src = el.dataset.src;
        if (!src) return;
        const currentImg = document.getElementById('current-img');
        currentImg.src = src;
        if (currentImg.parentElement) {
            currentImg.parentElement.href = src;
        }
        document.querySelectorAll('.thumb-item').forEach(item => item.classList.remove('active'));
        el.classList.add('active');
    }

    const buyNowUrl = <?= json_encode($url('/api/checkout/buy-now')) ?>;
    const loginUrl = <?= json_encode($url('/login')) ?>;

    function addToCart(id, name) {
        const qtyInput = document.getElementById('qty-input');
        const qty = qtyInput ? Math.max(1, parseInt(qtyInput.value, 10) || 1) : 1;
        const formData = new URLSearchParams();
        formData.append('id', id);
        formData.append('quantity', qty);
        formData.append('size', selectedSize);
        formData.append('color', selectedColor);

        fetch(<?= json_encode($url('/api/cart/add')) ?>, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                document.getElementById('cart-total').innerText = data.total_items;
                const variantTxt = [selectedSize ? 'Size ' + selectedSize : '', selectedColor].filter(Boolean).join(' • ');
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Đã thêm ' + name + (variantTxt ? ' (' + variantTxt + ')' : ''),
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true,
                    iconColor: '#075fb8'
                });
            } else {
                Swal.fire({ icon: 'warning', title: 'Không đủ tồn kho', text: data.message || 'Vui lòng kiểm tra lại số lượng.', confirmButtonColor: '#075fb8' });
            }
        });
    }

    function quickAddRelatedToCart(id, name) {
        const formData = new URLSearchParams();
        formData.append('id', id);
        formData.append('quantity', '1');

        fetch(<?= json_encode($url('/api/cart/add')) ?>, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                const badge = document.getElementById('cart-total');
                if (badge) badge.innerText = data.total_items;
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Đã thêm ' + name + ' vào giỏ',
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true,
                    iconColor: '#075fb8'
                });
            } else {
                Swal.fire({ icon: 'warning', title: 'Không thể thêm', text: data.message || 'Vui lòng thử lại.', confirmButtonColor: '#075fb8' });
            }
        });
    }

    function orderNow(id, name) {
        const qtyInput = document.getElementById('qty-input');
        const qty = qtyInput ? Math.max(1, parseInt(qtyInput.value, 10) || 1) : 1;
        const formData = new URLSearchParams();
        formData.append('id', id);
        formData.append('quantity', qty);
        formData.append('size', selectedSize);
        formData.append('color', selectedColor);

        fetch(buyNowUrl, { method: 'POST', body: formData })
        .then(async res => ({ httpStatus: res.status, data: await res.json() }))
        .then(({ httpStatus, data }) => {
            if (httpStatus === 401 || data.status === 'unauthenticated') {
                Swal.fire({
                    icon: 'info',
                    title: 'Vui lòng đăng nhập',
                    text: 'Đăng nhập để thanh toán ngay sản phẩm "' + name + '".',
                    showCancelButton: true,
                    confirmButtonText: 'Đăng nhập ngay',
                    cancelButtonText: 'Để sau',
                    confirmButtonColor: '#075fb8'
                }).then(r => {
                    if (r.isConfirmed) window.location.href = data.login_url || loginUrl;
                });
                return;
            }
            if (data.status !== 'success') {
                Swal.fire({ icon: 'warning', title: 'Không thể đặt hàng', text: data.message || 'Vui lòng kiểm tra lại số lượng.', confirmButtonColor: '#075fb8' });
                return;
            }
            window.location.href = data.redirect;
        });
    }

    function setRating(val) {
        document.getElementById('rating-value').value = val;
        document.querySelectorAll('#star-picker button').forEach(btn => {
            const star = parseInt(btn.dataset.val, 10);
            const icon = btn.querySelector('i');
            icon.classList.toggle('star-filled', star <= val);
            icon.classList.toggle('star-empty', star > val);
        });
    }

    const reviewForm = document.getElementById('reviewForm');
    if (reviewForm) {
        reviewForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const params = new URLSearchParams(new FormData(reviewForm));
            fetch(<?= json_encode($url('/api/reviews')) ?>, { method: 'POST', body: params })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire({ icon: 'success', title: 'Thành công', text: data.message, showConfirmButton: false, timer: 1600, iconColor: '#075fb8' })
                        .then(() => location.reload());
                } else {
                    Swal.fire({ icon: 'warning', title: 'Chưa thể gửi', text: data.message || 'Có lỗi xảy ra.', confirmButtonColor: '#075fb8' });
                }
            });
        });
    }
</script>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
