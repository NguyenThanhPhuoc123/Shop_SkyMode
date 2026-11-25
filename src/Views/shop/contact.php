<?php require dirname(__DIR__) . '/layouts/header.php'; ?>

<style>
    :root { --accent: #075fb8; --bg: #f5fbff; }
    body { background-color: var(--bg); }
    .contact-wrapper { background: #fff; border-radius: 40px; overflow: hidden; box-shadow: 0 25px 70px rgba(0,0,0,0.05); border: none; }
    .contact-info-panel { background: #1a1a1a; color: #fff; padding: 60px; height: 100%; display: flex; flex-direction: column; justify-content: space-between; }
    .info-item { display: flex; gap: 20px; margin-bottom: 40px; }
    .info-icon { width: 50px; height: 50px; background: rgba(212, 163, 115, 0.2); color: var(--accent); border-radius: 15px; display: flex; align-items: center; justify-content: center; font-size: 20px; }
    .contact-form-panel { padding: 60px; }
    .form-label { font-weight: 700; font-size: 0.85rem; color: #888; letter-spacing: 1px; margin-bottom: 10px; }
    .form-control { border-radius: 15px; padding: 15px 20px; border: 1px solid #eee; background: #f9f9f9; transition: 0.3s; }
    .form-control:focus { background: #fff; border-color: var(--accent); box-shadow: 0 10px 20px rgba(212, 163, 115, 0.05); outline: none; }
    .btn-send { background: var(--accent); color: #fff; border: none; padding: 18px; border-radius: 15px; width: 100%; font-weight: 700; transition: 0.4s; letter-spacing: 1px; }
    .btn-send:hover { background: #000; transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
    .social-links a { color: #fff; font-size: 20px; transition: 0.3s; opacity: 0.6; }
    .social-links a:hover { opacity: 1; color: var(--accent); }
</style>

<div class="container my-5 py-5">
    <div class="row justify-content-center">
        <div class="col-lg-11">
            <div class="contact-wrapper">
                <div class="row g-0">
                    <div class="col-lg-5">
                        <div class="contact-info-panel">
                            <div>
                                <h2 class="fw-bold mb-4">Kết nối với <br><span style="color: var(--accent);">SkyMode</span></h2>
                                <p class="opacity-50 mb-5">Chúng tôi luôn sẵn sàng lắng nghe và tư vấn phong cách thời trang phù hợp nhất dành cho bạn.</p>

                                <div class="info-item">
                                    <div class="info-icon"><i class="fa-solid fa-location-dot"></i></div>
                                    <div>
                                        <div class="small opacity-50">Địa chỉ showroom</div>
                                        <div class="fw-bold">117 Tân Hải, TP. Hồ Chí Minh</div>
                                    </div>
                                </div>

                                <div class="info-item">
                                    <div class="info-icon"><i class="fa-solid fa-phone-volume"></i></div>
                                    <div>
                                        <div class="small opacity-50">Đường dây nóng</div>
                                        <div class="fw-bold">0971186973</div>
                                    </div>
                                </div>

                                <div class="info-item">
                                    <div class="info-icon"><i class="fa-solid fa-envelope-open-text"></i></div>
                                    <div>
                                        <div class="small opacity-50">Email hỗ trợ</div>
                                        <div class="fw-bold">contact@skymode.vn</div>
                                    </div>
                                </div>
                            </div>

                            <div class="social-links d-flex gap-4">
                                <a href="javascript:void(0)"><i class="fa-brands fa-facebook-f"></i></a>
                                <a href="javascript:void(0)"><i class="fa-brands fa-instagram"></i></a>
                                <a href="javascript:void(0)"><i class="fa-brands fa-pinterest-p"></i></a>
                                <a href="javascript:void(0)"><i class="fa-brands fa-behance"></i></a>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="contact-form-panel">
                            <h4 class="fw-bold mb-4">Gửi tin nhắn cho chúng tôi</h4>
                            <form id="contactForm">
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <label class="form-label">HỌ VÀ TÊN</label>
                                        <input type="text" id="name" class="form-control" placeholder="Nguyễn Văn A" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">ĐỊA CHỈ EMAIL</label>
                                        <input type="email" id="email" class="form-control" placeholder="example@gmail.com" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">TIÊU ĐỀ</label>
                                        <input type="text" id="subject" class="form-control" placeholder="Tôi muốn tư vấn về thời trang phong cách">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">NỘI DUNG TIN NHẮN</label>
                                        <textarea id="message" class="form-control" rows="5" placeholder="Viết yêu cầu của bạn tại đây..." required></textarea>
                                    </div>
                                    <div class="col-12 mt-5">
                                        <button type="submit" class="btn-send shadow-sm">GỬI YÊU CẦU NGAY</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('contactForm').addEventListener('submit', function(e) {
    e.preventDefault();
    let name = document.getElementById('name').value;

    Swal.fire({
        title: 'Đang gửi thông tin...',
        html: 'Vui lòng chờ trong giây lát',
        timer: 2000,
        timerProgressBar: true,
        didOpen: () => { Swal.showLoading(); }
    }).then(() => {
        Swal.fire({
            icon: 'success',
            title: 'Gửi yêu cầu thành công!',
            text: 'Cảm ơn ' + name + ', SkyMode sẽ liên hệ với bạn trong vòng 24h tới.',
            showConfirmButton: false,
            timer: 3000,
            borderRadius: '30px',
            background: '#fff',
            customClass: { popup: 'shadow-lg', title: 'fw-bold' }
        });
        document.getElementById('contactForm').reset();
    });
});
</script>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
