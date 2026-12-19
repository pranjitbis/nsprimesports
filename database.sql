-- NS Prime Sports Database Schema
-- Compatible with MySQL 5.7+ / MySQL 8.0+ / MariaDB 10.3+ / phpMyAdmin / cPanel
-- Character Set: utf8mb4 / Collation: utf8mb4_unicode_ci

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `banners`;
DROP TABLE IF EXISTS `website_settings`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `notification_preferences`;
DROP TABLE IF EXISTS `support_messages`;
DROP TABLE IF EXISTS `support_tickets`;
DROP TABLE IF EXISTS `referral_conversions`;
DROP TABLE IF EXISTS `referral_clicks`;
DROP TABLE IF EXISTS `referral_codes`;
DROP TABLE IF EXISTS `product_reviews`;
DROP TABLE IF EXISTS `coupon_usage`;
DROP TABLE IF EXISTS `coupons`;
DROP TABLE IF EXISTS `invoices`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `cart_items`;
DROP TABLE IF EXISTS `carts`;
DROP TABLE IF EXISTS `product_images`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `user_addresses`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `admins`;

-- 1. Admins Table
CREATE TABLE `admins` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `role` ENUM('super_admin', 'admin', 'manager') DEFAULT 'super_admin',
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `last_login` DATETIME NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Users Table
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `mobile` VARCHAR(20) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `referral_code` VARCHAR(50) UNIQUE,
  `referred_by_code` VARCHAR(50) NULL,
  `status` ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
  `reset_token` VARCHAR(100) NULL,
  `reset_token_expires_at` DATETIME NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. User Addresses Table
CREATE TABLE `user_addresses` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `mobile` VARCHAR(20) NOT NULL,
  `house_building` VARCHAR(150) NOT NULL,
  `street` VARCHAR(150) NOT NULL,
  `area` VARCHAR(150) NOT NULL,
  `landmark` VARCHAR(150) NULL,
  `city` VARCHAR(100) NOT NULL,
  `state` VARCHAR(100) NOT NULL,
  `pincode` VARCHAR(10) NOT NULL,
  `address_type` ENUM('home', 'work', 'other') DEFAULT 'home',
  `is_default` TINYINT(1) DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (`user_id`),
  CONSTRAINT `fk_addr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Categories Table
CREATE TABLE `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL UNIQUE,
  `description` TEXT NULL,
  `image` VARCHAR(255) NULL,
  `icon` VARCHAR(50) DEFAULT 'fas fa-shield-alt',
  `display_order` INT DEFAULT 0,
  `show_in_menu` TINYINT(1) DEFAULT 1,
  `menu_placement` ENUM('navbar', 'dropdown') DEFAULT 'navbar',
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Products Table
CREATE TABLE `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL UNIQUE,
  `sku` VARCHAR(50) NOT NULL UNIQUE,
  `short_description` TEXT NULL,
  `description` LONGTEXT NULL,
  `regular_price` DECIMAL(10,2) NOT NULL,
  `sale_price` DECIMAL(10,2) NOT NULL,
  `stock_quantity` INT NOT NULL DEFAULT 0,
  `featured` TINYINT(1) DEFAULT 0,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `primary_image` VARCHAR(255) NULL,
  `rating_cache` DECIMAL(3,2) DEFAULT 0.00,
  `reviews_count` INT DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (`category_id`),
  INDEX (`featured`),
  INDEX (`status`),
  CONSTRAINT `fk_product_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Product Images Table
CREATE TABLE `product_images` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `is_primary` TINYINT(1) DEFAULT 0,
  `display_order` INT DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX (`product_id`),
  CONSTRAINT `fk_image_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Carts Table
CREATE TABLE `carts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NULL,
  `session_id` VARCHAR(100) NOT NULL,
  `coupon_code` VARCHAR(50) NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (`user_id`),
  INDEX (`session_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Cart Items Table
CREATE TABLE `cart_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `cart_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (`cart_id`),
  INDEX (`product_id`),
  CONSTRAINT `fk_cart_items_cart` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cart_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Orders Table
CREATE TABLE `orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_number` VARCHAR(50) NOT NULL UNIQUE,
  `user_id` INT NULL,
  `customer_name` VARCHAR(100) NOT NULL,
  `customer_email` VARCHAR(100) NOT NULL,
  `customer_mobile` VARCHAR(20) NOT NULL,
  `shipping_address` JSON NOT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL,
  `discount_amount` DECIMAL(10,2) DEFAULT 0.00,
  `coupon_code` VARCHAR(50) NULL,
  `shipping_charge` DECIMAL(10,2) DEFAULT 0.00,
  `tax_amount` DECIMAL(10,2) DEFAULT 0.00,
  `grand_total` DECIMAL(10,2) NOT NULL,
  `payment_method` VARCHAR(50) NOT NULL,
  `payment_status` ENUM('pending', 'paid', 'failed', 'refunded') DEFAULT 'pending',
  `order_status` ENUM('placed', 'confirmed', 'processing', 'shipped', 'out_for_delivery', 'delivered', 'cancelled') DEFAULT 'placed',
  `referral_code` VARCHAR(50) NULL,
  `notes` TEXT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (`user_id`),
  INDEX (`order_status`),
  INDEX (`payment_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Order Items Table
CREATE TABLE `order_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `product_name` VARCHAR(255) NOT NULL,
  `product_sku` VARCHAR(50) NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `quantity` INT NOT NULL,
  `total_price` DECIMAL(10,2) NOT NULL,
  `product_image` VARCHAR(255) NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX (`order_id`),
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Payments Table
CREATE TABLE `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `transaction_id` VARCHAR(100) NOT NULL UNIQUE,
  `payment_gateway` VARCHAR(50) NOT NULL,
  `payment_mode` VARCHAR(50) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `currency` VARCHAR(10) DEFAULT 'INR',
  `payment_status` ENUM('pending', 'success', 'failed', 'refunded') NOT NULL,
  `raw_response` TEXT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX (`order_id`),
  CONSTRAINT `fk_payment_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Invoices Table
CREATE TABLE `invoices` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_number` VARCHAR(50) NOT NULL UNIQUE,
  `order_id` INT NOT NULL UNIQUE,
  `invoice_date` DATE NOT NULL,
  `pdf_path` VARCHAR(255) NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_invoice_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Coupons Table
CREATE TABLE `coupons` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(50) NOT NULL UNIQUE,
  `description` VARCHAR(255) NULL,
  `discount_type` ENUM('percentage', 'fixed') NOT NULL DEFAULT 'percentage',
  `discount_value` DECIMAL(10,2) NOT NULL,
  `min_order_amount` DECIMAL(10,2) DEFAULT 0.00,
  `max_discount` DECIMAL(10,2) NULL,
  `usage_limit` INT DEFAULT NULL,
  `per_customer_limit` INT DEFAULT 1,
  `used_count` INT DEFAULT 0,
  `start_date` DATE NOT NULL,
  `expiry_date` DATE NOT NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Coupon Usage Table
CREATE TABLE `coupon_usage` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `coupon_id` INT NOT NULL,
  `order_id` INT NOT NULL,
  `user_id` INT NULL,
  `discount_amount` DECIMAL(10,2) NOT NULL,
  `used_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX (`coupon_id`),
  INDEX (`order_id`),
  CONSTRAINT `fk_usage_coupon` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_usage_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Product Reviews Table
CREATE TABLE `product_reviews` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `rating` INT NOT NULL CHECK (`rating` BETWEEN 1 AND 5),
  `review_title` VARCHAR(255) NULL,
  `review_text` TEXT NOT NULL,
  `review_image` VARCHAR(255) NULL,
  `is_verified_purchase` TINYINT(1) DEFAULT 1,
  `status` ENUM('pending', 'approved', 'rejected') DEFAULT 'approved',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (`product_id`),
  INDEX (`user_id`),
  CONSTRAINT `fk_review_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_review_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Referral Codes Table
CREATE TABLE `referral_codes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `code` VARCHAR(50) NOT NULL UNIQUE,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_refcode_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. Referral Clicks Table
CREATE TABLE `referral_clicks` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `referral_code` VARCHAR(50) NOT NULL,
  `referrer_user_id` INT NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `user_agent` TEXT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX (`referrer_user_id`),
  INDEX (`referral_code`),
  CONSTRAINT `fk_refclicks_user` FOREIGN KEY (`referrer_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. Referral Conversions Table
CREATE TABLE `referral_conversions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `referral_code` VARCHAR(50) NOT NULL,
  `referrer_user_id` INT NOT NULL,
  `referred_user_id` INT NOT NULL,
  `order_id` INT NULL,
  `conversion_type` ENUM('signup', 'order') NOT NULL,
  `order_amount` DECIMAL(10,2) DEFAULT 0.00,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX (`referrer_user_id`),
  INDEX (`referred_user_id`),
  CONSTRAINT `fk_refconv_referrer` FOREIGN KEY (`referrer_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_refconv_referred` FOREIGN KEY (`referred_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. Support Tickets Table
CREATE TABLE `support_tickets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `ticket_number` VARCHAR(30) NOT NULL UNIQUE,
  `user_id` INT NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `priority` ENUM('low', 'medium', 'high') DEFAULT 'medium',
  `status` ENUM('open', 'in_progress', 'resolved', 'closed') DEFAULT 'open',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (`user_id`),
  INDEX (`status`),
  CONSTRAINT `fk_ticket_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 20. Support Messages Table
CREATE TABLE `support_messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `ticket_id` INT NOT NULL,
  `sender_type` ENUM('user', 'admin') NOT NULL,
  `sender_id` INT NOT NULL,
  `message` TEXT NOT NULL,
  `attachment` VARCHAR(255) NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX (`ticket_id`),
  CONSTRAINT `fk_msg_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `support_tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 21. Notification Preferences Table
CREATE TABLE `notification_preferences` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `order_emails` TINYINT(1) DEFAULT 1,
  `order_status_emails` TINYINT(1) DEFAULT 1,
  `promotional_emails` TINYINT(1) DEFAULT 1,
  `coupon_emails` TINYINT(1) DEFAULT 1,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_pref_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 22. Notifications Table
CREATE TABLE `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NULL,
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `link` VARCHAR(255) NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 23. Website Settings Table
CREATE TABLE `website_settings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` LONGTEXT NULL,
  `setting_group` VARCHAR(50) NOT NULL DEFAULT 'general',
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 24. Banners Table (for Dynamic Homepage Slider)
CREATE TABLE `banners` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `subtitle` VARCHAR(255) NULL,
  `image` VARCHAR(255) NOT NULL,
  `btn_text` VARCHAR(50) DEFAULT 'Shop Now',
  `btn_link` VARCHAR(255) DEFAULT 'products.php',
  `display_order` INT DEFAULT 0,
  `show_in_menu` TINYINT(1) DEFAULT 1,
  `menu_placement` ENUM('navbar', 'dropdown') DEFAULT 'navbar',
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ==========================================
-- SEED DATA
-- ==========================================

-- Admin User: admin@nsprimesports.com / Admin@123456
INSERT INTO `admins` (`id`, `username`, `email`, `password`, `full_name`, `role`, `status`) VALUES
(1, 'superadmin', 'admin@nsprimesports.com', '$2y$10$Qamc4tEzPHnOX4XDXlXzpe73ucNUGFUVHSW/puEC5Q4VRKWGLniXW', 'Super Admin', 'super_admin', 'active');

-- Customers: rahul.sharma@example.com / User@123456
INSERT INTO `users` (`id`, `full_name`, `email`, `mobile`, `password`, `referral_code`, `referred_by_code`, `status`) VALUES
(1, 'Rahul Sharma', 'rahul.sharma@example.com', '9876543210', '$2y$10$jIzULt9Jdo5hR.tvyucYO.Ge3yw0cw0VkkgmDxbCyYIbOYa/OEj5W', 'NS-RAHUL01', NULL, 'active'),
(2, 'Priya Singh', 'priya.singh@example.com', '9812345678', '$2y$10$jIzULt9Jdo5hR.tvyucYO.Ge3yw0cw0VkkgmDxbCyYIbOYa/OEj5W', 'NS-PRIYA02', 'NS-RAHUL01', 'active');

-- Referral Codes
INSERT INTO `referral_codes` (`id`, `user_id`, `code`) VALUES
(1, 1, 'NS-RAHUL01'),
(2, 2, 'NS-PRIYA02');

-- Notification Preferences
INSERT INTO `notification_preferences` (`user_id`, `order_emails`, `order_status_emails`, `promotional_emails`, `coupon_emails`) VALUES
(1, 1, 1, 1, 1),
(2, 1, 1, 0, 1);

-- User Addresses
INSERT INTO `user_addresses` (`id`, `user_id`, `full_name`, `mobile`, `house_building`, `street`, `area`, `landmark`, `city`, `state`, `pincode`, `address_type`, `is_default`) VALUES
(1, 1, 'Rahul Sharma', '9876543210', 'Flat 402, Sunshine Towers', 'MG Road', 'Connaught Place', 'Near Metro Gate 2', 'New Delhi', 'Delhi', '110001', 'home', 1),
(2, 2, 'Priya Singh', '9812345678', 'House No. 18, Lakeview Residency', 'Brigade Road', 'Ashok Nagar', 'Opposite Garuda Mall', 'Bengaluru', 'Karnataka', '560001', 'home', 1);

-- Categories
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image`, `icon`, `display_order`, `status`) VALUES
(1, 'English Willow Bats', 'english-willow-bats', 'Handcrafted Grade 1+ to Grade 3 English Willow bats for professional matches and tournaments.', 'uploads/categories/cat_english_willow.jpg', 'fas fa-shield-alt', 1, 'active'),
(2, 'Kashmir Willow Bats', 'kashmir-willow-bats', 'Durable, heavy-duty Kashmir Willow cricket bats engineered for club matches and tape-ball cricket.', 'uploads/categories/cat_kashmir_willow.jpg', 'fas fa-bolt', 2, 'active'),
(3, 'Batting Legguards & Pads', 'batting-pads', 'High-density foam, lightweight cane protection legguards worn by international athletes.', 'uploads/categories/cat_pads.jpg', 'fas fa-shield-halved', 3, 'active'),
(4, 'Batting Gloves', 'batting-gloves', 'Premium sheepskin leather palms with sausage finger and split-finger shock absorbing protection.', 'uploads/categories/cat_gloves.jpg', 'fas fa-mitten', 4, 'active'),
(5, 'Cricket Helmets & Protection', 'cricket-helmets-protection', 'Titanium and steel grille helmets tested to British safety standards, thigh pads, and chest guards.', 'uploads/categories/cat_helmets.jpg', 'fas fa-hard-hat', 5, 'active'),
(6, 'Leather Cricket Balls', 'leather-cricket-balls', 'Hand-stitched alum-tanned 4-piece and 2-piece leather balls for test matches, ODIs, and T20s.', 'uploads/categories/cat_balls.jpg', 'fas fa-baseball-ball', 6, 'active'),
(7, 'Sports Apparel & Kit Bags', 'sports-apparel-kit-bags', 'Engineered dry-fit moisture-wicking jerseys, track pants, and heavy-duty wheelie kit bags.', 'uploads/categories/cat_apparel.jpg', 'fas fa-tshirt', 7, 'active'),
(8, 'Cricket Accessories & Grips', 'accessories-grips', 'Anti-slip bat grips, knocking hammers, linseed bat oils, grip cones, and protective edge tape.', 'uploads/categories/cat_accessories.jpg', 'fas fa-tools', 8, 'active');

-- Products
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `sku`, `short_description`, `description`, `regular_price`, `sale_price`, `stock_quantity`, `featured`, `status`, `primary_image`, `rating_cache`, `reviews_count`) VALUES
(1, 1, 'NS Prime Test Reserve Grade 1+ English Willow Bat', 'ns-prime-test-reserve-grade-1-english-willow-bat', 'NSP-BAT-ENG-01', 'Hand-selected unbleached Grade 1+ English willow with 9 to 12 straight grains and massive 40mm contoured edges.', 'The NS Prime Test Reserve represents the pinnacle of cricket bat craftsmanship. Sourced from the finest private cleft reserves in England, each blade is individually balanced by master bat-makers. Features an exquisite bow profile, massive 40mm edges, and an ultra-responsive mid-to-low sweet spot designed for aggressive strokeplay on all pitch conditions. Fitted with a premium 12-piece cane handle with triple rubber springs for optimum vibration dampening and shock resistance.', 18999.00, 14999.00, 15, 1, 'active', 'uploads/products/bat_reserve_1.jpg', 4.90, 18),

(2, 1, 'NS Prime Players Edition English Willow Bat', 'ns-prime-players-edition-english-willow-bat', 'NSP-BAT-ENG-02', 'Grade 2 English Willow with 7-9 clear grains, duckbill toe profile and featherlight pickup.', 'Engineered for tournament play, the NS Prime Players Edition features Grade 2 English willow seasoned naturally. The modern duckbill toe profile shifts weight closer to the hands, producing an exceptionally light pickup without sacrificing blade mass. Ideal for dynamic stroke makers who rely on rapid hand speed and crisp timing.', 13499.00, 10999.00, 22, 1, 'active', 'uploads/products/bat_players_1.jpg', 4.75, 12),

(3, 2, 'NS Prime Club Master Kashmir Willow Bat', 'ns-prime-club-master-kashmir-willow-bat', 'NSP-BAT-KAS-01', 'Tough, air-dried selected Kashmir willow with Singapore cane handle, perfect for hard leather and tennis ball cricket.', 'Crafted from high-grade seasoned Kashmir willow, the NS Prime Club Master provides exceptional punch and rugged longevity. Features a thick spine and wide blade face pre-pressed for immediate playability. Comes fitted with an ergonomic chevron grip and toe guard.', 4499.00, 3299.00, 35, 1, 'active', 'uploads/products/bat_kashmir_1.jpg', 4.60, 24),

(4, 3, 'NS Prime Armour Pro Test Batting Legguards', 'ns-prime-armour-pro-test-batting-legguards', 'NSP-PAD-01', 'Ultra-lightweight cane and micro-fibre facing with reinforced triple knee bolster and gel protection.', 'NS Prime Armour Pro Batting Pads provide elite international grade impact resistance with zero bulk. High-density foam combined with traditional cane ribs disperses 150 km/h deliveries with ease. Ergonomically shaped side wings, padded strap cushions, and breathable mesh back lining keep you cool and mobile throughout long innings.', 3999.00, 2899.00, 40, 1, 'active', 'uploads/products/pad_armour_1.jpg', 4.80, 15),

(5, 4, 'NS Prime Elite Test Batting Gloves (White/Red)', 'ns-prime-elite-test-batting-gloves', 'NSP-GLV-01', 'Soft Pittards sheepskin palm, multi-flex split finger chambers with fiber inserts on lead fingers.', 'Experience unmatched grip feel and maximum protection with NS Prime Elite Test Gloves. Constructed with premium Pittards leather palms for moisture resistance and tactile feel. High-density shock-absorbing foam with composite fiber shield inserts on bottom and top hands shield against high velocity impacts.', 2699.00, 1999.00, 50, 1, 'active', 'uploads/products/glove_elite_1.jpg', 4.85, 20),

(6, 5, 'NS Prime Titanium Airflow Cricket Helmet', 'ns-prime-titanium-airflow-cricket-helmet', 'NSP-HLM-01', 'High impact ABS polymer shell with titanium grille and micro-metric size adjustment system.', 'Built to satisfy the latest BSI safety certifications. The NS Prime Titanium Airflow features an advanced dual-density EPS liner that absorbs severe concussion energy. Features 12 strategic flow-through ventilation vents, antibacterial washable inner pads, and an extended nape protection system for 360-degree safety.', 4299.00, 3499.00, 28, 1, 'active', 'uploads/products/helmet_titanium_1.jpg', 4.90, 9),

(7, 6, 'NS Prime Test Supreme 4-Piece Leather Balls (Box of 4)', 'ns-prime-test-supreme-leather-balls-box', 'NSP-BAL-01', 'Grade A alum tanned waterproof English leather with 80+ stitches hand-sewn seam. Red match balls.', 'The gold standard for multi-day and championship matches. The NS Prime Test Supreme 4-piece leather ball features Portuguese cork core wound with 100% pure New Zealand wool. Glazed with water-repellent nitrocellulose finish to retain hardness, shape, and pronounced seam movement for over 80 overs.', 2999.00, 2299.00, 60, 1, 'active', 'uploads/products/ball_supreme_1.jpg', 4.95, 31),

(8, 7, 'NS Prime Tournament Wheelie Duffle Kit Bag', 'ns-prime-tournament-wheelie-duffle-kit-bag', 'NSP-BAG-01', 'Heavy-duty 1680D nylon with internal bat cave holding 3 bats, separate shoe compartment, and heavy-duty wheels.', 'The ultimate gear hauler for touring cricketers. Features an internal insulated pocket for hydration bottles, a concealed padded rear sleeve holding up to 3 full-size cricket bats, dedicated breathable footwear garage, and durable tractor-style all-terrain wheels with dual pull handles.', 5999.00, 4499.00, 18, 1, 'active', 'uploads/products/bag_wheelie_1.jpg', 4.70, 11),

(9, 7, 'NS Prime Dry-Tech Pro Athletic Team Jersey', 'ns-prime-dry-tech-pro-athletic-jersey', 'NSP-APP-01', 'Micro-mesh polyester with 4-way stretch, anti-odor technology and UV 50+ sun protection.', 'Engineered for relentless athletic performance under intense heat. The NS Prime Dry-Tech Pro jersey draws sweat away from your skin to the fabric surface where it rapidly evaporates. Features flatlock anti-chafing seams and athletic tailored fit in official NS Prime black and red styling.', 1499.00, 999.00, 75, 0, 'active', 'uploads/products/jersey_pro_1.jpg', 4.65, 8),

(10, 8, 'NS Prime Bat Care Pro Kit (Linseed Oil, Hammer & Grip)', 'ns-prime-bat-care-pro-kit', 'NSP-ACC-01', 'Complete bat preparation set: Raw linseed oil, hardwood double-ended knocking hammer, 2 matrix bat grips & scuff sheet.', 'Everything a cricketer needs to prepare, knock-in, and maintain a high-grade willow cricket bat. Includes 100ml premium raw linseed oil, dual-head knocking mallet, heavy duty anti-scuff protection sheet with fiber cross weave, and two ultra-tack matrix rubber grips.', 1299.00, 899.00, 90, 0, 'active', 'uploads/products/kit_batcare_1.jpg', 4.80, 14);

-- Product Images (3-4 images per product)
INSERT INTO `product_images` (`product_id`, `image_path`, `is_primary`, `display_order`) VALUES
(1, 'uploads/products/bat_reserve_1.jpg', 1, 1),
(1, 'uploads/products/bat_reserve_2.jpg', 0, 2),
(1, 'uploads/products/bat_reserve_3.jpg', 0, 3),
(1, 'uploads/products/bat_reserve_4.jpg', 0, 4),

(2, 'uploads/products/bat_players_1.jpg', 1, 1),
(2, 'uploads/products/bat_players_2.jpg', 0, 2),
(2, 'uploads/products/bat_players_3.jpg', 0, 3),

(3, 'uploads/products/bat_kashmir_1.jpg', 1, 1),
(3, 'uploads/products/bat_kashmir_2.jpg', 0, 2),
(3, 'uploads/products/bat_kashmir_3.jpg', 0, 3),

(4, 'uploads/products/pad_armour_1.jpg', 1, 1),
(4, 'uploads/products/pad_armour_2.jpg', 0, 2),
(4, 'uploads/products/pad_armour_3.jpg', 0, 3),

(5, 'uploads/products/glove_elite_1.jpg', 1, 1),
(5, 'uploads/products/glove_elite_2.jpg', 0, 2),
(5, 'uploads/products/glove_elite_3.jpg', 0, 3),

(6, 'uploads/products/helmet_titanium_1.jpg', 1, 1),
(6, 'uploads/products/helmet_titanium_2.jpg', 0, 2),
(6, 'uploads/products/helmet_titanium_3.jpg', 0, 3),

(7, 'uploads/products/ball_supreme_1.jpg', 1, 1),
(7, 'uploads/products/ball_supreme_2.jpg', 0, 2),
(7, 'uploads/products/ball_supreme_3.jpg', 0, 3),

(8, 'uploads/products/bag_wheelie_1.jpg', 1, 1),
(8, 'uploads/products/bag_wheelie_2.jpg', 0, 2),
(8, 'uploads/products/bag_wheelie_3.jpg', 0, 3),

(9, 'uploads/products/jersey_pro_1.jpg', 1, 1),
(9, 'uploads/products/jersey_pro_2.jpg', 0, 2),

(10, 'uploads/products/kit_batcare_1.jpg', 1, 1),
(10, 'uploads/products/kit_batcare_2.jpg', 0, 2);

-- Banners
INSERT INTO `banners` (`id`, `title`, `subtitle`, `image`, `btn_text`, `btn_link`, `display_order`, `status`) VALUES
(1, 'DOMINATE THE 22 YARDS', 'Master-crafted Grade 1+ English Willow with lethal rebound and effortless balance.', 'uploads/banners/banner_hero_1.jpg', 'Explore Bats', 'products.php?category=english-willow-bats', 1, 'active'),
(2, 'PRO ARMOUR PROTECTION', 'Engineered for high-velocity deliveries with lightweight carbon-reinforced shock absorbency.', 'uploads/banners/banner_hero_2.jpg', 'Shop Protective Gear', 'products.php?category=batting-pads', 2, 'active'),
(3, 'NEW SEASON 2026 RANGE', 'Gear up with match-grade balls, tournament kit bags, and dry-tech athletic wear.', 'uploads/banners/banner_hero_3.jpg', 'Shop All Gear', 'products.php', 3, 'active');

-- Coupons
INSERT INTO `coupons` (`id`, `code`, `description`, `discount_type`, `discount_value`, `min_order_amount`, `max_discount`, `usage_limit`, `per_customer_limit`, `used_count`, `start_date`, `expiry_date`, `status`) VALUES
(1, 'WELCOME10', 'Enjoy 10% instant discount on your first sports equipment order.', 'percentage', 10.00, 1000.00, 500.00, 500, 1, 12, '2025-01-01', '2027-12-31', 'active'),
(2, 'PRIME20', 'Flat 20% savings on premium cricket gear orders above INR 3,000.', 'percentage', 20.00, 3000.00, 1500.00, 200, 1, 8, '2025-01-01', '2027-12-31', 'active'),
(3, 'FLAT500', 'Flat INR 500 discount on tournament kit bags and match gear.', 'fixed', 500.00, 4000.00, 500.00, 100, 2, 5, '2025-01-01', '2027-12-31', 'active');

-- Sample Product Reviews
INSERT INTO `product_reviews` (`id`, `product_id`, `user_id`, `rating`, `review_title`, `review_text`, `is_verified_purchase`, `status`, `created_at`) VALUES
(1, 1, 1, 5, 'Absolute monster of a bat! Unbelievable ping.', 'Received this bat in pristine condition. Straight grains, thick 41mm edges and surprisingly light pickup at 1160 grams. First match out scored 74 off 48 balls. The ping off the sweet spot is sublime.', 1, 'approved', '2026-10-15 14:32:00'),
(2, 1, 2, 5, 'Pure Grade 1 Willow, flawless balance', 'The balance on this blade is top class. Beautiful resonance and cane flex. Delivered securely packed in heavy bubble wrap. NS Prime Sports is legit.', 1, 'approved', '2026-10-28 11:20:00'),
(3, 4, 1, 5, 'Zero sting from 140k deliveries', 'Wore these pads in a state league trial against fast bowling. Took two direct hits on the shin and felt virtually nothing. Lightweight and snug fit.', 1, 'approved', '2026-11-02 16:45:00'),
(4, 5, 2, 4, 'Very comfortable soft leather palms', 'Great finger flexibility and solid thumb protection. Sweat absorption is good on hot humid afternoons. Highly recommended for club cricketers.', 1, 'approved', '2026-11-05 09:15:00');

-- Referral Clicks & Conversions Sample
INSERT INTO `referral_clicks` (`referral_code`, `referrer_user_id`, `ip_address`, `user_agent`, `created_at`) VALUES
('NS-RAHUL01', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-10-10 10:20:00'),
('NS-RAHUL01', 1, '127.0.0.1', 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X)', '2026-10-12 18:40:00'),
('NS-RAHUL01', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-10-14 12:15:00');

INSERT INTO `referral_conversions` (`referral_code`, `referrer_user_id`, `referred_user_id`, `order_id`, `conversion_type`, `order_amount`, `created_at`) VALUES
('NS-RAHUL01', 1, 2, NULL, 'signup', 0.00, '2026-10-14 12:20:00');

-- Support Tickets & Messages Sample
INSERT INTO `support_tickets` (`id`, `ticket_number`, `user_id`, `subject`, `priority`, `status`, `created_at`) VALUES
(1, 'TCK-202611-001', 1, 'Question regarding bat knocking-in service', 'medium', 'open', '2026-11-12 11:00:00'),
(2, 'TCK-202611-002', 2, 'Inquiry on bulk order discount for academy', 'high', 'resolved', '2026-11-08 15:30:00');

INSERT INTO `support_messages` (`ticket_id`, `sender_type`, `sender_id`, `message`, `created_at`) VALUES
(1, 'user', 1, 'Hi NS Prime Team, does the Test Reserve English Willow bat come pre-knocked or do I need to knock it with a wooden mallet before use?', '2026-11-12 11:00:00'),
(1, 'admin', 1, 'Hello Rahul, the bat is pre-pressed in factory, but we strongly recommend at least 3-4 hours of machine or hand knocking on edges and toe before facing high-speed balls.', '2026-11-12 12:30:00'),
(2, 'user', 2, 'Hello, we are ordering 12 pairs of pads and 20 leather balls for our cricket club academy in Bengaluru. Can we get an institutional quotation?', '2026-11-08 15:30:00'),
(2, 'admin', 1, 'Hi Priya, we have sent the special club quotation to your registered email. Thank you for choosing NS Prime Sports!', '2026-11-08 16:45:00');

-- Website Settings
INSERT INTO `website_settings` (`setting_key`, `setting_value`, `setting_group`) VALUES
('site_name', 'NS Prime Sports', 'general'),
('site_tagline', 'The Ultimate Arena of Authentic Sports Gear', 'general'),
('site_logo', 'assets/images/logo.png', 'general'),
('site_favicon', 'assets/images/logo.png', 'general'),
('contact_email', 'support@nsprimesports.com', 'general'),
('contact_phone', '+91 98765 43210', 'general'),
('contact_address', 'Plot 42, Sports Complex Road, Sector 18, Gurugram, Haryana - 122015, India', 'general'),

('currency_symbol', '₹', 'store'),
('currency_code', 'INR', 'store'),
('shipping_charge', '99.00', 'store'),
('free_shipping_threshold', '1999.00', 'store'),
('tax_percentage', '0.00', 'store'),
('enable_cod', '1', 'store'),
('enable_demo_payment', '1', 'store'),

('smtp_host', 'smtp.mailtrap.io', 'email'),
('smtp_port', '2525', 'email'),
('smtp_username', '', 'email'),
('smtp_password', '', 'email'),
('smtp_sender_name', 'NS Prime Sports', 'email'),
('smtp_sender_email', 'orders@nsprimesports.com', 'email'),

('gemini_api_enabled', '0', 'gemini'),
('gemini_api_key', '', 'gemini'),
('gemini_model', 'gemini-1.5-flash', 'gemini'),

('order_email_enabled', '1', 'notifications'),
('promotional_email_enabled', '1', 'notifications'),
('admin_email_notifications', '1', 'notifications');

-- Sample Initial Orders for Analytics & Tracking Demonstrations
INSERT INTO `orders` (`id`, `order_number`, `user_id`, `customer_name`, `customer_email`, `customer_mobile`, `shipping_address`, `subtotal`, `discount_amount`, `coupon_code`, `shipping_charge`, `tax_amount`, `grand_total`, `payment_method`, `payment_status`, `order_status`, `referral_code`, `created_at`) VALUES
(1, 'NS-202611-1001', 1, 'Rahul Sharma', 'rahul.sharma@example.com', '9876543210', '{"full_name":"Rahul Sharma","mobile":"9876543210","house_building":"Flat 402, Sunshine Towers","street":"MG Road","area":"Connaught Place","landmark":"Near Metro Gate 2","city":"New Delhi","state":"Delhi","pincode":"110001"}', 14999.00, 500.00, 'WELCOME10', 0.00, 0.00, 14499.00, 'demo_online', 'paid', 'delivered', NULL, '2026-10-15 10:30:00'),
(2, 'NS-202611-1002', 2, 'Priya Singh', 'priya.singh@example.com', '9812345678', '{"full_name":"Priya Singh","mobile":"9812345678","house_building":"House No. 18, Lakeview Residency","street":"Brigade Road","area":"Ashok Nagar","landmark":"Opposite Garuda Mall","city":"Bengaluru","state":"Karnataka","pincode":"560001"}', 4898.00, 500.00, 'FLAT500', 0.00, 0.00, 4398.00, 'demo_online', 'paid', 'shipped', 'NS-RAHUL01', '2026-11-18 14:20:00'),
(3, 'NS-202611-1003', 1, 'Rahul Sharma', 'rahul.sharma@example.com', '9876543210', '{"full_name":"Rahul Sharma","mobile":"9876543210","house_building":"Flat 402, Sunshine Towers","street":"MG Road","area":"Connaught Place","landmark":"Near Metro Gate 2","city":"New Delhi","state":"Delhi","pincode":"110001"}', 3499.00, 0.00, NULL, 0.00, 0.00, 3499.00, 'cod', 'pending', 'processing', NULL, '2026-11-20 09:15:00');

-- Order Items
INSERT INTO `order_items` (`order_id`, `product_id`, `product_name`, `product_sku`, `price`, `quantity`, `total_price`, `product_image`) VALUES
(1, 1, 'NS Prime Test Reserve Grade 1+ English Willow Bat', 'NSP-BAT-ENG-01', 14999.00, 1, 14999.00, 'uploads/products/bat_reserve_1.jpg'),
(2, 4, 'NS Prime Armour Pro Test Batting Legguards', 'NSP-PAD-01', 2899.00, 1, 2899.00, 'uploads/products/pad_armour_1.jpg'),
(2, 5, 'NS Prime Elite Test Batting Gloves (White/Red)', 'NSP-GLV-01', 1999.00, 1, 1999.00, 'uploads/products/glove_elite_1.jpg'),
(3, 6, 'NS Prime Titanium Airflow Cricket Helmet', 'NSP-HLM-01', 3499.00, 1, 3499.00, 'uploads/products/helmet_titanium_1.jpg');

-- Payments
INSERT INTO `payments` (`order_id`, `transaction_id`, `payment_gateway`, `payment_mode`, `amount`, `currency`, `payment_status`, `raw_response`) VALUES
(1, 'TXN-DEMO-20261015-882190', 'demo', 'card', 14499.00, 'INR', 'success', '{"gateway":"demo","status":"success","mode":"card","auth_code":"DEMO_AUTH_9981"}'),
(2, 'TXN-DEMO-20261118-549102', 'demo', 'upi', 4398.00, 'INR', 'success', '{"gateway":"demo","status":"success","mode":"upi","auth_code":"DEMO_AUTH_1123"}'),
(3, 'TXN-COD-20261120-771234', 'cod', 'cod', 3499.00, 'INR', 'pending', '{"gateway":"cod","status":"pending","mode":"cod"}');

-- Invoices
INSERT INTO `invoices` (`invoice_number`, `order_id`, `invoice_date`) VALUES
('INV-202610-001', 1, '2026-10-15'),
('INV-202611-002', 2, '2026-11-18'),
('INV-202611-003', 3, '2026-11-20');

-- Link referral conversion for order 2
UPDATE `referral_conversions` SET `order_id` = 2, `order_amount` = 4398.00 WHERE `referred_user_id` = 2;
