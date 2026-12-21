<?php
require dirname(__DIR__) . '/layouts/header.php';
$groups = $category_groups ?? ['nam' => [], 'nu' => [], 'unisex' => []];
$gender = $gender ?? '';
?>

<div class="container my-5">
    <div class="product-list-head">
        <div class="row g-3 align-items-center">
            <div class="col-lg-7">
                <span class="section-eyebrow mb-3"><i class="fa-solid fa-store"></i> Bộ sưu tập thời trang</span>
                <h1 class="fw-bold mb-2">
                    <?php if ($gender === 'nam'): ?>
                        Thời trang Nam
                    <?php elseif ($gender === 'nu'): ?>
                        Thời trang Nữ
                    <?php elseif ($gender === 'unisex'): ?>
                        Phụ kiện & Đồ Unisex
                    <?php else: ?>
                        Tất cả sản phẩm
                    <?php endif; ?>
                </h1>
                <p class="mb-0 opacity-75">Lọc nhanh theo nhóm đồ Nam, đồ Nữ, danh mục và khoảng giá để chọn đúng outfit cần mua.</p>
            </div>
            <div class="col-lg-5">
                <form action="<?= $e($url('/products')) ?>" method="GET" class="d-flex gap-2">
                    <input type="hidden" name="category" value="<?= $e($cat_id) ?>">
                    <input type="hidden" name="gender" value="<?= $e($gender) ?>">
                    <input type="hidden" name="min_price" value="<?= $e($min_price) ?>">
                    <input type="hidden" name="max_price" value="<?= $e($max_price) ?>">
                    <input type="text" name="search" class="form-control py-3" placeholder="Tìm áo, váy, quần, phụ kiện..." value="<?= $e($search) ?>">
                    <button class="btn btn-light fw-bold px-4 text-accent" type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
                </form>
            </div>
        </div>
    </div>

    <!-- Bảng danh mục 2 cột NAM / NỮ trực quan -->
    <div class="gender-directory">
        <div class="row g-4">
            <div class="col-md-6 gender-col-divider">
                <a href="<?= $e($url('/products?gender=nam')) ?>" class="gender-col-title <?= $gender === 'nam' && !$cat_id ? 'active' : '' ?>">
                    NAM <span style="font-size:.95rem;">↗</span>
                </a>
                <?php if (empty($groups['nam'])): ?>
                    <div class="small text-muted py-2">Chưa có danh mục đồ Nam. Bạn có thể phân loại thêm trong Quản trị &gt; Danh mục.</div>
                <?php else: ?>
                    <?php foreach ($groups['nam'] as $c): ?>
                    <a href="<?= $e($url('/products?category=' . (int) $c['id'] . '&gender=nam')) ?>" class="gender-cat-row <?= (string) $cat_id === (string) $c['id'] ? 'active' : '' ?>">
                        <div class="d-flex align-items-center gap-3">
                            <?php if (!empty($c['preview_image'])): ?>
                                <img src="<?= $e($uploadUrl($c['preview_image'])) ?>" class="gender-cat-thumb" alt="<?= $e($c['name']) ?>">
                            <?php else: ?>
                                <span class="gender-cat-thumb"><i class="fa-solid fa-shirt"></i></span>
                            <?php endif; ?>
                            <span class="fw-semibold"><?= $e($c['name']) ?></span>
                        </div>
                        <span class="d-flex align-items-center gap-2 text-muted small">
                            <span><?= (int) ($c['product_count'] ?? 0) ?></span>
                            <i class="fa-solid fa-chevron-right" style="font-size:.75rem;"></i>
                        </span>
                    </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="col-md-6 ps-md-4">
                <a href="<?= $e($url('/products?gender=nu')) ?>" class="gender-col-title <?= $gender === 'nu' && !$cat_id ? 'active' : '' ?>">
                    NỮ <span style="font-size:.95rem;">↗</span>
                </a>
                <?php if (empty($groups['nu'])): ?>
                    <div class="small text-muted py-2">Chưa có danh mục đồ Nữ. Bạn có thể phân loại thêm trong Quản trị &gt; Danh mục.</div>
                <?php else: ?>
                    <?php foreach ($groups['nu'] as $c): ?>
                    <a href="<?= $e($url('/products?category=' . (int) $c['id'] . '&gender=nu')) ?>" class="gender-cat-row <?= (string) $cat_id === (string) $c['id'] ? 'active' : '' ?>">
                        <div class="d-flex align-items-center gap-3">
                            <?php if (!empty($c['preview_image'])): ?>
                                <img src="<?= $e($uploadUrl($c['preview_image'])) ?>" class="gender-cat-thumb" alt="<?= $e($c['name']) ?>">
                            <?php else: ?>
                                <span class="gender-cat-thumb"><i class="fa-solid fa-person-dress"></i></span>
                            <?php endif; ?>
                            <span class="fw-semibold"><?= $e($c['name']) ?></span>
                        </div>
                        <span class="d-flex align-items-center gap-2 text-muted small">
                            <span><?= (int) ($c['product_count'] ?? 0) ?></span>
                            <i class="fa-solid fa-chevron-right" style="font-size:.75rem;"></i>
                        </span>
                    </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($groups['unisex'])): ?>
        <div class="pt-3 mt-3 border-top d-flex flex-wrap align-items-center gap-2">
            <a href="<?= $e($url('/products?gender=unisex')) ?>" class="small fw-bold text-uppercase me-2 <?= $gender === 'unisex' && !$cat_id ? 'text-accent' : 'text-muted' ?>">
                Phụ kiện &amp; Chung ↗
            </a>
            <?php foreach ($groups['unisex'] as $c): ?>
                <a href="<?= $e($url('/products?category=' . (int) $c['id'] . '&gender=unisex')) ?>" class="category-chip py-2 px-3 <?= (string) $cat_id === (string) $c['id'] ? 'active' : '' ?>" style="font-size:.86rem;">
                    <?php if (!empty($c['preview_image'])): ?>
                        <img src="<?= $e($uploadUrl($c['preview_image'])) ?>" class="sidebar-cat-thumb me-2" alt="<?= $e($c['name']) ?>">
                    <?php endif; ?>
                    <?= $e($c['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="row g-4">
        <div class="col-lg-3">
            <button
                class="mobile-filter-toggle d-lg-none mb-3"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mobileProductsFilter"
                aria-expanded="false"
                aria-controls="mobileProductsFilter"
            >
                <span><i class="fa-solid fa-sliders me-2 text-accent"></i>Bộ lọc danh mục &amp; khoảng giá</span>
                <i class="fa-solid fa-chevron-down filter-chevron text-muted"></i>
            </button>
            <div class="collapse d-lg-block" id="mobileProductsFilter">
            <form id="filterForm" action="<?= $e($url('/products')) ?>" method="GET">
                <div class="filter-sidebar">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h6 class="fw-bold mb-0"><i class="fa-solid fa-layer-group me-2 text-accent"></i>Danh mục</h6>
                        <a href="<?= $e($url('/products')) ?>" class="small fw-bold text-accent">Xóa lọc</a>
                    </div>

                    <a href="<?= $e($url('/products')) ?>" class="cat-link mb-3 <?= !$cat_id && !$gender ? 'active' : '' ?>">
                        <span><i class="fa-solid fa-border-all me-2"></i>Tất cả sản phẩm</span>
                    </a>

                    <!-- Nhóm Đồ Nam -->
                    <div class="sidebar-gender-group">
                        <div class="sidebar-gender-head">
                            <a href="<?= $e($url('/products?gender=nam')) ?>" class="<?= $gender === 'nam' && !$cat_id ? 'active' : '' ?>">NAM ↗</a>
                            <i class="fa-solid fa-chevron-down small text-muted"></i>
                        </div>
                        <?php foreach ($groups['nam'] as $c): ?>
                            <a href="<?= $e($url('/products?category=' . (int) $c['id'] . '&gender=nam')) ?>" class="cat-link py-2 px-2 mb-1 <?= (string) $cat_id === (string) $c['id'] ? 'active' : '' ?>">
                                <span class="d-flex align-items-center gap-2">
                                    <?php if (!empty($c['preview_image'])): ?>
                                        <img src="<?= $e($uploadUrl($c['preview_image'])) ?>" class="sidebar-cat-thumb" alt="<?= $e($c['name']) ?>" loading="lazy" decoding="async">
                                    <?php else: ?>
                                        <span class="sidebar-cat-thumb"><i class="fa-solid fa-shirt"></i></span>
                                    <?php endif; ?>
                                    <span class="small"><?= $e($c['name']) ?></span>
                                </span>
                                <small class="opacity-75"><?= (int) ($c['product_count'] ?? 0) ?></small>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <!-- Nhóm Đồ Nữ -->
                    <div class="sidebar-gender-group">
                        <div class="sidebar-gender-head">
                            <a href="<?= $e($url('/products?gender=nu')) ?>" class="<?= $gender === 'nu' && !$cat_id ? 'active' : '' ?>">NỮ ↗</a>
                            <i class="fa-solid fa-chevron-down small text-muted"></i>
                        </div>
                        <?php foreach ($groups['nu'] as $c): ?>
                            <a href="<?= $e($url('/products?category=' . (int) $c['id'] . '&gender=nu')) ?>" class="cat-link py-2 px-2 mb-1 <?= (string) $cat_id === (string) $c['id'] ? 'active' : '' ?>">
                                <span class="d-flex align-items-center gap-2">
                                    <?php if (!empty($c['preview_image'])): ?>
                                        <img src="<?= $e($uploadUrl($c['preview_image'])) ?>" class="sidebar-cat-thumb" alt="<?= $e($c['name']) ?>" loading="lazy" decoding="async">
                                    <?php else: ?>
                                        <span class="sidebar-cat-thumb"><i class="fa-solid fa-person-dress"></i></span>
                                    <?php endif; ?>
                                    <span class="small"><?= $e($c['name']) ?></span>
                                </span>
                                <small class="opacity-75"><?= (int) ($c['product_count'] ?? 0) ?></small>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <!-- Nhóm Phụ kiện & Chung -->
                    <?php if (!empty($groups['unisex'])): ?>
                    <div class="sidebar-gender-group mb-4">
                        <div class="sidebar-gender-head">
                            <a href="<?= $e($url('/products?gender=unisex')) ?>" class="<?= $gender === 'unisex' && !$cat_id ? 'active' : '' ?>">PHỤ KIỆN &amp; CHUNG ↗</a>
                            <i class="fa-solid fa-chevron-down small text-muted"></i>
                        </div>
                        <?php foreach ($groups['unisex'] as $c): ?>
                            <a href="<?= $e($url('/products?category=' . (int) $c['id'] . '&gender=unisex')) ?>" class="cat-link py-2 px-2 mb-1 <?= (string) $cat_id === (string) $c['id'] ? 'active' : '' ?>">
                                <span class="d-flex align-items-center gap-2">
                                    <?php if (!empty($c['preview_image'])): ?>
                                        <img src="<?= $e($uploadUrl($c['preview_image'])) ?>" class="sidebar-cat-thumb" alt="<?= $e($c['name']) ?>" loading="lazy" decoding="async">
                                    <?php else: ?>
                                        <span class="sidebar-cat-thumb"><i class="fa-solid fa-bag-shopping"></i></span>
                                    <?php endif; ?>
                                    <span class="small"><?= $e($c['name']) ?></span>
                                </span>
                                <small class="opacity-75"><?= (int) ($c['product_count'] ?? 0) ?></small>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <input type="hidden" name="category" value="<?= $e($cat_id) ?>">
                    <input type="hidden" name="gender" value="<?= $e($gender) ?>">

                    <h6 class="fw-bold mb-3"><i class="fa-solid fa-tags me-2 text-accent"></i>Khoảng giá</h6>
                    <div id="price-slider" class="price-slider-ui"></div>
                    <div class="d-flex justify-content-between mt-3 fw-bold small">
                        <span id="min-label">0đ</span>
                        <span id="max-label">0đ</span>
                    </div>
                    <input type="hidden" name="search" value="<?= $e($search) ?>">
                    <input type="hidden" name="min_price" id="min_price" value="<?= $e($min_price) ?>">
                    <input type="hidden" name="max_price" id="max_price" value="<?= $e($max_price) ?>">

                    <button type="submit" class="btn btn-main w-100 py-3 mt-4">Lọc sản phẩm</button>
                </div>
            </form>
            </div>
        </div>

        <div class="col-lg-9">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-1">Danh sách sản phẩm</h5>
                    <div class="small text-muted">Hiển thị <?= count($products) ?> sản phẩm trong trang này</div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <?php if (!empty($flash_sale_active)): ?>
                        <?php $saleToggleUrl = !empty($only_sale) ? $url('/products?gender=' . urlencode((string) $gender) . '&category=' . urlencode((string) $cat_id)) : $url('/products?sale=1&gender=' . urlencode((string) $gender) . '&category=' . urlencode((string) $cat_id)); ?>
                        <a href="<?= $e($saleToggleUrl) ?>" class="sale-filter-pill <?= !empty($only_sale) ? 'active' : '' ?>">
                            <i class="fa-solid fa-bolt"></i> Đang giảm giá
                        </a>
                    <?php endif; ?>
                    <span class="section-eyebrow"><i class="fa-solid fa-circle-check"></i> Hàng chọn lọc</span>
                </div>
            </div>

            <?php if (empty($products)): ?>
                <div class="card border-0 shadow-sm rounded-4 text-center py-5">
                    <i class="fa-solid fa-shirt fa-3x text-muted mb-3"></i>
                    <p class="text-muted mb-0">Không tìm thấy sản phẩm phù hợp với bộ lọc hiện tại.</p>
                </div>
            <?php else: ?>
            <div class="row g-2 g-sm-3 g-lg-4">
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
                            <?php else: ?>
                                <div class="watermark">Mới</div>
                            <?php endif; ?>
                            <button type="button" class="wishlist-btn <?= $isFav ? 'active' : '' ?>" data-wishlist-id="<?= $pid ?>" onclick="toggleWishlist(<?= $pid ?>, this)" title="Yêu thích">
                                <i class="<?= $isFav ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                            </button>
                            <?php if ($stock > 0): ?>
                            <button class="add-quick border-0" type="button" onclick='addToCart(<?= $pid ?>, <?= json_encode($p['name'], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                <i class="fa-solid fa-cart-plus"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                        <div class="card-body text-center">
                            <div class="small text-accent fw-bold mb-2"><?= $e($p['cat_name'] ?? '') ?></div>
                            <a href="<?= $e($url('/product-detail?slug=' . urlencode((string) $p['slug']))) ?>" class="text-dark">
                                <h6 class="fw-bold mb-2"><?= $e($p['name']) ?></h6>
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
            <?php endif; ?>

            <?php if ($total_pages > 1): ?>
            <nav class="mt-5">
                <ul class="pagination justify-content-center">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?= $i === (int) $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= $e($url('/products?page=' . $i . '&sale=' . (!empty($only_sale) ? '1' : '') . '&gender=' . urlencode((string) $gender) . '&category=' . urlencode((string) $cat_id) . '&search=' . urlencode((string) $search) . '&min_price=' . urlencode((string) $min_price) . '&max_price=' . urlencode((string) $max_price))) ?>"><?= $i ?></a>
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
            $("#min-label").text(new Intl.NumberFormat('vi-VN').format(ui.values[0]) + "đ");
            $("#max-label").text(new Intl.NumberFormat('vi-VN').format(ui.values[1]) + "đ");
        }
    });
    $("#min-label").text(new Intl.NumberFormat('vi-VN').format($("#price-slider").slider("values", 0)) + "đ");
    $("#max-label").text(new Intl.NumberFormat('vi-VN').format($("#price-slider").slider("values", 1)) + "đ");
});

function addToCart(id, name) {
    const params = new URLSearchParams();
    params.append('id', id);
    fetch(<?= json_encode($url('/api/cart/add')) ?>, { method: 'POST', body: params })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            document.getElementById('cart-total').innerText = data.total_items;
            Swal.fire({ icon: 'success', title: 'Thêm thành công', text: name, showConfirmButton: false, timer: 1500, iconColor: '#075fb8' });
        } else {
            Swal.fire({ icon: 'warning', title: 'Thông báo', text: data.message || 'Không thể thêm sản phẩm.', confirmButtonColor: '#075fb8' });
        }
    });
}
</script>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
