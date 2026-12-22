<?php

declare(strict_types=1);

namespace App\Core;

use App\Services\ProductService;
use PDO;
use Throwable;

/**
 * Tự động bổ sung các bảng/cột cho SkyMode theo cơ chế idempotent
 * để website hoạt động ngay mà không cần thao tác SQL thủ công.
 */
final class SchemaBootstrapper
{
    private const VERSION_FLAG = 'schema_group1_v15.flag';

    public static function ensure(bool $force = false): void
    {
        $cacheDir = (string) Config::get('app.paths.cache', dirname(__DIR__, 2) . '/storage/cache');
        $dbKey = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) Config::get('database.database', 'default'));
        $flagFile = $cacheDir . '/' . $dbKey . '_' . self::VERSION_FLAG;

        if (!$force && is_file($flagFile)) {
            return;
        }

        try {
            $pdo = Database::connection();
            self::migrate($pdo);

            if (!is_dir($cacheDir)) {
                @mkdir($cacheDir, 0775, true);
            }
            @file_put_contents($flagFile, date('c'));
        } catch (Throwable $e) {
            Logger::error('SchemaBootstrapper error: ' . $e->getMessage());
        }
    }

    public static function migrate(PDO $pdo): void
    {
        // 1. Bổ sung cột biến thể cho order_details
        self::addColumnIfMissing($pdo, 'order_details', 'selected_size', 'VARCHAR(50) NULL AFTER `product_id`');
        self::addColumnIfMissing($pdo, 'order_details', 'selected_color', 'VARCHAR(100) NULL AFTER `selected_size`');

        // 2. Bổ sung cột mã giảm giá & phương thức thanh toán cho orders
        self::addColumnIfMissing($pdo, 'orders', 'coupon_code', 'VARCHAR(50) NULL AFTER `total_amount`');
        self::addColumnIfMissing(
            $pdo,
            'orders',
            'discount_amount',
            'DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `coupon_code`',
        );
        self::addColumnIfMissing(
            $pdo,
            'orders',
            'payment_method',
            "VARCHAR(50) NOT NULL DEFAULT 'cod' AFTER `discount_amount`",
        );
        if (!self::hasColumn($pdo, 'orders', 'payment_status')) {
            $pdo->exec(
                "ALTER TABLE `orders` ADD COLUMN `payment_status` ENUM('unpaid','paid','failed','refunded','expired') NOT NULL DEFAULT 'unpaid' AFTER `payment_method`",
            );
        } else {
            $colType = (string) $pdo
                ->query(
                    "SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'payment_status'",
                )
                ->fetchColumn();
            if (!str_contains($colType, "'failed'")) {
                $pdo->exec(
                    "ALTER TABLE `orders` MODIFY COLUMN `payment_status` ENUM('unpaid','paid','failed','refunded','expired') NOT NULL DEFAULT 'unpaid'",
                );
            }
        }
        self::addColumnIfMissing($pdo, 'orders', 'payment_transaction_id', 'VARCHAR(64) NULL AFTER `payment_status`');
        self::addColumnIfMissing($pdo, 'orders', 'paid_at', 'DATETIME NULL AFTER `payment_transaction_id`');

        // 2b. Bổ sung cột phân loại giới tính (nam / nu / unisex) cho categories
        if (!self::hasColumn($pdo, 'categories', 'gender')) {
            $pdo->exec(
                "ALTER TABLE `categories` ADD COLUMN `gender` ENUM('nam','nu','unisex') NOT NULL DEFAULT 'unisex' AFTER `slug`",
            );
            $pdo->exec(
                "UPDATE `categories` SET `gender` = 'nam' WHERE LOWER(`name`) LIKE '%nam%' OR LOWER(`slug`) LIKE '%-nam%' OR LOWER(`slug`) LIKE 'nam-%'",
            );
            $pdo->exec(
                "UPDATE `categories` SET `gender` = 'nu' WHERE LOWER(`name`) LIKE '%nữ%' OR LOWER(`name`) LIKE '%váy%' OR LOWER(`name`) LIKE '%đầm%' OR LOWER(`slug`) LIKE '%-nu%' OR LOWER(`slug`) LIKE '%vay%' OR LOWER(`slug`) LIKE '%dam%'",
            );
        }

        // 2c. Bổ sung cột giảm giá theo % cho products (0-90%) + seed mẫu cho một vài sản phẩm mới nhất để hiển thị Flash Sale ngay
        if (!self::hasColumn($pdo, 'products', 'discount_percent')) {
            $pdo->exec(
                'ALTER TABLE `products` ADD COLUMN `discount_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `price`',
            );
            $latestIds = $pdo->query('SELECT id FROM `products` ORDER BY id DESC LIMIT 4')->fetchAll(PDO::FETCH_COLUMN);
            $presetDiscounts = [20, 30, 15, 25];
            $upd = $pdo->prepare('UPDATE `products` SET `discount_percent` = ? WHERE `id` = ?');
            foreach ($latestIds as $idx => $pid) {
                $upd->execute([$presetDiscounts[$idx] ?? 20, (int) $pid]);
            }
        }

        // 3. Bảng coupons (Mã giảm giá / Voucher)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `coupons` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `code` VARCHAR(50) NOT NULL,
                `discount_type` ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
                `discount_value` DECIMAL(15,2) NOT NULL,
                `min_order_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `max_uses` INT(11) DEFAULT NULL,
                `used_count` INT(11) NOT NULL DEFAULT 0,
                `expires_at` DATETIME DEFAULT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_coupon_code` (`code`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");

        // 4. Bảng reviews (Đánh giá & sao sản phẩm)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `reviews` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `product_id` INT(11) NOT NULL,
                `user_id` INT(11) NOT NULL,
                `rating` TINYINT(1) NOT NULL,
                `comment` TEXT DEFAULT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_review_product_user` (`product_id`, `user_id`),
                KEY `idx_reviews_product` (`product_id`),
                KEY `idx_reviews_user` (`user_id`),
                CONSTRAINT `fk_reviews_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
                CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");

        // 5. Bảng wishlists (Danh sách sản phẩm yêu thích)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `wishlists` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `user_id` INT(11) NOT NULL,
                `product_id` INT(11) NOT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_wishlist_user_product` (`user_id`, `product_id`),
                KEY `idx_wishlist_product` (`product_id`),
                CONSTRAINT `fk_wishlists_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
                CONSTRAINT `fk_wishlists_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");

        // 6. Seed sẵn 2 mã giảm giá mẫu nếu bảng coupons đang trống
        $countCoupons = (int) $pdo->query('SELECT COUNT(*) FROM `coupons`')->fetchColumn();
        if ($countCoupons === 0) {
            $stmt = $pdo->prepare(
                'INSERT IGNORE INTO `coupons` (`code`, `discount_type`, `discount_value`, `min_order_amount`, `max_uses`, `expires_at`, `is_active`)
                 VALUES (?, ?, ?, ?, ?, ?, 1)',
            );
            $stmt->execute(['SKYMODE10', 'percent', 10, 300000, 100, '2027-12-31 23:59:59']);
            $stmt->execute(['GIAM50K', 'fixed', 50000, 500000, 100, '2027-12-31 23:59:59']);
        }

        // 7. Bảng product_size_stocks (Tồn kho tách riêng theo từng Size của mỗi sản phẩm)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `product_size_stocks` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `product_id` INT(11) NOT NULL,
                `size_name` VARCHAR(50) NOT NULL,
                `stock_quantity` INT(11) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_product_size` (`product_id`, `size_name`),
                KEY `idx_pss_product` (`product_id`),
                CONSTRAINT `fk_pss_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");

        // Khởi tạo tồn kho theo từng size cho các sản phẩm hiện có (chỉ chạy với sản phẩm chưa có dòng size stock)
        $products = $pdo
            ->query(
                'SELECT p.id, p.size, p.stock_quantity
                 FROM `products` p
                 LEFT JOIN `product_size_stocks` pss ON pss.product_id = p.id
                 WHERE pss.id IS NULL',
            )
            ->fetchAll();

        if ($products !== []) {
            $insertSize = $pdo->prepare(
                'INSERT IGNORE INTO `product_size_stocks` (`product_id`, `size_name`, `stock_quantity`) VALUES (?, ?, ?)',
            );
            foreach ($products as $prod) {
                $pid = (int) ($prod['id'] ?? 0);
                $sizes = ProductService::parseOptions((string) ($prod['size'] ?? ''), true);
                if ($pid <= 0 || $sizes === []) {
                    continue;
                }
                $distribution = ProductService::distributeStockAcrossSizes(
                    $sizes,
                    max(0, (int) ($prod['stock_quantity'] ?? 0)),
                );
                foreach ($distribution as $sizeName => $qty) {
                    $insertSize->execute([$pid, $sizeName, $qty]);
                }
            }
        }

        // 8. Xóa bỏ toàn bộ danh mục Giày dép & Quần jeans cùng sản phẩm thuộc các danh mục này (idempotent)
        $removedCatIds = $pdo
            ->query(
                "SELECT id FROM `categories`
                 WHERE LOWER(`name`) LIKE '%giày%'
                    OR LOWER(`slug`) LIKE '%giay%'
                    OR LOWER(`name`) LIKE '%jean%'
                    OR LOWER(`slug`) LIKE '%jean%'",
            )
            ->fetchAll(PDO::FETCH_COLUMN);
        if ($removedCatIds !== []) {
            $placeholders = implode(',', array_fill(0, count($removedCatIds), '?'));
            $delProds = $pdo->prepare("DELETE FROM `products` WHERE `category_id` IN ({$placeholders})");
            $delProds->execute($removedCatIds);
            $delCats = $pdo->prepare("DELETE FROM `categories` WHERE `id` IN ({$placeholders})");
            $delCats->execute($removedCatIds);
        }

        // 9. Đổi tên danh mục "ÁO POLO NAM" thành "ÁO NAM" (idempotent)
        $hasAoNamSlug =
            (int) $pdo->query("SELECT COUNT(*) FROM `categories` WHERE `slug` = 'ao-nam'")->fetchColumn() > 0;
        if ($hasAoNamSlug) {
            $pdo->exec(
                "UPDATE `categories`
                 SET `name` = 'ÁO NAM', `gender` = 'nam'
                 WHERE LOWER(`name`) LIKE '%polo%nam%' OR LOWER(`slug`) IN ('polo', 'ao-polo-nam')",
            );
        } else {
            $pdo->exec(
                "UPDATE `categories`
                 SET `name` = 'ÁO NAM', `slug` = 'ao-nam', `gender` = 'nam'
                 WHERE LOWER(`name`) LIKE '%polo%nam%' OR LOWER(`slug`) IN ('polo', 'ao-polo-nam')",
            );
        }

        // 10. Bảng password_resets (Mã OTP đặt lại mật khẩu có thời hạn & dùng 1 lần)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `password_resets` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `user_id` INT(11) NOT NULL,
                `email` VARCHAR(100) NOT NULL,
                `token_hash` VARCHAR(255) NOT NULL,
                `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `expires_at` DATETIME NOT NULL,
                `used_at` DATETIME NULL DEFAULT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_password_resets_email` (`email`),
                KEY `idx_password_resets_user` (`user_id`),
                CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");

        // 11. Đảm bảo thư mục & toàn bộ tệp ảnh trong storage/uploads/ có quyền đọc công khai (0644) cho Apache
        $uploadsDir = (string) Config::get('app.paths.uploads', dirname(__DIR__, 2) . '/storage/uploads');
        if (is_dir($uploadsDir)) {
            @chmod($uploadsDir, 0755);
            foreach (glob($uploadsDir . '/*') ?: [] as $uploadFile) {
                if (is_file($uploadFile)) {
                    @chmod($uploadFile, 0644);
                }
            }
        }

        // 12. Bổ sung danh mục "QUẦN SHORT NAM" thuộc nhóm Đồ Nam và sản phẩm mẫu nếu chưa tồn tại (idempotent)
        $shortNamId = $pdo
            ->query(
                "SELECT id FROM `categories`
                 WHERE `slug` = 'quan-short-nam'
                    OR LOWER(`name`) LIKE '%quần short nam%'
                    OR LOWER(`name`) LIKE '%quan short nam%'
                 LIMIT 1",
            )
            ->fetchColumn();
        if ($shortNamId === false) {
            $stmtShort = $pdo->prepare(
                "INSERT IGNORE INTO `categories` (`name`, `slug`, `gender`) VALUES (?, ?, 'nam')",
            );
            $stmtShort->execute(['QUẦN SHORT NAM', 'quan-short-nam']);
            $shortNamId = $pdo
                ->query("SELECT id FROM `categories` WHERE `slug` = 'quan-short-nam' LIMIT 1")
                ->fetchColumn();
        } else {
            $stmtShortUpd = $pdo->prepare("UPDATE `categories` SET `gender` = 'nam' WHERE `id` = ?");
            $stmtShortUpd->execute([(int) $shortNamId]);
        }

        if ($shortNamId !== false && (int) $shortNamId > 0) {
            $shortSlug = 'quan-shorts-nam-the-thao-nam-8inch-sieu-nhe-co-gian-nang-dong';
            $existingShortProdId = $pdo->prepare('SELECT id FROM `products` WHERE `slug` = ? LIMIT 1');
            $existingShortProdId->execute([$shortSlug]);
            $prodShortId = $existingShortProdId->fetchColumn();

            if ($prodShortId === false) {
                $insShortProd = $pdo->prepare(
                    'INSERT INTO `products` (`category_id`, `name`, `slug`, `price`, `discount_percent`, `size`, `color`, `description`, `main_image`, `stock_quantity`)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                );
                $insShortProd->execute([
                    (int) $shortNamId,
                    'Quần Shorts Nam Thể Thao Nam 8inch siêu nhẹ Co giãn - Năng động',
                    $shortSlug,
                    349000.0,
                    5,
                    'S, M, L, XL',
                    'Xám',
                    'Quần Shorts Thể Thao Nam 8 Inch Siêu Nhẹ là trang phục chuyên dụng cho chàng trong mọi buổi tập ngoài trời. Chất liệu polyamide siêu mảnh pha elastane chạm mát tức thì, co giãn bốn chiều và thoát ẩm nhanh. Định lượng 150gsm siêu nhẹ, chống nắng UPF 50+, chiều dài 8 inch cân bằng giữa độ che phủ và biên độ vận động.',
                    '1797915185_quans1.webp',
                    20,
                ]);
                $newShortId = (int) $pdo->lastInsertId();

                if ($newShortId > 0) {
                    $insImg = $pdo->prepare('INSERT INTO `product_images` (`product_id`, `image_path`) VALUES (?, ?)');
                    $insImg->execute([$newShortId, '1797915185_0_quans2.webp']);
                    $insImg->execute([$newShortId, '1797915185_1_quans3.webp']);

                    $insSize = $pdo->prepare(
                        'INSERT IGNORE INTO `product_size_stocks` (`product_id`, `size_name`, `stock_quantity`) VALUES (?, ?, ?)',
                    );
                    foreach (['S' => 5, 'M' => 5, 'L' => 5, 'XL' => 5] as $sz => $qty) {
                        $insSize->execute([$newShortId, $sz, $qty]);
                    }
                }
            }
        }
    }

    private static function hasColumn(PDO $pdo, string $table, string $column): bool
    {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
        );
        $stmt->execute([$table, $column]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private static function addColumnIfMissing(PDO $pdo, string $table, string $column, string $definition): void
    {
        if (!self::hasColumn($pdo, $table, $column)) {
            $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        }
    }
}
