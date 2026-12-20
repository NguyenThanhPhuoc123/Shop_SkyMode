<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bảng điều khiển | SkyMode Admin</title>
    <link rel="icon" type="image/jpeg" href="<?= $e($uploadUrl('logo.jpg')) ?>?v=20261122">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= $e($asset('css/admin-refresh.css?v=20260706fashion1')) ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <main class="col-md-9 col-lg-10 ms-sm-auto px-md-4 py-4">
            <div class="admin-page-head">
                <div>
                    <h3 class="admin-title">Tổng quan cửa hàng thời trang</h3>
                    <p class="admin-subtitle">Theo dõi doanh thu, đơn hàng, sản phẩm và khách hàng.</p>
                </div>
                <button class="btn btn-primary px-4 py-2" onclick="location.reload()"><i class="fa-solid fa-arrows-rotate me-2"></i>Làm mới</button>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card h-100">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="icon-shape"><i class="fa-solid fa-coins"></i></div>
                            <span class="badge rounded-pill bg-light text-dark">Hoàn thành</span>
                        </div>
                        <div class="small fw-bold text-muted text-uppercase">Doanh thu</div>
                        <h4 class="fw-bold mt-1 mb-0"><?= number_format((float) $revenue_total) ?>đ</h4>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card h-100">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="icon-shape"><i class="fa-solid fa-clock"></i></div>
                            <span class="badge rounded-pill bg-light text-dark"><?= (int) $pending_count ?></span>
                        </div>
                        <div class="small fw-bold text-muted text-uppercase">Đơn chờ duyệt</div>
                        <h4 class="fw-bold mt-1 mb-0"><?= (int) $pending_count ?> đơn</h4>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card h-100">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="icon-shape"><i class="fa-solid fa-shirt"></i></div>
                            <span class="badge rounded-pill bg-light text-dark">Kho hàng</span>
                        </div>
                        <div class="small fw-bold text-muted text-uppercase">Sản phẩm</div>
                        <h4 class="fw-bold mt-1 mb-0"><?= (int) $product_count ?> mẫu</h4>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card h-100">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="icon-shape"><i class="fa-solid fa-users"></i></div>
                            <span class="badge rounded-pill bg-light text-dark"><?= (int) $order_count ?> đơn</span>
                        </div>
                        <div class="small fw-bold text-muted text-uppercase">Khách hàng</div>
                        <h4 class="fw-bold mt-1 mb-0"><?= (int) $user_count ?> tài khoản</h4>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-xl-6">
                    <div class="chart-box dashboard-mini h-100">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h5 class="fw-bold mb-1">Doanh thu 7 ngày</h5>
                                <div class="small text-muted">Đường xu hướng kèm điểm dữ liệu.</div>
                            </div>
                            <i class="fa-solid fa-chart-line text-accent fs-4"></i>
                        </div>
                        <canvas id="revenueChart" height="95"></canvas>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="chart-box dashboard-mini h-100">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h5 class="fw-bold mb-1">Trạng thái đơn</h5>
                                <div class="small text-muted">Tỷ lệ đơn hàng.</div>
                            </div>
                            <i class="fa-solid fa-chart-pie text-accent fs-4"></i>
                        </div>
                        <canvas id="statusChart" height="150"></canvas>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="chart-box dashboard-mini h-100">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h5 class="fw-bold mb-1">Danh mục</h5>
                                <div class="small text-muted">Số mẫu theo nhóm.</div>
                            </div>
                            <i class="fa-solid fa-layer-group text-accent fs-4"></i>
                        </div>
                        <canvas id="categoryChart" height="150"></canvas>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-xl-7">
                    <div class="chart-box dashboard-mini h-100">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h5 class="fw-bold mb-1">Sản phẩm bán chạy</h5>
                                <div class="small text-muted">Số lượng bán theo chi tiết đơn hàng.</div>
                            </div>
                            <i class="fa-solid fa-ranking-star text-accent fs-4"></i>
                        </div>
                        <canvas id="topProductChart" height="110"></canvas>
                    </div>
                </div>
                <div class="col-xl-5">
                    <div class="chart-box h-100">
                        <h5 class="fw-bold mb-3">Gợi ý vận hành</h5>
                        <div class="d-flex gap-3 mb-3">
                            <div class="contact-icon-box"><i class="fa-solid fa-shirt"></i></div>
                            <div><div class="fw-bold">Cập nhật mẫu mới</div><div class="small text-muted">Ưu tiên ảnh rõ form dáng, size và màu sắc.</div></div>
                        </div>
                        <div class="d-flex gap-3 mb-3">
                            <div class="contact-icon-box"><i class="fa-solid fa-truck-fast"></i></div>
                            <div><div class="fw-bold">Theo dõi đơn giao</div><div class="small text-muted">Xử lý nhanh đơn đang chờ xác nhận và đang giao.</div></div>
                        </div>
                        <div class="d-flex gap-3">
                            <div class="contact-icon-box"><i class="fa-solid fa-newspaper"></i></div>
                            <div><div class="fw-bold">Tin phối đồ</div><div class="small text-muted">Đăng bài mix áo, váy, túi xách và phụ kiện theo mùa.</div></div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const moneyFormat = value => new Intl.NumberFormat('vi-VN').format(value) + 'đ';
const palette = ['#075fb8', '#0ea5e9', '#22c55e', '#f59e0b', '#ef4444', '#8b5cf6', '#14b8a6', '#f97316'];

new Chart(document.getElementById('revenueChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($dates) ?>,
        datasets: [{
            label: 'Doanh thu',
            data: <?= json_encode($totals) ?>,
            borderColor: '#075fb8',
            backgroundColor: 'rgba(14, 165, 233, .16)',
            fill: true,
            tension: .35,
            pointRadius: 4,
            pointBackgroundColor: palette,
            pointBorderColor: '#fff',
            pointBorderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false }, tooltip: { callbacks: { label: ctx => moneyFormat(ctx.raw) } } },
        scales: {
            y: { beginAtZero: true, ticks: { callback: value => new Intl.NumberFormat('vi-VN').format(value), maxTicksLimit: 4 }, grid: { color: '#edf6ff' } },
            x: { grid: { display: false } }
        }
    }
});

new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($status_labels) ?>,
        datasets: [{ data: <?= json_encode($status_counts) ?>, backgroundColor: palette, borderColor: '#ffffff', borderWidth: 2 }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '58%',
        plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 10, font: { size: 11 } } } }
    }
});

new Chart(document.getElementById('categoryChart'), {
    type: 'polarArea',
    data: {
        labels: <?= json_encode($category_labels) ?>,
        datasets: [{ data: <?= json_encode($category_counts) ?>, backgroundColor: palette, borderColor: '#ffffff', borderWidth: 2 }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 8, font: { size: 11 } } } },
        scales: { r: { ticks: { display: false }, grid: { color: '#edf6ff' } } }
    }
});

new Chart(document.getElementById('topProductChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($top_labels) ?>,
        datasets: [{ label: 'Số lượng bán', data: <?= json_encode($top_counts) ?>, backgroundColor: palette, borderRadius: 9, maxBarThickness: 24 }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { beginAtZero: true, ticks: { precision: 0, maxTicksLimit: 5 }, grid: { color: '#edf6ff' } },
            y: { grid: { display: false }, ticks: { font: { size: 11 } } }
        }
    }
});
</script>
</body>
</html>
