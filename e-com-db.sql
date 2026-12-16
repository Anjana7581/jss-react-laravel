-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               8.4.3 - MySQL Community Server - GPL
-- Server OS:                    Win64
-- HeidiSQL Version:             12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Dumping database structure for jssstore
CREATE DATABASE IF NOT EXISTS `jssstore` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `jssstore`;

-- Dumping structure for table jssstore.brands
CREATE TABLE IF NOT EXISTS `brands` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `brands_name_unique` (`name`),
  UNIQUE KEY `brands_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table jssstore.brands: ~4 rows (approximately)
INSERT INTO `brands` (`id`, `name`, `slug`, `is_active`, `created_at`, `updated_at`) VALUES
	(1, 'KKV glasses', 'kkv-glasses', 1, '2026-11-18 08:09:14', '2026-11-18 08:09:14'),
	(2, 'Snexian', 'snexian', 1, '2026-11-18 08:09:14', '2026-11-18 08:09:14'),
	(3, 'Tom Ford', 'tom-ford', 1, '2026-11-18 08:09:14', '2026-11-18 08:09:14'),
	(4, 'JS Electronics', 'js-electronics', 1, '2026-11-18 08:09:14', '2026-11-18 08:09:14');

-- Dumping structure for table jssstore.cache
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table jssstore.cache: ~0 rows (approximately)

-- Dumping structure for table jssstore.cache_locks
CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table jssstore.cache_locks: ~0 rows (approximately)

-- Dumping structure for table jssstore.categories
CREATE TABLE IF NOT EXISTS `categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_name_unique` (`name`),
  UNIQUE KEY `categories_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table jssstore.categories: ~5 rows (approximately)
INSERT INTO `categories` (`id`, `name`, `slug`, `image`, `is_active`, `created_at`, `updated_at`) VALUES
	(1, 'Unisex glasses', 'unisex-glasses', 'categories/6nov5oRZBQHolJz6k4khricMOAX4WhM0nQnq5ssV.jpg', 1, '2026-11-18 08:09:14', '2026-11-18 05:43:37'),
	(2, 'Mobile Phones', 'mobile-phones', 'categories/kH1KuVO40CuPeWj0mdwl3MBanOt71vAh2j7p8kDA.jpg', 1, '2026-11-18 08:09:14', '2026-11-18 05:43:26'),
	(3, 'Audio', 'audio', 'categories/f8bwV126MDEQrFsAEXbnJKNp8xUBXc2DLPVrH9kN.jpg', 1, '2026-11-18 08:09:14', '2026-11-18 05:43:17'),
	(4, 'Wearables', 'wearables', 'categories/OO0DoXRS2vebtbYjFBfFMTSAmL2WLj9xIsKntrL6.jpg', 1, '2026-11-18 08:09:14', '2026-11-18 05:43:57'),
	(5, 'Accessories', 'accessories', 'categories/INzKBZQcWvfotaWMWINEbyUW573I1x0Tl0tE4UgS.jpg', 1, '2026-11-18 08:09:14', '2026-11-18 05:43:01');

-- Dumping structure for table jssstore.failed_jobs
CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table jssstore.failed_jobs: ~0 rows (approximately)

-- Dumping structure for table jssstore.jobs
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table jssstore.jobs: ~0 rows (approximately)

-- Dumping structure for table jssstore.job_batches
CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table jssstore.job_batches: ~0 rows (approximately)

-- Dumping structure for table jssstore.migrations
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table jssstore.migrations: ~12 rows (approximately)
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
	(1, '0001_01_01_000000_create_users_table', 1),
	(2, '0001_01_01_000001_create_cache_table', 1),
	(3, '0001_01_01_000002_create_jobs_table', 1),
	(4, '2026_11_16_000000_create_catalog_tables', 1),
	(5, '2026_11_16_000001_add_is_admin_to_users_table', 1),
	(6, '2026_11_18_000001_add_extra_fields_to_products_table', 1),
	(7, '2026_11_18_000002_create_orders_tables', 1),
	(8, '2026_11_18_000003_add_razorpay_fields_to_orders', 1),
	(9, '2026_11_18_000002_add_image_to_categories_table', 2),
	(10, '2026_11_18_104051_create_wishlist_items_table', 3),
	(11, '2026_11_18_112624_add_phone_to_users_table', 4),
	(12, '2026_11_18_112651_create_user_addresses_table', 4);

-- Dumping structure for table jssstore.orders
CREATE TABLE IF NOT EXISTS `orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_number` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `city` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `state` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pincode` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `subtotal` decimal(10,2) NOT NULL,
  `shipping` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total` decimal(10,2) NOT NULL,
  `payment_method` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cod',
  `payment_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `razorpay_order_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `razorpay_payment_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `orders_order_number_unique` (`order_number`),
  UNIQUE KEY `orders_razorpay_order_id_unique` (`razorpay_order_id`),
  UNIQUE KEY `orders_razorpay_payment_id_unique` (`razorpay_payment_id`),
  KEY `orders_user_id_foreign` (`user_id`),
  KEY `orders_status_index` (`status`),
  KEY `orders_payment_status_index` (`payment_status`),
  CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table jssstore.orders: ~1 rows (approximately)
INSERT INTO `orders` (`id`, `order_number`, `user_id`, `name`, `phone`, `email`, `address`, `city`, `state`, `pincode`, `notes`, `subtotal`, `shipping`, `total`, `payment_method`, `payment_status`, `razorpay_order_id`, `razorpay_payment_id`, `status`, `created_at`, `updated_at`) VALUES
	(1, 'JSS-261118-8908', 2, 'Test User', '7558814465', 'user@jsselectronics.com', 'Puthanpurackal (H)\r\nMalayinkeezhu', 'Kothamangalam P. O', 'Kerala', '686691', NULL, 199.00, 49.00, 248.00, 'cod', 'pending', NULL, NULL, 'confirmed', '2026-11-18 05:05:09', '2026-11-18 05:42:01');

-- Dumping structure for table jssstore.order_items
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sku` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `color` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `qty` int unsigned NOT NULL,
  `line_total` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `order_items_order_id_foreign` (`order_id`),
  KEY `order_items_product_id_foreign` (`product_id`),
  CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table jssstore.order_items: ~1 rows (approximately)
INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `name`, `sku`, `color`, `unit`, `price`, `qty`, `line_total`) VALUES
	(1, 1, 1, 'Tom Ford Style Black Frame', 'jsgl-tf-001', NULL, 'piece', 199.00, 1, 199.00);

-- Dumping structure for table jssstore.password_reset_tokens
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table jssstore.password_reset_tokens: ~0 rows (approximately)

-- Dumping structure for table jssstore.products
CREATE TABLE IF NOT EXISTS `products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint unsigned NOT NULL,
  `sub_category_id` bigint unsigned DEFAULT NULL,
  `brand_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sku` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `price` decimal(10,2) NOT NULL,
  `sale_price` decimal(10,2) DEFAULT NULL,
  `stock` int unsigned NOT NULL DEFAULT '0',
  `unit` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pcs',
  `warranty` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `badge` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `colors` json DEFAULT NULL,
  `specifications` json DEFAULT NULL,
  `gallery` json DEFAULT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `products_slug_unique` (`slug`),
  UNIQUE KEY `products_sku_unique` (`sku`),
  KEY `products_category_id_foreign` (`category_id`),
  KEY `products_sub_category_id_foreign` (`sub_category_id`),
  KEY `products_brand_id_foreign` (`brand_id`),
  CONSTRAINT `products_brand_id_foreign` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE SET NULL,
  CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  CONSTRAINT `products_sub_category_id_foreign` FOREIGN KEY (`sub_category_id`) REFERENCES `sub_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table jssstore.products: ~20 rows (approximately)
INSERT INTO `products` (`id`, `category_id`, `sub_category_id`, `brand_id`, `name`, `slug`, `sku`, `description`, `price`, `sale_price`, `stock`, `unit`, `warranty`, `badge`, `colors`, `specifications`, `gallery`, `image`, `is_active`, `created_at`, `updated_at`) VALUES
	(1, 1, 2, 3, 'Tom Ford Style Black Frame', 'tom-ford-style-black-frame', 'jsgl-tf-001', 'Bold black acetate frame with gold T detail and clear lens. Unisex fit.', 399.00, 199.00, 39, 'pcs', NULL, NULL, NULL, NULL, '["products/gallery/YDVJrT5TZPgwoCiYMRAsilkzv663hq8f2ZD5vBie.jpg"]', 'products/eSTpKgk0zO0OLQ3kw2VfnOcvtRfcNRawSw8tslG1.jpg', 1, '2026-11-18 08:09:15', '2026-11-18 05:21:41'),
	(2, 1, 2, 3, 'Tom Ford Style Tortoise Frame', 'tom-ford-style-tortoise-frame', 'jsgl-tf-002', 'Tortoise shell finish thick frame with clear lens. Unisex fit.', 399.00, 199.00, 35, 'pcs', NULL, NULL, NULL, NULL, '["products/gallery/fMXWc2EyFx91QYGFtVFsimAAiDznJhEp5ep04i4o.jpg"]', 'products/nYmNiv8WpMJaF9GXK7OapfEkMVLURFEjOBhJy1Vd.jpg', 1, '2026-11-18 08:09:15', '2026-11-18 05:24:14'),
	(3, 1, 1, 1, 'KKV Aviator Sunglasses', 'kkv-aviator-sunglasses', 'jsgl-kkv-003', 'Classic metal aviator sunglasses with UV400 protection.', 349.00, 249.00, 50, 'pcs', NULL, NULL, NULL, NULL, '["products/gallery/LL1aPYTMrYrH9MsaUJRovc4mZiaJbEAkWGxPJ64c.jpg"]', 'products/Lxbvog133IVdeqmgdtNrQmnlUWfK5KorxRvJbRbp.jpg', 1, '2026-11-18 08:09:15', '2026-11-18 05:25:00'),
	(4, 1, 1, 1, 'KKV Wayfarer Sunglasses', 'kkv-wayfarer-sunglasses', 'jsgl-kkv-004', 'Everyday wayfarer sunglasses with dark lens and UV400 protection.', 299.00, 199.00, 60, 'pcs', NULL, NULL, NULL, NULL, '["products/gallery/9gAUoI6ZMR1h4KkR8I73sRksv2We1xoZKQmyPrxF.jpg"]', 'products/YTpuMHq57XUWFNw5uafpl2xDC17VOKpUI1xvUFc5.jpg', 1, '2026-11-18 08:09:15', '2026-11-18 05:25:37'),
	(5, 1, 1, 1, 'KKV Round Sunglasses', 'kkv-round-sunglasses', 'jsgl-kkv-005', 'Retro round sunglasses with lightweight frame.', 299.00, 229.00, 45, 'pcs', NULL, NULL, NULL, NULL, NULL, 'products/iNtvq1616HsVKtTn9i9M2a5J3UBgxHkdXv04hirb.jpg', 1, '2026-11-18 08:09:15', '2026-11-18 05:26:14'),
	(6, 1, 1, 1, 'KKV Square Gold Sunglasses', 'kkv-square-gold-sunglasses', 'jsgl-kkv-006', 'Square sunglasses with gold metal frame and gradient lens.', 349.00, 249.00, 30, 'pcs', NULL, NULL, NULL, NULL, NULL, 'products/Hqid90efir7ZxDQj1uxXpTGTEewVusvS6nphSzy1.webp', 1, '2026-11-18 08:09:15', '2026-11-18 05:26:43'),
	(7, 1, 3, 1, 'KKV Blue Light Glasses', 'kkv-blue-light-glasses', 'jsgl-kkv-007', 'Anti blue light computer glasses to reduce eye strain from screens.', 349.00, 249.00, 55, 'pcs', NULL, NULL, NULL, NULL, NULL, 'products/CS1ZQOBjwFtkJQwPTV8IEiHCmWfbIdc3QOs18w8Y.jpg', 1, '2026-11-18 08:09:15', '2026-11-18 05:27:21'),
	(8, 1, 2, 1, 'KKV Cat Eye Frame', 'kkv-cat-eye-frame', 'jsgl-kkv-008', 'Stylish cat eye frame with clear lens, light and comfortable.', 299.00, 199.00, 40, 'pcs', NULL, NULL, NULL, NULL, NULL, 'products/5qutCAhTp8JXUv9tkHWgQidKFpC36iTLMxPR9PBc.jpg', 1, '2026-11-18 08:09:15', '2026-11-18 05:28:11'),
	(9, 2, 4, 2, 'Snexian Bold 27 Mini Phone Gold', 'snexian-bold-27-mini-phone-gold', 'jsph-snx-009', 'Ultra compact mini phone with keypad, USB-C charging and metal tin case. Gold.', 1799.00, 1499.00, 20, 'pcs', NULL, NULL, NULL, NULL, NULL, 'products/n3Es8T7SGM5MYBBZoiyYlOpQPN9fGM0lzzmhPL5U.webp', 1, '2026-11-18 08:09:15', '2026-11-18 05:29:04'),
	(10, 2, 4, 2, 'Snexian Bold 27 Mini Phone Black', 'snexian-bold-27-mini-phone-black', 'jsph-snx-010', 'Ultra compact mini phone with keypad, USB-C charging and metal tin case. Black.', 1799.00, 1499.00, 20, 'pcs', NULL, NULL, NULL, NULL, NULL, 'products/cSZCKKkvFY8SE8VNEcMNPMU8XmaTGouIsl0grbRB.webp', 1, '2026-11-18 08:09:15', '2026-11-18 05:30:03'),
	(11, 2, 5, 2, 'Snexian Dual SIM Keypad Phone', 'snexian-dual-sim-keypad-phone', 'jsph-snx-011', 'Dual SIM keypad phone with long battery life, torch and FM radio.', 1299.00, 999.00, 25, 'pcs', NULL, NULL, NULL, NULL, NULL, 'products/dXZeFHAEnnMzyqQ8GOIk7R32VBZziBV3LXjpGDRL.jpg', 1, '2026-11-18 08:09:15', '2026-11-18 05:31:06'),
	(12, 3, 6, 4, 'Wireless Earbuds Pro', 'wireless-earbuds-pro', 'jsau-jse-012', 'Bluetooth 5.3 earbuds with touch controls and charging case.', 999.00, 699.00, 60, 'pcs', NULL, NULL, NULL, NULL, NULL, 'products/JuK7hpSDRcKIyf4G71BDskGOevTcis911jvTJXN7.jpg', 1, '2026-11-18 08:09:15', '2026-11-18 05:32:16'),
	(13, 3, 6, 4, 'Bluetooth Neckband', 'bluetooth-neckband', 'jsau-jse-013', 'Wireless neckband earphones with magnetic buds and 20 hour battery.', 799.00, 549.00, 50, 'pcs', NULL, NULL, NULL, NULL, NULL, 'products/rho06H7hpBrbq07ExweBDrpTxuXyc6lMNUiAZe4W.jpg', 1, '2026-11-18 08:09:15', '2026-11-18 05:35:03'),
	(14, 3, 7, 4, 'Bluetooth Speaker Mini', 'bluetooth-speaker-mini', 'jsau-jse-014', 'Portable Bluetooth speaker with deep bass and 12 hour playback.', 899.00, 649.00, 40, 'pcs', NULL, NULL, NULL, NULL, NULL, 'products/aw5pIv1SeHHm4sBBFyejLPzNXpOcFlp9qPwnQVwJ.jpg', 1, '2026-11-18 08:09:15', '2026-11-18 05:35:35'),
	(15, 4, 8, 4, 'Smart Watch Series X', 'smart-watch-series-x', 'jswr-jse-015', 'Smart watch with heart rate monitor, step tracker and call notifications.', 1999.00, 1399.00, 30, 'pcs', NULL, NULL, NULL, NULL, NULL, 'products/heSNQMSAn6u1FJ4doqrOLHVeHapv0i4j4blHRbvm.jpg', 1, '2026-11-18 08:09:15', '2026-11-18 05:36:21'),
	(16, 4, 9, 4, 'Smart Fitness Band', 'smart-fitness-band', 'jswr-jse-016', 'Fitness band with step counter, sleep tracking and water resistance.', 999.00, 699.00, 35, 'pcs', NULL, NULL, NULL, NULL, NULL, 'products/5zhEZRQrWSm5TZJmvnDJVPosO69xfCExexqrTIUu.jpg', 1, '2026-11-18 08:09:15', '2026-11-18 05:36:58'),
	(17, 5, 10, 4, 'Fast Charger 33W', 'fast-charger-33w', 'jsac-jse-017', '33W fast wall charger with USB-C port.', 599.00, 399.00, 100, 'pcs', NULL, NULL, NULL, NULL, NULL, 'products/B6LhDerlf4jXGUjOJxfphto7lvnnd7UH45uNsuBD.jpg', 1, '2026-11-18 08:09:15', '2026-11-18 05:37:35'),
	(18, 5, 10, 4, 'USB-C Cable 1m', 'usb-c-cable-1m', 'jsac-jse-018', 'Braided USB-C fast charging and data cable, 1 metre.', 249.00, 149.00, 200, 'pcs', NULL, NULL, NULL, NULL, NULL, 'products/jj0dwQCB3mPgo1yqlbP9W8teZrsS5LChg7IgReBd.jpg', 1, '2026-11-18 08:09:15', '2026-11-18 05:37:58'),
	(19, 5, 11, 4, 'Power Bank 10000mAh', 'power-bank-10000mah', 'jsac-jse-019', 'Slim 10000mAh power bank with dual USB output and fast charging.', 999.00, 749.00, 60, 'pcs', NULL, NULL, NULL, NULL, NULL, 'products/vORcogy5uiIE4jlvaOu1EY6RzcsdbEqD8smhLTU7.jpg', 1, '2026-11-18 08:09:15', '2026-11-18 05:38:18'),
	(20, 5, 12, 4, 'Glasses Case and Cleaning Kit', 'glasses-case-and-cleaning-kit', 'jsac-jse-020', 'Hard glasses case with microfiber cleaning cloth and lens spray.', 149.00, 99.00, 150, 'pcs', NULL, NULL, NULL, NULL, NULL, 'products/dJ8JBtBreRxhpEjAZh3Sn5PqxFiuYqaeiNqJPPo0.jpg', 1, '2026-11-18 08:09:15', '2026-11-18 05:38:45');

-- Dumping structure for table jssstore.sessions
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table jssstore.sessions: ~0 rows (approximately)

-- Dumping structure for table jssstore.sub_categories
CREATE TABLE IF NOT EXISTS `sub_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sub_categories_slug_unique` (`slug`),
  KEY `sub_categories_category_id_foreign` (`category_id`),
  CONSTRAINT `sub_categories_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table jssstore.sub_categories: ~12 rows (approximately)
INSERT INTO `sub_categories` (`id`, `category_id`, `name`, `slug`, `is_active`, `created_at`, `updated_at`) VALUES
	(1, 1, 'Sunglasses', 'sunglasses', 1, '2026-11-18 08:09:15', '2026-11-18 08:09:15'),
	(2, 1, 'Eyeglass Frames', 'eyeglass-frames', 1, '2026-11-18 08:09:15', '2026-11-18 08:09:15'),
	(3, 1, 'Blue Light Glasses', 'blue-light-glasses', 1, '2026-11-18 08:09:15', '2026-11-18 08:09:15'),
	(4, 2, 'Mini Phones', 'mini-phones', 1, '2026-11-18 08:09:15', '2026-11-18 08:09:15'),
	(5, 2, 'Keypad Phones', 'keypad-phones', 1, '2026-11-18 08:09:15', '2026-11-18 08:09:15'),
	(6, 3, 'Earbuds & Neckbands', 'earbuds-neckbands', 1, '2026-11-18 08:09:15', '2026-11-18 08:09:15'),
	(7, 3, 'Bluetooth Speakers', 'bluetooth-speakers', 1, '2026-11-18 08:09:15', '2026-11-18 08:09:15'),
	(8, 4, 'Smart Watches', 'smart-watches', 1, '2026-11-18 08:09:15', '2026-11-18 08:09:15'),
	(9, 4, 'Smart Bands', 'smart-bands', 1, '2026-11-18 08:09:15', '2026-11-18 08:09:15'),
	(10, 5, 'Chargers & Cables', 'chargers-cables', 1, '2026-11-18 08:09:15', '2026-11-18 08:09:15'),
	(11, 5, 'Power Banks', 'power-banks', 1, '2026-11-18 08:09:15', '2026-11-18 08:09:15'),
	(12, 5, 'Glasses Accessories', 'glasses-accessories', 1, '2026-11-18 08:09:15', '2026-11-18 08:09:15');

-- Dumping structure for table jssstore.users
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_admin` tinyint(1) NOT NULL DEFAULT '0',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table jssstore.users: ~2 rows (approximately)
INSERT INTO `users` (`id`, `name`, `email`, `phone`, `email_verified_at`, `password`, `is_admin`, `remember_token`, `created_at`, `updated_at`) VALUES
	(1, 'Admin', 'admin@jsselectronics.com', NULL, '2026-11-18 09:25:08', '$2y$12$qgpM7bygkabluu5tODh3bO9rti8XL6Ry/CxV0t5SjNFAM/oDC2d2q', 1, NULL, '2026-11-18 09:25:08', '2026-11-18 04:01:31'),
	(2, 'Test User', 'user@jsselectronics.com', NULL, '2026-11-18 09:25:08', '$2y$12$K/LlyplJzpXkEM8Ti9tJDO/XjnBVX6sb3H/h3Jq983Q3gJ78BMlcO', 0, NULL, '2026-11-18 09:25:08', '2026-11-18 03:59:01');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
