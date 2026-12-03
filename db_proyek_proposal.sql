-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 03, 2026 at 02:36 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_proyek_proposal`
--

-- --------------------------------------------------------

--
-- Table structure for table `market_stalls`
--

CREATE TABLE `market_stalls` (
  `stall_id` int(11) NOT NULL,
  `zone_id` int(11) NOT NULL,
  `stall_code` varchar(20) NOT NULL,
  `status` enum('AVAILABLE','OCCUPIED','RESERVED') NOT NULL DEFAULT 'AVAILABLE',
  `location` point NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `market_stalls`
--

INSERT INTO `market_stalls` (`stall_id`, `zone_id`, `stall_code`, `status`, `location`) VALUES
(1, 1, 'PP-K01', 'OCCUPIED', 0x0000000001010000002c6519e258875a4096b20c71ac0b01c0),
(2, 1, 'PP-L02', 'AVAILABLE', 0x000000000101000000a54e401361875a403f355eba490c01c0),
(3, 2, 'PB-K01', 'OCCUPIED', 0x000000000101000000d6c56d3480875a40287e8cb96b0901c0),
(4, 2, 'PB-L02', 'RESERVED', 0x0000000001010000004faf946588875a400ad7a3703d0a01c0);

-- --------------------------------------------------------

--
-- Table structure for table `market_zones`
--

CREATE TABLE `market_zones` (
  `zone_id` int(11) NOT NULL,
  `zone_name` varchar(100) NOT NULL,
  `daily_rate_kiosk` decimal(10,2) NOT NULL,
  `daily_rate_los` decimal(10,2) NOT NULL,
  `total_capacity` int(11) NOT NULL,
  `boundary` polygon NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `market_zones`
--

INSERT INTO `market_zones` (`zone_id`, `zone_name`, `daily_rate_kiosk`, `daily_rate_los`, `total_capacity`, `boundary`, `created_at`) VALUES
(1, 'Zona Pasar Pagi (Sektor Sayur & Sembako)', 5000.00, 3000.00, 120, 0x0000000001030000000100000005000000014d840d4f875a407b832f4ca60a01c01d38674469875a407b832f4ca60a01c01d38674469875a405a643bdf4f0d01c0014d840d4f875a405a643bdf4f0d01c0014d840d4f875a407b832f4ca60a01c0, '2026-12-03 10:54:19'),
(2, 'Zona Pasar Pembangunan (Sektor Ikan & Daging)', 6000.00, 4000.00, 85, 0x0000000001030000000100000005000000fa7e6abc74875a40d578e926310801c0c898bb9690875a40d578e926310801c0c898bb9690875a4025068195430b01c0fa7e6abc74875a4025068195430b01c0fa7e6abc74875a40d578e926310801c0, '2026-12-03 10:54:19');

-- --------------------------------------------------------

--
-- Table structure for table `retribution_sessions`
--

CREATE TABLE `retribution_sessions` (
  `session_id` int(11) NOT NULL,
  `trader_id` int(11) NOT NULL,
  `stall_id` int(11) NOT NULL,
  `payment_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `amount` decimal(10,2) NOT NULL,
  `payment_status` enum('PENDING','PAID','CANCELLED') NOT NULL DEFAULT 'PENDING'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `retribution_sessions`
--

INSERT INTO `retribution_sessions` (`session_id`, `trader_id`, `stall_id`, `payment_date`, `amount`, `payment_status`) VALUES
(1, 1, 1, '2026-12-03 10:54:19', 5000.00, 'PAID'),
(2, 2, 3, '2026-12-03 10:54:19', 6000.00, 'PENDING');

-- --------------------------------------------------------

--
-- Table structure for table `traders`
--

CREATE TABLE `traders` (
  `trader_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nik` varchar(20) NOT NULL,
  `business_type` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `traders`
--

INSERT INTO `traders` (`trader_id`, `user_id`, `nik`, `business_type`) VALUES
(1, 3, '1971011503850001', 'Sayuran & Bumbu Dapur'),
(2, 4, '1971022007900002', 'Ikan Segar');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone_number` varchar(15) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('TRADER','OFFICER','ADMIN') NOT NULL DEFAULT 'TRADER',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `phone_number`, `password`, `role`, `created_at`) VALUES
(1, 'Admin Dinas Perdagangan', '081234567890', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ADMIN', '2026-12-03 10:54:19'),
(2, 'Petugas Lapangan Pasar', '081234567891', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'OFFICER', '2026-12-03 10:54:19'),
(3, 'Budi Santoso', '081234567892', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'TRADER', '2026-12-03 10:54:19'),
(4, 'Siti Aminah', '081234567893', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'TRADER', '2026-12-03 10:54:19');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `market_stalls`
--
ALTER TABLE `market_stalls`
  ADD PRIMARY KEY (`stall_id`),
  ADD UNIQUE KEY `uk_stall_code` (`stall_code`),
  ADD KEY `fk_stalls_zone` (`zone_id`);

--
-- Indexes for table `market_zones`
--
ALTER TABLE `market_zones`
  ADD PRIMARY KEY (`zone_id`);

--
-- Indexes for table `retribution_sessions`
--
ALTER TABLE `retribution_sessions`
  ADD PRIMARY KEY (`session_id`),
  ADD KEY `fk_sessions_trader` (`trader_id`),
  ADD KEY `fk_sessions_stall` (`stall_id`);

--
-- Indexes for table `traders`
--
ALTER TABLE `traders`
  ADD PRIMARY KEY (`trader_id`),
  ADD UNIQUE KEY `uk_traders_nik` (`nik`),
  ADD KEY `fk_traders_user` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `uk_users_phone` (`phone_number`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `market_stalls`
--
ALTER TABLE `market_stalls`
  MODIFY `stall_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `market_zones`
--
ALTER TABLE `market_zones`
  MODIFY `zone_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `retribution_sessions`
--
ALTER TABLE `retribution_sessions`
  MODIFY `session_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `traders`
--
ALTER TABLE `traders`
  MODIFY `trader_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `market_stalls`
--
ALTER TABLE `market_stalls`
  ADD CONSTRAINT `fk_stalls_zone` FOREIGN KEY (`zone_id`) REFERENCES `market_zones` (`zone_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `retribution_sessions`
--
ALTER TABLE `retribution_sessions`
  ADD CONSTRAINT `fk_sessions_stall` FOREIGN KEY (`stall_id`) REFERENCES `market_stalls` (`stall_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sessions_trader` FOREIGN KEY (`trader_id`) REFERENCES `traders` (`trader_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `traders`
--
ALTER TABLE `traders`
  ADD CONSTRAINT `fk_traders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
