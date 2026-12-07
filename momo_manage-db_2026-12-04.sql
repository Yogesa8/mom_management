-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Dec 04, 2026 at 01:41 PM
-- Server version: 8.2.0
-- PHP Version: 8.3.0

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `momo_manage`
--

-- --------------------------------------------------------

--
-- Table structure for table `cash_outs`
--

CREATE TABLE `cash_outs` (
  `id` int UNSIGNED NOT NULL,
  `rehdi_id` int UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `amount` int UNSIGNED NOT NULL,
  `type` enum('given_to_owner','taken_by_worker') COLLATE utf8mb4_unicode_ci NOT NULL,
  `note` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int UNSIGNED NOT NULL,
  `updated_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `client_ref` char(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int UNSIGNED NOT NULL,
  `rehdi_id` int UNSIGNED NOT NULL,
  `name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `day_closings`
--

CREATE TABLE `day_closings` (
  `id` int UNSIGNED NOT NULL,
  `rehdi_id` int UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `expected_cash` int NOT NULL,
  `actual_cash` int NOT NULL,
  `difference` int NOT NULL,
  `closed_by` int UNSIGNED NOT NULL,
  `closed_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `verified_by` int UNSIGNED DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `owner_note` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` int UNSIGNED NOT NULL,
  `rehdi_id` int UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `item_id` int UNSIGNED NOT NULL,
  `amount` int UNSIGNED NOT NULL,
  `paid_by` enum('worker_cash','owner') COLLATE utf8mb4_unicode_ci NOT NULL,
  `note` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int UNSIGNED NOT NULL,
  `updated_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `client_ref` char(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `items`
--

CREATE TABLE `items` (
  `id` int UNSIGNED NOT NULL,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `items`
--

INSERT INTO `items` (`id`, `name`, `category`, `is_active`) VALUES
(1, 'Aalu', 'Daily vegetables', 1),
(2, 'Pyaj', 'Daily vegetables', 1),
(3, 'Maida', 'Raw material', 1),
(4, 'Chicken', 'Raw material', 1),
(5, 'Tel', 'Cooking oil', 1),
(6, 'Gas', 'Gas refill', 1),
(7, 'Burger', 'Bakery', 1),
(8, 'Packaging', 'Packing', 1),
(9, 'Sauce-Chutney', 'Raw material', 1),
(10, 'Other', 'Misc', 1);

-- --------------------------------------------------------

--
-- Table structure for table `rehdi`
--

CREATE TABLE `rehdi` (
  `id` int UNSIGNED NOT NULL,
  `name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `location` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `opening_cash` int UNSIGNED NOT NULL DEFAULT '0',
  `start_date` date NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rehdi`
--

INSERT INTO `rehdi` (`id`, `name`, `location`, `opening_cash`, `start_date`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Sonu', '', 0, '2026-12-02', 1, '2026-12-04 16:14:42', '2026-12-04 17:49:52');

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` int UNSIGNED NOT NULL,
  `rehdi_id` int UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `cash_amount` int UNSIGNED NOT NULL DEFAULT '0',
  `online_amount` int UNSIGNED NOT NULL DEFAULT '0',
  `note` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int UNSIGNED NOT NULL,
  `updated_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `client_ref` char(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `udhaar`
--

CREATE TABLE `udhaar` (
  `id` int UNSIGNED NOT NULL,
  `rehdi_id` int UNSIGNED NOT NULL,
  `customer_id` int UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `amount` int UNSIGNED NOT NULL,
  `note` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int UNSIGNED NOT NULL,
  `updated_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `client_ref` char(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `udhaar_payments`
--

CREATE TABLE `udhaar_payments` (
  `id` int UNSIGNED NOT NULL,
  `udhaar_id` int UNSIGNED NOT NULL,
  `rehdi_id` int UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `amount` int UNSIGNED NOT NULL,
  `mode` enum('cash','online') COLLATE utf8mb4_unicode_ci NOT NULL,
  `in_sale` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` int UNSIGNED NOT NULL,
  `updated_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `client_ref` char(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int UNSIGNED NOT NULL,
  `name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mobile` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pin_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('owner','worker') COLLATE utf8mb4_unicode_ci NOT NULL,
  `rehdi_id` int UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `failed_attempts` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `locked_until` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `mobile`, `pin_hash`, `role`, `rehdi_id`, `is_active`, `failed_attempts`, `locked_until`, `created_at`, `updated_at`) VALUES
(1, 'Yogesh', '8198907329', '$2y$10$31.Z.OOoj.BCryH4K5Nsg.qDz3e6f0ZDLof/XtwTFB6PX07VRJfuu', 'owner', NULL, 1, 0, NULL, '2026-12-04 16:14:42', '2026-12-04 17:52:41');

-- --------------------------------------------------------

--
-- Table structure for table `user_tokens`
--

CREATE TABLE `user_tokens` (
  `id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_tokens`
--

INSERT INTO `user_tokens` (`id`, `user_id`, `token_hash`, `expires_at`, `created_at`) VALUES
(3, 1, '9d3e2da91ad1f1f36b2346fc6506f6159671396f67b0bc9b91965f548b5f13de', '2027-01-03 17:50:45', '2026-12-04 17:50:45');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cash_outs`
--
ALTER TABLE `cash_outs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_cash_outs_ref` (`client_ref`),
  ADD KEY `idx_cash_outs_day` (`rehdi_id`,`date`),
  ADD KEY `fk_cash_outs_created` (`created_by`),
  ADD KEY `fk_cash_outs_updated` (`updated_by`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_customers_rehdi` (`rehdi_id`);

--
-- Indexes for table `day_closings`
--
ALTER TABLE `day_closings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_closing_day` (`rehdi_id`,`date`),
  ADD KEY `fk_closings_closed` (`closed_by`),
  ADD KEY `fk_closings_verified` (`verified_by`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_expenses_ref` (`client_ref`),
  ADD KEY `idx_expenses_day` (`rehdi_id`,`date`),
  ADD KEY `fk_expenses_item` (`item_id`),
  ADD KEY `fk_expenses_created` (`created_by`),
  ADD KEY `fk_expenses_updated` (`updated_by`);

--
-- Indexes for table `items`
--
ALTER TABLE `items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_name` (`name`);

--
-- Indexes for table `rehdi`
--
ALTER TABLE `rehdi`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_sales_ref` (`client_ref`),
  ADD KEY `idx_sales_day` (`rehdi_id`,`date`),
  ADD KEY `fk_sales_created` (`created_by`),
  ADD KEY `fk_sales_updated` (`updated_by`);

--
-- Indexes for table `udhaar`
--
ALTER TABLE `udhaar`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_udhaar_ref` (`client_ref`),
  ADD KEY `idx_udhaar_day` (`rehdi_id`,`date`),
  ADD KEY `fk_udhaar_customer` (`customer_id`),
  ADD KEY `fk_udhaar_created` (`created_by`),
  ADD KEY `fk_udhaar_updated` (`updated_by`);

--
-- Indexes for table `udhaar_payments`
--
ALTER TABLE `udhaar_payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_udhaar_payments_ref` (`client_ref`),
  ADD KEY `idx_payments_day` (`rehdi_id`,`date`),
  ADD KEY `fk_payments_udhaar` (`udhaar_id`),
  ADD KEY `fk_payments_created` (`created_by`),
  ADD KEY `fk_payments_updated` (`updated_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_mobile` (`mobile`),
  ADD KEY `fk_users_rehdi` (`rehdi_id`);

--
-- Indexes for table `user_tokens`
--
ALTER TABLE `user_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_token` (`token_hash`),
  ADD KEY `fk_tokens_user` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cash_outs`
--
ALTER TABLE `cash_outs`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `day_closings`
--
ALTER TABLE `day_closings`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `items`
--
ALTER TABLE `items`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `rehdi`
--
ALTER TABLE `rehdi`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `udhaar`
--
ALTER TABLE `udhaar`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `udhaar_payments`
--
ALTER TABLE `udhaar_payments`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `user_tokens`
--
ALTER TABLE `user_tokens`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cash_outs`
--
ALTER TABLE `cash_outs`
  ADD CONSTRAINT `fk_cash_outs_created` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_cash_outs_rehdi` FOREIGN KEY (`rehdi_id`) REFERENCES `rehdi` (`id`),
  ADD CONSTRAINT `fk_cash_outs_updated` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `customers`
--
ALTER TABLE `customers`
  ADD CONSTRAINT `fk_customers_rehdi` FOREIGN KEY (`rehdi_id`) REFERENCES `rehdi` (`id`);

--
-- Constraints for table `day_closings`
--
ALTER TABLE `day_closings`
  ADD CONSTRAINT `fk_closings_closed` FOREIGN KEY (`closed_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_closings_rehdi` FOREIGN KEY (`rehdi_id`) REFERENCES `rehdi` (`id`),
  ADD CONSTRAINT `fk_closings_verified` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `expenses`
--
ALTER TABLE `expenses`
  ADD CONSTRAINT `fk_expenses_created` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_expenses_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  ADD CONSTRAINT `fk_expenses_rehdi` FOREIGN KEY (`rehdi_id`) REFERENCES `rehdi` (`id`),
  ADD CONSTRAINT `fk_expenses_updated` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `fk_sales_created` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_sales_rehdi` FOREIGN KEY (`rehdi_id`) REFERENCES `rehdi` (`id`),
  ADD CONSTRAINT `fk_sales_updated` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `udhaar`
--
ALTER TABLE `udhaar`
  ADD CONSTRAINT `fk_udhaar_created` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_udhaar_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `fk_udhaar_rehdi` FOREIGN KEY (`rehdi_id`) REFERENCES `rehdi` (`id`),
  ADD CONSTRAINT `fk_udhaar_updated` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `udhaar_payments`
--
ALTER TABLE `udhaar_payments`
  ADD CONSTRAINT `fk_payments_created` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_payments_rehdi` FOREIGN KEY (`rehdi_id`) REFERENCES `rehdi` (`id`),
  ADD CONSTRAINT `fk_payments_udhaar` FOREIGN KEY (`udhaar_id`) REFERENCES `udhaar` (`id`),
  ADD CONSTRAINT `fk_payments_updated` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_rehdi` FOREIGN KEY (`rehdi_id`) REFERENCES `rehdi` (`id`);

--
-- Constraints for table `user_tokens`
--
ALTER TABLE `user_tokens`
  ADD CONSTRAINT `fk_tokens_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
