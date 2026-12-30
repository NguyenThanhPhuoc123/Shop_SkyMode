<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý người dùng - Admin 2026</title>
    <link rel="icon" type="image/jpeg" href="<?= $e($uploadUrl('logo.jpg')) ?>?v=20261122">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="<?= $e($asset('css/admin-refresh.css?v=20261230avatar1')) ?>">
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <main class="col-md-9 col-lg-10 ms-sm-auto px-md-4 pt-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="fw-bold">Quản lý người dùng</h3>
                <div class="d-flex gap-3">
                    <div class="position-relative">
                        <i class="fa fa-search position-absolute" style="left: 15px; top: 13px; color: #ccc;"></i>
                        <form action="<?= $e($url('/admin/users')) ?>" method="GET">
                            <input type="text" name="search" class="form-control search-input shadow-sm" placeholder="Tìm người dùng..." value="<?= $e($search) ?>">
                        </form>
                    </div>
                    <button class="btn btn-add shadow-sm" data-bs-toggle="modal" data-bs-target="#userModal" onclick="resetForm()">
                        <i class="fa fa-plus-circle me-2"></i> Thêm mới
                    </button>
                </div>
            </div>

            <div class="card main-card p-3">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Thông tin</th>
                                <th>Email</th>
                                <th>Vai trò</th>
                                <th class="text-end">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?= (int) $u['id'] ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php if ($hasAvatar($u['avatar'] ?? null)): ?>
                                            <img src="<?= $e($uploadUrl($u['avatar'])) ?>" class="user-img me-3" alt="<?= $e($u['full_name']) ?>">
                                        <?php else: ?>
                                            <span class="user-img user-avatar-fallback me-3" aria-label="<?= $e($u['full_name']) ?>"><i class="fa-solid fa-user"></i></span>
                                        <?php endif; ?>
                                        <div>
                                            <div class="fw-bold text-dark"><?= $e($u['full_name']) ?></div>
                                            <small class="text-muted"><?= $e($u['phone']) ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?= $e($u['email']) ?></td>
                                <td>
                                    <span class="badge rounded-pill <?= $u['role'] === 'admin' ? 'bg-warning text-dark' : 'bg-light text-primary' ?>" style="font-size: 0.7rem;">
                                        <?= $e(strtoupper((string) $u['role'])) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-light rounded-3 me-1" onclick='editUser(<?= json_encode($u, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                        <i class="fa fa-pencil text-primary"></i>
                                    </button>
                                    <button class="btn btn-sm btn-light rounded-3" onclick="confirmDelete(<?= (int) $u['id'] ?>)">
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

<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 30px;">
            <div class="modal-header border-0 px-4 pt-4">
                <h5 class="fw-bold" id="modalTitle">Thêm người dùng</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="userForm" action="<?= $e($url('/admin/users/save')) ?>" method="POST" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <input type="hidden" name="id" id="user_id">
                    <div class="row g-3">
                        <div class="col-12 text-center mb-2">
                            <label for="avatarInput" style="cursor: pointer;">
                                <img src="<?= $e($uploadUrl('default-avatar.png')) ?>" id="previewImg" class="shadow-sm" style="width: 100px; height: 100px; border-radius: 30px; object-fit: cover; border: 4px solid #fff;" alt="Avatar">
                                <input type="file" name="avatar" id="avatarInput" hidden onchange="previewFile(this)">
                            </label>
                            <p class="small text-muted mt-2">Nhấp để đổi ảnh</p>
                        </div>
                        <div class="col-12">
                            <input type="text" name="full_name" id="full_name" class="form-control rounded-3 py-2" placeholder="Họ và tên" required>
                        </div>
                        <div class="col-12">
                            <input type="email" name="email" id="email" class="form-control rounded-3 py-2" placeholder="Địa chỉ email" required>
                        </div>
                        <div class="col-12">
                            <input type="password" name="password" id="password" class="form-control rounded-3 py-2" placeholder="Mật khẩu">
                        </div>
                        <div class="col-md-6">
                            <input type="text" name="phone" id="phone" class="form-control rounded-3 py-2" placeholder="Số điện thoại">
                        </div>
                        <div class="col-md-6">
                            <select name="role" id="role" class="form-select rounded-3 py-2">
                                <option value="user">Người dùng</option>
                                <option value="admin">Quản trị viên</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4">
                    <button type="submit" class="btn btn-add w-100 py-3">HOÀN TẤT</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const uploadsPrefix = <?= json_encode($baseUrl . '/uploads/') ?>;
const deleteUserUrl = <?= json_encode($url('/admin/users/delete?delete=')) ?>;

<?php if (!empty($msg)): ?>
Swal.fire({ icon: 'success', title: 'Thành công!', text: <?= json_encode($msg) ?>, timer: 2500, timerProgressBar: true, showConfirmButton: false, background: '#fff' });
<?php endif; ?>

function confirmDelete(id) {
    Swal.fire({
        title: 'Xác nhận xóa?',
        text: "Hành động này không thể hoàn tác!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Đồng ý',
        cancelButtonText: 'Hủy bỏ',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) window.location.href = deleteUserUrl + id;
    });
}
function previewFile(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) { document.getElementById('previewImg').src = e.target.result; };
        reader.readAsDataURL(input.files[0]);
    }
}
function editUser(user) {
    document.getElementById('modalTitle').innerText = 'Chỉnh sửa tài khoản';
    document.getElementById('user_id').value = user.id;
    document.getElementById('full_name').value = user.full_name;
    document.getElementById('email').value = user.email;
    document.getElementById('phone').value = user.phone || '';
    document.getElementById('role').value = user.role;
    document.getElementById('previewImg').src = uploadsPrefix + encodeURIComponent(user.avatar || 'default-avatar.png');
    document.getElementById('password').required = false;
    new bootstrap.Modal(document.getElementById('userModal')).show();
}
function resetForm() {
    document.getElementById('userForm').reset();
    document.getElementById('user_id').value = '';
    document.getElementById('modalTitle').innerText = 'Thêm tài khoản mới';
    document.getElementById('previewImg').src = uploadsPrefix + 'default-avatar.png';
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
