<footer class="footer-luxury pt-5 pb-4 mt-5">
    <div class="container">
        <div class="row g-4 mb-4">
            <div class="col-lg-4 col-md-6">
                <h2 class="fw-bold m-0">SKY<span class="text-accent">MODE</span></h2>
                <p class="mt-3 mb-3" style="line-height:1.7;color:#635850;">Cửa hàng thời trang với các mẫu áo, váy, quần, túi xách và phụ kiện dễ phối cho nhiều phong cách.</p>
                <div class="d-flex gap-2">
                    <a href="javascript:void(0)" class="social-glass"><i class="fab fa-facebook-f"></i></a>
                    <a href="javascript:void(0)" class="social-glass"><i class="fab fa-instagram"></i></a>
                    <a href="javascript:void(0)" class="social-glass"><i class="fab fa-pinterest-p"></i></a>
                    <a href="javascript:void(0)" class="social-glass"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
            <div class="col-lg-2 col-md-3 col-6">
                <h6 class="footer-heading">Danh mục</h6>
                <ul class="footer-nav-list">
                    <li><a href="<?= $e($url('/products')) ?>">Sản phẩm</a></li>
                    <li><a href="<?= $e($url('/news')) ?>">Tin tức</a></li>
                    <li><a href="<?= $e($url('/contact')) ?>">Liên hệ</a></li>
                    <li><a href="<?= $e($url('/cart')) ?>">Giỏ hàng</a></li>
                </ul>
            </div>
            <div class="col-lg-2 col-md-3 col-6">
                <h6 class="footer-heading">Hỗ trợ</h6>
                <ul class="footer-nav-list">
                    <li><a href="javascript:void(0)">Hướng dẫn mua hàng</a></li>
                    <li><a href="javascript:void(0)">Chính sách đổi trả</a></li>
                    <li><a href="javascript:void(0)">Chính sách bảo hành</a></li>
                    <li><a href="<?= $e($url('/my-orders')) ?>">Theo dõi đơn</a></li>
                </ul>
            </div>
            <div class="col-lg-4 col-md-12">
                <h6 class="footer-heading">Nhận tư vấn</h6>
                <p class="small mb-3" style="color:#635850;">Để lại email để nhận gợi ý phối đồ và ưu đãi mới.</p>
                <div class="input-group newsletter-input mb-3">
                    <input type="text" class="form-control" placeholder="Email của bạn">
                    <button class="btn btn-gold px-4" type="button">Gửi</button>
                </div>
                <div class="d-flex align-items-center mb-2">
                    <div class="contact-icon-box me-2"><i class="fa-solid fa-phone"></i></div>
                    <span class="fw-bold">0971186973</span>
                </div>
                <div class="d-flex align-items-center">
                    <div class="contact-icon-box me-2"><i class="fa-solid fa-location-dot"></i></div>
                    <span style="color:#635850;">117 Tân Hải TP Hồ Chí Minh</span>
                </div>
            </div>
        </div>
        <div class="footer-bottom border-top pt-3">
            <div class="row align-items-center g-3">
                <div class="col-md-6 text-center text-md-start">
                    <p class="small m-0" style="color:#635850;">&copy; 2026 SkyMode. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <span class="small" style="color:#635850;">Thanh toán khi nhận hàng, chuyển khoản, ví điện tử</span>
                </div>
            </div>
        </div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Chatbox -->
<div id="chat-button" class="chat-button">
  <i class="fa-solid fa-comment-dots"></i>
</div>
<div id="chat-box" class="chat-box hidden">
  <div class="chat-header">
    <span><i class="fa-solid fa-robot me-2"></i>Trợ lý SkyMode</span>
    <div class="chat-header-actions">
      <button type="button" id="chat-clear" title="Bắt đầu hội thoại mới" aria-label="Xóa hội thoại">
        <i class="fa-solid fa-rotate-right"></i>
      </button>
      <i class="fa-solid fa-xmark" id="chat-close" title="Đóng"></i>
    </div>
  </div>
  <div class="chat-messages" id="chat-messages"></div>
  <div class="chat-quick-replies" id="chat-quick-replies">
    <button type="button" class="chat-quick-chip" data-prompt="Hiện shop đang có những sản phẩm nào giảm giá?">🔥 Flash Sale</button>
    <button type="button" class="chat-quick-chip" data-prompt="Shop hiện có mã giảm giá nào?">🎟️ Mã giảm giá</button>
    <button type="button" class="chat-quick-chip" data-prompt="Mình có ngân sách dưới 400.000đ thì mua được mẫu nào?">👔 Dưới 400k</button>
    <button type="button" class="chat-quick-chip" data-prompt="Chính sách đổi trả và thanh toán của shop thế nào?">🔄 Đổi trả</button>
  </div>
  <div class="chat-input">
    <input type="text" id="chat-input-field" maxlength="500" placeholder="Hỏi về sản phẩm, size, giá, voucher..." />
    <button id="chat-send" type="button"><i class="fa-solid fa-paper-plane"></i></button>
  </div>
</div>
<link rel="stylesheet" href="<?= $e($asset('css/assistant-widget.css?v=20261220mobile1')) ?>" />
<script src="<?= $e($asset('js/assistant-widget.js?v=20261220')) ?>"></script>
<script>
(function () {
    const MAX_RETRIES = 4;
    const BASE_DELAYS = [450, 1200, 2400, 4000];

    function scheduleRetry(img) {
        if (!img || img.tagName !== 'IMG') return;
        const src = img.getAttribute('src') || '';
        if (!src || src.indexOf('/uploads/') === -1) return;

        const attempt = parseInt(img.dataset.imgRetry || '0', 10);
        if (attempt >= MAX_RETRIES || img.dataset.imgRetrying === '1') return;

        const nextAttempt = attempt + 1;
        img.dataset.imgRetry = String(nextAttempt);
        img.dataset.imgRetrying = '1';

        const baseSrc = img.dataset.origSrc || src.replace(/([?&])_r=\d+(&?)/, function (_, p1, p2) {
            return p2 ? p1 : '';
        });
        img.dataset.origSrc = baseSrc;

        const jitter = Math.floor(Math.random() * 550);
        const delay = (BASE_DELAYS[nextAttempt - 1] || 3000) + jitter;

        window.setTimeout(function () {
            img.dataset.imgRetrying = '0';
            if (img.complete && img.naturalWidth > 0) return;
            const sep = baseSrc.indexOf('?') === -1 ? '?' : '&';
            img.src = baseSrc + sep + '_r=' + nextAttempt;
        }, delay);
    }

    document.addEventListener('error', function (e) {
        if (e.target && e.target.tagName === 'IMG') {
            scheduleRetry(e.target);
        }
    }, true);

    function checkBrokenImages() {
        document.querySelectorAll('img[src*="/uploads/"]').forEach(function (img) {
            if (img.complete && img.naturalWidth === 0) {
                scheduleRetry(img);
            }
        });
    }

    document.addEventListener('DOMContentLoaded', checkBrokenImages);
    window.addEventListener('load', checkBrokenImages);
})();
</script>
</body>
</html>
