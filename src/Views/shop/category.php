<?php require dirname(__DIR__) . '/layouts/header.php'; ?>

<style>
    .cat-header { background: linear-gradient(135deg, var(--accent), #0ea5e9); color: #fff; border-radius: 22px; padding: 34px; margin-bottom: 28px; }
    .cat-header .text-muted { color: rgba(255,255,255,.78)!important; }
    .cat-scroll { max-height: 240px; overflow-y: auto; padding-right: 6px; margin-bottom: 25px; }
    .cat-item { display: block; padding: 10px 12px; color: #263247; border-radius: 12px; margin-bottom: 6px; }
    .cat-item:hover, .cat-item.active { background: var(--accent); color: #fff!important; font-weight: 700; }
</style>

<div class="container my-5">
    <div class="cat-header text-center">
        <h2 class="fw-bold text-uppercase m-0"><?= $e($category['name']) ?></h2>
        <p class="text-muted mt-2 mb-0">Khám phá các mẫu thời trang mới trong danh mục này</p>
    </div>

    <div class="row g-4">
        <div class="col-lg-3">
            <?php $groups = $category_groups ?? ['nam' => [], 'nu' => [], 'unisex' => []]; ?>
            <button
                class="mobile-filter-toggle d-lg-none mb-3"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mobileCategoryFilter"
                aria-expanded="false"
                aria-controls="mobileCategoryFilter"
            >
                <span><i class="fa-solid fa-sliders me-2 text-accent"></i>Danh mục &amp; lọc theo giá</span>
                <i class="fa-solid fa-chevron-down filter-chevron text-muted"></i>
            </button>
            <div class="collapse d-lg-block" id="mobileCategoryFilter">
            <div class="filter-sidebar">
                <h6 class="fw-bold mb-3"><i class="fa-solid fa-layer-group me-2 text-accent"></i>Danh mục Nam / Nữ</h6>

                <div class="sidebar-gender-group">
                    <div class="sidebar-gender-head">
                        <a href="<?= $e($url('/products?gender=nam')) ?>">NAM ↗</a>
                        <i class="fa-solid fa-chevron-down small text-muted"></i>
                    </div>
                    <?php foreach ($groups['nam'] as $c): ?>
                        <a href="<?= $e($url('/category?slug=' . urlencode((string) $c['slug']))) ?>" class="cat-link py-2 px-2 mb-1 <?= $slug === $c['slug'] ? 'active' : '' ?>">
                            <span class="d-flex align-items-center gap-2">
                                <?php if (!empty($c['preview_image'])): ?>
                                    <img src="<?= $e($uploadUrl($c['preview_image'])) ?>" class="sidebar-cat-thumb" alt="<?= $e($c['name']) ?>" loading="lazy" decoding="async">
                                <?php else: ?>
                                    <span class="sidebar-cat-thumb"><i class="fa-solid fa-shirt"></i></span>
                                <?php endif; ?>
                                <span class="small"><?= $e($c['name']) ?></span>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>

                <div class="sidebar-gender-group">
                    <div class="sidebar-gender-head">
                        <a href="<?= $e($url('/products?gender=nu')) ?>">NỮ ↗</a>
                        <i class="fa-solid fa-chevron-down small text-muted"></i>
                    </div>
                    <?php foreach ($groups['nu'] as $c): ?>
                        <a href="<?= $e($url('/category?slug=' . urlencode((string) $c['slug']))) ?>" class="cat-link py-2 px-2 mb-1 <?= $slug === $c['slug'] ? 'active' : '' ?>">
                            <span class="d-flex align-items-center gap-2">
                                <?php if (!empty($c['preview_image'])): ?>
                                    <img src="<?= $e($uploadUrl($c['preview_image'])) ?>" class="sidebar-cat-thumb" alt="<?= $e($c['name']) ?>" loading="lazy" decoding="async">
                                <?php else: ?>
                                    <span class="sidebar-cat-thumb"><i class="fa-solid fa-person-dress"></i></span>
                                <?php endif; ?>
                                <span class="small"><?= $e($c['name']) ?></span>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>

                <?php if (!empty($groups['unisex'])): ?>
                <div class="sidebar-gender-group mb-4">
                    <div class="sidebar-gender-head">
                        <a href="<?= $e($url('/products?gender=unisex')) ?>">PHỤ KIỆN &amp; CHUNG ↗</a>
                        <i class="fa-solid fa-chevron-down small text-muted"></i>
                    </div>
                    <?php foreach ($groups['unisex'] as $c): ?>
                        <a href="<?= $e($url('/category?slug=' . urlencode((string) $c['slug']))) ?>" class="cat-link py-2 px-2 mb-1 <?= $slug === $c['slug'] ? 'active' : '' ?>">
                            <span class="d-flex align-items-center gap-2">
                                <?php if (!empty($c['preview_image'])): ?>
                                    <img src="<?= $e($uploadUrl($c['preview_image'])) ?>" class="sidebar-cat-thumb" alt="<?= $e($c['name']) ?>" loading="lazy" decoding="async">
                                <?php else: ?>
                                    <span class="sidebar-cat-thumb"><i class="fa-solid fa-bag-shopping"></i></span>
                                <?php endif; ?>
                                <span class="small"><?= $e($c['name']) ?></span>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <h6 class="fw-bold mb-3">Lọc theo giá</h6>
                <div id="price-slider" class="price-slider-ui"></div>
                <div class="d-flex justify-content-between mt-3 fw-bold small mb-4">
                    <span id="min-label">0đ</span>
                    <span id="max-label">0đ</span>
                </div>

                <form action="<?= $e($url('/category')) ?>" method="GET">
                    <input type="hidden" name="slug" value="<?= $e($slug) ?>">
                    <input type="hidden" name="min_price" id="min_price" value="<?= $e($min_price) ?>">
                    <input type="hidden" name="max_price" id="max_price" value="<?= $e($max_price) ?>">
                    <button type="submit" class="btn btn-main w-100 py-3 fw-bold small">Áp dụng lọc</button>
                </form>
            </div>
            </div>
        </div>

        <div class="col-lg-9">
            <div class="row g-2 g-sm-3 g-lg-4">
                <?php if (empty($products)): ?>
                    <div class="col-12 text-center py-5">
                        <i class="fa-solid fa-face-frown fa-3x text-muted mb-3"></i>
                        <p class="text-muted">Không có sản phẩm nào trong khoảng giá này.</p>
                    </div>
                <?php endif; ?>

                <?php foreach ($products as $p):
                    $pid = (int) $p['id'];
                    $isFav = in_array($pid, $wishlistIds, true);
                    $stock = (int) ($p['stock_quantity'] ?? 0);
                    $disc = \App\Services\ProductService::activeDiscountPercent($p);
                    $salePrice = \App\Services\ProductService::effectivePrice($p);
                    $rev = $review_summaries[$pid] ?? null;
                ?>
                <div class="col-6 col-md-4">
                    <div class="card prod-card h-100">
                        <div class="img-box">
                            <a href="<?= $e($url('/product-detail?slug=' . urlencode((string) $p['slug']))) ?>">
                                <img src="<?= $e($uploadUrl($p['main_image'])) ?>" alt="<?= $e($p['name']) ?>" loading="lazy" decoding="async">
                            </a>
                            <?php if ($stock <= 0): ?>
                                <div class="watermark stock-out-badge">Hết hàng</div>
                            <?php elseif ($disc > 0): ?>
                                <div class="discount-badge">-<?= $disc ?>%</div>
                            <?php endif; ?>
                            <button type="button" class="wishlist-btn <?= $isFav ? 'active' : '' ?>" data-wishlist-id="<?= $pid ?>" onclick="toggleWishlist(<?= $pid ?>, this)" title="Yêu thích">
                                <i class="<?= $isFav ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                            </button>
                            <?php if ($stock > 0): ?>
                            <button type="button" class="add-quick border-0" onclick='addToCart(<?= $pid ?>, <?= json_encode($p['name'], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                <i class="fa-solid fa-cart-plus"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                        <div class="card-body text-center">
                            <a href="<?= $e($url('/product-detail?slug=' . urlencode((string) $p['slug']))) ?>" class="text-dark">
                                <h6 class="fw-bold text-uppercase mb-2" style="font-size: 0.8rem; letter-spacing: 0.5px;"><?= $e($p['name']) ?></h6>
                            </a>
                            <?php if ($rev !== null && $rev['count'] > 0): ?>
                                <div class="rating-mini mb-1"><i class="fa-solid fa-star"></i> <?= number_format($rev['avg'], 1) ?> <span class="text-muted fw-normal">(<?= $rev['count'] ?>)</span></div>
                            <?php endif; ?>
                            <?php if ($disc > 0): ?>
                                <div class="price-wrap">
                                    <span class="price-sale"><?= number_format($salePrice) ?>đ</span>
                                    <span class="price-old"><?= number_format((float) $p['price']) ?>đ</span>
                                </div>
                            <?php else: ?>
                                <div class="price-text"><?= number_format((float) $p['price']) ?>đ</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <?php if ($total_pages > 1): ?>
            <nav class="mt-5">
                <ul class="pagination justify-content-center">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?= $i === (int) $page ? 'active' : '' ?>">
                            <a class="page-link border-0 shadow-sm mx-1 rounded-3" href="<?= $e($url('/category?slug=' . urlencode((string) $slug) . '&page=' . $i . '&min_price=' . urlencode((string) $min_price) . '&max_price=' . urlencode((string) $max_price))) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>

<script>
$(function() {
    $("#price-slider").slider({
        range: true,
        min: <?= (float) $db_min ?>,
        max: <?= (float) $db_max ?>,
        values: [<?= (float) ($min_price ?: $db_min) ?>, <?= (float) ($max_price ?: $db_max) ?>],
        slide: function(e, ui) {
            $("#min_price").val(ui.values[0]);
            $("#max_price").val(ui.values[1]);
            $("#min-label").text(new Intl.NumberFormat().format(ui.values[0]) + "đ");
            $("#max-label").text(new Intl.NumberFormat().format(ui.values[1]) + "đ");
        }
    });
    $("#min-label").text(new Intl.NumberFormat().format($("#price-slider").slider("values", 0)) + "đ");
    $("#max-label").text(new Intl.NumberFormat().format($("#price-slider").slider("values", 1)) + "đ");
});

function addToCart(id, name) {
    const params = new URLSearchParams();
    params.append('id', id);
    fetch(<?= json_encode($url('/api/cart/add')) ?>, { method: 'POST', body: params })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            document.getElementById('cart-total').innerText = data.total_items;
            Swal.fire({ icon: 'success', title: 'Đã thêm', text: name, showConfirmButton: false, timer: 1500 });
        } else {
            Swal.fire({ icon: 'warning', title: 'Thông báo', text: data.message || 'Không thể thêm sản phẩm.', confirmButtonColor: '#075fb8' });
        }
    });
}
</script>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
