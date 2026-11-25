<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý tin tức</title>
    <link rel="icon" type="image/jpeg" href="<?= $e($uploadUrl('logo.jpg')) ?>?v=20261122">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.ckeditor.com/ckeditor5/39.0.1/classic/ckeditor.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="<?= $e($asset('css/admin-refresh.css?v=20260706fashion1')) ?>">
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <main class="col-md-9 col-lg-10 ms-sm-auto px-md-4 pt-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="fw-bold">Tin tức</h3>
                <div class="d-flex gap-3">
                    <form action="<?= $e($url('/admin/news')) ?>" method="GET">
                        <input type="text" name="search" class="form-control rounded-pill px-4 shadow-sm" placeholder="Tìm kiếm..." value="<?= $e($search) ?>">
                    </form>
                    <button class="btn btn-add shadow-sm" onclick="showAddModal()">
                        <i class="fa fa-plus-circle me-2"></i> Viết bài mới
                    </button>
                </div>
            </div>

            <div class="card main-card p-3">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Bài viết</th>
                                <th>Tác giả</th>
                                <th>Ngày đăng</th>
                                <th class="text-end">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($news_list as $n): ?>
                            <tr>
                                <td><?= (int) $n['id'] ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="<?= $e($uploadUrl($n['thumbnail'])) ?>" class="news-thumb me-3" alt="<?= $e($n['title']) ?>">
                                        <div class="fw-bold text-truncate" style="max-width: 300px;"><?= $e($n['title']) ?></div>
                                    </div>
                                </td>
                                <td><span class="badge bg-light text-dark"><?= $e($n['author_name'] ?? 'Admin') ?></span></td>
                                <td class="small text-muted"><?= date('d/m/Y', strtotime((string) $n['created_at'])) ?></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-light rounded-3 me-1" onclick='editNews(<?= json_encode($n, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                        <i class="fa fa-pencil text-primary"></i>
                                    </button>
                                    <button class="btn btn-sm btn-light rounded-3" onclick="confirmDelete(<?= (int) $n['id'] ?>)">
                                        <i class="fa fa-trash-alt text-danger"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<div class="modal fade" id="newsModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 30px;">
            <div class="modal-header border-0 px-4 pt-4">
                <h5 class="fw-bold" id="modalTitle">Nội dung tin tức</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="newsForm" action="<?= $e($url('/admin/news/save')) ?>" method="POST" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <input type="hidden" name="id" id="news_id">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label class="fw-bold small mb-1">Tiêu đề bài viết</label>
                                <input type="text" name="title" id="title" class="form-control rounded-3 py-2" required onkeyup="createSlug(this.value)">
                                <input type="hidden" name="slug" id="slug">
                            </div>
                            <div class="mb-3">
                                <label class="fw-bold small mb-1">Mô tả ngắn</label>
                                <textarea name="summary" id="summary" class="form-control rounded-3" rows="2"></textarea>
                            </div>
                            <div class="mb-0">
                                <label class="fw-bold small mb-1">Nội dung chi tiết</label>
                                <div id="editor-container">
                                    <textarea name="content" id="editor"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 text-center">
                            <div class="card bg-light border-0 p-3 rounded-4">
                                <label class="fw-bold small mb-2">Ảnh đại diện</label>
                                <img src="<?= $e($uploadUrl('default-news.png')) ?>" id="thumbPreview" style="width: 100%; height: 180px; object-fit: cover; border-radius: 15px; cursor: pointer;" onclick="document.getElementById('thumbInput').click()" alt="Thumb">
                                <input type="file" name="thumbnail" id="thumbInput" hidden onchange="previewThumb(this)">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4">
                    <button type="submit" class="btn btn-add w-100 py-3">ĐĂNG BÀI VIẾT</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const uploadsPrefix = <?= json_encode($baseUrl . '/uploads/') ?>;
const deleteNewsUrl = <?= json_encode($url('/admin/news/delete?delete=')) ?>;
let editorInstance;
const newsModal = new bootstrap.Modal(document.getElementById('newsModal'));

function initEditor(data = '') {
    if (editorInstance) {
        editorInstance.destroy().then(() => createEditor(data));
    } else {
        createEditor(data);
    }
}
function createEditor(data) {
    ClassicEditor.create(document.querySelector('#editor'))
        .then(editor => { editorInstance = editor; editorInstance.setData(data || ''); })
        .catch(err => console.error(err));
}
function showAddModal() {
    document.getElementById('newsForm').reset();
    document.getElementById('news_id').value = '';
    document.getElementById('modalTitle').innerText = 'Viết bài mới';
    document.getElementById('thumbPreview').src = uploadsPrefix + 'default-news.png';
    initEditor('');
    newsModal.show();
}
function editNews(n) {
    document.getElementById('modalTitle').innerText = 'Chỉnh sửa tin tức';
    document.getElementById('news_id').value = n.id;
    document.getElementById('title').value = n.title;
    document.getElementById('slug').value = n.slug;
    document.getElementById('summary').value = n.summary || '';
    document.getElementById('thumbPreview').src = uploadsPrefix + encodeURIComponent(n.thumbnail || 'default-news.png');
    initEditor(n.content || '');
    newsModal.show();
}
function previewThumb(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = e => document.getElementById('thumbPreview').src = e.target.result;
        reader.readAsDataURL(input.files[0]);
    }
}
function createSlug(val) {
    let slug = val.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[đĐ]/g, 'd').replace(/([^0-9a-z-\s])/g, '').replace(/(\s+)/g, '-').replace(/-+/g, '-').replace(/^-+|-+$/g, '');
    document.getElementById('slug').value = slug;
}
function confirmDelete(id) {
    Swal.fire({ title: 'Xác nhận xóa?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#075fb8' }).then(res => {
        if(res.isConfirmed) window.location.href = deleteNewsUrl + id;
    });
}
<?php if (!empty($msg)): ?>
Swal.fire({ icon: 'success', title: 'Thành công', text: <?= json_encode($msg) ?>, timer: 2000, showConfirmButton: false });
<?php endif; ?>
</script>
</body>
</html>
