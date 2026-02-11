-- Database schema and seed for Food Delivery System
-- Creates database `food_delivery` and required tables

DROP DATABASE IF EXISTS `food_delivery`;
CREATE DATABASE `food_delivery` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `food_delivery`;

-- Users table
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(30),
  `address` TEXT,
  `is_admin` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Categories table
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Menu items table
CREATE TABLE `menu_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `image` VARCHAR(255),
  `is_available` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  INDEX (`category_id`),
  CONSTRAINT `fk_menu_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Orders table
CREATE TABLE `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED,
  `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('pending','preparing','on_delivery','completed','cancelled') NOT NULL DEFAULT 'pending',
  `delivery_address` TEXT,
  `phone` VARCHAR(30),
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX (`user_id`),
  CONSTRAINT `fk_order_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Order items table
CREATE TABLE `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `menu_item_id` INT UNSIGNED NOT NULL,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  INDEX (`order_id`),
  INDEX (`menu_item_id`),
  CONSTRAINT `fk_orderitem_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_orderitem_menu` FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Optional: simple audit/log table for admin actions (lightweight)
CREATE TABLE `audit_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED,
  `action` VARCHAR(191) NOT NULL,
  `meta` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX (`user_id`),
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed data: categories
INSERT INTO `categories` (`name`, `description`) VALUES
('Main Dishes', 'Grilled and hearty main courses'),
('Rice Dishes', 'Traditional rice preparations'),
('Appetizers & Sides', 'Small bites and side dishes'),
('Burgers', 'Beef and veggie burgers'),
('Pizza', 'Classic and specialty pizzas'),
('Salads', 'Fresh salads and vegetables');

-- Seed data: menu items
INSERT INTO `menu_items` (`category_id`, `name`, `description`, `price`, `image`) VALUES
(1, 'Ugali Nyama Choma', 'Ugali cornmeal with grilled meat', 15000, 'images/ugali-nyama-choma.png'),
(1, 'Mishikaki', 'Grilled marinated meat skewers', 12000, 'images/mishikaki.png'),
(1, 'Mshikaki Kuku', 'Tender chicken skewers with spices', 14000, 'images/mshikaki-kuku.png'),
(2, 'Zanzibar Biryani', 'Aromatic spiced rice with meat - Island specialty', 16000, 'images/zanzibar-biryani.png'),
(2, 'Pilau', 'Fragrant rice cooked with spices and meat', 10000, 'images/pilau.png'),
(2, 'Wali wa Nazi', 'Creamy coconut rice', 9000, 'images/wali-wa-nazi.png'),
(2, 'Wali Maharage', 'Rice and beans - comfort food classic', 8000, 'images/wali-maharage.png'),
(2, 'Chapati Maharage', 'Chapati bread with beans - Traditional favorite', 8000, 'images/chapati-maharage.png'),
(3, 'Chipsi Mayai', 'Crispy chips with fried eggs and sauce', 7000, 'images/chipsi-mayai.png'),
(3, 'Mandazi', 'Golden fried dough pastries - sweet and savory', 3000, 'images/mandazi.png'),
(4, 'Veggie Burger', 'Delicious vegetable patty sandwich', 9000, 'images/veggie_burger.png'),
(5, 'Margherita Pizza', 'Fresh mozzarella, tomato, and basil pizza', 18000, 'images/margherita.png'),
(6, 'Fresh Salad', 'Crisp vegetables with tangy dressing', 6000, 'images/salad.png');

-- Seed data: admin user and a regular user
-- Passwords stored as SHA2 hashes for example purposes. Replace with stronger hashing in production.
INSERT INTO `users` (`name`, `email`, `password`, `phone`, `address`, `is_admin`) VALUES
('Admin User', 'admin@gmail.com', SHA2('admin123',256), '1234567890', 'Admin HQ', 1),
('Jane Customer', 'babaako@gmail.com', SHA2('password123',256), '0987654321', '742 Evergreen Terrace', 0);

-- Example order seeded for the customer
INSERT INTO `orders` (`user_id`, `total_amount`, `status`, `delivery_address`, `phone`) VALUES
(2, 16.49, 'completed', '742 Evergreen Terrace', '0987654321');

INSERT INTO `order_items` (`order_id`, `menu_item_id`, `quantity`, `price`) VALUES
(1, 1, 1, 8.99),
(1, 5, 1, 1.99),
(1, 4, 1, 5.51);

-- Indexes to speed up typical queries
CREATE INDEX `idx_menu_name` ON `menu_items` (`name`(50));
CREATE INDEX `idx_users_email` ON `users` (`email`);

-- End of SQL file
