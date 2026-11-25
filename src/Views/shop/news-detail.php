<?php require dirname(__DIR__) . '/layouts/header.php'; ?>

<style>
    :root { --primary: #075fb8; --bg-body: #f8f9fa; }
    body { background-color: var(--bg-body); }
    .main-wrapper { margin: 50px auto; max-width: 1200px; }
    .content-card { background: #fff; border-radius: 30px; border: none; overflow: hidden; box-shadow: 0 10px 40px rgba(0,0,0,0.04); }
    .news-banner { width: 100%; height: 450px; object-fit: cover; }
    .news-padding { padding: 40px; }
    .news-tag { background: #fff0f3; color: #ff4d6d; font-size: 0.7rem; font-weight: 800; padding: 5px 15px; border-radius: 50px; text-transform: uppercase; display: inline-block; margin-bottom: 20px; }
    .news-title { font-weight: 800; font-size: 2.2rem; line-height: 1.3; color: #1a1a1a; margin-bottom: 15px; }
    .news-meta { font-size: 0.85rem; color: #aaa; margin-bottom: 30px; display: flex; gap: 20px; }
    .news-body-scroll { max-height: 600px; overflow-y: auto; padding-right: 15px; color: #444; line-height: 1.8; text-align: justify; }
    .news-body-scroll::-webkit-scrollbar { width: 4px; }
    .news-body-scroll::-webkit-scrollbar-thumb { background: var(--primary); border-radius: 10px; }
    .sidebar-widget { background: #fff; border-radius: 30px; padding: 25px; box-shadow: 0 10px 40px rgba(0,0,0,0.04); margin-bottom: 30px; }
    .widget-title { font-size: 1rem; font-weight: 800; margin-bottom: 20px; border-left: 4px solid var(--primary); padding-left: 15px; }
    .side-item { display: flex; gap: 15px; margin-bottom: 20px; text-decoration: none; color: inherit; align-items: center; }
    .side-item img { width: 65px; height: 65px; border-radius: 15px; object-fit: cover; flex-shrink: 0; }
    .side-item:hover .side-title { color: var(--primary); }
    .side-title { font-weight: 700; font-size: 0.85rem; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .side-date { font-size: 0.75rem; color: #ccc; margin-top: 5px; }
    .cta-pink { background: #ff4d6d; border-radius: 25px; padding: 30px; color: #fff; text-align: center; }
    .btn-white { background: #fff; color: #ff4d6d; border-radius: 10px; padding: 10px 20px; font-weight: 700; text-decoration: none; display: inline-block; margin-top: 15px; transition: 0.3s; }
    .btn-white:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
</style>

<div class="container main-wrapper">
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="content-card">
                <img src="<?= $e($uploadUrl($n['thumbnail'])) ?>" class="news-banner" alt="<?= $e($n['title']) ?>">
                <div class="news-padding">
                    <span class="news-tag">TIN TỨC SKYMODE</span>
                    <h1 class="news-title"><?= $e($n['title']) ?></h1>
                    <div class="news-meta">
                        <span><i class="fa-regular fa-calendar me-2"></i><?= date('d/m/Y', strtotime((string) $n['created_at'])) ?></span>
                        <span><i class="fa-regular fa-clock me-2"></i>5 phút đọc</span>
                    </div>

                    <div class="news-body-scroll">
                        <p class="fw-bold text-dark mb-4"><?= $e($n['summary']) ?></p>
                        <?= $n['content'] ?>
                    </div>

                    <div class="mt-5 pt-4 border-top d-flex justify-content-between align-items-center">
                        <div class="d-flex gap-2">
                            <a href="javascript:void(0)" class="btn btn-primary btn-sm rounded-circle" style="width:35px;height:35px;display:flex;align-items:center;justify-content:center;"><i class="fab fa-facebook-f"></i></a>
                            <a href="javascript:void(0)" class="btn btn-light btn-sm rounded-circle" style="width:35px;height:35px;display:flex;align-items:center;justify-content:center;"><i class="fa-solid fa-link"></i></a>
                        </div>
                        <a href="<?= $e($url('/news')) ?>" class="text-decoration-none text-danger fw-bold small">QUAY LẠI <i class="fa-solid fa-chevron-right ms-1"></i></a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="sidebar-widget">
                <h6 class="widget-title">Tin tức liên quan</h6>
                <?php foreach ($recent_news as $rn): ?>
                <a href="<?= $e($url('/news-detail?slug=' . urlencode((string) $rn['slug']))) ?>" class="side-item">
                    <img src="<?= $e($uploadUrl($rn['thumbnail'])) ?>" alt="<?= $e($rn['title']) ?>">
                    <div>
                        <div class="side-title"><?= $e($rn['title']) ?></div>
                        <div class="side-date"><?= date('d/m/Y', strtotime((string) $rn['created_at'])) ?></div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>

            <div class="cta-pink shadow">
                <h5 class="fw-bold mb-2">SkyMode</h5>
                <p class="small opacity-75">Khám phá thế giới thời trang cùng những phong cách độc quyền chỉ có tại cửa hàng chúng tôi.</p>
                <a href="<?= $e($url('/products')) ?>" class="btn-white small">XEM SẢN PHẨM</a>
            </div>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
