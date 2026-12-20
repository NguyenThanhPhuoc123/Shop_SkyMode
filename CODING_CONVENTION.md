# SkyMode — Tài liệu Quy ước Mã nguồn (Coding Convention)

Tài liệu này quy định các tiêu chuẩn lập trình, định dạng, kiến trúc và quản lý Git thống nhất áp dụng thực tế cho toàn bộ dự án **SkyMode** (`Shop_SkyMode`), được kiểm tra tự động qua **ESLint**, **Prettier**, **PHPStan**, **PHP CLI Lint** và **GitHub Actions CI**.

---

## 1. Kiến trúc & Tổ chức Thư mục (PSR-4)

- Tuân thủ chuẩn **PSR-4** (`composer.json`): namespace gốc `App\` ánh xạ trực tiếp vào `src/`, namespace kiểm thử `Tests\` ánh xạ vào `tests/`.
- Phân tách trách nhiệm nghiêm ngặt theo 5 tầng:
  - `src/Core/`: Hạ tầng lõi (Router, Request, Response, Database, Env, Config, Session, View, Logger, SchemaBootstrapper).
  - `src/Middleware/`: Bộ lọc xác thực, phân quyền và ghi nhật ký (`AuthMiddleware`, `AdminMiddleware`, `RequestLoggerMiddleware`).
  - `src/Controllers/`: Chỉ tiếp nhận HTTP Request, điều phối Service và trả về `Response` / `View`; **không viết câu lệnh SQL trực tiếp trong Controller**.
  - `src/Services/`: Toàn bộ logic nghiệp vụ (giỏ hàng, đặt hàng, tồn kho theo size, voucher, Flash Sale, gợi ý sản phẩm, Trợ lý AI, cổng thanh toán).
  - `src/Repositories/` & `src/Models/`: Truy vấn CSDL bằng PDO Prepared Statements và ánh xạ thực thể.
  - `src/Views/`: Mẫu HTML giao diện, không chứa logic truy vấn CSDL.

## 2. Quy ước Lập trình PHP (PHP 8.2 — PSR-2 / PSR-12)

- **Strict Types:** Bắt buộc khai báo `declare(strict_types=1);` ở dòng đầu mọi tệp PHP lõi (`src/`, `config/`, `bin/`, `tests/` trừ tệp mẫu HTML trong `src/Views/`).
- **Type Hints & PHPDoc:** Khai báo rõ kiểu dữ liệu cho tham số và giá trị trả về; dùng chú thích `@return array<...>` cho mảng cấu trúc để hỗ trợ kiểm tra tĩnh bằng **PHPStan**.
- **Định dạng tự động (`.prettierrc` + `@prettier/plugin-php`):**
  - Thụt lề: `4 spaces` (`useTabs: false`), xuống dòng `LF`.
  - Chiều dài dòng tối đa: `120` ký tự (`printWidth: 120`).
  - Dấu nháy chuỗi: nháy đơn (`singleQuote: true`), dấu ngoặc nhọn chuẩn `psr-2`.
- **Quy tắc đặt tên:**
  - Lớp & Interface: `PascalCase` (VD: `ProductService`, `OrderRepository`, `MiddlewareInterface`).
  - Phương thức & biến: `camelCase` (VD: `placeOrder()`, `effectivePrice()`, `$activeStock`).
  - Hằng số lớp: `UPPER_SNAKE_CASE` (VD: `PAYMENT_METHODS`, `DEMO_OTP`).
  - Bảng & cột CSDL: `snake_case` (VD: `product_size_stocks`, `payment_transaction_id`).

## 3. Quy ước JavaScript & CSS (ESLint v10 + Prettier v3)

- **Quy tắc bắt buộc trong `eslint.config.mjs`:**
  - Cấm dùng `var` (`no-var: error`), ưu tiên `const` (`prefer-const: error`).
  - Bắt buộc so sánh nghiêm ngặt `===` / `!==` (`eqeqeq: ['error', 'always']`).
  - Không để biến thừa chưa sử dụng (`no-unused-vars: warn`, tiền tố `_` cho tham số cố ý bỏ qua).
- **Định dạng (`.prettierrc`):** thụt lề `2 spaces`, dấu chấm phẩy `semi: true`, nháy đơn `singleQuote: true`, `printWidth: 100`, `trailingComma: es5`, `arrowParens: always`.
- **Tên tệp tĩnh tương thích hosting:** Tránh từ khóa nhạy cảm bị bộ lọc tường lửa chặn (ví dụ dùng `assistant-widget.js/css` và `/api/assistant/*`).

## 4. Quy ước Bảo mật & Quản lý Secret

- **Chống SQL Injection:** 100% câu truy vấn có tham số từ người dùng dùng PDO Prepared Statements (`?`).
- **Chống XSS:** Mọi dữ liệu hiển thị ra HTML phải đi qua helper `$e(...)` (`htmlspecialchars` UTF-8).
- **Chống Path Traversal:** Tệp tải lên truy xuất qua `UploadService::resolvePublicFile()` lọc bằng `basename(rawurldecode(...))`.
- **Cấm hàm thực thi hệ thống:** Không sử dụng `eval()`, `exec()`, `shell_exec()`, `system()`, `passthru()`, `proc_open()`.
- **Quản lý bí mật:** Không bao giờ commit `.env`, API Key, mật khẩu DB/FTP vào Git; chỉ khai báo biến mẫu rỗng trong `.env.example` và lưu bí mật triển khai trong **GitHub Repository Secrets**.

## 5. Quy ước Git & Kiểm soát Chất lượng (CI Gate)

- **Nhánh chính:** `main` luôn ở trạng thái build và chạy kiểm thử thành công.
- **Thông điệp commit:** Viết tiếng Việt có dấu, ngắn gọn, nêu rõ mục tiêu kỹ thuật; chia nhỏ theo từng nhóm tính năng/sửa lỗi, không dồn mã một lần.
- **Lệnh kiểm tra bắt buộc trước khi push:**

```bash
npm run lint
npm run format:check
php bin/test.php
```
