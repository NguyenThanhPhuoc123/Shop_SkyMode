# SkyMode Fashion E-Commerce (`shop_skymode`)

Website thương mại điện tử thời trang **SkyMode** xây dựng bằng **PHP 8.2 (PSR-4 MVC 4 tầng)**, **MySQL/MariaDB InnoDB**, **Bootstrap / Vanilla JS** và tích hợp **Trợ lý AI Chatbot** (Google Gemini API kèm cơ chế fallback nội bộ).

- **Repository:** https://github.com/NguyenThanhPhuoc123/Shop_SkyMode
- **Nhánh phát triển chính:** `main`
- **Tác giả:** Nguyễn Thanh Phước

---

## 1. Yêu cầu môi trường

- **PHP `>= 8.1`** _(khuyến nghị `8.2.x`)_ cùng các extension: `pdo`, `pdo_mysql`, `curl`, `json`, `mbstring`
- **MySQL / MariaDB** _(ví dụ MariaDB `10.4` trong XAMPP)_
- **Composer** _(để sinh `vendor/autoload.php` khi clone mới)_
- **Node.js & npm** _(tùy chọn, dùng chạy kiểm tra ESLint & Prettier)_

---

## 2. Hướng dẫn cài đặt, build & chạy từ nhánh `main`

### Bước 1: Clone mã nguồn

```bash
git clone https://github.com/NguyenThanhPhuoc123/Shop_SkyMode.git
cd Shop_SkyMode
```

### Bước 2: Cài đặt thư viện phụ thuộc

```bash
composer install
npm install
```

> Lưu ý: Thư mục `vendor/` được loại trừ khỏi Git theo `.gitignore`, vì vậy cần chạy `composer install` (hoặc `composer install --no-dev`) để khởi tạo `vendor/autoload.php`.

### Bước 3: Cấu hình biến môi trường (`.env`)

Tạo tệp `.env` từ `.env.example`:

- **Windows (PowerShell):**
  ```powershell
  Copy-Item .env.example .env
  ```
- **macOS / Linux / Git Bash:**
  ```bash
  cp .env.example .env
  ```

Kiểm tra các tham số trong `.env`:

```env
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=fashion_shop
DB_USERNAME=root
DB_PASSWORD=
DB_CHARSET=utf8mb4

GEMINI_API_KEY=YOUR_GEMINI_API_KEY
GEMINI_MODEL=gemini-2.5-flash
```

_(Nếu chưa điền `GEMINI_API_KEY` thật, toàn bộ website vẫn chạy bình thường và Chatbot sẽ tự động chuyển sang cơ chế phản hồi nội bộ dựa trên dữ liệu cửa hàng.)_

### Bước 4: Khởi tạo CSDL & kiểm tra sức khỏe hệ thống

Đảm bảo dịch vụ **MySQL / MariaDB** đang chạy, sau đó thực thi:

```bash
php bin/migrate.php
php bin/migrate_group1.php
php bin/healthcheck.php
```

Hoặc có thể import trực tiếp `storage/database/fashion_shop.sql` bằng phpMyAdmin; các bảng mở rộng (`product_size_stocks`, `coupons`, `reviews`, `wishlists`,...) cũng được `App\Core\SchemaBootstrapper::ensure()` tự động đồng bộ ở lần truy cập đầu tiên.

### Bước 5: Chạy kiểm thử tự động & kiểm tra chất lượng mã nguồn

```bash
php bin/test.php
npm run lint
npm run format:check
```

- `php bin/test.php`: chạy bộ kiểm thử (`tests/Unit/`, `tests/Feature/`, `tests/Integration/`). Các bài test không phụ thuộc DB (`18` test) chạy độc lập; toàn bộ bộ test (`22` test) yêu cầu MySQL đang bật.
- `npm run lint` & `npm run format:check`: kiểm tra quy chuẩn ESLint và Prettier.

### Bước 6: Khởi chạy website

- **Cách 1 — Chạy bằng PHP Built-in Server:**

  ```bash
  composer serve
  # hoặc: php -S localhost:8000 -t public
  ```

  Mở trình duyệt tại `http://localhost:8000`.

- **Cách 2 — Chạy qua XAMPP Apache:**
  Đặt mã nguồn tại `C:\xampp\htdocs\shop_skymode`, bật **Apache + MySQL** trong XAMPP Control Panel và truy cập `http://localhost/shop_skymode/`.

_(CSDL mẫu trong `storage/database/fashion_shop.sql` có sẵn 2 tài khoản `admin@gmail.com` vai trò `admin` và `huyen@gmail.com` vai trò `user`; người dùng cũng có thể đăng ký tài khoản mới trực tiếp tại `/register`.)_

---

## 3. Cấu trúc kiến trúc dự án

```text
Shop_SkyMode/
├── bin/               # CLI scripts: migrate.php, migrate_group1.php, healthcheck.php, test.php
├── config/            # Cấu hình app.php, database.php, routes.php
├── public/            # Entry point index.php, .htaccess, assets/ (CSS & JS)
├── src/
│   ├── Core/          # Database, Router, Request, Response, Session, View, SchemaBootstrapper
│   ├── Middleware/    # AuthMiddleware, AdminMiddleware, RequestLoggerMiddleware
│   ├── Controllers/   # Storefront & API Controllers + Admin/
│   ├── Services/      # Tầng nghiệp vụ (Cart, Product, Order, Coupon, FlashSale, Chat AI...)
│   ├── Repositories/  # Tầng truy vấn SQL PDO Prepared Statements
│   ├── Models/        # Domain DTOs (Product, Order, Category, Coupon, User...)
│   └── Views/         # Giao diện PHP Templates (shop/, auth/, admin/, layouts/)
├── storage/           # database/fashion_shop.sql, uploads/, cache/, logs/
└── tests/             # Unit/, Feature/, Integration/
```
