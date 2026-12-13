-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Dec 13, 2026 at 08:02 AM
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
-- Database: `kidlat_billing`
--

-- --------------------------------------------------------

--
-- Table structure for table `account_charges`
--

CREATE TABLE `account_charges` (
  `id` int(10) UNSIGNED NOT NULL,
  `service_account_id` int(10) UNSIGNED NOT NULL,
  `charge_type` enum('reconnection_fee') NOT NULL,
  `label` varchar(160) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `applied_bill_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `user_email` varchar(190) DEFAULT NULL,
  `action` varchar(60) NOT NULL,
  `target` varchar(80) DEFAULT NULL,
  `details` varchar(500) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_log`
--

INSERT INTO `audit_log` (`id`, `user_id`, `user_email`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES
(1, NULL, 'jlcustodio0809@gmail.com', 'login_failed', 'jlcustodio0809@gmail.com', 'Incorrect email or password.', '::1', '2026-12-13 14:25:07'),
(2, NULL, 'jlcustodio0809@gmail.com', 'login_failed', 'jlcustodio0809@gmail.com', 'Incorrect email or password.', '::1', '2026-12-13 14:25:10'),
(3, NULL, 'jlcustodio0809@gmail.com', 'login_failed', 'jlcustodio0809@gmail.com', 'Incorrect email or password.', '::1', '2026-12-13 14:25:20'),
(4, NULL, 'jlcustodio0809@gmail.com', 'login_failed', 'jlcustodio0809@gmail.com', 'Incorrect email or password.', '::1', '2026-12-13 14:25:30'),
(5, NULL, 'jlcustodio0809@gmail.com', 'login_failed', 'jlcustodio0809@gmail.com', 'Incorrect email or password.', '::1', '2026-12-13 14:25:32'),
(6, NULL, 'jlcustodio0809@gmail.com', 'login_failed', 'jlcustodio0809@gmail.com', 'Incorrect email or password.', '::1', '2026-12-13 14:25:34'),
(7, NULL, 'jlcustodio0809@gmail.com', 'login_failed', 'jlcustodio0809@gmail.com', 'Incorrect email or password.', '::1', '2026-12-13 14:25:38'),
(8, NULL, 'jlcustodio0809@gmail.com', 'login_failed', 'jlcustodio0809@gmail.com', 'Incorrect email or password.', '::1', '2026-12-13 14:25:59'),
(9, 2, 'admin@example.com', 'login', 'admin@example.com', 'Super admin logged in', '::1', '2026-12-13 14:26:12'),
(10, 2, 'admin@example.com', 'disconnection_notice', 'ACC-1000-0004', 'Overdue 1612.75 (1 bill(s))', '::1', '2026-12-13 14:26:26'),
(11, 2, 'admin@example.com', 'reading_approved', 'ACC-1000-0003', 'Approved 39.84 kWh on 2026-12-11', '::1', '2026-12-13 14:26:56'),
(12, 2, 'admin@example.com', 'logout', 'admin@example.com', NULL, '::1', '2026-12-13 14:27:23'),
(13, NULL, 'jhon@example.com', 'login_failed', 'jhon@example.com', 'Incorrect email or password.', '::1', '2026-12-13 14:27:30'),
(14, NULL, 'jlcustodio0809@gmail.com', 'login_failed', 'jlcustodio0809@gmail.com', 'Incorrect email or password.', '::1', '2026-12-13 14:27:35'),
(15, 2, 'admin@example.com', 'login', 'admin@example.com', 'Super admin logged in', '::1', '2026-12-13 14:28:05'),
(16, 2, 'admin@example.com', 'logout', 'admin@example.com', NULL, '::1', '2026-12-13 14:33:14'),
(17, 2, 'admin@example.com', 'login', 'admin@example.com', 'Super admin logged in', '::1', '2026-12-13 14:41:08'),
(18, NULL, 'admin@example.com', 'session_expired', 'admin@example.com', 'Logged out after 5 minutes of inactivity', '::1', '2026-12-13 14:48:07'),
(19, NULL, 'jlcustodio08@gmail.com', 'login_failed', 'jlcustodio08@gmail.com', 'Incorrect email or password.', '::1', '2026-12-13 14:53:49'),
(20, 4, 'jlcustodio09@gmail.com', 'registered', 'ACC-1000-0002', 'Jhon Lorence Custodio (jlcustodio09@gmail.com)', '::1', '2026-12-13 14:55:38'),
(21, 4, 'jlcustodio09@gmail.com', 'login', 'jlcustodio09@gmail.com', 'Customer logged in', '::1', '2026-12-13 14:55:50'),
(22, 4, 'jlcustodio09@gmail.com', 'logout', 'jlcustodio09@gmail.com', NULL, '::1', '2026-12-13 14:55:53'),
(23, NULL, 'jlcustodio0809@gmail.com', 'login_failed', 'jlcustodio0809@gmail.com', 'This account has no password yet. Use the link from your registration email, or \"Forgot password\".', '::1', '2026-12-13 14:56:01'),
(24, NULL, 'jlcustodio0809@gmail.com', 'login_failed', 'jlcustodio0809@gmail.com', 'Incorrect email or password.', '::1', '2026-12-13 14:56:28'),
(25, 4, 'jlcustodio09@gmail.com', 'login', 'jlcustodio09@gmail.com', 'Customer logged in', '::1', '2026-12-13 14:56:35'),
(26, 4, 'jlcustodio09@gmail.com', 'logout', 'jlcustodio09@gmail.com', NULL, '::1', '2026-12-13 14:59:06');

-- --------------------------------------------------------

--
-- Table structure for table `bills`
--

CREATE TABLE `bills` (
  `id` int(10) UNSIGNED NOT NULL,
  `service_account_id` int(10) UNSIGNED NOT NULL,
  `bill_number` varchar(30) NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `due_date` date NOT NULL,
  `kwh_consumed` decimal(10,2) NOT NULL,
  `total_amount` decimal(12,2) NOT NULL,
  `status` enum('Open','Paid') NOT NULL DEFAULT 'Open',
  `paid_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bills`
--

INSERT INTO `bills` (`id`, `service_account_id`, `bill_number`, `period_start`, `period_end`, `due_date`, `kwh_consumed`, `total_amount`, `status`, `paid_at`, `created_at`) VALUES
(3, 2, 'B202610-00002', '2026-10-01', '2026-10-31', '2026-11-15', 92.30, 906.29, 'Paid', '2026-11-10 10:00:00', '2026-12-13 14:24:02'),
(4, 2, 'B202611-00002', '2026-11-01', '2026-11-30', '2026-12-15', 87.94, 906.80, 'Open', NULL, '2026-12-13 14:24:02'),
(5, 3, 'B202610-00003', '2026-10-01', '2026-10-31', '2026-11-15', 186.09, 1929.96, 'Paid', '2026-11-10 10:00:00', '2026-12-13 14:24:02'),
(6, 3, 'B202611-00003', '2026-11-01', '2026-11-30', '2026-12-15', 175.43, 1909.67, 'Open', NULL, '2026-12-13 14:24:02'),
(7, 4, 'B202610-00004', '2026-10-01', '2026-10-31', '2026-11-15', 155.94, 1612.75, 'Open', NULL, '2026-12-13 14:24:02'),
(8, 4, 'B202611-00004', '2026-11-01', '2026-11-30', '2026-12-15', 145.11, 1574.77, 'Open', NULL, '2026-12-13 14:24:02');

-- --------------------------------------------------------

--
-- Table structure for table `bill_charges`
--

CREATE TABLE `bill_charges` (
  `id` int(10) UNSIGNED NOT NULL,
  `bill_id` int(10) UNSIGNED NOT NULL,
  `charge_type` enum('generation','transmission','distribution','system_loss','government_tax','universal_charge','promotion','late_fee','adjustment','reconnection_fee') NOT NULL,
  `label` varchar(160) NOT NULL,
  `rate` decimal(10,4) DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `sort_order` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bill_charges`
--

INSERT INTO `bill_charges` (`id`, `bill_id`, `charge_type`, `label`, `rate`, `amount`, `sort_order`, `created_at`) VALUES
(15, 3, 'generation', 'Generation charge', 6.2050, 572.72, 1, '2026-12-13 14:24:02'),
(16, 3, 'transmission', 'Transmission charge', 0.9180, 84.73, 2, '2026-12-13 14:24:02'),
(17, 3, 'distribution', 'Distribution charge', 1.7820, 164.48, 3, '2026-12-13 14:24:02'),
(18, 3, 'system_loss', 'System loss charge', 0.6120, 56.49, 4, '2026-12-13 14:24:02'),
(19, 3, 'promotion', 'Promo: Lifeline discount', NULL, -32.90, 5, '2026-12-13 14:24:02'),
(20, 3, 'promotion', 'Promo: Eco Saver reward', NULL, -28.64, 6, '2026-12-13 14:24:02'),
(21, 3, 'promotion', 'Promo: Paperless billing', NULL, -25.00, 7, '2026-12-13 14:24:02'),
(22, 3, 'government_tax', 'Government taxes (VAT) 12%', NULL, 95.03, 8, '2026-12-13 14:24:02'),
(23, 3, 'universal_charge', 'Universal charge', 0.2100, 19.38, 9, '2026-12-13 14:24:02'),
(24, 4, 'generation', 'Generation charge', 6.5530, 576.27, 1, '2026-12-13 14:24:02'),
(25, 4, 'transmission', 'Transmission charge', 0.9510, 83.63, 2, '2026-12-13 14:24:02'),
(26, 4, 'distribution', 'Distribution charge', 1.8540, 163.04, 3, '2026-12-13 14:24:02'),
(27, 4, 'system_loss', 'System loss charge', 0.6440, 56.63, 4, '2026-12-13 14:24:02'),
(28, 4, 'promotion', 'Promo: Lifeline discount', NULL, -32.61, 5, '2026-12-13 14:24:02'),
(29, 4, 'promotion', 'Promo: Eco Saver reward', NULL, -28.81, 6, '2026-12-13 14:24:02'),
(30, 4, 'promotion', 'Promo: Paperless billing', NULL, -25.00, 7, '2026-12-13 14:24:02'),
(31, 4, 'government_tax', 'Government taxes (VAT) 12%', NULL, 95.18, 8, '2026-12-13 14:24:02'),
(32, 4, 'universal_charge', 'Universal charge', 0.2100, 18.47, 9, '2026-12-13 14:24:02'),
(33, 5, 'generation', 'Generation charge', 6.2050, 1154.69, 1, '2026-12-13 14:24:02'),
(34, 5, 'transmission', 'Transmission charge', 0.9180, 170.83, 2, '2026-12-13 14:24:02'),
(35, 5, 'distribution', 'Distribution charge', 1.7820, 331.61, 3, '2026-12-13 14:24:02'),
(36, 5, 'system_loss', 'System loss charge', 0.6120, 113.89, 4, '2026-12-13 14:24:02'),
(37, 5, 'promotion', 'Promo: Eco Saver reward', NULL, -57.73, 5, '2026-12-13 14:24:02'),
(38, 5, 'promotion', 'Promo: Paperless billing', NULL, -25.00, 6, '2026-12-13 14:24:02'),
(39, 5, 'government_tax', 'Government taxes (VAT) 12%', NULL, 202.59, 7, '2026-12-13 14:24:02'),
(40, 5, 'universal_charge', 'Universal charge', 0.2100, 39.08, 8, '2026-12-13 14:24:02'),
(41, 6, 'generation', 'Generation charge', 6.5530, 1149.59, 1, '2026-12-13 14:24:02'),
(42, 6, 'transmission', 'Transmission charge', 0.9510, 166.83, 2, '2026-12-13 14:24:02'),
(43, 6, 'distribution', 'Distribution charge', 1.8540, 325.25, 3, '2026-12-13 14:24:02'),
(44, 6, 'system_loss', 'System loss charge', 0.6440, 112.98, 4, '2026-12-13 14:24:02'),
(45, 6, 'promotion', 'Promo: Eco Saver reward', NULL, -57.48, 5, '2026-12-13 14:24:02'),
(46, 6, 'promotion', 'Promo: Paperless billing', NULL, -25.00, 6, '2026-12-13 14:24:02'),
(47, 6, 'government_tax', 'Government taxes (VAT) 12%', NULL, 200.66, 7, '2026-12-13 14:24:02'),
(48, 6, 'universal_charge', 'Universal charge', 0.2100, 36.84, 8, '2026-12-13 14:24:02'),
(49, 7, 'generation', 'Generation charge', 6.2050, 967.61, 1, '2026-12-13 14:24:02'),
(50, 7, 'transmission', 'Transmission charge', 0.9180, 143.15, 2, '2026-12-13 14:24:02'),
(51, 7, 'distribution', 'Distribution charge', 1.7820, 277.89, 3, '2026-12-13 14:24:02'),
(52, 7, 'system_loss', 'System loss charge', 0.6120, 95.44, 4, '2026-12-13 14:24:02'),
(53, 7, 'promotion', 'Promo: Eco Saver reward', NULL, -48.38, 5, '2026-12-13 14:24:02'),
(54, 7, 'promotion', 'Promo: Paperless billing', NULL, -25.00, 6, '2026-12-13 14:24:02'),
(55, 7, 'government_tax', 'Government taxes (VAT) 12%', NULL, 169.29, 7, '2026-12-13 14:24:02'),
(56, 7, 'universal_charge', 'Universal charge', 0.2100, 32.75, 8, '2026-12-13 14:24:02'),
(57, 8, 'generation', 'Generation charge', 6.5530, 950.91, 1, '2026-12-13 14:24:02'),
(58, 8, 'transmission', 'Transmission charge', 0.9510, 138.00, 2, '2026-12-13 14:24:02'),
(59, 8, 'distribution', 'Distribution charge', 1.8540, 269.03, 3, '2026-12-13 14:24:02'),
(60, 8, 'system_loss', 'System loss charge', 0.6440, 93.45, 4, '2026-12-13 14:24:02'),
(61, 8, 'promotion', 'Promo: Eco Saver reward', NULL, -47.55, 5, '2026-12-13 14:24:02'),
(62, 8, 'promotion', 'Promo: Paperless billing', NULL, -25.00, 6, '2026-12-13 14:24:02'),
(63, 8, 'government_tax', 'Government taxes (VAT) 12%', NULL, 165.46, 7, '2026-12-13 14:24:02'),
(64, 8, 'universal_charge', 'Universal charge', 0.2100, 30.47, 8, '2026-12-13 14:24:02');

-- --------------------------------------------------------

--
-- Table structure for table `daily_usage`
--

CREATE TABLE `daily_usage` (
  `id` int(10) UNSIGNED NOT NULL,
  `service_account_id` int(10) UNSIGNED NOT NULL,
  `usage_date` date NOT NULL,
  `kwh` decimal(8,2) NOT NULL,
  `flagged` tinyint(1) NOT NULL DEFAULT 0,
  `flag_reason` varchar(160) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `daily_usage`
--

INSERT INTO `daily_usage` (`id`, `service_account_id`, `usage_date`, `kwh`, `flagged`, `flag_reason`) VALUES
(74, 2, '2026-10-01', 3.31, 0, NULL),
(75, 2, '2026-10-02', 3.31, 0, NULL),
(76, 2, '2026-10-03', 2.79, 0, NULL),
(77, 2, '2026-10-04', 3.94, 0, NULL),
(78, 2, '2026-10-05', 2.34, 0, NULL),
(79, 2, '2026-10-06', 3.01, 0, NULL),
(80, 2, '2026-10-07', 3.20, 0, NULL),
(81, 2, '2026-10-08', 2.51, 0, NULL),
(82, 2, '2026-10-09', 2.78, 0, NULL),
(83, 2, '2026-10-10', 3.48, 0, NULL),
(84, 2, '2026-10-11', 3.84, 0, NULL),
(85, 2, '2026-10-12', 2.42, 0, NULL),
(86, 2, '2026-10-13', 3.03, 0, NULL),
(87, 2, '2026-10-14', 2.70, 0, NULL),
(88, 2, '2026-10-15', 3.01, 0, NULL),
(89, 2, '2026-10-16', 2.59, 0, NULL),
(90, 2, '2026-10-17', 2.83, 0, NULL),
(91, 2, '2026-10-18', 3.48, 0, NULL),
(92, 2, '2026-10-19', 2.28, 0, NULL),
(93, 2, '2026-10-20', 2.64, 0, NULL),
(94, 2, '2026-10-21', 2.59, 0, NULL),
(95, 2, '2026-10-22', 2.84, 0, NULL),
(96, 2, '2026-10-23', 2.26, 0, NULL),
(97, 2, '2026-10-24', 3.91, 0, NULL),
(98, 2, '2026-10-25', 3.88, 0, NULL),
(99, 2, '2026-10-26', 2.37, 0, NULL),
(100, 2, '2026-10-27', 2.37, 0, NULL),
(101, 2, '2026-10-28', 2.95, 0, NULL),
(102, 2, '2026-10-29', 2.95, 0, NULL),
(103, 2, '2026-10-30', 2.98, 0, NULL),
(104, 2, '2026-10-31', 3.71, 0, NULL),
(105, 2, '2026-11-01', 2.99, 0, NULL),
(106, 2, '2026-11-02', 2.97, 0, NULL),
(107, 2, '2026-11-03', 2.75, 0, NULL),
(108, 2, '2026-11-04', 3.13, 0, NULL),
(109, 2, '2026-11-05', 3.05, 0, NULL),
(110, 2, '2026-11-06', 2.62, 0, NULL),
(111, 2, '2026-11-07', 3.06, 0, NULL),
(112, 2, '2026-11-08', 2.67, 0, NULL),
(113, 2, '2026-11-09', 2.18, 0, NULL),
(114, 2, '2026-11-10', 3.02, 0, NULL),
(115, 2, '2026-11-11', 2.97, 0, NULL),
(116, 2, '2026-11-12', 2.94, 0, NULL),
(117, 2, '2026-11-13', 2.99, 0, NULL),
(118, 2, '2026-11-14', 2.86, 0, NULL),
(119, 2, '2026-11-15', 3.34, 0, NULL),
(120, 2, '2026-11-16', 2.56, 0, NULL),
(121, 2, '2026-11-17', 2.86, 0, NULL),
(122, 2, '2026-11-18', 3.13, 0, NULL),
(123, 2, '2026-11-19', 2.54, 0, NULL),
(124, 2, '2026-11-20', 2.27, 0, NULL),
(125, 2, '2026-11-21', 2.77, 0, NULL),
(126, 2, '2026-11-22', 3.82, 0, NULL),
(127, 2, '2026-11-23', 2.32, 0, NULL),
(128, 2, '2026-11-24', 2.89, 0, NULL),
(129, 2, '2026-11-25', 2.91, 0, NULL),
(130, 2, '2026-11-26', 3.18, 0, NULL),
(131, 2, '2026-11-27', 2.97, 0, NULL),
(132, 2, '2026-11-28', 3.21, 0, NULL),
(133, 2, '2026-11-29', 3.76, 0, NULL),
(134, 2, '2026-11-30', 3.21, 0, NULL),
(135, 2, '2026-12-01', 3.07, 0, NULL),
(136, 2, '2026-12-02', 2.53, 0, NULL),
(137, 2, '2026-12-03', 2.98, 0, NULL),
(138, 2, '2026-12-04', 2.84, 0, NULL),
(139, 2, '2026-12-05', 3.15, 0, NULL),
(140, 2, '2026-12-06', 3.45, 0, NULL),
(141, 2, '2026-12-07', 3.35, 0, NULL),
(142, 2, '2026-12-08', 2.67, 0, NULL),
(143, 2, '2026-12-09', 3.41, 0, NULL),
(144, 2, '2026-12-10', 2.79, 0, NULL),
(145, 2, '2026-12-11', 2.79, 0, NULL),
(146, 2, '2026-12-12', 3.35, 0, NULL),
(147, 3, '2026-10-01', 5.15, 0, NULL),
(148, 3, '2026-10-02', 5.33, 0, NULL),
(149, 3, '2026-10-03', 5.74, 0, NULL),
(150, 3, '2026-10-04', 6.01, 0, NULL),
(151, 3, '2026-10-05', 5.62, 0, NULL),
(152, 3, '2026-10-06', 5.27, 0, NULL),
(153, 3, '2026-10-07', 6.56, 0, NULL),
(154, 3, '2026-10-08', 4.74, 0, NULL),
(155, 3, '2026-10-09', 5.68, 0, NULL),
(156, 3, '2026-10-10', 5.87, 0, NULL),
(157, 3, '2026-10-11', 6.22, 0, NULL),
(158, 3, '2026-10-12', 6.97, 0, NULL),
(159, 3, '2026-10-13', 5.50, 0, NULL),
(160, 3, '2026-10-14', 5.80, 0, NULL),
(161, 3, '2026-10-15', 6.68, 0, NULL),
(162, 3, '2026-10-16', 6.32, 0, NULL),
(163, 3, '2026-10-17', 6.01, 0, NULL),
(164, 3, '2026-10-18', 6.29, 0, NULL),
(165, 3, '2026-10-19', 4.86, 0, NULL),
(166, 3, '2026-10-20', 6.68, 0, NULL),
(167, 3, '2026-10-21', 7.03, 0, NULL),
(168, 3, '2026-10-22', 4.68, 0, NULL),
(169, 3, '2026-10-23', 6.68, 0, NULL),
(170, 3, '2026-10-24', 6.77, 0, NULL),
(171, 3, '2026-10-25', 7.67, 0, NULL),
(172, 3, '2026-10-26', 5.21, 0, NULL),
(173, 3, '2026-10-27', 5.27, 0, NULL),
(174, 3, '2026-10-28', 7.03, 0, NULL),
(175, 3, '2026-10-29', 4.92, 0, NULL),
(176, 3, '2026-10-30', 6.97, 0, NULL),
(177, 3, '2026-10-31', 6.56, 0, NULL),
(178, 3, '2026-11-01', 7.43, 0, NULL),
(179, 3, '2026-11-02', 6.64, 0, NULL),
(180, 3, '2026-11-03', 6.52, 0, NULL),
(181, 3, '2026-11-04', 5.79, 0, NULL),
(182, 3, '2026-11-05', 6.24, 0, NULL),
(183, 3, '2026-11-06', 4.82, 0, NULL),
(184, 3, '2026-11-07', 5.56, 0, NULL),
(185, 3, '2026-11-08', 5.56, 0, NULL),
(186, 3, '2026-11-09', 4.94, 0, NULL),
(187, 3, '2026-11-10', 5.84, 0, NULL),
(188, 3, '2026-11-11', 6.81, 0, NULL),
(189, 3, '2026-11-12', 6.18, 0, NULL),
(190, 3, '2026-11-13', 4.71, 0, NULL),
(191, 3, '2026-11-14', 6.76, 0, NULL),
(192, 3, '2026-11-15', 6.23, 0, NULL),
(193, 3, '2026-11-16', 4.99, 0, NULL),
(194, 3, '2026-11-17', 5.79, 0, NULL),
(195, 3, '2026-11-18', 6.13, 0, NULL),
(196, 3, '2026-11-19', 5.28, 0, NULL),
(197, 3, '2026-11-20', 5.33, 0, NULL),
(198, 3, '2026-11-21', 5.56, 0, NULL),
(199, 3, '2026-11-22', 6.69, 0, NULL),
(200, 3, '2026-11-23', 5.05, 0, NULL),
(201, 3, '2026-11-24', 6.30, 0, NULL),
(202, 3, '2026-11-25', 4.71, 0, NULL),
(203, 3, '2026-11-26', 4.60, 0, NULL),
(204, 3, '2026-11-27', 4.94, 0, NULL),
(205, 3, '2026-11-28', 6.29, 0, NULL),
(206, 3, '2026-11-29', 7.16, 0, NULL),
(207, 3, '2026-11-30', 6.58, 0, NULL),
(208, 3, '2026-12-01', 5.02, 0, NULL),
(209, 3, '2026-12-02', 5.02, 0, NULL),
(210, 3, '2026-12-03', 5.92, 0, NULL),
(211, 3, '2026-12-04', 6.28, 0, NULL),
(212, 3, '2026-12-05', 6.35, 0, NULL),
(213, 3, '2026-12-06', 5.85, 0, NULL),
(214, 3, '2026-12-07', 6.76, 0, NULL),
(215, 3, '2026-12-08', 4.78, 0, NULL),
(216, 3, '2026-12-09', 5.92, 0, NULL),
(217, 3, '2026-12-10', 5.32, 0, NULL),
(218, 3, '2026-12-11', 39.84, 0, 'Reviewed: About 6x the normal daily usage'),
(219, 3, '2026-12-12', 6.35, 0, NULL),
(220, 4, '2026-10-01', 5.52, 0, NULL),
(221, 4, '2026-10-02', 4.03, 0, NULL),
(222, 4, '2026-10-03', 5.55, 0, NULL),
(223, 4, '2026-10-04', 4.59, 0, NULL),
(224, 4, '2026-10-05', 5.62, 0, NULL),
(225, 4, '2026-10-06', 4.13, 0, NULL),
(226, 4, '2026-10-07', 5.52, 0, NULL),
(227, 4, '2026-10-08', 4.61, 0, NULL),
(228, 4, '2026-10-09', 4.99, 0, NULL),
(229, 4, '2026-10-10', 5.27, 0, NULL),
(230, 4, '2026-10-11', 4.59, 0, NULL),
(231, 4, '2026-10-12', 5.28, 0, NULL),
(232, 4, '2026-10-13', 5.42, 0, NULL),
(233, 4, '2026-10-14', 5.09, 0, NULL),
(234, 4, '2026-10-15', 5.23, 0, NULL),
(235, 4, '2026-10-16', 4.18, 0, NULL),
(236, 4, '2026-10-17', 5.44, 0, NULL),
(237, 4, '2026-10-18', 5.27, 0, NULL),
(238, 4, '2026-10-19', 4.66, 0, NULL),
(239, 4, '2026-10-20', 4.03, 0, NULL),
(240, 4, '2026-10-21', 5.42, 0, NULL),
(241, 4, '2026-10-22', 4.85, 0, NULL),
(242, 4, '2026-10-23', 5.33, 0, NULL),
(243, 4, '2026-10-24', 6.12, 0, NULL),
(244, 4, '2026-10-25', 5.78, 0, NULL),
(245, 4, '2026-10-26', 5.28, 0, NULL),
(246, 4, '2026-10-27', 4.27, 0, NULL),
(247, 4, '2026-10-28', 4.61, 0, NULL),
(248, 4, '2026-10-29', 4.46, 0, NULL),
(249, 4, '2026-10-30', 5.42, 0, NULL),
(250, 4, '2026-10-31', 5.38, 0, NULL),
(251, 4, '2026-11-01', 5.32, 0, NULL),
(252, 4, '2026-11-02', 3.91, 0, NULL),
(253, 4, '2026-11-03', 4.28, 0, NULL),
(254, 4, '2026-11-04', 4.93, 0, NULL),
(255, 4, '2026-11-05', 5.44, 0, NULL),
(256, 4, '2026-11-06', 4.51, 0, NULL),
(257, 4, '2026-11-07', 6.36, 0, NULL),
(258, 4, '2026-11-08', 6.47, 0, NULL),
(259, 4, '2026-11-09', 4.00, 0, NULL),
(260, 4, '2026-11-10', 5.35, 0, NULL),
(261, 4, '2026-11-11', 3.86, 0, NULL),
(262, 4, '2026-11-12', 4.28, 0, NULL),
(263, 4, '2026-11-13', 5.07, 0, NULL),
(264, 4, '2026-11-14', 6.26, 0, NULL),
(265, 4, '2026-11-15', 6.09, 0, NULL),
(266, 4, '2026-11-16', 4.60, 0, NULL),
(267, 4, '2026-11-17', 3.77, 0, NULL),
(268, 4, '2026-11-18', 5.07, 0, NULL),
(269, 4, '2026-11-19', 4.60, 0, NULL),
(270, 4, '2026-11-20', 4.60, 0, NULL),
(271, 4, '2026-11-21', 4.72, 0, NULL),
(272, 4, '2026-11-22', 4.44, 0, NULL),
(273, 4, '2026-11-23', 4.14, 0, NULL),
(274, 4, '2026-11-24', 4.19, 0, NULL),
(275, 4, '2026-11-25', 4.32, 0, NULL),
(276, 4, '2026-11-26', 3.91, 0, NULL),
(277, 4, '2026-11-27', 5.53, 0, NULL),
(278, 4, '2026-11-28', 4.88, 0, NULL),
(279, 4, '2026-11-29', 4.77, 0, NULL),
(280, 4, '2026-11-30', 5.44, 0, NULL),
(281, 4, '2026-12-01', 4.26, 0, NULL),
(282, 4, '2026-12-02', 4.75, 0, NULL),
(283, 4, '2026-12-03', 5.29, 0, NULL),
(284, 4, '2026-12-04', 4.21, 0, NULL),
(285, 4, '2026-12-05', 5.72, 0, NULL),
(286, 4, '2026-12-06', 5.15, 0, NULL),
(287, 4, '2026-12-07', 5.68, 0, NULL),
(288, 4, '2026-12-08', 5.88, 0, NULL),
(289, 4, '2026-12-09', 4.02, 0, NULL),
(290, 4, '2026-12-10', 4.02, 0, NULL),
(291, 4, '2026-12-11', 5.00, 0, NULL),
(292, 4, '2026-12-12', 6.19, 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `password_tokens`
--

CREATE TABLE `password_tokens` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `token_hash` char(64) NOT NULL,
  `purpose` enum('set','reset') NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `bill_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_method` enum('card','office') NOT NULL DEFAULT 'card',
  `card_type` enum('credit','debit') DEFAULT NULL,
  `card_brand` varchar(20) DEFAULT NULL,
  `card_last4` char(4) DEFAULT NULL,
  `cardholder_name` varchar(120) DEFAULT NULL,
  `status` enum('Approved','Declined') NOT NULL,
  `authorization_code` varchar(12) DEFAULT NULL,
  `decline_reason` varchar(160) DEFAULT NULL,
  `gateway_reference` varchar(40) DEFAULT NULL,
  `or_number` varchar(20) DEFAULT NULL,
  `recorded_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `bill_id`, `user_id`, `amount`, `payment_method`, `card_type`, `card_brand`, `card_last4`, `cardholder_name`, `status`, `authorization_code`, `decline_reason`, `gateway_reference`, `or_number`, `recorded_by`, `created_at`) VALUES
(3, 3, NULL, 906.29, 'office', NULL, NULL, NULL, 'Peter Parker', 'Approved', NULL, NULL, NULL, 'OR-2026-000003', NULL, '2026-11-10 10:00:00'),
(4, 5, NULL, 1929.96, 'office', NULL, NULL, NULL, 'Kerwin Noja', 'Approved', NULL, NULL, NULL, 'OR-2026-000004', NULL, '2026-11-10 10:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `promotions`
--

CREATE TABLE `promotions` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL,
  `title` varchar(120) NOT NULL,
  `description` varchar(255) NOT NULL,
  `applies_to` enum('generation','transmission','distribution','system_loss','total') NOT NULL,
  `discount_type` enum('percent','fixed') NOT NULL,
  `discount_value` decimal(8,2) NOT NULL,
  `max_kwh` decimal(8,2) DEFAULT NULL,
  `valid_from` date NOT NULL,
  `valid_to` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `promotions`
--

INSERT INTO `promotions` (`id`, `code`, `title`, `description`, `applies_to`, `discount_type`, `discount_value`, `max_kwh`, `valid_from`, `valid_to`, `is_active`) VALUES
(1, 'LIFELINE', 'Lifeline discount', '20% off the distribution charge for households using 100 kWh or less.', 'distribution', 'percent', 20.00, 100.00, '2025-10-01', NULL, 1),
(2, 'ECOSAVER', 'Eco Saver reward', '5% off the generation charge when you use 200 kWh or less.', 'generation', 'percent', 5.00, 200.00, '2025-10-01', NULL, 1),
(3, 'PAPERLESS', 'Paperless billing', '₱25 off every bill for going paperless.', 'total', 'fixed', 25.00, NULL, '2025-10-01', NULL, 1),
(4, 'SUMMER24', 'Old summer promo', 'Expired promotion kept to show that expired promos are not applied.', 'total', 'percent', 10.00, NULL, '2025-10-01', '2026-01-01', 1);

-- --------------------------------------------------------

--
-- Table structure for table `rates`
--

CREATE TABLE `rates` (
  `id` int(10) UNSIGNED NOT NULL,
  `effective_from` date NOT NULL,
  `generation_rate` decimal(8,4) NOT NULL,
  `transmission_rate` decimal(8,4) NOT NULL,
  `distribution_rate` decimal(8,4) NOT NULL,
  `system_loss_rate` decimal(8,4) NOT NULL,
  `universal_charge_rate` decimal(8,4) NOT NULL,
  `vat_percent` decimal(5,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rates`
--

INSERT INTO `rates` (`id`, `effective_from`, `generation_rate`, `transmission_rate`, `distribution_rate`, `system_loss_rate`, `universal_charge_rate`, `vat_percent`) VALUES
(1, '2025-10-01', 6.2050, 0.9180, 1.7820, 0.6120, 0.2100, 12.00),
(2, '2026-11-01', 6.5530, 0.9510, 1.8540, 0.6440, 0.2100, 12.00);

-- --------------------------------------------------------

--
-- Table structure for table `service_accounts`
--

CREATE TABLE `service_accounts` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `account_name` varchar(120) NOT NULL,
  `account_number` varchar(20) NOT NULL,
  `meter_number` varchar(20) NOT NULL,
  `service_address` varchar(255) NOT NULL,
  `service_status` enum('active','notice','disconnected') NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_accounts`
--

INSERT INTO `service_accounts` (`id`, `user_id`, `account_name`, `account_number`, `meter_number`, `service_address`, `service_status`, `status_changed_at`, `created_at`) VALUES
(2, 4, 'Peter Parker', 'ACC-1000-0002', 'MTR-50002', '45 Ridge Road, Brgy. Silang Junction, Tagaytay City, Cavite', 'active', NULL, '2026-12-13 14:24:02'),
(3, NULL, 'Kerwin Noja', 'ACC-1000-0003', 'MTR-50003', '78 Kalayaan Avenue, Brgy. Pinyahan, Quezon City, Metro Manila', 'active', NULL, '2026-12-13 14:24:02'),
(4, NULL, 'Jepoy Dizon', 'ACC-1000-0004', 'MTR-50004', '9 Mabini Street, Brgy. Poblacion, Pasig City, Metro Manila', 'notice', '2026-12-13 14:26:26', '2026-12-13 14:24:02');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `name` varchar(50) NOT NULL,
  `value` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`name`, `value`) VALUES
('late_fee_percent', '2'),
('reconnection_fee', '300'),
('spike_factor', '3');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `status` enum('pending','active') NOT NULL DEFAULT 'pending',
  `role` enum('customer','super_admin') NOT NULL DEFAULT 'customer',
  `failed_logins` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `status`, `role`, `failed_logins`, `locked_until`, `created_at`, `updated_at`) VALUES
(2, 'Super Admin', 'admin@example.com', '$2y$10$6fdk/MXh3TSuCtFITgJb/Ox4019mjvdiPhjFU8s.CJvA26qgd36n2', 'active', 'super_admin', 0, NULL, '2026-12-13 14:24:02', '2026-12-13 14:24:02'),
(4, 'Jhon Lorence Custodio', 'jlcustodio09@gmail.com', '$2y$10$Jp4D1gT/6VjTvXBI1MQdBOvltoxTJINAHbwsggtVZ2PiEdXn5clW6', 'active', 'customer', 0, NULL, '2026-12-13 14:55:38', '2026-12-13 14:55:38');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `account_charges`
--
ALTER TABLE `account_charges`
  ADD PRIMARY KEY (`id`),
  ADD KEY `service_account_id` (`service_account_id`),
  ADD KEY `applied_bill_id` (`applied_bill_id`);

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_created` (`created_at`),
  ADD KEY `idx_action` (`action`);

--
-- Indexes for table `bills`
--
ALTER TABLE `bills`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `bill_number` (`bill_number`),
  ADD UNIQUE KEY `uq_account_period` (`service_account_id`,`period_start`);

--
-- Indexes for table `bill_charges`
--
ALTER TABLE `bill_charges`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bill_id` (`bill_id`);

--
-- Indexes for table `daily_usage`
--
ALTER TABLE `daily_usage`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_account_day` (`service_account_id`,`usage_date`);

--
-- Indexes for table `password_tokens`
--
ALTER TABLE `password_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token_hash` (`token_hash`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `gateway_reference` (`gateway_reference`),
  ADD UNIQUE KEY `or_number` (`or_number`),
  ADD KEY `idx_user_created` (`user_id`,`created_at`),
  ADD KEY `bill_id` (`bill_id`);

--
-- Indexes for table `promotions`
--
ALTER TABLE `promotions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `rates`
--
ALTER TABLE `rates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_effective` (`effective_from`);

--
-- Indexes for table `service_accounts`
--
ALTER TABLE `service_accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `account_number` (`account_number`),
  ADD UNIQUE KEY `meter_number` (`meter_number`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`name`);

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
-- AUTO_INCREMENT for table `account_charges`
--
ALTER TABLE `account_charges`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `bills`
--
ALTER TABLE `bills`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `bill_charges`
--
ALTER TABLE `bill_charges`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=65;

--
-- AUTO_INCREMENT for table `daily_usage`
--
ALTER TABLE `daily_usage`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=293;

--
-- AUTO_INCREMENT for table `password_tokens`
--
ALTER TABLE `password_tokens`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `promotions`
--
ALTER TABLE `promotions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `rates`
--
ALTER TABLE `rates`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `service_accounts`
--
ALTER TABLE `service_accounts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `account_charges`
--
ALTER TABLE `account_charges`
  ADD CONSTRAINT `account_charges_ibfk_1` FOREIGN KEY (`service_account_id`) REFERENCES `service_accounts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `account_charges_ibfk_2` FOREIGN KEY (`applied_bill_id`) REFERENCES `bills` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `bills`
--
ALTER TABLE `bills`
  ADD CONSTRAINT `bills_ibfk_1` FOREIGN KEY (`service_account_id`) REFERENCES `service_accounts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `bill_charges`
--
ALTER TABLE `bill_charges`
  ADD CONSTRAINT `bill_charges_ibfk_1` FOREIGN KEY (`bill_id`) REFERENCES `bills` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `daily_usage`
--
ALTER TABLE `daily_usage`
  ADD CONSTRAINT `daily_usage_ibfk_1` FOREIGN KEY (`service_account_id`) REFERENCES `service_accounts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `password_tokens`
--
ALTER TABLE `password_tokens`
  ADD CONSTRAINT `password_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`bill_id`) REFERENCES `bills` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `service_accounts`
--
ALTER TABLE `service_accounts`
  ADD CONSTRAINT `service_accounts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
