<?php require dirname(__DIR__) . '/layouts/header.php'; ?>

<div class="container my-5">
    <div class="product-list-head mb-4">
        <span class="section-eyebrow mb-2"><i class="fa-solid fa-heart text-danger"></i> Danh sách cá nhân</span>
        <h1 class="fw-bold mb-1">Sản phẩm yêu thích</h1>
        <p class="mb-0 opacity-75">Lưu giữ các mẫu thời trang bạn quan tâm để dễ dàng chọn mua bất cứ lúc nào.</p>
    </div>

    <?php if (empty($products)): ?>
        <div class="card border-0 shadow-sm rounded-4 text-center py-5 px-3">
            <i class="fa-regular fa-heart fa-4x text-muted mb-3"></i>
            <h4 class="fw-bold">Bạn chưa lưu sản phẩm yêu thích nào</h4>
            <p class="text-muted mb-4">Hãy bấm biểu tượng trái tim trên sản phẩm bạn thích để lưu vào đây nhé.</p>
            <div>
                <a href="<?= $e($url('/products')) ?>" class="btn btn-main px-5 py-3">KHÁM PHÁ SẢN PHẨM</a>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-2 g-sm-3 g-lg-4">
            <?php foreach ($products as $p):
                $pid = (int) $p['id'];
                $stock = (int) ($p['stock_quantity'] ?? 0);
                $disc = \App\Services\ProductService::activeDiscountPercent($p);
                $salePrice = \App\Services\ProductService::effectivePrice($p);
                $rev = $review_summaries[$pid] ?? null;
            ?>
            <div class="col-6 col-md-4 col-lg-3" id="wish-card-<?= $pid ?>">
                <div class="card prod-card h-100">
                    <div class="prod-img-box">
                        <a href="<?= $e($url('/product-detail?slug=' . urlencode((string) $p['slug']))) ?>">
                            <img src="<?= $e($uploadUrl($p['main_image'])) ?>" alt="<?= $e($p['name']) ?>">
                        </a>
                        <?php if ($stock <= 0): ?>
                            <div class="watermark stock-out-badge">Hết hàng</div>
                        <?php elseif ($disc > 0): ?>
                            <div class="discount-badge">-<?= $disc ?>%</div>
                        <?php endif; ?>
                        <button type="button" class="wishlist-btn active" data-wishlist-id="<?= $pid ?>" onclick="removeWish(<?= $pid ?>)" title="Bỏ yêu thích">
                            <i class="fa-solid fa-heart"></i>
                        </button>
                        <?php if ($stock > 0): ?>
                        <button class="add-to-cart border-0" type="button" onclick='addToCart(<?= $pid ?>, <?= json_encode($p['name'], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                            <i class="fa-solid fa-cart-plus"></i>
                        </button>
                        <?php endif; ?>
                    </div>
                    <div class="card-body text-center">
                        <div class="small text-accent fw-bold mb-1"><?= $e($p['cat_name'] ?? '') ?></div>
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
    <?php endif; ?>
</div>

<script>
function removeWish(productId) {
    const params = new URLSearchParams();
    params.append('product_id', productId);
    fetch(<?= json_encode($url('/api/wishlist/toggle')) ?>, { method: 'POST', body: params })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            const badge = document.getElementById('wishlist-total');
            if (badge) badge.innerText = data.count;
            const card = document.getElementById('wish-card-' + productId);
            if (card) card.remove();
            if (data.count === 0) location.reload();
        }
    });
}

function addToCart(id, name) {
    const params = new URLSearchParams();
    params.append('id', id);
    fetch(<?= json_encode($url('/api/cart/add')) ?>, { method: 'POST', body: params })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            document.getElementById('cart-total').innerText = data.total_items;
            Swal.fire({ icon: 'success', title: 'Đã thêm vào giỏ', text: name, showConfirmButton: false, timer: 1400, iconColor: '#075fb8' });
        } else {
            Swal.fire({ icon: 'warning', title: 'Thông báo', text: data.message || 'Không thể thêm sản phẩm.', confirmButtonColor: '#075fb8' });
        }
    });
}
</script>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
