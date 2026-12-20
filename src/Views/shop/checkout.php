<?php require dirname(__DIR__) . '/layouts/header.php'; ?>

<style>
    :root { --accent: #075fb8; --bg-soft: #f5fbff; }
    body { background-color: var(--bg-soft); }
    .checkout-card { background: #fff; border-radius: 25px; box-shadow: 0 20px 50px rgba(0,0,0,0.05); border: none; }
    .section-title { font-weight: 800; letter-spacing: -1px; margin-bottom: 25px; display: flex; align-items: center; gap: 10px; }
    .section-title i { color: var(--accent); }
    .checkout-items-list { max-height: 340px; overflow-y: auto; padding-right: 10px; }
    .checkout-items-list::-webkit-scrollbar { width: 4px; }
    .checkout-items-list::-webkit-scrollbar-thumb { background: var(--accent); border-radius: 10px; }
    .item-mini { display: flex; align-items: center; gap: 12px; padding: 12px 10px; border-bottom: 1px solid #f2f6fb; border-radius: 14px; transition: 0.2s; }
    .item-mini.unchecked { opacity: 0.52; background: #fafcff; }
    .item-mini img { width: 62px; height: 62px; border-radius: 14px; object-fit: cover; flex-shrink: 0; }
    .checkout-cb { width: 19px; height: 19px; accent-color: var(--accent); cursor: pointer; flex-shrink: 0; }
    .form-label { font-weight: 600; font-size: 0.85rem; color: #666; }
    .form-control { border-radius: 12px; padding: 12px 15px; border: 1px solid #eee; background: #fafafa; }
    .form-control:focus { background: #fff; border-color: var(--accent); box-shadow: none; }

    /* Payment method tabs (Shopee-inspired, SkyMode blue palette) */
    .payment-section { background: #fff; border-radius: 24px; box-shadow: 0 20px 50px rgba(0,0,0,0.05); overflow: hidden; }
    .payment-top-bar { padding: 24px 28px; border-bottom: 1px solid #edf6ff; display: flex; flex-wrap: wrap; align-items: center; gap: 16px; }
    .payment-heading { font-size: 1.15rem; font-weight: 800; color: #111827; margin-right: 8px; white-space: nowrap; }
    .payment-tabs { display: flex; flex-wrap: wrap; gap: 10px; }
    .pay-tab { position: relative; padding: 10px 18px; border: 1.5px solid #d7e8f8; border-radius: 10px; background: #fff; color: #344054; font-weight: 700; font-size: 0.92rem; cursor: pointer; transition: all 0.2s ease; overflow: hidden; }
    .pay-tab:hover { border-color: var(--accent); color: var(--accent); }
    .pay-tab.active { border-color: var(--accent); color: var(--accent); background: #f5fbff; }
    .pay-tab.active::after { content: ""; position: absolute; right: 0; bottom: 0; width: 0; height: 0; border-style: solid; border-width: 0 0 18px 18px; border-color: transparent transparent var(--accent) transparent; }
    .pay-tab.active::before { content: "✓"; position: absolute; right: 2px; bottom: -1px; z-index: 2; color: #fff; font-size: 9px; font-weight: 900; line-height: 1; }
    .payment-detail-bar { padding: 20px 28px; background: #fafdff; border-bottom: 1px dashed #d7e8f8; }
    .payment-pane { display: none; }
    .payment-pane.active { display: block; }
    .payment-summary-footer { padding: 24px 28px; background: #fff; }
    .summary-right-col { max-width: 380px; margin-left: auto; }
    .summary-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; font-size: 0.95rem; color: #475467; }
    .summary-grand-row { display: flex; justify-content: space-between; align-items: center; padding-top: 12px; margin-top: 10px; border-top: 1px solid #edf6ff; }
    .summary-grand-price { font-size: 1.75rem; font-weight: 800; color: var(--accent); }
    .payment-submit-bar { padding: 20px 28px; background: #fcfdff; border-top: 1px solid #edf6ff; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; }
    .btn-order { background: var(--accent); color: #fff; border: none; padding: 14px 44px; border-radius: 12px; font-weight: 800; font-size: 1rem; letter-spacing: 0.4px; transition: 0.3s; }
    .btn-order:hover { background: #034b92; transform: translateY(-2px); box-shadow: 0 10px 20px rgba(7,95,184,.22); }
    .vietqr-preview { width: 170px; height: 170px; object-fit: contain; border: 1px solid #d7e8f8; border-radius: 14px; background: #fff; padding: 6px; }
    .item-mini .flex-grow-1 { min-width: 0; }
    .item-mini-price { white-space: nowrap; flex-shrink: 0; }
    @media (max-width: 767.98px) {
        .checkout-card { border-radius: 18px; }
        .checkout-items-list { max-height: none; overflow-y: visible; padding-right: 0; }
        .item-mini { padding: 10px 6px; gap: 10px; }
        .item-mini img { width: 52px; height: 52px; border-radius: 10px; }
        .payment-section { border-radius: 18px; }
        .payment-top-bar,
        .payment-detail-bar,
        .payment-summary-footer,
        .payment-submit-bar { padding: 16px; }
        .payment-heading { font-size: 1.02rem; width: 100%; margin-right: 0; }
        .payment-tabs { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; width: 100%; }
        .pay-tab { padding: 10px 10px; font-size: 0.8rem; text-align: left; line-height: 1.3; }
        .summary-right-col { max-width: 100%; }
        .summary-grand-price { font-size: 1.45rem; }
        .btn-order { width: 100%; padding: 14px 20px; }
        .vietqr-preview { width: 155px; height: 155px; margin: 0 auto; }
    }
</style>

<div class="container my-5">
    <?php if (!empty($checkout_error)): ?>
        <div class="alert alert-danger rounded-4 mb-4">
            <i class="fa-solid fa-triangle-exclamation me-2"></i><?= $e($checkout_error) ?>
        </div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="checkout-card p-4 p-md-5 h-100">
                <h4 class="section-title"><i class="fa-solid fa-truck-fast"></i> Thông tin giao hàng</h4>
                <form id="orderForm" action="<?= $e($url('/checkout')) ?>" method="POST">
                    <input type="hidden" name="payment_method" id="payment_method_input" value="cod">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Họ và tên người nhận</label>
                            <input type="text" name="full_name" class="form-control" value="<?= $e($u['full_name'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Số điện thoại</label>
                            <input type="text" name="phone" class="form-control" value="<?= $e($u['phone'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" value="<?= $e($u['email'] ?? '') ?>" disabled>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Địa chỉ nhận hàng</label>
                            <textarea name="address" class="form-control" rows="3" required><?= $e($u['address'] ?? '') ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Ghi chú đơn hàng</label>
                            <textarea name="note" class="form-control" rows="2" placeholder="Ví dụ: Giao giờ hành chính..."></textarea>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="checkout-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold m-0">Tóm tắt đơn hàng</h5>
                    <span class="badge bg-light text-accent" id="checkout-selected-badge">
                        Đang chọn <?= count($cart) ?> mục
                    </span>
                </div>

                <div class="checkout-items-list mb-4">
                    <?php
                    $checkedCartItems = [];
                    $uncheckedCartItems = [];
                    foreach ($all_cart_items ?? [] as $cartKey => $item) {
                        if (in_array($cartKey, $selected_cart_keys ?? [], true)) {
                            $checkedCartItems[$cartKey] = $item;
                        } else {
                            $uncheckedCartItems[$cartKey] = $item;
                        }
                    }
                    $hasBuyNow = (($checkout_mode ?? '') === 'buy_now' && !empty($buy_now_item));
                    $buyNowChecked = $hasBuyNow && !empty($include_buy_now);
                    $hasUnselected = ($hasBuyNow && !$buyNowChecked) || !empty($uncheckedCartItems);
                    ?>

                    <div class="small fw-bold text-accent mb-2"><i class="fa-solid fa-bolt me-1"></i>Sản phẩm đặt ngay</div>
                    <div id="selected-checkout-list">
                        <?php if ($buyNowChecked): ?>
                        <div class="item-mini" data-source="buy_now">
                            <input type="checkbox" id="cb-buy-now" class="checkout-cb" checked onchange="syncCheckoutItems(this)">
                            <img src="<?= $e($uploadUrl($buy_now_item['image'])) ?>" alt="<?= $e($buy_now_item['name']) ?>">
                            <div class="flex-grow-1">
                                <div class="fw-bold small"><?= $e($buy_now_item['name']) ?></div>
                                <div class="text-muted small">
                                    SL: <?= (int) $buy_now_item['quantity'] ?>
                                    <?php if (!empty($buy_now_item['size'])): ?> • Size <?= $e($buy_now_item['size']) ?><?php endif; ?>
                                    <?php if (!empty($buy_now_item['color'])): ?> • <?= $e($buy_now_item['color']) ?><?php endif; ?>
                                </div>
                            </div>
                            <div class="fw-bold text-accent item-mini-price"><?= number_format((float) $buy_now_item['price'] * (int) $buy_now_item['quantity']) ?>đ</div>
                        </div>
                        <?php endif; ?>

                        <?php foreach ($checkedCartItems as $cartKey => $item): ?>
                        <div class="item-mini" data-source="cart">
                            <input type="checkbox" class="checkout-cb checkout-cart-cb" value="<?= $e($cartKey) ?>" checked onchange="syncCheckoutItems(this)">
                            <img src="<?= $e($uploadUrl($item['image'])) ?>" alt="<?= $e($item['name']) ?>">
                            <div class="flex-grow-1">
                                <div class="fw-bold small"><?= $e($item['name']) ?></div>
                                <div class="text-muted small">
                                    SL: <?= (int) $item['quantity'] ?>
                                    <?php if (!empty($item['size'])): ?> • Size <?= $e($item['size']) ?><?php endif; ?>
                                    <?php if (!empty($item['color'])): ?> • <?= $e($item['color']) ?><?php endif; ?>
                                </div>
                            </div>
                            <div class="fw-bold text-accent item-mini-price"><?= number_format((float) $item['price'] * (int) $item['quantity']) ?>đ</div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div id="unselected-cart-section" class="mt-3 <?= $hasUnselected ? '' : 'd-none' ?>">
                        <div class="small fw-bold text-muted mb-2">
                            <i class="fa-solid fa-cart-shopping me-1 text-accent"></i>Sản phẩm trong giỏ hàng (tick để gộp thanh toán)
                        </div>
                        <div id="unselected-cart-list">
                            <?php if ($hasBuyNow && !$buyNowChecked): ?>
                            <div class="item-mini unchecked" data-source="buy_now">
                                <input type="checkbox" id="cb-buy-now" class="checkout-cb" onchange="syncCheckoutItems(this)">
                                <img src="<?= $e($uploadUrl($buy_now_item['image'])) ?>" alt="<?= $e($buy_now_item['name']) ?>">
                                <div class="flex-grow-1">
                                    <div class="fw-bold small"><?= $e($buy_now_item['name']) ?></div>
                                    <div class="text-muted small">
                                        SL: <?= (int) $buy_now_item['quantity'] ?>
                                        <?php if (!empty($buy_now_item['size'])): ?> • Size <?= $e($buy_now_item['size']) ?><?php endif; ?>
                                        <?php if (!empty($buy_now_item['color'])): ?> • <?= $e($buy_now_item['color']) ?><?php endif; ?>
                                    </div>
                                </div>
                                <div class="fw-bold text-accent item-mini-price"><?= number_format((float) $buy_now_item['price'] * (int) $buy_now_item['quantity']) ?>đ</div>
                            </div>
                            <?php endif; ?>

                            <?php foreach ($uncheckedCartItems as $cartKey => $item): ?>
                            <div class="item-mini unchecked" data-source="cart">
                                <input type="checkbox" class="checkout-cb checkout-cart-cb" value="<?= $e($cartKey) ?>" onchange="syncCheckoutItems(this)">
                                <img src="<?= $e($uploadUrl($item['image'])) ?>" alt="<?= $e($item['name']) ?>">
                                <div class="flex-grow-1">
                                    <div class="fw-bold small"><?= $e($item['name']) ?></div>
                                    <div class="text-muted small">
                                        SL: <?= (int) $item['quantity'] ?>
                                        <?php if (!empty($item['size'])): ?> • Size <?= $e($item['size']) ?><?php endif; ?>
                                        <?php if (!empty($item['color'])): ?> • <?= $e($item['color']) ?><?php endif; ?>
                                    </div>
                                </div>
                                <div class="fw-bold text-accent item-mini-price"><?= number_format((float) $item['price'] * (int) $item['quantity']) ?>đ</div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Nhập mã giảm giá ngay tại bước thanh toán -->
                <div class="pt-3 border-top">
                    <label class="form-label mb-2"><i class="fa-solid fa-ticket text-accent me-1"></i>Mã giảm giá / Voucher</label>
                    <div id="checkout-coupon-notice" class="alert alert-warning py-2 small rounded-3 mb-2 <?= empty($coupon_notice) ? 'd-none' : '' ?>"><?= $e($coupon_notice ?? '') ?></div>

                    <?php if (!empty($coupon_code)): ?>
                        <div id="applied-coupon-box" class="d-flex align-items-center justify-content-between p-2 px-3 rounded-3" style="background:#ecfdf3;border:1px solid #abefc6;">
                            <div class="small fw-bold text-success">
                                <i class="fa-solid fa-circle-check me-1"></i><span id="applied-coupon-text"><?= $e($coupon_code) ?> (-<?= number_format((float) $discount_amount) ?>đ)</span>
                            </div>
                            <button type="button" class="btn btn-sm text-danger p-0 fw-bold" onclick="removeCheckoutCoupon()">Gỡ</button>
                        </div>
                    <?php else: ?>
                        <div class="input-group mb-2">
                            <input type="text" id="checkout-coupon-input" class="form-control text-uppercase" placeholder="Nhập mã voucher...">
                            <button class="btn btn-main px-3" type="button" onclick="applyCheckoutCoupon()">Áp dụng</button>
                        </div>
                        <?php if (!empty($available_coupons)): ?>
                        <div class="d-flex flex-wrap gap-1">
                            <?php foreach (array_slice($available_coupons, 0, 4) as $cp): ?>
                                <button type="button" class="coupon-pill" data-code="<?= $e($cp['code']) ?>" onclick="quickCheckoutCoupon(this.dataset.code)">
                                    <i class="fa-solid fa-tag"></i> <?= $e($cp['code']) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Khối Phương thức thanh toán & Tổng thanh toán (full width) -->
    <div class="payment-section">
        <div class="payment-top-bar">
            <div class="payment-heading">Phương thức thanh toán</div>
            <div class="payment-tabs" id="payment-tabs">
                <button type="button" class="pay-tab" data-method="ewallet" onclick="selectPaymentMethod(this)">
                    <i class="fa-solid fa-wallet me-1"></i> Ví điện tử (MoMo / ZaloPay)
                </button>
                <button type="button" class="pay-tab" data-method="card" onclick="selectPaymentMethod(this)">
                    <i class="fa-regular fa-credit-card me-1"></i> Thẻ Tín dụng / Ghi nợ / NAPAS
                </button>
                <button type="button" class="pay-tab" data-method="bank_transfer" onclick="selectPaymentMethod(this)">
                    <i class="fa-solid fa-qrcode me-1"></i> Chuyển khoản VietQR
                </button>
                <button type="button" class="pay-tab active" data-method="cod" onclick="selectPaymentMethod(this)">
                    <i class="fa-solid fa-money-bill-wave me-1"></i> Thanh toán khi nhận hàng
                </button>
            </div>
        </div>

        <div class="payment-detail-bar">
            <!-- COD -->
            <div class="payment-pane active" id="pane-cod">
                <div class="row align-items-center g-2">
                    <div class="col-md-3 fw-bold text-dark">Thanh toán khi nhận hàng</div>
                    <div class="col-md-9 text-muted small">
                        Phí thu hộ: <strong class="text-dark">0đ VNĐ</strong>. Ưu đãi về phí vận chuyển (miễn phí giao hàng) áp dụng cả với phí thu hộ. Bạn được kiểm tra sản phẩm trước khi thanh toán cho shipper.
                    </div>
                </div>
            </div>

            <!-- VietQR Bank Transfer -->
            <div class="payment-pane" id="pane-bank_transfer">
                <div class="d-flex flex-wrap align-items-center gap-4">
                    <img
                        id="checkout-vietqr-img"
                        class="vietqr-preview"
                        src="https://img.vietqr.io/image/MB-0971186973-compact2.png?amount=<?= (int) round((float) $total_money) ?>&addInfo=SKYMODE&accountName=SKYMODE%20FASHION"
                        alt="VietQR SkyMode"
                    >
                    <div class="small">
                        <div class="fw-bold text-dark mb-1">Chuyển khoản nhanh qua mã VietQR (Miễn phí)</div>
                        <div class="text-muted mb-1">Ngân hàng: <strong class="text-dark">MB Bank (Quân Đội)</strong></div>
                        <div class="text-muted mb-1">Số tài khoản: <strong class="text-accent">0971186973</strong> — Chủ TK: <strong class="text-dark">SKYMODE FASHION</strong></div>
                        <div class="text-muted mb-1">Số tiền: <strong class="text-accent" id="vietqr-amount-text"><?= number_format((float) $total_money) ?>đ</strong></div>
                        <div class="text-muted">Sau khi bấm <strong>Đặt hàng</strong>, hệ thống sẽ chuyển sang <strong>Cổng thanh toán VietQR Sandbox</strong> để bạn xác nhận giả lập nhận tiền (không trừ tiền thật).</div>
                    </div>
                </div>
            </div>

            <!-- E-Wallet -->
            <div class="payment-pane" id="pane-ewallet">
                <div class="row align-items-center g-2">
                    <div class="col-md-3 fw-bold text-dark">Ví điện tử MoMo / ZaloPay</div>
                    <div class="col-md-9 text-muted small">
                        Hỗ trợ thanh toán nhanh qua ví <strong class="text-dark">MoMo</strong> hoặc <strong class="text-dark">ZaloPay</strong>. Sau khi bấm <strong>Đặt hàng</strong>, bạn sẽ chuyển sang <strong>Cổng MoMo/ZaloPay Sandbox</strong> nhập OTP test (<strong class="text-accent">123456</strong>) — không trừ tiền thật.
                    </div>
                </div>
            </div>

            <!-- Card / NAPAS -->
            <div class="payment-pane" id="pane-card">
                <div class="row align-items-center g-2">
                    <div class="col-md-3 fw-bold text-dark">Thẻ Tín dụng / Ghi nợ / NAPAS</div>
                    <div class="col-md-9 text-muted small">
                        Chấp nhận thẻ quốc tế <strong class="text-dark">Visa, Mastercard, JCB</strong> và thẻ ATM nội địa <strong class="text-dark">NAPAS</strong>. Bấm <strong>Đặt hàng</strong> để mở <strong>VNPay / NAPAS Sandbox</strong> (có sẵn nút điền thẻ test &amp; OTP <strong class="text-accent">123456</strong>).
                    </div>
                </div>
            </div>
        </div>

        <div class="payment-summary-footer">
            <div class="summary-right-col">
                <div class="summary-row">
                    <span>Tổng tiền hàng</span>
                    <span class="fw-bold text-dark" id="checkout-subtotal"><?= number_format((float) $subtotal) ?>đ</span>
                </div>
                <div class="summary-row">
                    <span>Tổng tiền phí vận chuyển</span>
                    <span class="text-success fw-bold">Miễn phí (0đ)</span>
                </div>
                <div id="checkout-discount-row" class="summary-row text-success <?= (float) $discount_amount > 0 ? '' : 'd-none' ?>">
                    <span>Ưu đãi voucher (<span id="checkout-discount-code"><?= $e($coupon_code ?? '') ?></span>)</span>
                    <span class="fw-bold" id="checkout-discount-val">-<?= number_format((float) $discount_amount) ?>đ</span>
                </div>
                <div class="summary-grand-row">
                    <span class="fw-bold text-dark">Tổng thanh toán</span>
                    <span class="summary-grand-price" id="checkout-grand-total"><?= number_format((float) $total_money) ?>đ</span>
                </div>
            </div>
        </div>

        <div class="payment-submit-bar">
            <div class="small text-muted">
                Nhấn <strong>"Đặt hàng"</strong> đồng nghĩa với việc bạn đồng ý tuân theo <a href="javascript:void(0)" class="text-accent fw-bold">Điều khoản SkyMode</a>
            </div>
            <button type="submit" form="orderForm" class="btn-order shadow-sm">Đặt hàng</button>
        </div>
    </div>
</div>

<script>
const checkoutSyncUrl = <?= json_encode($url('/api/checkout/sync-items')) ?>;
const checkoutCouponApplyUrl = <?= json_encode($url('/api/cart/coupon/apply')) ?>;
const checkoutCouponRemoveUrl = <?= json_encode($url('/api/cart/coupon/remove')) ?>;

function formatVnd(num) {
    return new Intl.NumberFormat('vi-VN').format(Math.max(0, Math.round(num))) + 'đ';
}

function updateVietQr(amount) {
    const clean = Math.max(0, Math.round(amount));
    const qrImg = document.getElementById('checkout-vietqr-img');
    const qrText = document.getElementById('vietqr-amount-text');
    if (qrImg) {
        qrImg.src = 'https://img.vietqr.io/image/MB-0971186973-compact2.png?amount=' + clean + '&addInfo=SKYMODE&accountName=SKYMODE%20FASHION';
    }
    if (qrText) {
        qrText.innerText = formatVnd(clean);
    }
}

function selectPaymentMethod(btn) {
    const method = btn.dataset.method || 'cod';
    document.getElementById('payment_method_input').value = method;

    document.querySelectorAll('#payment-tabs .pay-tab').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');

    document.querySelectorAll('.payment-pane').forEach(p => p.classList.remove('active'));
    const pane = document.getElementById('pane-' + method);
    if (pane) pane.classList.add('active');
}

function syncCheckoutItems(changedEl) {
    const buyNowCb = document.getElementById('cb-buy-now');
    const includeBuyNow = buyNowCb ? buyNowCb.checked : false;
    const cartKeys = Array.from(document.querySelectorAll('.checkout-cart-cb:checked')).map(cb => cb.value);

    const params = new URLSearchParams();
    params.append('include_buy_now', includeBuyNow ? '1' : '0');
    params.append('cart_keys', JSON.stringify(cartKeys));

    fetch(checkoutSyncUrl, { method: 'POST', body: params })
    .then(res => res.json())
    .then(data => {
        if (data.status !== 'success') {
            if (changedEl) changedEl.checked = true;
            Swal.fire({ icon: 'warning', title: 'Cần chọn sản phẩm', text: data.message || 'Phải chọn ít nhất 1 sản phẩm.', confirmButtonColor: '#075fb8' });
            return;
        }

        const selectedContainer = document.getElementById('selected-checkout-list');
        const unselectedContainer = document.getElementById('unselected-cart-list');
        const unselectedSection = document.getElementById('unselected-cart-section');

        if (changedEl) {
            const row = changedEl.closest('.item-mini');
            if (row && selectedContainer && unselectedContainer) {
                if (changedEl.checked) {
                    row.classList.remove('unchecked');
                    selectedContainer.appendChild(row);
                } else {
                    row.classList.add('unchecked');
                    unselectedContainer.appendChild(row);
                }
            }
        }

        if (unselectedSection && unselectedContainer) {
            unselectedSection.classList.toggle('d-none', unselectedContainer.children.length === 0);
        }

        const badge = document.getElementById('checkout-selected-badge');
        if (badge) badge.innerText = 'Đang chọn ' + data.selected_count + ' mục';

        document.getElementById('checkout-subtotal').innerText = formatVnd(data.subtotal);
        document.getElementById('checkout-grand-total').innerText = formatVnd(data.total_money);
        updateVietQr(data.total_money);

        const discRow = document.getElementById('checkout-discount-row');
        const noticeEl = document.getElementById('checkout-coupon-notice');
        if (data.discount_amount > 0 && data.coupon_code) {
            discRow.classList.remove('d-none');
            document.getElementById('checkout-discount-code').innerText = data.coupon_code;
            document.getElementById('checkout-discount-val').innerText = '-' + formatVnd(data.discount_amount);
            const appliedTxt = document.getElementById('applied-coupon-text');
            if (appliedTxt) appliedTxt.innerText = data.coupon_code + ' (-' + formatVnd(data.discount_amount) + ')';
        } else {
            discRow.classList.add('d-none');
            const appliedBox = document.getElementById('applied-coupon-box');
            if (appliedBox) location.reload();
        }

        if (noticeEl) {
            if (data.coupon_notice) {
                noticeEl.innerText = data.coupon_notice;
                noticeEl.classList.remove('d-none');
            } else {
                noticeEl.classList.add('d-none');
            }
        }
    });
}

function quickCheckoutCoupon(code) {
    const input = document.getElementById('checkout-coupon-input');
    if (input) input.value = code;
    applyCheckoutCoupon();
}

function applyCheckoutCoupon() {
    const input = document.getElementById('checkout-coupon-input');
    const code = input ? input.value.trim() : '';
    const params = new URLSearchParams();
    params.append('code', code);
    params.append('context', 'checkout');

    fetch(checkoutCouponApplyUrl, { method: 'POST', body: params })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            Swal.fire({ icon: 'success', title: 'Áp dụng thành công', text: data.message, showConfirmButton: false, timer: 1300, iconColor: '#075fb8' })
                .then(() => location.reload());
        } else {
            Swal.fire({ icon: 'warning', title: 'Mã chưa hợp lệ', text: data.message || 'Không thể áp dụng mã.', confirmButtonColor: '#075fb8' });
        }
    });
}

function removeCheckoutCoupon() {
    fetch(checkoutCouponRemoveUrl, { method: 'POST' })
    .then(res => res.json())
    .then(() => location.reload());
}
</script>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
