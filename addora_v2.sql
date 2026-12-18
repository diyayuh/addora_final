-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 17, 2026 at 03:30 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `addora_v2`
--

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL CHECK (`quantity` > 0),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(500) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`, `active`, `created_at`, `updated_at`) VALUES
(1, 'Electronics', 'Everyday tech and audio', 1, '2026-12-12 07:24:16', '2026-12-12 07:24:16'),
(2, 'Fashion', 'Comfortable everyday wear', 1, '2026-12-12 07:24:16', '2026-12-12 07:24:16'),
(3, 'Beauty and Personal Care', 'Daily care essentials', 1, '2026-12-12 07:24:16', '2026-12-12 07:24:16'),
(4, 'Home and Living', 'Thoughtful objects for your home', 1, '2026-12-12 07:24:16', '2026-12-12 07:24:16'),
(5, 'School and Office Supplies', 'Tools for work and study', 1, '2026-12-12 07:24:16', '2026-12-12 07:24:16'),
(6, 'Accessories', 'Small details for everyday carry', 1, '2026-12-12 07:24:16', '2026-12-12 07:24:16'),
(7, 'Sports and Outdoors', 'Gear for active days', 1, '2026-12-12 07:24:16', '2026-12-12 07:24:16'),
(8, 'Pet Supplies', 'Essentials for your pets', 1, '2026-12-12 07:24:16', '2026-12-12 07:24:16'),
(9, 'Food and Beverages', 'Pantry and coffee favorites', 1, '2026-12-12 07:24:16', '2026-12-12 07:24:16');

-- --------------------------------------------------------

--
-- Table structure for table `login_limits`
--

CREATE TABLE `login_limits` (
  `bucket` char(64) NOT NULL,
  `attempts` int(10) UNSIGNED NOT NULL,
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `login_limits`
--

INSERT INTO `login_limits` (`bucket`, `attempts`, `expires_at`) VALUES
('227a139b2d0f158050b5542327a01af02caf27028d0e765c5c3b769a71257468', 1, '2026-12-17 12:51:34'),
('9331590b8f108c6776316825ee1d57b64823999a91668ebd1c91b2c334130c04', 2, '2026-12-14 19:54:08'),
('c86eaa8f1521005ef16ad235ccd6fdd8752ca4315f2a5e4b02f5bf53fff1b3a6', 1, '2026-12-14 19:33:42'),
('cce8a76081f47ff689724746538a75d1dc8eaedfdcdf424b9e6801225c6f7304', 1, '2026-12-14 19:34:39'),
('dbeda750f7dd3274041bf2ec0a8ca2da727c60561ac448abbae6be22ba81295e', 1, '2026-12-17 12:51:34');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `reference` char(19) NOT NULL,
  `checkout_token` char(64) NOT NULL,
  `status` enum('Pending','Processing','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `recipient` varchar(100) NOT NULL,
  `email` varchar(254) NOT NULL,
  `phone` varchar(32) NOT NULL,
  `address` varchar(500) NOT NULL,
  `total` decimal(20,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `reference`, `checkout_token`, `status`, `recipient`, `email`, `phone`, `address`, `total`, `created_at`, `updated_at`) VALUES
(1, 1, 'AD-9CFC86EA9CE02D67', 'aa573514a530bd60ec74fb59ad3ddf4748bb31d3a2c39f17e0229e06c39a14e9', 'Processing', 'Test', 'test1@gmail.com', '09123456121', 'Sa lugar nga wala ka', 5790.00, '2026-12-12 07:29:34', '2026-12-12 07:37:14'),
(2, 1, 'AD-DC08B55EDB29D759', '7bfad33d9dd3dfd4f3129fd0578fdaa506b822163e9f85b51ef2e5482e75272c', 'Completed', 'Test', 'test1@gmail.com', '09123456121', 'Asa Diay ni Padung?', 93590.00, '2026-12-12 07:31:40', '2026-12-12 07:37:33'),
(3, 3, 'AD-0F3B58537A5DA2CE', '2b3fa33c0b1433e8ac3d6c3e4cfaca90117810735b0e6304ae8afe1f73ce6cd0', 'Completed', 'Test2', 'test2@gmail.com', '1232 1321', 'SA ILAHANG BALAY', 520.00, '2026-12-14 11:20:24', '2026-12-14 11:44:42'),
(4, 3, 'AD-943D8D15C9616BEB', 'fd74288cf83eb0c1492b02ecc54c7b4ef186fabd9f1b1535dd0bae3907862b3a', 'Pending', 'Test2', 'test2@gmail.com', '09123456721', 'ilaka nelo botay luyo sa tangkal sa baboy', 1290.00, '2026-12-17 03:59:14', '2026-12-17 03:59:14'),
(5, 3, 'AD-EB511A509B6E3221', '956a0858d6b49618dcc064d78d824127e616c68dfb0faba6285761b518dcae6e', 'Cancelled', 'Test2', 'test2@gmail.com', '09123456121', 'jghffgfd', 6330.00, '2026-12-17 04:08:33', '2026-12-17 04:11:03');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `order_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `product_name` varchar(150) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL CHECK (`quantity` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`order_id`, `product_id`, `product_name`, `unit_price`, `quantity`) VALUES
(1, 1, 'Studio Wireless Headphones', 2490.00, 1),
(1, 3, 'Classic Carry Backpack', 1490.00, 1),
(1, 4, 'Court Canvas Sneakers', 1290.00, 1),
(1, 8, 'House Blend Coffee', 520.00, 1),
(2, 1, 'Studio Wireless Headphones', 2490.00, 23),
(2, 2, 'Everyday Ceramic Mug', 390.00, 32),
(2, 3, 'Classic Carry Backpack', 1490.00, 16),
(3, 8, 'House Blend Coffee', 520.00, 1),
(4, 4, 'Court Canvas Sneakers', 1290.00, 1),
(5, 6, 'Trail Water Bottle', 690.00, 1),
(5, 8, 'House Blend Coffee', 520.00, 1),
(5, 9, 'Daily Hand Balm', 320.00, 16);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `price` decimal(10,2) NOT NULL CHECK (`price` > 0),
  `stock` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `image` varchar(255) NOT NULL DEFAULT '',
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `featured` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `category_id`, `name`, `description`, `price`, `stock`, `image`, `active`, `featured`, `created_at`, `updated_at`) VALUES
(1, 1, 'Studio Wireless Headphones', 'Cushioned over-ear headphones with Bluetooth and a fold-flat design.', 2490.00, 0, 'headphones', 1, 1, '2026-12-12 07:24:16', '2026-12-12 07:31:41'),
(2, 4, 'Everyday Ceramic Mug', 'A glazed ceramic mug with a comfortable handle and a 350 mL capacity.', 390.00, 0, 'mug', 1, 1, '2026-12-12 07:24:16', '2026-12-12 07:31:41'),
(3, 6, 'Classic Carry Backpack', 'A lightweight daypack with a padded laptop sleeve.', 1490.00, 0, 'backpack', 1, 1, '2026-12-12 07:24:16', '2026-12-12 07:31:41'),
(4, 2, 'Court Canvas Sneakers', 'Low-top canvas sneakers with rubber soles.', 1290.00, 10, 'shoes', 1, 1, '2026-12-12 07:24:16', '2026-12-17 03:59:15'),
(5, 5, 'Layflat Notebook', 'An A5 ruled notebook with a durable cover and lay-flat binding.', 220.00, 45, 'notebook', 1, 0, '2026-12-12 07:24:16', '2026-12-12 07:24:16'),
(6, 7, 'Trail Water Bottle', 'A reusable stainless steel bottle for daily outings.', 690.00, 4, 'bottle', 1, 0, '2026-12-12 07:24:16', '2026-12-17 04:11:03'),
(7, 8, 'Soft Walk Pet Lead', 'A woven lead with a comfortable padded grip.', 450.00, 0, 'lead', 1, 0, '2026-12-12 07:24:16', '2026-12-12 07:24:16'),
(8, 9, 'House Blend Coffee', 'A 250 g bag of medium-roast whole bean coffee.', 520.00, 14, 'coffee', 1, 0, '2026-12-12 07:24:16', '2026-12-17 04:11:03'),
(9, 3, 'Daily Hand Balm', 'A compact 50 mL moisturizing balm for everyday use.', 320.00, 21, 'balm', 1, 0, '2026-12-12 07:24:16', '2026-12-17 04:11:03');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(254) NOT NULL,
  `phone` varchar(32) NOT NULL DEFAULT '',
  `password_hash` varchar(255) NOT NULL,
  `role` enum('customer','admin') NOT NULL DEFAULT 'customer',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password_hash`, `role`, `created_at`, `updated_at`) VALUES
(1, 'Test', 'test1@gmail.com', '', '$2y$10$QEQEmFE7yJo98GpvlXsaqOEtIXeYLH/6J4XituUOePfd1axHyW9X6', 'customer', '2026-12-12 07:28:07', '2026-12-12 07:28:07'),
(2, 'Addora Administrator', 'admin@addora.com', '', '$2y$10$f8UidKYMgGchZF83csU1M.Pqhg3ykcJw08xUOgQvBPGYWrpl4xnr6', 'admin', '2026-12-12 07:35:17', '2026-12-14 11:40:30'),
(3, 'Test2', 'test2@gmail.com', '', '$2y$10$8VC1aaJhEACluigO2l26OOb4Bcda2zh5XfuNz1.3TrHcA4PoZm/Iq', 'customer', '2026-12-14 11:19:34', '2026-12-14 11:19:34'),
(4, 'cangiii', 'cangi@gmail.com', '', '$2y$10$KwPqZcZ/grwbsT/5qZC4oOVFEewtfahHb2aSRvAUw..nmKAeQcQeC', 'customer', '2026-12-17 04:36:12', '2026-12-17 04:36:12');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`user_id`,`product_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `login_limits`
--
ALTER TABLE `login_limits`
  ADD PRIMARY KEY (`bucket`),
  ADD KEY `expires_at` (`expires_at`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reference` (`reference`),
  ADD UNIQUE KEY `user_id` (`user_id`,`checkout_token`),
  ADD KEY `history` (`user_id`,`status`,`id`),
  ADD KEY `status_date` (`status`,`created_at`),
  ADD KEY `order_date` (`created_at`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`order_id`,`product_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `catalog` (`active`,`category_id`,`id`),
  ADD KEY `inventory` (`stock`),
  ADD KEY `product_name` (`name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `cart_items_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
