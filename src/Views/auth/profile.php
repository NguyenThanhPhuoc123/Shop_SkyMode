<?php require dirname(__DIR__) . '/layouts/header.php'; ?>

<style>
    :root { --accent: #075fb8; --bg-profile: #f5fbff; }
    body { background-color: var(--bg-profile); }
    .profile-card { border: none; border-radius: 25px; background: #fff; box-shadow: 0 15px 35px rgba(0,0,0,0.05); overflow: hidden; }
    .profile-header { background: linear-gradient(135deg, #2c3e50, #000); height: 120px; }
    .avatar-wrapper { margin-top: -60px; position: relative; display: inline-block; }
    .profile-avatar { width: 120px; height: 120px; border-radius: 25px; object-fit: cover; border: 5px solid #fff; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
    .profile-avatar-fallback { display: inline-flex; align-items: center; justify-content: center; background: #eaf5ff; color: #075fb8; font-size: 46px; }
    .btn-save { background: var(--accent); color: #fff; border: none; border-radius: 12px; padding: 12px 30px; font-weight: 600; transition: 0.3s; }
    .btn-save:hover { background: #bc8a5f; transform: translateY(-2px); color: #fff; }
    .form-control { border-radius: 12px; padding: 12px; border: 1px solid #eee; background: #f9f9f9; }
    .form-control:focus { background: #fff; border-color: var(--accent); box-shadow: none; }
</style>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="profile-card">
                <div class="profile-header"></div>
                <div class="text-center">
                    <div class="avatar-wrapper">
                        <?php $hasUserAvatar = $hasAvatar($authUser['avatar'] ?? null); ?>
                        <img src="<?= $e($uploadUrl($authUser['avatar'] ?? 'default-avatar.png')) ?>" id="preview" class="profile-avatar<?= $hasUserAvatar ? '' : ' d-none' ?>" alt="Avatar">
                        <div id="previewFallback" class="profile-avatar profile-avatar-fallback<?= $hasUserAvatar ? ' d-none' : '' ?>" aria-label="Ảnh đại diện mặc định">
                            <i class="fa-solid fa-user"></i>
                        </div>
                        <label for="file-upload" class="position-absolute bottom-0 end-0 bg-white shadow-sm rounded-circle d-flex align-items-center justify-content-center" style="width: 35px; height: 35px; cursor: pointer; border: 1px solid #eee;">
                            <i class="fa-solid fa-camera text-muted" style="font-size: 14px;"></i>
                        </label>
                    </div>
                    <h4 class="fw-bold mt-3 mb-1"><?= $e($authUser['full_name'] ?? '') ?></h4>
                    <p class="text-muted small"><?= $e(strtoupper((string) ($authUser['role'] ?? 'user'))) ?></p>
                </div>

                <form action="<?= $e($url('/profile')) ?>" method="POST" enctype="multipart/form-data" class="p-4 p-md-5 pt-0">
                    <input type="file" name="avatar" id="file-upload" hidden onchange="previewImg(this)">

                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="small fw-bold mb-2">Họ và tên</label>
                            <input type="text" name="full_name" class="form-control" value="<?= $e($authUser['full_name'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="small fw-bold mb-2">Số điện thoại</label>
                            <input type="text" name="phone" class="form-control" value="<?= $e($authUser['phone'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="small fw-bold mb-2">Email (Không thể thay đổi)</label>
                            <input type="email" class="form-control" value="<?= $e($authUser['email'] ?? '') ?>" disabled>
                        </div>
                        <div class="col-12">
                            <label class="small fw-bold mb-2">Địa chỉ giao hàng</label>
                            <textarea name="address" class="form-control" rows="3"><?= $e($authUser['address'] ?? '') ?></textarea>
                        </div>
                        <div class="col-12 text-center mt-5">
                            <button type="submit" class="btn btn-save shadow-sm">LƯU THÔNG TIN</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function previewImg(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var img = document.getElementById('preview');
            var fallback = document.getElementById('previewFallback');
            if (img) {
                img.src = e.target.result;
                img.classList.remove('d-none');
            }
            if (fallback) {
                fallback.classList.add('d-none');
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}

<?php if (!empty($msg)): ?>
Swal.fire({
    icon: 'success',
    title: 'Thành công',
    text: <?= json_encode($msg) ?>,
    showConfirmButton: false,
    timer: 2000,
    borderRadius: '20px'
});
<?php endif; ?>
</script>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
