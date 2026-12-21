<?php require dirname(__DIR__) . '/layouts/header.php'; ?>

<!-- Hero Banner Carousel tràn viền toàn màn hình (phong cách YODY) -->
<section class="hero-fullbleed-wrap">
    <div id="mainBannerCarousel" class="carousel slide hero-fullbleed-carousel" data-bs-ride="carousel" data-bs-interval="4000">
        <div class="carousel-indicators hero-dots">
            <button type="button" data-bs-target="#mainBannerCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
            <button type="button" data-bs-target="#mainBannerCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
            <button type="button" data-bs-target="#mainBannerCarousel" data-bs-slide-to="2" aria-label="Slide 3"></button>
        </div>

        <div class="carousel-inner">
            <div class="carousel-item active">
                <img src="<?= $e($uploadUrl('bannner1.webp')) ?>" class="d-block w-100 hero-slide-img" alt="Thời trang xanh hiện đại">
            </div>
            <div class="carousel-item">
                <img src="<?= $e($uploadUrl('bannner2.webp')) ?>" class="d-block w-100 hero-slide-img" alt="Black Friday Sale">
            </div>
            <div class="carousel-item">
                <img src="<?= $e($uploadUrl('banner1.webp')) ?>" class="d-block w-100 hero-slide-img" alt="Xu hướng mới">
            </div>
        </div>

        <button class="carousel-control-prev hero-arrow-btn" type="button" data-bs-target="#mainBannerCarousel" data-bs-slide="prev" aria-label="Previous">
            <span class="hero-arrow-circle"><i class="fa-solid fa-chevron-left"></i></span>
        </button>
        <button class="carousel-control-next hero-arrow-btn" type="button" data-bs-target="#mainBannerCarousel" data-bs-slide="next" aria-label="Next">
            <span class="hero-arrow-circle"><i class="fa-solid fa-chevron-right"></i></span>
        </button>
    </div>
</section>

<div class="container my-4">
    <div class="row g-3 mt-1">
        <div class="col-md-4">
            <div class="feature-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="contact-icon-box"><i class="fa-solid fa-truck-fast"></i></div>
                    <div><div class="fw-bold">Giao hàng nhanh</div><div class="small text-muted">Hỗ trợ nội thành và toàn quốc</div></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="feature-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="contact-icon-box"><i class="fa-solid fa-ruler"></i></div>
                    <div><div class="fw-bold">Size rõ ràng</div><div class="small text-muted">Bảng size dễ chọn theo dáng người</div></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="feature-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="contact-icon-box"><i class="fa-solid fa-rotate-left"></i></div>
                    <div><div class="fw-bold">Đổi trả linh hoạt</div><div class="small text-muted">Hỗ trợ đổi size và lỗi sản phẩm</div></div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($flash_sale_active) && !empty($sale_prods)): ?>
<div class="container my-5" id="flash-sale-section">
    <div class="flash-sale-box">
        <div class="flash-sale-head">
            <h2 class="flash-sale-title">
                <i class="fa-solid fa-bolt text-warning"></i> <?= $e($flash_sale['title'] ?? 'FLASH SALE') ?>
            </h2>
            <div class="flash-countdown" id="flash-countdown" data-end-ts="<?= (int) ($flash_sale_end_ts ?? 0) ?>" data-has-deadline="<?= !empty($flash_sale_has_deadline) ? '1' : '0' ?>">
                <span>Kết thúc sau</span>
                <span class="countdown-box" id="fs-hours">00</span>
                <span>:</span>
                <span class="countdown-box" id="fs-mins">00</span>
                <span>:</span>
                <span class="countdown-box" id="fs-secs">00</span>
            </div>
        </div>
        <div class="flash-sale-body">
            <div class="row g-2 g-sm-3 g-lg-4">
                <?php foreach ($sale_prods as $p):
                    $pid = (int) $p['id'];
                    $isFav = in_array($pid, $wishlistIds, true);
                    $stock = (int) ($p['stock_quantity'] ?? 0);
                    $disc = \App\Services\ProductService::activeDiscountPercent($p, true);
                    $salePrice = \App\Services\ProductService::effectivePrice($p, true);
                    $rev = $review_summaries[$pid] ?? null;
                ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="card prod-card h-100">
                        <div class="prod-img-box">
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
                            <button class="add-to-cart border-0" type="button" onclick='addToCart(<?= $pid ?>, <?= json_encode($p['name'], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                <i class="fa-solid fa-cart-plus"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                        <div class="card-body text-center">
                            <div class="price-wrap mb-2">
                                <span class="price-sale fs-5"><?= number_format($salePrice) ?>đ</span>
                                <span class="price-old"><?= number_format((float) $p['price']) ?>đ</span>
                            </div>
                            <a href="<?= $e($url('/product-detail?slug=' . urlencode((string) $p['slug']))) ?>" class="text-dark">
                                <h6 class="fw-bold mb-1"><?= $e($p['name']) ?></h6>
                            </a>
                            <?php if ($rev !== null && $rev['count'] > 0): ?>
                                <div class="rating-mini mt-1"><i class="fa-solid fa-star"></i> <?= number_format($rev['avg'], 1) ?> <span class="text-muted fw-normal">(<?= $rev['count'] ?>)</span></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-4">
                <a href="<?= $e($url('/products?sale=1')) ?>" class="btn-sale-more">Xem thêm <i class="fa-solid fa-arrow-right-long"></i></a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="container my-5">
    <div class="section-title">
        <div>
            <span class="section-eyebrow mb-2"><i class="fa-solid fa-shirt"></i> Hàng mới về</span>
            <h2 class="fw-bold mb-0">Thời trang vừa cập nhật</h2>
        </div>
        <a href="<?= $e($url('/products')) ?>" class="fw-bold text-accent">Xem tất cả <i class="fa-solid fa-arrow-right-long ms-1"></i></a>
    </div>
    <div class="row g-2 g-sm-3 g-lg-4">
        <?php foreach ($prods as $p):
            $pid = (int) $p['id'];
            $isFav = in_array($pid, $wishlistIds, true);
            $stock = (int) ($p['stock_quantity'] ?? 0);
            $disc = \App\Services\ProductService::activeDiscountPercent($p, !empty($flash_sale_active));
            $salePrice = \App\Services\ProductService::effectivePrice($p, !empty($flash_sale_active));
            $rev = $review_summaries[$pid] ?? null;
        ?>
        <div class="col-6 col-md-4 col-lg-3">
            <div class="card prod-card h-100">
                <div class="prod-img-box">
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
                    <button class="add-to-cart border-0" type="button" onclick='addToCart(<?= $pid ?>, <?= json_encode($p['name'], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                        <i class="fa-solid fa-cart-plus"></i>
                    </button>
                    <?php endif; ?>
                </div>
                <div class="card-body text-center">
                    <a href="<?= $e($url('/product-detail?slug=' . urlencode((string) $p['slug']))) ?>" class="text-dark">
                        <h6 class="fw-bold mb-2"><?= $e($p['name']) ?></h6>
                    </a>
                    <?php if ($rev !== null && $rev['count'] > 0): ?>
                        <div class="rating-mini mb-1"><i class="fa-solid fa-star"></i> <?= number_format($rev['avg'], 1) ?> <span class="text-muted fw-normal">(<?= $rev['count'] ?>)</span></div>
                    <?php endif; ?>
                    <?php if ($disc > 0): ?>
                        <div class="price-wrap">
                            <span class="price-sale fs-5"><?= number_format($salePrice) ?>đ</span>
                            <span class="price-old"><?= number_format((float) $p['price']) ?>đ</span>
                        </div>
                    <?php else: ?>
                        <div class="price-text fs-5"><?= number_format((float) $p['price']) ?>đ</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="container my-5">
    <div class="row g-4 align-items-stretch">
        <div class="col-lg-5">
            <div class="home-lookbook h-100" style="background-image: linear-gradient(180deg, rgba(11, 23, 39, 0.05), rgba(11, 23, 39, 0.88)), url('<?= $e($uploadUrl('fashion_lookbook.webp')) ?>');">
                <div class="home-lookbook-content">
                    <span class="section-eyebrow mb-3"><i class="fa-solid fa-star"></i> Lookbook</span>
                    <h3 class="fw-bold mb-2">Phối xanh thanh lịch, mặc đẹp cả tuần</h3>
                    <p class="mb-3 opacity-75">Gợi ý phối áo, váy, túi xách và phụ kiện theo từng dịp.</p>
                    <a href="<?= $e($url('/news')) ?>" class="btn btn-light rounded-3 px-4 fw-bold text-accent">Xem tin tức</a>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="section-title mb-3">
                <div>
                    <span class="section-eyebrow mb-2"><i class="fa-solid fa-newspaper"></i> Tin thời trang</span>
                    <h3 class="fw-bold mb-0">Xu hướng mới</h3>
                </div>
            </div>
            <div class="row g-3">
                <?php foreach ($news as $n): ?>
                <div class="col-md-4">
                    <a href="<?= $e($url('/news-detail?slug=' . urlencode((string) $n['slug']))) ?>" class="news-link news-card d-block h-100">
                        <div class="card h-100">
                            <img src="<?= $e($uploadUrl($n['thumbnail'])) ?>" class="news-card-img" alt="<?= $e($n['title']) ?>">
                            <div class="card-body">
                                <small class="text-accent d-block mb-2"><?= date('d/m/Y', strtotime((string) $n['created_at'])) ?></small>
                                <h5 class="fw-bold mb-2"><?= $e($n['title']) ?></h5>
                                <p class="text-muted small mb-0"><?= $e(mb_substr(strip_tags((string) $n['summary']), 0, 86)) ?>...</p>
                            </div>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<script>
(function initFlashSaleTimer() {
    const wrap = document.getElementById('flash-countdown');
    const hEl = document.getElementById('fs-hours');
    const mEl = document.getElementById('fs-mins');
    const sEl = document.getElementById('fs-secs');
    if (!wrap || !hEl || !mEl || !sEl) return;

    const endTs = Number(wrap.dataset.endTs || 0);
    const hasDeadline = wrap.dataset.hasDeadline === '1';
    let reloaded = false;

    function tick() {
        const nowSec = Math.floor(Date.now() / 1000);
        let diff = 0;
        if (endTs > 0) {
            diff = Math.max(0, endTs - nowSec);
        } else {
            const now = new Date();
            const endOfDay = new Date(now.getFullYear(), now.getMonth(), now.getDate(), 23, 59, 59);
            diff = Math.max(0, Math.floor((endOfDay - now) / 1000));
        }

        const hrs = String(Math.floor(diff / 3600)).padStart(2, '0');
        const mins = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
        const secs = String(diff % 60).padStart(2, '0');
        hEl.textContent = hrs;
        mEl.textContent = mins;
        sEl.textContent = secs;

        if (hasDeadline && diff === 0 && !reloaded) {
            reloaded = true;
            setTimeout(() => location.reload(), 1200);
        }
    }
    tick();
    setInterval(tick, 1000);
})();

function addToCart(id, name) {
    const params = new URLSearchParams();
    params.append('id', id);
    fetch(<?= json_encode($url('/api/cart/add')) ?>, { method: 'POST', body: params })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            document.getElementById('cart-total').innerText = data.total_items;
            Swal.fire({ icon: 'success', title: 'Đã thêm vào giỏ', text: name, showConfirmButton: false, timer: 1400, background: '#fff', iconColor: '#075fb8' });
        } else {
            Swal.fire({ icon: 'warning', title: 'Thông báo', text: data.message || 'Không thể thêm sản phẩm.', confirmButtonColor: '#075fb8' });
        }
    });
}
</script>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
