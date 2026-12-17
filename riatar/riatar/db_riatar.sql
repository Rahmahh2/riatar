-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 24, 2026 at 04:43 AM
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
-- Database: `db_riatar`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(255) NOT NULL,
  `reason` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `reason`, `created_at`) VALUES
(41, 1, 'Membersihkan seluruh riwayat audit log', 'reset', '2026-11-23 15:24:26');

-- --------------------------------------------------------

--
-- Table structure for table `members`
--

CREATE TABLE `members` (
  `id` int(11) NOT NULL,
  `member_id` varchar(20) NOT NULL,
  `parent_name` varchar(100) NOT NULL,
  `child_name` varchar(100) DEFAULT NULL,
  `phone_number` varchar(20) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `package_id` int(11) NOT NULL,
  `remaining_tickets` int(11) DEFAULT 0,
  `reward_points` int(11) DEFAULT 0,
  `valid_until` date DEFAULT NULL,
  `qr_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `members`
--

INSERT INTO `members` (`id`, `member_id`, `parent_name`, `child_name`, `phone_number`, `email`, `package_id`, `remaining_tickets`, `reward_points`, `valid_until`, `qr_token`, `created_at`, `updated_at`) VALUES
(14, 'RTA-298426', 'RAHMI', 'Rara', '0821-7745-0376', 'girlsrahma75@gmail.com', 2, 23, 2, '2026-11-22', 'c91299b4208beb50199323ac995aa690', '2026-11-23 14:38:16', '2026-11-23 15:22:25'),
(15, 'RTA-328564', 'Rahmah', 'andi', '0813-7829-0156', 'girlsrahma75@gmail.com', 3, 34, 1, '2026-12-23', '4cb579d7d5e172b401d3af8186254ea2', '2026-11-23 14:47:44', '2026-11-23 15:20:40'),
(16, 'RTA-659025', 'Budi Santoso', 'nana', '0813-7829-0156', 'girlsrahma75@gmail.com', 1, 9, 1, '2026-12-23', 'e74467e93995bcc8e165a62f3d570eba', '2026-11-23 15:01:16', '2026-11-23 15:01:22');

-- --------------------------------------------------------

--
-- Table structure for table `packages`
--

CREATE TABLE `packages` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `ticket_quota` int(11) NOT NULL,
  `active_days` int(11) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `packages`
--

INSERT INTO `packages` (`id`, `name`, `price`, `ticket_quota`, `active_days`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'VIP', 100000.00, 10, 30, 1, '2026-11-13 10:54:51', '2026-11-13 10:54:51'),
(2, 'VVIP', 200000.00, 25, 30, 1, '2026-11-13 10:54:51', '2026-11-13 10:54:51'),
(3, 'VVIP+', 300000.00, 40, 30, 1, '2026-11-13 10:54:51', '2026-11-13 10:54:51');

-- --------------------------------------------------------

--
-- Table structure for table `play_sessions`
--

CREATE TABLE `play_sessions` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `child_name` varchar(100) NOT NULL,
  `parent_name` varchar(100) NOT NULL,
  `phone_number` varchar(25) DEFAULT NULL,
  `duration_minutes` int(11) NOT NULL DEFAULT 120,
  `check_in_time` datetime NOT NULL DEFAULT current_timestamp(),
  `expected_end_time` datetime NOT NULL,
  `check_out_time` datetime DEFAULT NULL,
  `status` enum('BERMAIN','SELESAI') NOT NULL DEFAULT 'BERMAIN',
  `checked_in_by` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `play_sessions`
--

INSERT INTO `play_sessions` (`id`, `member_id`, `child_name`, `parent_name`, `phone_number`, `duration_minutes`, `check_in_time`, `expected_end_time`, `check_out_time`, `status`, `checked_in_by`) VALUES
(13, 14, 'Rara', '', NULL, 3, '2026-11-23 21:40:19', '0000-00-00 00:00:00', '2026-11-23 21:43:59', 'SELESAI', 0),
(14, 14, 'Rara', '', NULL, 120, '2026-11-23 21:46:30', '0000-00-00 00:00:00', '2026-11-23 22:06:34', 'SELESAI', 0),
(15, 16, 'nana', '', NULL, 120, '2026-11-23 22:01:22', '0000-00-00 00:00:00', '2026-11-23 22:06:29', 'SELESAI', 0),
(16, 15, 'andi', '', NULL, 120, '2026-11-23 22:10:19', '0000-00-00 00:00:00', '2026-11-23 22:10:39', 'SELESAI', 0),
(17, 15, 'andi', '', NULL, 120, '2026-11-23 22:10:51', '0000-00-00 00:00:00', '2026-11-23 22:10:57', 'SELESAI', 0),
(18, 15, 'andi', '', NULL, 120, '2026-11-23 22:11:21', '0000-00-00 00:00:00', '2026-11-23 22:11:27', 'SELESAI', 0),
(19, 15, 'andi', '', NULL, 120, '2026-11-23 22:12:03', '0000-00-00 00:00:00', '2026-11-23 22:12:10', 'SELESAI', 0),
(20, 15, 'andi', '', NULL, 120, '2026-11-23 22:12:35', '0000-00-00 00:00:00', '2026-11-23 22:19:00', 'SELESAI', 0),
(21, 15, 'andi', '', NULL, 120, '2026-11-23 22:20:40', '0000-00-00 00:00:00', '2026-11-23 22:21:32', 'SELESAI', 0);

-- --------------------------------------------------------

--
-- Table structure for table `rewards`
--

CREATE TABLE `rewards` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `points_required` int(11) NOT NULL,
  `stock` int(11) DEFAULT -1,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rewards`
--

INSERT INTO `rewards` (`id`, `name`, `description`, `points_required`, `stock`, `is_active`, `created_at`) VALUES
(1, 'Kaus Riatar', 'Kaus anak berlogo Riatar, ukuran sesuai stok', 50, 40, 1, '2026-11-13 11:32:24'),
(3, 'Minuman gratis', 'Satu minuman dingin pilihan dari kafe playground.', 5, NULL, 1, '2026-11-13 11:32:24'),
(4, 'Tiket bonus 1x', 'Tambahan satu tiket masuk di luar kuota paket.', 10, NULL, 1, '2026-11-13 11:32:24');

-- --------------------------------------------------------

--
-- Table structure for table `reward_redemptions`
--

CREATE TABLE `reward_redemptions` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `reward_id` int(11) NOT NULL,
  `points_used` int(11) NOT NULL,
  `status` enum('Selesai','Siap diambil') DEFAULT 'Selesai',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reward_redemptions`
--

INSERT INTO `reward_redemptions` (`id`, `member_id`, `reward_id`, `points_used`, `status`, `created_at`) VALUES
(2, 15, 3, 5, 'Selesai', '2026-11-23 15:14:50');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('business_address', 'Jl. Ponorogo 1, Lrg. Mawar 2, Angkatan 66'),
('business_name', 'Playground Riatar Palembang'),
('business_phone', '0821-8474-3266'),
('receipt_note', 'Terima kasih sudah bermain di Playground Riatar!');

-- --------------------------------------------------------

--
-- Table structure for table `ticket_logs`
--

CREATE TABLE `ticket_logs` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `used_tickets` int(11) DEFAULT 1,
  `validation_code` varchar(20) NOT NULL,
  `status` enum('BERHASIL','DITOLAK') NOT NULL,
  `rejection_reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `notes` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ticket_logs`
--

INSERT INTO `ticket_logs` (`id`, `member_id`, `user_id`, `used_tickets`, `validation_code`, `status`, `rejection_reason`, `created_at`, `notes`) VALUES
(17, 14, 1, 1, '', 'BERHASIL', NULL, '2026-11-23 14:40:19', 'Scan masuk wahana (+1 Karcis Stempel)'),
(19, 14, 1, 1, 'VAL-261123-CFF5CE', 'BERHASIL', NULL, '2026-11-23 14:46:30', 'Scan masuk wahana (+1 Karcis Stempel)'),
(20, 16, 1, 1, 'VAL-261123-434590', 'BERHASIL', NULL, '2026-11-23 15:01:22', 'Scan masuk wahana (+1 Karcis Stempel)'),
(21, 15, 1, 1, 'VAL-261123-7284E6', 'BERHASIL', NULL, '2026-11-23 15:10:19', 'Scan masuk wahana (+1 Karcis Stempel)'),
(22, 15, 1, 1, 'VAL-261123-E4E319', 'BERHASIL', NULL, '2026-11-23 15:10:51', 'Scan masuk wahana (+1 Karcis Stempel)'),
(23, 15, 1, 1, 'VAL-261123-F31157', 'BERHASIL', NULL, '2026-11-23 15:11:21', 'Scan masuk wahana (+1 Karcis Stempel)'),
(24, 15, 1, 1, 'VAL-261123-A59332', 'BERHASIL', NULL, '2026-11-23 15:12:03', 'Scan masuk wahana (+1 Karcis Stempel)'),
(25, 15, 1, 1, 'VAL-261123-459E08', 'BERHASIL', NULL, '2026-11-23 15:12:35', 'Scan masuk wahana (+1 Karcis Stempel)'),
(26, 15, 1, 1, 'VAL-261123-CA098B', 'BERHASIL', NULL, '2026-11-23 15:20:40', 'Scan masuk wahana (+1 Karcis Stempel)');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `transaction_code` varchar(50) NOT NULL,
  `member_id` int(11) NOT NULL,
  `package_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `payment_method` enum('Tunai','Transfer','QRIS') NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('MENUNGGU','LUNAS','DIBATALKAN') NOT NULL,
  `cancellation_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `transaction_code`, `member_id`, `package_id`, `user_id`, `payment_method`, `total_amount`, `status`, `cancellation_reason`, `created_at`, `updated_at`) VALUES
(11, 'TRX-261123-8599', 14, 2, 1, 'Tunai', 200000.00, 'LUNAS', NULL, '2026-11-23 14:38:16', '2026-11-23 14:38:16'),
(12, 'TRX-261123-6F59', 15, 3, 1, 'QRIS', 300000.00, 'LUNAS', NULL, '2026-11-23 14:47:44', '2026-11-23 14:47:44'),
(13, 'TRX-20261123-2300', 16, 1, 1, 'QRIS', 100000.00, 'LUNAS', NULL, '2026-11-23 15:01:16', '2026-11-23 15:01:16');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('super_admin','admin_kasir','petugas_pintu') NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `username`, `password`, `role`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Admin Kasir', 'admin.kasir', '$2y$10$IXKAVElqhfDJ24sR5UQhpeMK8sLqJLL/vknXvP2U9aC6ExvFmefGq', 'super_admin', 1, '2026-11-13 10:47:08', '2026-11-13 10:47:08'),
(2, 'Febrian', 'staf_1', '$2y$10$.MA8b8s3UgES9MLXybpeA.9StzlYKAfvVtWRPPY23lXXv8oo8txca', 'petugas_pintu', 1, '2026-11-15 09:45:46', '2026-11-17 13:37:17'),
(4, 'Nabila', 'staf.kasir', '$2y$10$rXtYsG0DFMxG6.qTmGQSm.VQjHWi9NMgWxeFdjw/79ysyKxpsOdyS', 'admin_kasir', 1, '2026-11-17 13:36:57', '2026-11-17 13:36:57');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `members`
--
ALTER TABLE `members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `member_id` (`member_id`),
  ADD UNIQUE KEY `qr_token` (`qr_token`),
  ADD KEY `package_id` (`package_id`);

--
-- Indexes for table `packages`
--
ALTER TABLE `packages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `play_sessions`
--
ALTER TABLE `play_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_id` (`member_id`);

--
-- Indexes for table `rewards`
--
ALTER TABLE `rewards`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `reward_redemptions`
--
ALTER TABLE `reward_redemptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `reward_id` (`reward_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `ticket_logs`
--
ALTER TABLE `ticket_logs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `validation_code` (`validation_code`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `transaction_code` (`transaction_code`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `package_id` (`package_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `members`
--
ALTER TABLE `members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `packages`
--
ALTER TABLE `packages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `play_sessions`
--
ALTER TABLE `play_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `rewards`
--
ALTER TABLE `rewards`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `reward_redemptions`
--
ALTER TABLE `reward_redemptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `ticket_logs`
--
ALTER TABLE `ticket_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `members`
--
ALTER TABLE `members`
  ADD CONSTRAINT `members_ibfk_1` FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`);

--
-- Constraints for table `play_sessions`
--
ALTER TABLE `play_sessions`
  ADD CONSTRAINT `play_sessions_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reward_redemptions`
--
ALTER TABLE `reward_redemptions`
  ADD CONSTRAINT `reward_redemptions_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reward_redemptions_ibfk_2` FOREIGN KEY (`reward_id`) REFERENCES `rewards` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ticket_logs`
--
ALTER TABLE `ticket_logs`
  ADD CONSTRAINT `ticket_logs_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ticket_logs_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`),
  ADD CONSTRAINT `transactions_ibfk_2` FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`),
  ADD CONSTRAINT `transactions_ibfk_3` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
