<?php require dirname(__DIR__) . '/layouts/header.php'; ?>

<style>
    :root { --accent: #075fb8; --bg: #f8f9fa; }
    body { background-color: var(--bg); }
    .news-featured-container { margin-top: 30px; margin-bottom: 50px; }
    .big-news { position: relative; height: 450px; border-radius: 30px; overflow: hidden; display: block; }
    .big-news img { width: 100%; height: 100%; object-fit: cover; transition: 0.5s; }
    .news-overlay { position: absolute; inset: 0; background: linear-gradient(to top, rgba(0,0,0,0.8), transparent); display: flex; flex-direction: column; justify-content: flex-end; padding: 30px; color: #fff; }
    .small-news { position: relative; height: 215px; border-radius: 25px; overflow: hidden; display: block; margin-bottom: 20px; }
    .small-news img { width: 100%; height: 100%; object-fit: cover; transition: 0.5s; }
    .small-news:last-child { margin-bottom: 0; }
    .news-card-item { background: #fff; border-radius: 25px; overflow: hidden; border: none; transition: 0.3s; height: 100%; box-shadow: 0 10px 30px rgba(0,0,0,0.03); }
    .news-card-item:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(0,0,0,0.08); }
    .card-thumb { height: 200px; width: 100%; object-fit: cover; }
    .section-title { font-weight: 800; border-left: 5px solid var(--accent); padding-left: 15px; margin-bottom: 30px; }
    .line-clamp { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .big-news:hover img, .small-news:hover img { transform: scale(1.05); }
    .news-link { text-decoration: none; color: inherit; }
</style>

<div class="container news-featured-container">
    <div class="row g-4">
        <?php if ($first !== null): ?>
        <div class="col-lg-8">
            <a href="<?= $e($url('/news-detail?slug=' . urlencode((string) $first['slug']))) ?>" class="big-news">
                <img src="<?= $e($uploadUrl($first['thumbnail'])) ?>" alt="<?= $e($first['title']) ?>">
                <div class="news-overlay">
                    <h2 class="fw-bold mb-2"><?= $e($first['title']) ?></h2>
                    <small><i class="fa-regular fa-calendar me-2"></i><?= date('d/m/Y', strtotime((string) $first['created_at'])) ?></small>
                </div>
            </a>
        </div>
        <?php endif; ?>

        <div class="col-lg-4">
            <?php foreach ($next_two as $nt): ?>
            <a href="<?= $e($url('/news-detail?slug=' . urlencode((string) $nt['slug']))) ?>" class="small-news">
                <img src="<?= $e($uploadUrl($nt['thumbnail'])) ?>" alt="<?= $e($nt['title']) ?>">
                <div class="news-overlay">
                    <h6 class="fw-bold mb-1" style="font-size: 0.9rem;"><?= $e($nt['title']) ?></h6>
                    <small style="font-size: 0.7rem;"><i class="fa-regular fa-calendar me-2"></i><?= date('d/m/Y', strtotime((string) $nt['created_at'])) ?></small>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="container pb-5">
    <h4 class="section-title">Tất cả tin tức</h4>
    <div class="row g-4">
        <?php foreach ($all_news as $an): ?>
        <div class="col-md-4">
            <div class="card news-card-item">
                <a href="<?= $e($url('/news-detail?slug=' . urlencode((string) $an['slug']))) ?>">
                    <img src="<?= $e($uploadUrl($an['thumbnail'])) ?>" class="card-thumb" alt="<?= $e($an['title']) ?>">
                </a>
                <div class="card-body p-4">
                    <small class="text-accent fw-bold d-block mb-2" style="color: var(--accent);"><?= date('d/m/Y', strtotime((string) $an['created_at'])) ?></small>
                    <a href="<?= $e($url('/news-detail?slug=' . urlencode((string) $an['slug']))) ?>" class="news-link">
                        <h5 class="fw-bold line-clamp"><?= $e($an['title']) ?></h5>
                    </a>
                    <p class="text-muted small line-clamp mb-0"><?= $e(strip_tags((string) $an['summary'])) ?></p>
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
                    <a class="page-link border-0 shadow-sm mx-1 rounded-3" href="<?= $e($url('/news?page=' . $i)) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
    <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
