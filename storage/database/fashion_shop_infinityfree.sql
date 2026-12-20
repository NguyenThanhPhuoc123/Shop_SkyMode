-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th1 25, 2026 lúc 07:39 AM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";
-- [InfinityFree] Đã bỏ CREATE DATABASE (chọn sẵn DB do InfinityFree cấp trong phpMyAdmin)
-- [InfinityFree] Đã bỏ USE fashion_shop
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `fashion_shop`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`) VALUES
(1, 'Áo nữ', 'ao-nu'),
(2, 'Váy đầm', 'vay-dam'),
(3, 'Quần jeans', 'quan-jeans'),
(4, 'Áo khoác', 'ao-khoac'),
(5, 'Giày dép', 'giay-dep'),
(6, 'Túi xách', 'tui-xach'),
(7, 'Phụ kiện', 'phu-kien');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `news`
--

CREATE TABLE `news` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `summary` text DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `thumbnail` varchar(255) DEFAULT NULL,
  `author_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `news`
--

INSERT INTO `news` (`id`, `title`, `slug`, `summary`, `content`, `thumbnail`, `author_id`, `created_at`) VALUES
(1, 'Gợi Ý Phối Đồ Công Sở Tông Xanh Thanh Lịch', 'goi-y-phoi-do-cong-so-tong-xanh-thanh-lich', 'Những cách phối áo sơ mi, blazer và quần jeans giúp outfit công sở gọn gàng, hiện đại.', '<p>Bộ sưu tập thời trang công sở tập trung vào các mẫu áo sơ mi, blazer, quần jeans ống suông và túi xách tông xanh. Các sản phẩm dễ phối, phù hợp đi làm, gặp khách hàng hoặc dạo phố cuối tuần. Website hỗ trợ xem chi tiết size, màu sắc, giá bán và đặt hàng trực tuyến nhanh chóng.</p>', 'fashion_blazer.jpg', 1, '2026-01-25 04:09:16'),
(2, 'Bộ Sưu Tập Váy Đầm Mới Cho Mùa Hè', 'bo-suu-tap-vay-dam-moi-cho-mua-he', 'Các mẫu váy midi, chân váy chữ A và phụ kiện nhẹ nhàng cho phong cách nữ tính.', '<p>Những mẫu váy đầm mới được lựa chọn theo tiêu chí dễ mặc, màu sắc sáng và form dáng gọn. Khách hàng có thể kết hợp cùng sneaker, túi xách hoặc phụ kiện để tạo outfit đi học, đi làm và đi chơi. Dữ liệu sản phẩm được quản lý trong trang admin, hỗ trợ cập nhật ảnh, giá và mô tả nhanh.</p>', 'fashion_dam_midi.jpg', 1, '2026-01-25 04:09:39'),
(3, 'Cách Chọn Size Quần Áo Khi Mua Online', 'cach-chon-size-quan-ao-khi-mua-online', 'Hướng dẫn đọc thông số size, chất liệu và màu sắc để đặt hàng thời trang chính xác hơn.', '<p>Khi mua thời trang online, khách hàng nên xem kỹ size, chất liệu, màu sắc và mô tả sản phẩm. Website hiển thị thông tin rõ ràng trên trang chi tiết, giúp hạn chế chọn nhầm size. Chính sách đổi trả linh hoạt hỗ trợ khách hàng yên tâm hơn khi đặt mua.</p>', 'fashion_quan_jeans.jpg', 1, '2026-01-25 04:10:45'),
(4, 'Phụ Kiện Nhỏ Giúp Outfit Nổi Bật Hơn', 'phu-kien-nho-giup-outfit-noi-bat-hon', 'Gợi ý túi xách, kính, mũ và giày để hoàn thiện phong cách hằng ngày.', '<p>Phụ kiện là điểm nhấn quan trọng giúp trang phục trở nên hoàn chỉnh hơn. Túi xách, giày, kính và mũ có thể phối cùng nhiều kiểu áo váy khác nhau. Cửa hàng thường xuyên cập nhật phụ kiện mới để khách hàng dễ chọn theo mùa và theo phong cách cá nhân.</p>', 'fashion_phu_kien.jpg', 1, '2026-01-25 04:12:14');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `total_amount` decimal(15,2) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text NOT NULL,
  `note` text DEFAULT NULL,
  `status` enum('pending','processing','shipped','completed','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `total_amount`, `full_name`, `phone`, `address`, `note`, `status`, `created_at`) VALUES
(1, 1, 350000.00, 'Admin Fashion', '0901234567', 'Admin Office', '', 'cancelled', '2026-01-25 05:49:24'),
(2, 1, 2310000.00, 'Admin Fashion', '0901234567', 'Admin Office', '', 'completed', '2026-01-25 05:53:41'),
(3, 2, 1140000.00, 'Trần Thị Huyền', '0909998887', '123 Street, HCM City', '', 'pending', '2026-01-25 06:35:15'),
(4, 2, 780000.00, 'Trần Thị Huyền', '0909998887', '123 Street, HCM City', 'Đổi size nếu không vừa', 'cancelled', '2026-01-25 06:36:37');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `order_details`
--

CREATE TABLE `order_details` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `order_details`
--

INSERT INTO `order_details` (`id`, `order_id`, `product_id`, `quantity`, `price`) VALUES
(1, 1, 8, 1, 350000.00),
(2, 2, 2, 1, 690000.00),
(3, 2, 4, 1, 890000.00),
(4, 2, 5, 1, 750000.00),
(5, 3, 1, 1, 450000.00),
(6, 3, 6, 1, 620000.00),
(7, 3, 9, 1, 280000.00),
(8, 4, 7, 2, 390000.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `price` decimal(15,2) NOT NULL,
  `size` varchar(100) DEFAULT NULL,
  `color` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `main_image` varchar(255) DEFAULT NULL,
  `stock_quantity` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `products`
--

INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `price`, `size`, `color`, `description`, `content`, `main_image`, `stock_quantity`, `created_at`) VALUES
(1, 1, 'Áo sơ mi lụa xanh', 'ao-so-mi-lua-xanh', 450000.00, 'S, M, L', 'Xanh dương', 'Áo sơ mi dáng suông, chất vải mềm, dễ phối cùng quần jeans hoặc chân váy.', '<p>Sản phẩm phù hợp đi làm, đi học và dạo phố. Form mặc gọn, đường may chắc chắn, màu xanh hiện đại.</p>', 'fashion_ao_so_mi.jpg', 32, '2026-01-25 02:42:21'),
(2, 2, 'Đầm midi trắng xanh', 'dam-midi-trang-xanh', 690000.00, 'S, M, L', 'Trắng xanh', 'Đầm midi nhẹ nhàng, phần eo gọn, phù hợp đi chơi hoặc dự tiệc nhỏ.', '<p>Thiết kế nữ tính, chất liệu thoáng, dễ kết hợp cùng túi xách và sneaker trắng.</p>', 'fashion_dam_midi.jpg', 25, '2026-01-25 03:34:30'),
(3, 3, 'Quần jeans ống suông', 'quan-jeans-ong-suong', 520000.00, '28, 29, 30, 31', 'Xanh denim', 'Quần jeans form ống suông, dễ mặc, che dáng tốt và phối được nhiều kiểu áo.', '<p>Chất denim vừa phải, không quá cứng, phù hợp phong cách trẻ trung hằng ngày.</p>', 'fashion_quan_jeans.jpg', 40, '2026-01-25 03:36:28'),
(4, 4, 'Blazer công sở xanh navy', 'blazer-cong-so-xanh-navy', 890000.00, 'S, M, L, XL', 'Xanh navy', 'Áo blazer dáng gọn, phù hợp phối sơ mi, áo thun hoặc váy liền.', '<p>Mẫu blazer giúp outfit công sở lịch sự hơn nhưng vẫn trẻ trung, dễ mặc quanh năm.</p>', 'fashion_blazer.jpg', 18, '2026-01-25 03:41:55'),
(5, 5, 'Sneaker trắng phối xanh', 'sneaker-trang-phoi-xanh', 750000.00, '36-42', 'Trắng xanh', 'Giày sneaker nhẹ, đế êm, phối được với jeans, váy và quần short.', '<p>Kiểu dáng đơn giản, màu sắc sạch, phù hợp di chuyển hằng ngày.</p>', 'fashion_sneaker.jpg', 30, '2026-01-25 03:43:48'),
(6, 6, 'Túi xách công sở mini', 'tui-xach-cong-so-mini', 620000.00, '24x18cm', 'Xanh biển', 'Túi xách nhỏ gọn, đủ đựng ví, điện thoại và phụ kiện cá nhân.', '<p>Thiết kế tối giản, quai chắc, phù hợp đi làm hoặc đi chơi cuối tuần.</p>', 'fashion_tui_xach.jpg', 22, '2026-01-25 03:46:24'),
(7, 2, 'Chân váy chữ A xanh nhạt', 'chan-vay-chu-a-xanh-nhat', 390000.00, 'S, M, L', 'Xanh nhạt', 'Chân váy chữ A dễ mặc, giúp set đồ gọn gàng và trẻ trung.', '<p>Có thể phối cùng áo sơ mi, áo thun hoặc blazer để tạo nhiều phong cách khác nhau.</p>', 'fashion_chan_vay.jpg', 35, '2026-01-25 03:48:42'),
(8, 1, 'Áo polo nam basic', 'ao-polo-nam-basic', 350000.00, 'M, L, XL', 'Xanh đậm', 'Áo polo nam chất vải mềm, kiểu dáng basic, phù hợp mặc hằng ngày.', '<p>Form áo vừa vặn, cổ bền dáng, dễ phối cùng quần jeans hoặc kaki.</p>', 'fashion_ao_polo.jpg', 50, '2026-01-25 04:00:36'),
(9, 7, 'Set kính và mũ thời trang', 'set-kinh-va-mu-thoi-trang', 280000.00, 'Free size', 'Xanh phối trắng', 'Combo phụ kiện giúp hoàn thiện outfit đi chơi, chụp ảnh hoặc du lịch.', '<p>Phụ kiện nhỏ gọn, dễ phối với nhiều tông trang phục khác nhau.</p>', 'fashion_phu_kien.jpg', 28, '2026-01-25 04:05:13');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `product_images`
--

CREATE TABLE `product_images` (
  `id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `image_path` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `product_images`
--

INSERT INTO `product_images` (`id`, `product_id`, `image_path`) VALUES
(1, 1, 'fashion_ao_so_mi.jpg'),
(2, 1, 'fashion_ao_polo.jpg'),
(3, 2, 'fashion_dam_midi.jpg'),
(4, 2, 'fashion_chan_vay.jpg'),
(5, 3, 'fashion_quan_jeans.jpg'),
(6, 3, 'fashion_ao_so_mi.jpg'),
(7, 4, 'fashion_blazer.jpg'),
(8, 4, 'fashion_ao_so_mi.jpg'),
(9, 5, 'fashion_sneaker.jpg'),
(10, 5, 'fashion_phu_kien.jpg'),
(11, 6, 'fashion_tui_xach.jpg'),
(12, 6, 'fashion_phu_kien.jpg'),
(13, 7, 'fashion_chan_vay.jpg'),
(14, 7, 'fashion_dam_midi.jpg'),
(15, 8, 'fashion_ao_polo.jpg'),
(16, 8, 'fashion_ao_so_mi.jpg'),
(17, 9, 'fashion_phu_kien.jpg'),
(18, 9, 'fashion_tui_xach.jpg');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `avatar` varchar(255) DEFAULT 'default-avatar.png',
  `role` enum('admin','user') DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `phone`, `address`, `avatar`, `role`, `created_at`) VALUES
(1, 'Admin', 'admin@gmail.com', '$2a$07$asxx54ahjppf45sd87a5auFL5K1.Cmt9ZheoVVuudOi5BCi10qWly', '0901234567', 'Thanh Hóa', '1769311015_avartar-anime-7.jpg', 'admin', '2026-01-25 02:42:21'),
(2, 'Trần Thị Huyền', 'huyen@gmail.com', '$2a$07$asxx54ahjppf45sd87a5auFL5K1.Cmt9ZheoVVuudOi5BCi10qWly', '0909998887', '123 Stress, HCM City', '1769311130_47de89fe2ec18ac2e6db8d14c889d407@resize_w450_nl.webp', 'user', '2026-01-25 02:42:21');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Chỉ mục cho bảng `news`
--
ALTER TABLE `news`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `author_id` (`author_id`);

--
-- Chỉ mục cho bảng `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Chỉ mục cho bảng `order_details`
--
ALTER TABLE `order_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Chỉ mục cho bảng `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `category_id` (`category_id`);

--
-- Chỉ mục cho bảng `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Chỉ mục cho bảng `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT cho bảng `news`
--
ALTER TABLE `news`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT cho bảng `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT cho bảng `order_details`
--
ALTER TABLE `order_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT cho bảng `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT cho bảng `product_images`
--
ALTER TABLE `product_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT cho bảng `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `news`
--
ALTER TABLE `news`
  ADD CONSTRAINT `news_ibfk_1` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Các ràng buộc cho bảng `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `order_details`
--
ALTER TABLE `order_details`
  ADD CONSTRAINT `order_details_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_details_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

--
-- Các ràng buộc cho bảng `product_images`
--
ALTER TABLE `product_images`
  ADD CONSTRAINT `product_images_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Bổ sung Nhóm 1: Biến thể size/màu, Mã giảm giá (coupons), Đánh giá (reviews), Yêu thích (wishlists)
--

ALTER TABLE `categories`
  ADD COLUMN `gender` enum('nam','nu','unisex') NOT NULL DEFAULT 'unisex' AFTER `slug`;

UPDATE `categories` SET `gender` = 'nu' WHERE `id` IN (1, 2);

ALTER TABLE `products`
  ADD COLUMN `discount_percent` tinyint(3) unsigned NOT NULL DEFAULT 0 AFTER `price`;

ALTER TABLE `order_details`
  ADD COLUMN `selected_size` varchar(50) DEFAULT NULL AFTER `product_id`,
  ADD COLUMN `selected_color` varchar(100) DEFAULT NULL AFTER `selected_size`;

ALTER TABLE `orders`
  ADD COLUMN `coupon_code` varchar(50) DEFAULT NULL AFTER `total_amount`,
  ADD COLUMN `discount_amount` decimal(15,2) NOT NULL DEFAULT 0.00 AFTER `coupon_code`,
  ADD COLUMN `payment_method` varchar(50) NOT NULL DEFAULT 'cod' AFTER `discount_amount`;

CREATE TABLE IF NOT EXISTS `coupons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `discount_type` enum('percent','fixed') NOT NULL DEFAULT 'percent',
  `discount_value` decimal(15,2) NOT NULL,
  `min_order_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `max_uses` int(11) DEFAULT NULL,
  `used_count` int(11) NOT NULL DEFAULT 0,
  `expires_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_coupon_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `coupons` (`code`, `discount_type`, `discount_value`, `min_order_amount`, `max_uses`, `expires_at`, `is_active`) VALUES
('SKYMODE10', 'percent', 10.00, 300000.00, 100, '2027-12-31 23:59:59', 1),
('GIAM50K', 'fixed', 50000.00, 500000.00, 100, '2027-12-31 23:59:59', 1);

CREATE TABLE IF NOT EXISTS `reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(1) NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_review_product_user` (`product_id`, `user_id`),
  KEY `idx_reviews_product` (`product_id`),
  KEY `idx_reviews_user` (`user_id`),
  CONSTRAINT `fk_reviews_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `wishlists` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_wishlist_user_product` (`user_id`, `product_id`),
  KEY `idx_wishlist_product` (`product_id`),
  CONSTRAINT `fk_wishlists_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_wishlists_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE IF NOT EXISTS `product_size_stocks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `size_name` varchar(50) NOT NULL,
  `stock_quantity` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_product_size` (`product_id`, `size_name`),
  KEY `idx_pss_product` (`product_id`),
  CONSTRAINT `fk_pss_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
