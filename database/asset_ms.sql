-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Aug 03, 2026 at 04:52 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `asset_ms`
--

-- --------------------------------------------------------

--
-- Table structure for table `assets`
--

CREATE TABLE `assets` (
  `id` int UNSIGNED NOT NULL,
  `asset_tags` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `category_id` int UNSIGNED DEFAULT NULL,
  `supplier_id` int UNSIGNED DEFAULT NULL,
  `location_id` int UNSIGNED NOT NULL DEFAULT '1',
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `serial_no` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `model` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `brand` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `purchase_date` date DEFAULT NULL,
  `warranty_end` date DEFAULT NULL,
  `specs` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image_dir` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qr_code_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('unassigned','assigned','maintenance','decommissioned','disposed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unassigned',
  `asset_condition` enum('excellent','good','fair','poor') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'excellent',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `assets`
--

INSERT INTO `assets` (`id`, `asset_tags`, `category_id`, `supplier_id`, `location_id`, `name`, `serial_no`, `model`, `brand`, `purchase_date`, `warranty_end`, `specs`, `image_dir`, `qr_code_path`, `status`, `asset_condition`, `created_at`, `updated_at`) VALUES
(1, 'COMP/S(ACC)/2026/0001', 15, 1, 1, 'CCTV Level 17 -  Reception', 'CBW289TR', 'Viera', 'Xiaomi', '2026-07-21', '2026-07-31', NULL, NULL, NULL, 'assigned', 'excellent', '2026-07-27 12:55:38', '2026-07-31 11:20:39'),
(2, 'COMP/LTP/2026/0001', 1, 1, 1, 'LAPTOP-ADMIN', 'DLT2026002', 'Latitude 7440', 'Dell', '2026-06-04', '2027-06-04', NULL, NULL, NULL, 'unassigned', 'excellent', '2026-06-04 09:12:00', '2026-07-31 11:26:33'),
(3, 'COMP/DSK/2026/0001', 2, 1, 1, 'DESKTOP-RECEPTION', 'DST2026003', 'OptiPlex 5090', 'Dell', '2026-06-10', '2027-06-10', NULL, NULL, NULL, 'assigned', 'good', '2026-06-10 10:30:00', '2026-08-03 07:43:42'),
(4, 'COMP/MTR/2026/0001', 3, 1, 1, 'MONITOR-CONFERENCE', 'MTR2026004', 'P2322H', 'HP', '2026-06-15', '2027-06-15', NULL, NULL, NULL, 'unassigned', 'excellent', '2026-06-15 11:45:00', '2026-07-31 11:26:33'),
(5, 'COMP/PRJ/2026/0001', 10, 1, 1, 'PROJECTOR-ROOM A', 'PRJ2026005', 'EH415', 'Epson', '2026-06-18', '2027-06-18', NULL, NULL, NULL, 'unassigned', 'good', '2026-06-18 14:05:00', '2026-07-31 11:26:33'),
(6, 'COMP/CCTV/2026/0002', 8, 1, 1, 'CCTV-LOBBY', 'CCTV2026006', 'Dome 4K', 'Hikvision', '2026-06-22', '2027-06-22', NULL, NULL, NULL, 'unassigned', 'fair', '2026-06-22 08:40:00', '2026-07-31 11:28:13'),
(7, 'COMP/WDN/2026/0001', 18, 1, 1, 'WEBSITE HOSTING', NULL, 'Cloud Site', 'AWS', '2026-06-25', '2027-06-25', NULL, NULL, NULL, 'unassigned', 'excellent', '2026-06-25 12:00:00', '2026-07-31 11:26:33'),
(8, 'COMP/S(ACC)/2026/0002', 15, 1, 1, 'ACCOUNTING LICENSE', NULL, 'v2026', 'SAP', '2026-06-28', '2027-06-28', NULL, NULL, NULL, 'unassigned', 'excellent', '2026-06-28 13:20:00', '2026-07-31 11:26:33'),
(9, 'COMP/PRT/2026/0001', 7, 1, 1, 'PRINTER-ACCOUNTS', 'PTR2026009', 'EcoTank L6190', 'Epson', '2026-07-01', '2027-07-01', NULL, NULL, NULL, 'unassigned', 'good', '2026-07-01 09:55:00', '2026-07-31 11:26:33'),
(10, 'COMP/RTR/2026/0001', 5, 1, 1, 'ROUTER-BACKBONE', 'RTR2026010', 'AX3000', 'TP-Link', '2026-07-03', '2027-07-03', NULL, NULL, NULL, 'unassigned', 'excellent', '2026-07-03 10:10:00', '2026-07-31 11:26:33');

-- --------------------------------------------------------

--
-- Table structure for table `assignments`
--

CREATE TABLE `assignments` (
  `id` int UNSIGNED NOT NULL,
  `asset_id` int UNSIGNED NOT NULL,
  `assigned_to` int UNSIGNED NOT NULL,
  `assigned_by` int UNSIGNED NOT NULL,
  `assigned_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `expected_return` date DEFAULT NULL,
  `actual_return` date DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `handover_condition` enum('excellent','good','fair','poor') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `assignments`
--

INSERT INTO `assignments` (`id`, `asset_id`, `assigned_to`, `assigned_by`, `assigned_date`, `updated_at`, `expected_return`, `actual_return`, `notes`, `handover_condition`) VALUES
(1, 1, 2, 1, '2026-07-27 00:00:00', '2026-07-31 11:47:24', NULL, NULL, NULL, 'excellent'),
(2, 3, 7, 1, '2026-08-02 00:00:00', '2026-08-03 07:43:42', NULL, NULL, NULL, 'excellent');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int UNSIGNED NOT NULL,
  `code` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `type` int UNSIGNED NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `code`, `name`, `description`, `type`, `created_at`, `updated_at`) VALUES
(1, 'LTP', 'Laptop', 'Portable computer for staff who work remotely, travel, or move between meeting rooms and offices.', 1, '2026-06-24 14:48:23', '2026-06-24 14:48:23'),
(2, 'DSK', 'Desktop', 'Fixed workstation used for everyday office work such as email, document creation, web access, and business applications.', 1, '2026-06-24 14:48:23', '2026-06-24 14:48:23'),
(3, 'MTR', 'Monitor', 'Display screen connected to a computer to provide primary or extended visual output.', 1, '2026-06-24 14:48:23', '2026-06-24 14:48:23'),
(4, 'NSW', 'Network Switch', 'Device that connects multiple devices on a local area network (LAN) and forwards data to the correct destination.', 1, '2026-06-24 14:48:23', '2026-06-24 14:48:23'),
(5, 'RTR', 'Wireless Router', 'Device that provides Wi‑Fi connectivity to laptops, mobile devices, and other wireless equipment.', 1, '2026-06-24 14:48:23', '2026-06-24 14:48:23'),
(6, 'SVR', 'Server', 'Central computer that hosts applications, databases, or services such as file sharing and authentication.', 1, '2026-06-24 14:48:23', '2026-06-24 14:48:23'),
(7, 'PTR', 'Printer', 'Device used to print documents, forms, and reports for business operations.', 1, '2026-06-24 14:48:23', '2026-06-24 14:48:23'),
(8, 'CCTV', 'CCTV Camera', 'Video surveillance device used to monitor and record activity in and around company premises.', 1, '2026-06-24 14:48:23', '2026-06-24 14:48:23'),
(9, 'BDR', 'Biometric Door Reader', 'Access control device that uses fingerprint or card authentication to secure entry points.', 1, '2026-06-24 14:48:23', '2026-06-24 14:48:23'),
(10, 'PRJ', 'Projector', 'Device that displays presentations or videos on a larger screen for meetings and training.', 1, '2026-06-24 14:48:23', '2026-06-24 14:48:23'),
(11, 'MRD', 'Meeting Room Display', 'Large screen used in meeting rooms for video conferencing and presentations.', 1, '2026-06-24 14:48:23', '2026-06-24 14:48:23'),
(12, 'OFF', 'Office Suite', 'Applications used for word processing, spreadsheets, presentations, email, and collaboration.', 2, '2026-06-24 14:48:23', '2026-06-24 14:48:23'),
(13, 'AEP', 'Antivirus & Endpoint Protection', 'Security suite that protects endpoints from malware, ransomware, and other threats.', 2, '2026-06-24 14:48:23', '2026-06-24 14:48:23'),
(14, 'S(HR)', 'HR/Payroll System', 'Application used to manage employee data, attendance, and salary processing.', 2, '2026-06-24 14:48:23', '2026-06-24 14:48:23'),
(15, 'S(ACC)', 'Accounting Software', 'System used for bookkeeping, invoicing, financial reporting, and tax preparation.', 2, '2026-06-24 14:48:23', '2026-06-24 14:48:23'),
(16, 'AMS', 'Asset Management System', 'System that maintains inventory of hardware, software, licenses, and their lifecycle status.', 2, '2026-06-24 14:48:23', '2026-06-24 14:48:23'),
(17, 'CSS', 'Cloud Storage Service', 'Online storage used for file sharing, collaboration, and offsite backup.', 2, '2026-06-24 14:48:23', '2026-06-24 14:48:23'),
(18, 'WDN', 'Website & Domain Name', 'Company website and registered domain used for online presence and branding.', 1, '2026-06-24 14:48:23', '2026-06-24 14:48:23');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int UNSIGNED NOT NULL,
  `name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `name`, `role`, `created_at`, `updated_at`) VALUES
(1, 'Administration', 'Handles general office management, documentation, scheduling, and supports all departments with routine admin tasks.', '2026-06-24 14:57:29', '2026-06-24 14:57:29'),
(2, 'Human Resources', 'Manages recruitment, onboarding, payroll coordination, benefits, performance reviews, discipline, and employee relations.', '2026-06-24 14:57:29', '2026-06-24 14:57:29'),
(3, 'Health, Safety & Environment', 'Ensures workplace safety, health policies, and environmental compliance, especially in high‑risk industries.', '2026-06-24 14:57:29', '2026-06-24 14:57:29'),
(4, 'Finance', 'Handles budgeting, cash flow, financial reporting, cost control, and supports strategic financial planning.', '2026-06-24 14:57:29', '2026-06-24 14:57:29'),
(5, 'Accounting', 'Records transactions, manages the general ledger, prepares financial statements, and ensures accurate bookkeeping.', '2026-06-24 14:57:29', '2026-06-24 14:57:29'),
(6, 'Procurement', 'Sources vendors, negotiates contracts, and purchases goods and services needed by the company.', '2026-06-24 14:57:29', '2026-06-24 14:57:29'),
(7, 'Operations', 'Oversees day‑to‑day running of the core business, process optimization, resource planning, and service delivery.', '2026-06-24 14:57:29', '2026-06-24 14:57:29'),
(8, 'Information Technology', 'Manages infrastructure business systems, user support, and cybersecurity.', '2026-06-24 14:57:29', '2026-06-24 14:57:29'),
(9, 'Marketing', 'Builds brand awareness, runs campaigns, manages social media and digital marketing, and generates leads.', '2026-06-24 14:57:29', '2026-06-24 14:57:29'),
(10, 'Sales', 'Converts leads into customers, manages client relationships, and achieves revenue targets.', '2026-06-24 14:57:29', '2026-06-24 14:57:29'),
(11, 'Public Relations', 'Manages internal communications, media relations, and company announcements.', '2026-06-24 14:57:29', '2026-06-24 14:57:29');

-- --------------------------------------------------------

--
-- Table structure for table `locations`
--

CREATE TABLE `locations` (
  `id` int UNSIGNED NOT NULL,
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `district` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `postcode` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state` enum('Selangor','W. P. Kuala Lumpur','Pahang','Kelantan','Terengganu','Kedah','Perlis','Pulau Pinang','Perak','Melaka','Johor','Sabah','Sarawak') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('onshore','offshore') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `locations`
--

INSERT INTO `locations` (`id`, `address`, `district`, `postcode`, `state`, `name`, `type`, `created_at`, `updated_at`) VALUES
(1, '1F-20, Impian Nirvana Business Park, Jalan Sultan Ismail, Kapar', 'Klang', '40560', 'Selangor', 'Klang Branch', 'onshore', '2026-05-21 08:14:16', '2026-05-21 08:14:49');

-- --------------------------------------------------------

--
-- Table structure for table `maintenance`
--

CREATE TABLE `maintenance` (
  `id` int UNSIGNED NOT NULL,
  `asset_id` int UNSIGNED NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `cost` decimal(10,2) DEFAULT NULL,
  `date_performed` date NOT NULL,
  `performed_by` int UNSIGNED DEFAULT NULL,
  `next_due` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int UNSIGNED NOT NULL,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`id`, `name`, `contact`, `email`, `created_at`, `updated_at`) VALUES
(1, 'RRQ Sdn Bhd', '03-33333333', 'supplier@example.com', '2026-06-24 15:10:23', '2026-06-24 15:10:23');

-- --------------------------------------------------------

--
-- Table structure for table `types`
--

CREATE TABLE `types` (
  `id` int UNSIGNED NOT NULL,
  `name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `types`
--

INSERT INTO `types` (`id`, `name`, `created_at`, `updated_at`) VALUES
(1, 'Hardware', '2026-06-24 11:55:58', '2026-06-24 11:55:58'),
(2, 'Software', '2026-06-24 11:55:58', '2026-06-24 11:55:58'),
(3, 'Vehicle', '2026-06-24 11:55:58', '2026-06-24 11:55:58'),
(4, 'Furniture', '2026-06-24 11:55:58', '2026-06-24 11:55:58');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int UNSIGNED NOT NULL,
  `username` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `fullname` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `department_id` int UNSIGNED NOT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('Admin','Staff','Head of Department','Management') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Staff',
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_changed` tinyint(1) NOT NULL DEFAULT '0',
  `two_factor_secret` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `two_factor_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `fullname`, `department_id`, `email`, `phone`, `role`, `password`, `password_changed`, `two_factor_secret`, `two_factor_enabled`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'admin@ams', 'System Administrator', 8, 'admin@example.com', '0123456789', 'Admin', '$2y$10$l5lYM3Ye3odv4xAh3UJ7FuAegsmXgv7qXTrDyfOhlxcv700doGu4q', 1, '3GZCEY5VA333ITNAAKQMMKLSFHKGYCV4', 1, 1, '2026-05-18 02:30:32', '2026-07-27 12:33:20'),
(2, 'staff1@hr', 'Staff 1', 2, 'hr0001@example.com', '0123456789', 'Staff', '$2y$10$hJ5rKeVhXmLiex9IBHVE9.NvGlCFze4sy07nolCgWpFDGuTiPbety', 0, NULL, 0, 1, '2026-05-21 16:10:07', '2026-07-27 12:33:12'),
(3, 'hod@hr', 'Amir Afiq', 2, 'hod@hr.com', '01234567890', 'Head of Department', '$2y$10$eJabEgfI2A5cY6pF.on2oOVCCiqFw4Rp4xmLg7rjmi9X.YEZmDVqu', 1, 'F7AI254BKZJGA3UIHHTODBT67XCAZRRX', 1, 1, '2026-07-27 12:07:42', '2026-07-27 13:35:19'),
(4, 'hod@acc', 'Saiful Bahri', 5, 'hod@acc.com', '01234567890', 'Head of Department', '$2y$10$ps1Va7dNz461.0RdoF.aDu0ANFOGxBAjC5VzDCYOwtnIDEpch9YZK', 0, NULL, 0, 1, '2026-07-27 12:13:07', '2026-07-27 12:13:07'),
(5, 'staff1@acc', 'Staff Acc 2', 5, 'staff1@acc.com', '01234567890', 'Staff', '$2y$10$FkKC0TfdDhVBNzlwjVwleuUMO/X3VQnnBvTxvRnlfOKbBHAEaBebq', 1, 'SGOPMJ523BHHP6NLMYDXRIMHWDVR3HRV', 1, 1, '2026-07-27 12:36:59', '2026-07-27 12:40:56'),
(6, 'staff2@hr', 'Staff HR 2', 2, 'staff2@hr.com', '01234567890', 'Staff', '$2y$10$LqAGFGJbOJJeS5umMqUpjuZGrSYLimwlD0bv6E6Pe3MgMvwgJnlK6', 1, '6V62KACQCFDYVE4SZWRUQPH62ZTCGO5C', 1, 1, '2026-07-27 13:32:11', '2026-07-27 13:33:14'),
(7, 'receptionist@ams', 'Zubaidah Kamal', 1, 'receptionist@ams.com', '01234567890', 'Staff', '$2y$10$Ypea5XANGT0kKjUyAp6C/enXEyW7OJ4qZY4bglwMkgS.0RcbBodN2', 0, NULL, 0, 1, '2026-08-03 07:43:23', '2026-08-03 07:43:23');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `assets`
--
ALTER TABLE `assets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `asset_tags` (`asset_tags`),
  ADD UNIQUE KEY `serial_no` (`serial_no`),
  ADD KEY `fk_assets_supplier` (`supplier_id`),
  ADD KEY `idx_assets_status` (`status`),
  ADD KEY `idx_assets_location` (`location_id`),
  ADD KEY `idx_assets_category` (`category_id`);

--
-- Indexes for table `assignments`
--
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_assignments_assigned_by` (`assigned_by`),
  ADD KEY `idx_assignments_asset` (`asset_id`),
  ADD KEY `idx_assignments_user` (`assigned_to`),
  ADD KEY `idx_assignments_assign_date` (`assigned_date`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD KEY `idx_categories_type` (`type`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `locations`
--
ALTER TABLE `locations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_locations_name_type` (`name`,`type`);

--
-- Indexes for table `maintenance`
--
ALTER TABLE `maintenance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_maintenance_asset` (`asset_id`),
  ADD KEY `idx_maintenance_date_performed` (`date_performed`),
  ADD KEY `fk_maintenance_supplier` (`performed_by`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `types`
--
ALTER TABLE `types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `fk_users_department` (`department_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `assets`
--
ALTER TABLE `assets`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `assignments`
--
ALTER TABLE `assignments`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `locations`
--
ALTER TABLE `locations`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `maintenance`
--
ALTER TABLE `maintenance`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `types`
--
ALTER TABLE `types`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assets`
--
ALTER TABLE `assets`
  ADD CONSTRAINT `fk_assets_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_assets_location` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_assets_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `assignments`
--
ALTER TABLE `assignments`
  ADD CONSTRAINT `fk_assignments_asset` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_assignments_assigned_by` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_assignments_assigned_to` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `fk_categories_type` FOREIGN KEY (`type`) REFERENCES `types` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `maintenance`
--
ALTER TABLE `maintenance`
  ADD CONSTRAINT `fk_maintenance_asset` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_maintenance_supplier` FOREIGN KEY (`performed_by`) REFERENCES `suppliers` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;