-- SafeLog sample database (sanitised for public sharing)
-- Demo logins (password Demo@1234): qa.demo@safelog.test, prod.demo@safelog.test, audit.demo@safelog.test
-- All other sample users share the placeholder password ChangeMe@123 - change it before real use.
-- Names and emails are fictional.

-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Generation Time: Dec 11, 2026 at 02:33 AM
-- Server version: 11.8.10-MariaDB
-- PHP Version: 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `safelog_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit`
--

CREATE TABLE `audit` (
  `audit_id` varchar(20) NOT NULL,
  `production_batch_id` varchar(20) NOT NULL,
  `auditor_id` varchar(20) NOT NULL,
  `audit_date` date NOT NULL,
  `audit_status` enum('Open','In Review','Closed') DEFAULT 'Open',
  `audit_type` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit`
--

INSERT INTO `audit` (`audit_id`, `production_batch_id`, `auditor_id`, `audit_date`, `audit_status`, `audit_type`) VALUES
('AUD001', 'BAT001', 'USR005', '2026-04-12', 'Closed', 'Internal'),
('AUD002', 'BAT002', 'USR005', '2026-04-17', 'Closed', 'Internal'),
('AUD003', 'BAT001', 'USR006', '2026-04-20', 'Closed', 'External');

-- --------------------------------------------------------

--
-- Table structure for table `audit_report`
--

CREATE TABLE `audit_report` (
  `audit_report_id` varchar(20) NOT NULL,
  `audit_id` varchar(20) NOT NULL,
  `lead_auditor_id` varchar(20) NOT NULL,
  `digital_signature` varchar(255) DEFAULT NULL,
  `report_date` date NOT NULL,
  `report_status` enum('Draft','Final','Locked') DEFAULT 'Draft',
  `version_number` int(11) DEFAULT 1,
  `file_path` varchar(255) DEFAULT NULL,
  `is_locked` tinyint(1) DEFAULT 0,
  `locked_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_report`
--

INSERT INTO `audit_report` (`audit_report_id`, `audit_id`, `lead_auditor_id`, `digital_signature`, `report_date`, `report_status`, `version_number`, `file_path`, `is_locked`, `locked_at`) VALUES
('RPT001', 'AUD001', 'USR006', 'SIGN-USR006-20260412', '2026-04-12', 'Locked', 1, NULL, 1, '2026-04-12 17:00:00'),
('RPT002', 'AUD003', 'USR006', 'SIGN-USR006-20260420', '2026-04-20', 'Locked', 1, NULL, 1, '2026-04-20 16:00:00'),
('RPT003', 'AUD002', 'USR006', NULL, '2026-04-17', 'Draft', 1, NULL, 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `audit_trail`
--

CREATE TABLE `audit_trail` (
  `trail_id` varchar(20) NOT NULL,
  `archived_by` varchar(20) NOT NULL,
  `management_report_id` varchar(20) DEFAULT NULL,
  `audit_report_id` varchar(20) DEFAULT NULL,
  `archive_date` datetime DEFAULT current_timestamp(),
  `archive_reason` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_trail`
--

INSERT INTO `audit_trail` (`trail_id`, `archived_by`, `management_report_id`, `audit_report_id`, `archive_date`, `archive_reason`) VALUES
('TRL-MMR001', 'USR001', 'MMR001', NULL, '2026-06-25 23:30:41', 'Monthly report archived per FSSC 22000 7-year retention policy'),
('TRL-MMR002', 'USR001', 'MMR002', NULL, '2026-04-06 10:00:00', 'Report archived per FSSC 22000 7-year retention policy'),
('TRL-RPT001', 'USR001', NULL, 'RPT001', '2026-04-13 09:00:00', 'Audit report archived after locking');

-- --------------------------------------------------------

--
-- Table structure for table `batch_checklist_result`
--

CREATE TABLE `batch_checklist_result` (
  `batch_checklist_id` varchar(20) NOT NULL,
  `production_batch_id` varchar(20) NOT NULL,
  `checklist_id` varchar(20) NOT NULL,
  `result_status` enum('Passed','Failed','Pending') DEFAULT 'Pending',
  `checked_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `batch_checklist_result`
--

INSERT INTO `batch_checklist_result` (`batch_checklist_id`, `production_batch_id`, `checklist_id`, `result_status`, `checked_at`) VALUES
('BCHL001', 'BAT001', 'CHK001', 'Passed', '2026-04-10 08:30:00'),
('BCHL002', 'BAT001', 'CHK002', 'Passed', '2026-04-10 09:00:00'),
('BCHL003', 'BAT001', 'CHK003', 'Passed', '2026-04-10 09:30:00'),
('BCHL004', 'BAT001', 'CHK004', 'Passed', '2026-04-10 10:00:00'),
('BCHL005', 'BAT002', 'CHK001', 'Failed', '2026-04-15 08:30:00'),
('BCHL006', 'BAT002', 'CHK002', 'Failed', '2026-04-15 09:00:00'),
('BCHL007', 'BAT002', 'CHK003', 'Passed', '2026-04-15 09:30:00'),
('BCHL008', 'BAT003', 'CHK001', 'Pending', '2026-05-01 08:30:00'),
('BCHL009', 'BAT003', 'CHK002', 'Pending', '2026-05-01 09:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `batch_material`
--

CREATE TABLE `batch_material` (
  `batch_material_id` varchar(20) NOT NULL,
  `production_batch_id` varchar(20) NOT NULL,
  `material_id` varchar(20) NOT NULL,
  `quantity_used` decimal(10,3) NOT NULL CHECK (`quantity_used` > 0),
  `usage_notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `batch_material`
--

INSERT INTO `batch_material` (`batch_material_id`, `production_batch_id`, `material_id`, `quantity_used`, `usage_notes`) VALUES
('BM001', 'BAT001', 'MAT001', 500.000, 'Standard quality check passed'),
('BM002', 'BAT001', 'MAT002', 50.000, NULL),
('BM003', 'BAT002', 'MAT003', 300.000, NULL),
('BM004', 'BAT002', 'MAT004', 100.000, NULL),
('BM005', 'BAT003', 'MAT001', 450.000, NULL),
('BM006', 'BAT003', 'MAT005', 200.000, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `ccp_log`
--

CREATE TABLE `ccp_log` (
  `ccp_log_id` varchar(20) NOT NULL,
  `production_batch_id` varchar(20) NOT NULL,
  `ccp_master_id` varchar(20) NOT NULL,
  `staff_id` varchar(20) NOT NULL,
  `measurement_value` decimal(8,2) NOT NULL,
  `recorded_time` datetime NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `status` enum('Pass','Fail') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ccp_log`
--

INSERT INTO `ccp_log` (`ccp_log_id`, `production_batch_id`, `ccp_master_id`, `staff_id`, `measurement_value`, `recorded_time`, `created_at`, `status`) VALUES
('LOG001', 'BAT001', 'CCP001', 'USR002', 76.50, '2026-04-10 08:00:00', '2026-06-23 00:31:57', 'Pass'),
('LOG002', 'BAT001', 'CCP002', 'USR002', 6.70, '2026-04-10 09:00:00', '2026-06-23 00:31:57', 'Pass'),
('LOG003', 'BAT002', 'CCP001', 'USR003', 70.00, '2026-04-15 08:00:00', '2026-06-23 00:31:57', 'Fail'),
('LOG004', 'BAT002', 'CCP003', 'USR003', 32.00, '2026-04-15 10:00:00', '2026-06-23 00:31:57', 'Pass'),
('LOG005', 'BAT003', 'CCP001', 'USR002', 75.50, '2026-05-01 08:00:00', '2026-06-23 00:31:57', 'Pass');

-- --------------------------------------------------------

--
-- Table structure for table `ccp_master`
--

CREATE TABLE `ccp_master` (
  `ccp_master_id` varchar(20) NOT NULL,
  `ccp_name` varchar(100) NOT NULL,
  `ccp_type` varchar(50) NOT NULL,
  `target_value` decimal(8,2) NOT NULL,
  `critical_limit` decimal(8,2) NOT NULL,
  `ccp_description` text DEFAULT NULL,
  `translation_key` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ccp_master`
--

INSERT INTO `ccp_master` (`ccp_master_id`, `ccp_name`, `ccp_type`, `target_value`, `critical_limit`, `ccp_description`, `translation_key`) VALUES
('CCP001', 'Pasteurization Temperature', 'Temperature', 75.00, 72.00, 'Core temperature must reach minimum 72°C', NULL),
('CCP002', 'pH Level Check', 'pH', 6.80, 6.50, 'pH must stay between 6.5 and 7.0', NULL),
('CCP003', 'Chilling Time', 'Time', 30.00, 45.00, 'Product must be chilled within 45 minutes', NULL),
('CCP004', 'Metal Detection Threshold', 'Metal', 0.00, 2.00, 'Zero metal contamination allowed', NULL),
('CCP_CHILL', 'Chiller Storage Temperature', 'Temperature', 2.00, 4.00, 'Verify chiller temperature remains at or below 4 C.', 'chiller_temperature'),
('CCP_COOK', 'Cooking Core Temperature', 'Temperature', 78.00, 75.00, 'Verify internal cooking temperature reaches at least 75 C.', 'cooking_temperature');

-- --------------------------------------------------------

--
-- Table structure for table `checklist`
--

CREATE TABLE `checklist` (
  `checklist_id` varchar(20) NOT NULL,
  `checklist_name` varchar(100) NOT NULL,
  `checklist_description` text DEFAULT NULL,
  `version_number` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `checklist`
--

INSERT INTO `checklist` (`checklist_id`, `checklist_name`, `checklist_description`, `version_number`) VALUES
('CHK001', 'Metal Detection Check', 'Verify all products pass metal detector screening', 1),
('CHK002', 'Hygiene Inspection', 'Verify staff PPE compliance and work area cleanliness', 1),
('CHK003', 'Temperature Verification', 'Verify product temperature meets safety standards', 1),
('CHK004', 'Packaging Integrity Check', 'Verify all packaging is sealed with no defects', 1);

-- --------------------------------------------------------

--
-- Table structure for table `compliance_record`
--

CREATE TABLE `compliance_record` (
  `record_id` varchar(32) NOT NULL,
  `standard_code` varchar(20) NOT NULL,
  `production_batch_id` varchar(32) DEFAULT NULL,
  `staff_id` varchar(32) NOT NULL,
  `checked_at` datetime NOT NULL,
  `checklist_json` text NOT NULL,
  `passed_count` int(11) NOT NULL DEFAULT 0,
  `total_count` int(11) NOT NULL DEFAULT 0,
  `overall_status` varchar(24) NOT NULL,
  `notes` text DEFAULT NULL,
  `client_uuid` varchar(64) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `corrective_action`
--

CREATE TABLE `corrective_action` (
  `action_id` varchar(20) NOT NULL,
  `ncr_id` varchar(20) NOT NULL,
  `action_description` text NOT NULL,
  `resolution_status` enum('Pending','In Progress','Resolved') DEFAULT 'Pending',
  `resolution_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `corrective_action`
--

INSERT INTO `corrective_action` (`action_id`, `ncr_id`, `action_description`, `resolution_status`, `resolution_date`) VALUES
('ACT001', 'NCR001', 'Recalibrate pasteurization equipment and retrain staff on temperature monitoring', 'Resolved', '2026-06-23'),
('ACT002', 'NCR002', 'Conduct mandatory PPE briefing and enforce daily PPE checklist for all production staff', 'Resolved', '2026-06-23');

-- --------------------------------------------------------

--
-- Table structure for table `management_report`
--

CREATE TABLE `management_report` (
  `management_report_id` varchar(20) NOT NULL,
  `generated_by` varchar(20) NOT NULL,
  `generated_date` datetime DEFAULT current_timestamp(),
  `report_date` date NOT NULL,
  `report_type` varchar(50) NOT NULL,
  `report_status` enum('Draft','Final','Archived') DEFAULT 'Draft',
  `report_period` varchar(50) NOT NULL,
  `due_date` date NOT NULL,
  `retention_until` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `management_report`
--

INSERT INTO `management_report` (`management_report_id`, `generated_by`, `generated_date`, `report_date`, `report_type`, `report_status`, `report_period`, `due_date`, `retention_until`) VALUES
('MMR001', 'USR007', '2026-06-22 23:58:42', '2026-05-01', 'Monthly Safety', 'Archived', 'May 2026', '2026-05-05', '2033-05-01'),
('MMR002', 'USR001', '2026-06-22 23:58:42', '2026-04-01', 'Compliance', 'Final', 'April 2026', '2026-04-05', '2033-04-01'),
('MMR003', 'USR007', '2026-06-22 23:58:42', '2026-03-01', 'Monthly Safety', 'Final', 'March 2026', '2026-03-05', '2033-03-01');

-- --------------------------------------------------------

--
-- Table structure for table `ncr`
--

CREATE TABLE `ncr` (
  `ncr_id` varchar(20) NOT NULL,
  `audit_id` varchar(20) NOT NULL,
  `issue_description` text NOT NULL,
  `severity_level` enum('Minor','Major','Critical') DEFAULT NULL,
  `ncr_status` enum('Open','In Progress','Resolved') DEFAULT 'Open',
  `created_date` date DEFAULT curdate()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ncr`
--

INSERT INTO `ncr` (`ncr_id`, `audit_id`, `issue_description`, `severity_level`, `ncr_status`, `created_date`) VALUES
('NCR001', 'AUD001', 'Pasteurization temperature recorded at 70°C, below critical limit of 72°C', 'Major', 'Resolved', '2026-04-17'),
('NCR002', 'AUD002', 'Production staff not wearing proper PPE during hygiene inspection', 'Minor', 'Resolved', '2026-04-17');

-- --------------------------------------------------------

--
-- Table structure for table `product`
--

CREATE TABLE `product` (
  `product_id` varchar(20) NOT NULL,
  `product_name` varchar(100) NOT NULL,
  `product_type` varchar(50) NOT NULL,
  `product_description` text DEFAULT NULL,
  `shelf_life_days` int(11) DEFAULT 365
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product`
--

INSERT INTO `product` (`product_id`, `product_name`, `product_type`, `product_description`, `shelf_life_days`) VALUES
('PRD001', 'UHT Full Cream Milk', 'Dairy', 'Ultra high temperature processed full cream milk', 365),
('PRD002', 'Canned Tuna in Brine', 'Seafood', 'Skipjack tuna canned in natural brine solution', 365),
('PRD003', 'Strawberry Fruit Jam', 'Confectionery', 'Strawberry jam made from fresh fruit concentrate', 365);

-- --------------------------------------------------------

--
-- Table structure for table `production_batch`
--

CREATE TABLE `production_batch` (
  `production_batch_id` varchar(20) NOT NULL,
  `product_id` varchar(20) NOT NULL,
  `staff_id` varchar(20) NOT NULL,
  `batch_status` enum('In Progress','Completed','On Hold','Rejected') DEFAULT 'In Progress',
  `production_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `production_batch`
--

INSERT INTO `production_batch` (`production_batch_id`, `product_id`, `staff_id`, `batch_status`, `production_date`) VALUES
('BAT001', 'PRD001', 'USR002', 'Completed', '2026-04-10'),
('BAT002', 'PRD002', 'USR003', 'Rejected', '2026-04-15'),
('BAT003', 'PRD001', 'USR002', 'Completed', '2026-05-01'),
('BAT004', 'PRD003', 'USR003', 'On Hold', '2026-05-10'),
('BAT005', 'PRD002', 'USR003', 'Rejected', '2026-05-12'),
('BAT0773B2178AA5', 'PRD002', 'USR001', 'In Progress', '2026-12-10'),
('BAT6C34EF0E0CD2', 'PRD003', 'USR001', 'In Progress', '2026-12-10'),
('BATA6F0291C77CD', 'PRD002', 'USR001', 'In Progress', '2026-12-09'),
('BATFFB8EC3D6CEA', 'PRD001', 'USRDEMO3', 'In Progress', '2026-12-10');

-- --------------------------------------------------------

--
-- Table structure for table `product_ccp`
--

CREATE TABLE `product_ccp` (
  `product_id` varchar(20) NOT NULL,
  `ccp_master_id` varchar(20) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `raw_material`
--

CREATE TABLE `raw_material` (
  `material_id` varchar(20) NOT NULL,
  `supplier_id` varchar(20) NOT NULL,
  `lot_number` varchar(50) NOT NULL,
  `material_name` varchar(100) NOT NULL,
  `delivery_date` date NOT NULL,
  `received_quantity` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `raw_material`
--

INSERT INTO `raw_material` (`material_id`, `supplier_id`, `lot_number`, `material_name`, `delivery_date`, `received_quantity`) VALUES
('MAT001', 'SUP001', 'LOT-2026-0401', 'Fresh Whole Milk', '2026-04-01', 1000.00),
('MAT002', 'SUP001', 'LOT-2026-0402', 'Skimmed Milk Powder', '2026-04-02', 500.00),
('MAT003', 'SUP002', 'LOT-2026-0403', 'Canned Tuna Fillet', '2026-04-05', 800.00),
('MAT004', 'SUP002', 'LOT-2026-0404', 'Brine Solution', '2026-04-05', 300.00),
('MAT005', 'SUP001', 'LOT-2026-0501', 'Fresh Strawberry', '2026-05-01', 600.00),
('MAT006', 'SUP003', 'LOT-2026-0601', 'Fresh Strawberry Puree', '2026-06-01', 400.00);

-- --------------------------------------------------------

--
-- Table structure for table `role`
--

CREATE TABLE `role` (
  `role_id` varchar(20) NOT NULL,
  `role_name` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `role`
--

INSERT INTO `role` (`role_id`, `role_name`, `created_at`, `is_active`) VALUES
('ROLE001', 'Admin', '2025-12-31 16:00:00', 1),
('ROLE002', 'Production Staff', '2025-12-31 16:00:00', 1),
('ROLE003', 'QA/QC Manager', '2025-12-31 16:00:00', 1),
('ROLE004', 'Auditor', '2025-12-31 16:00:00', 1),
('ROLE005', 'Lead Auditor', '2025-12-31 16:00:00', 1),
('ROLE006', 'Top Management', '2025-12-31 16:00:00', 1);

-- --------------------------------------------------------

--
-- Table structure for table `role_permission`
--

CREATE TABLE `role_permission` (
  `permission_id` varchar(20) NOT NULL,
  `role_id` varchar(20) NOT NULL,
  `module_name` varchar(100) NOT NULL,
  `can_create` tinyint(1) DEFAULT 0,
  `can_read` tinyint(1) DEFAULT 0,
  `can_update` tinyint(1) DEFAULT 0,
  `can_delete` tinyint(1) DEFAULT 0,
  `special_access` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `role_permission`
--

INSERT INTO `role_permission` (`permission_id`, `role_id`, `module_name`, `can_create`, `can_read`, `can_update`, `can_delete`, `special_access`) VALUES
('PRM001', 'ROLE001', 'User & Access Control', 1, 1, 1, 1, NULL),
('PRM0010', 'ROLE004', 'Production & Operations', 0, 1, 0, 0, NULL),
('PRM0011', 'ROLE005', 'Audit & Compliance', 1, 1, 1, 0, NULL),
('PRM0012', 'ROLE006', 'Reporting & Decision', 0, 1, 0, 0, NULL),
('PRM002', 'ROLE001', 'Production & Operations', 1, 1, 1, 1, NULL),
('PRM003', 'ROLE001', 'Supplier Management', 1, 1, 1, 1, NULL),
('PRM004', 'ROLE001', 'Audit & Compliance', 1, 1, 1, 0, NULL),
('PRM005', 'ROLE001', 'Reporting & Decision', 1, 1, 1, 0, NULL),
('PRM006', 'ROLE002', 'Production & Operations', 1, 1, 1, 0, NULL),
('PRM007', 'ROLE003', 'Supplier Management', 1, 1, 1, 0, NULL),
('PRM008', 'ROLE003', 'Production & Operations', 0, 1, 1, 0, NULL),
('PRM009', 'ROLE004', 'Audit & Compliance', 1, 1, 1, 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `supplier`
--

CREATE TABLE `supplier` (
  `supplier_id` varchar(20) NOT NULL,
  `supplier_name` varchar(100) NOT NULL,
  `company_name` varchar(100) NOT NULL,
  `certification_reference_number` varchar(100) NOT NULL,
  `certification_status` enum('Active','Inactive','Expired') DEFAULT 'Active',
  `expiry_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `supplier`
--

INSERT INTO `supplier` (`supplier_id`, `supplier_name`, `company_name`, `certification_reference_number`, `certification_status`, `expiry_date`) VALUES
('SUP001', 'Contact Person A', 'Maju Food Ingredients Sdn Bhd', 'FSSC-MYS-2024-0091', 'Active', '2027-12-31'),
('SUP002', 'Contact Person B', 'FreshFarms Supply Co', 'FSSC-MYS-2023-0045', 'Active', '2026-12-31'),
('SUP003', 'Contact Person C', 'Cahaya Agro Resource', 'FSSC-MYS-2022-0017', 'Active', '2028-06-30');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `user_id` varchar(20) NOT NULL,
  `role_id` varchar(20) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `password_encrypted` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `account_status` enum('Active','Locked','Inactive') DEFAULT 'Active',
  `failed_login_attempts` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`user_id`, `role_id`, `full_name`, `password_encrypted`, `email`, `account_status`, `failed_login_attempts`, `created_at`) VALUES
('USR001', 'ROLE001', 'Admin User', 'e5bf4ea9d3ca8e7b01358689ef7fa132071ecb0adc8fddf8d4b268c868354707', 'admin@example.com', 'Active', 0, '2026-01-15 00:00:00'),
('USR002', 'ROLE002', 'Production User 1', 'e5bf4ea9d3ca8e7b01358689ef7fa132071ecb0adc8fddf8d4b268c868354707', 'production1@example.com', 'Inactive', 0, '2026-01-15 00:00:00'),
('USR003', 'ROLE002', 'Production User 2', 'e5bf4ea9d3ca8e7b01358689ef7fa132071ecb0adc8fddf8d4b268c868354707', 'production2@example.com', 'Active', 0, '2026-01-15 00:00:00'),
('USR004', 'ROLE003', 'QA/QC User', 'e5bf4ea9d3ca8e7b01358689ef7fa132071ecb0adc8fddf8d4b268c868354707', 'qa@example.com', 'Active', 0, '2026-01-15 00:00:00'),
('USR005', 'ROLE004', 'Auditor User', 'e5bf4ea9d3ca8e7b01358689ef7fa132071ecb0adc8fddf8d4b268c868354707', 'auditor@example.com', 'Active', 0, '2026-01-15 00:00:00'),
('USR006', 'ROLE005', 'Lead Auditor User', 'e5bf4ea9d3ca8e7b01358689ef7fa132071ecb0adc8fddf8d4b268c868354707', 'lead.auditor@example.com', 'Active', 0, '2026-01-15 00:00:00'),
('USR007', 'ROLE006', 'Management User', 'e5bf4ea9d3ca8e7b01358689ef7fa132071ecb0adc8fddf8d4b268c868354707', 'management@example.com', 'Active', 0, '2026-01-15 00:00:00'),
('USR008', 'ROLE002', 'Production User 3', 'e5bf4ea9d3ca8e7b01358689ef7fa132071ecb0adc8fddf8d4b268c868354707', 'production3@example.com', 'Active', 0, '2026-01-15 00:00:00'),
('USR009', 'ROLE002', 'Production User 4', 'e5bf4ea9d3ca8e7b01358689ef7fa132071ecb0adc8fddf8d4b268c868354707', 'production4@example.com', 'Inactive', 0, '2026-01-15 00:00:00'),
('USRDEMO1', 'ROLE003', 'Demo QA/QC Manager', '2ac4757802ddfa9540f285b04d7ba282b55f206b9a4700c11010ebc410cdb4ab', 'qa.demo@safelog.test', 'Active', 0, '2026-12-09 09:40:07'),
('USRDEMO2', 'ROLE002', 'Demo Production Staff', '2ac4757802ddfa9540f285b04d7ba282b55f206b9a4700c11010ebc410cdb4ab', 'prod.demo@safelog.test', 'Active', 0, '2026-12-09 09:40:07'),
('USRDEMO3', 'ROLE004', 'Demo Auditor', '2ac4757802ddfa9540f285b04d7ba282b55f206b9a4700c11010ebc410cdb4ab', 'audit.demo@safelog.test', 'Active', 0, '2026-12-09 09:40:07');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit`
--
ALTER TABLE `audit`
  ADD PRIMARY KEY (`audit_id`),
  ADD KEY `production_batch_id` (`production_batch_id`),
  ADD KEY `auditor_id` (`auditor_id`);

--
-- Indexes for table `audit_report`
--
ALTER TABLE `audit_report`
  ADD PRIMARY KEY (`audit_report_id`),
  ADD KEY `audit_id` (`audit_id`),
  ADD KEY `lead_auditor_id` (`lead_auditor_id`);

--
-- Indexes for table `audit_trail`
--
ALTER TABLE `audit_trail`
  ADD PRIMARY KEY (`trail_id`),
  ADD KEY `archived_by` (`archived_by`);

--
-- Indexes for table `batch_checklist_result`
--
ALTER TABLE `batch_checklist_result`
  ADD PRIMARY KEY (`batch_checklist_id`),
  ADD KEY `production_batch_id` (`production_batch_id`),
  ADD KEY `checklist_id` (`checklist_id`);

--
-- Indexes for table `batch_material`
--
ALTER TABLE `batch_material`
  ADD PRIMARY KEY (`batch_material_id`),
  ADD UNIQUE KEY `uq_batch_material` (`production_batch_id`,`material_id`),
  ADD KEY `material_id` (`material_id`);

--
-- Indexes for table `ccp_log`
--
ALTER TABLE `ccp_log`
  ADD PRIMARY KEY (`ccp_log_id`),
  ADD KEY `fk_ccp_log_batch` (`production_batch_id`),
  ADD KEY `fk_ccp_log_ccp_master` (`ccp_master_id`),
  ADD KEY `fk_ccp_log_staff` (`staff_id`);

--
-- Indexes for table `ccp_master`
--
ALTER TABLE `ccp_master`
  ADD PRIMARY KEY (`ccp_master_id`);

--
-- Indexes for table `checklist`
--
ALTER TABLE `checklist`
  ADD PRIMARY KEY (`checklist_id`);

--
-- Indexes for table `compliance_record`
--
ALTER TABLE `compliance_record`
  ADD PRIMARY KEY (`record_id`),
  ADD KEY `idx_cr_date` (`checked_at`),
  ADD KEY `idx_cr_std` (`standard_code`);

--
-- Indexes for table `corrective_action`
--
ALTER TABLE `corrective_action`
  ADD PRIMARY KEY (`action_id`),
  ADD KEY `ncr_id` (`ncr_id`);

--
-- Indexes for table `management_report`
--
ALTER TABLE `management_report`
  ADD PRIMARY KEY (`management_report_id`),
  ADD KEY `generated_by` (`generated_by`);

--
-- Indexes for table `ncr`
--
ALTER TABLE `ncr`
  ADD PRIMARY KEY (`ncr_id`),
  ADD KEY `audit_id` (`audit_id`);

--
-- Indexes for table `product`
--
ALTER TABLE `product`
  ADD PRIMARY KEY (`product_id`);

--
-- Indexes for table `production_batch`
--
ALTER TABLE `production_batch`
  ADD PRIMARY KEY (`production_batch_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `staff_id` (`staff_id`);

--
-- Indexes for table `product_ccp`
--
ALTER TABLE `product_ccp`
  ADD PRIMARY KEY (`product_id`,`ccp_master_id`),
  ADD KEY `fk_product_ccp_master` (`ccp_master_id`);

--
-- Indexes for table `raw_material`
--
ALTER TABLE `raw_material`
  ADD PRIMARY KEY (`material_id`),
  ADD UNIQUE KEY `lot_number` (`lot_number`),
  ADD KEY `supplier_id` (`supplier_id`);

--
-- Indexes for table `role`
--
ALTER TABLE `role`
  ADD PRIMARY KEY (`role_id`);

--
-- Indexes for table `role_permission`
--
ALTER TABLE `role_permission`
  ADD PRIMARY KEY (`permission_id`),
  ADD KEY `role_id` (`role_id`);

--
-- Indexes for table `supplier`
--
ALTER TABLE `supplier`
  ADD PRIMARY KEY (`supplier_id`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `role_id` (`role_id`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit`
--
ALTER TABLE `audit`
  ADD CONSTRAINT `audit_ibfk_1` FOREIGN KEY (`production_batch_id`) REFERENCES `production_batch` (`production_batch_id`),
  ADD CONSTRAINT `audit_ibfk_2` FOREIGN KEY (`auditor_id`) REFERENCES `user` (`user_id`);

--
-- Constraints for table `audit_report`
--
ALTER TABLE `audit_report`
  ADD CONSTRAINT `audit_report_ibfk_1` FOREIGN KEY (`audit_id`) REFERENCES `audit` (`audit_id`),
  ADD CONSTRAINT `audit_report_ibfk_2` FOREIGN KEY (`lead_auditor_id`) REFERENCES `user` (`user_id`);

--
-- Constraints for table `audit_trail`
--
ALTER TABLE `audit_trail`
  ADD CONSTRAINT `audit_trail_ibfk_1` FOREIGN KEY (`archived_by`) REFERENCES `user` (`user_id`);

--
-- Constraints for table `batch_checklist_result`
--
ALTER TABLE `batch_checklist_result`
  ADD CONSTRAINT `batch_checklist_result_ibfk_1` FOREIGN KEY (`production_batch_id`) REFERENCES `production_batch` (`production_batch_id`),
  ADD CONSTRAINT `batch_checklist_result_ibfk_2` FOREIGN KEY (`checklist_id`) REFERENCES `checklist` (`checklist_id`);

--
-- Constraints for table `batch_material`
--
ALTER TABLE `batch_material`
  ADD CONSTRAINT `batch_material_ibfk_1` FOREIGN KEY (`production_batch_id`) REFERENCES `production_batch` (`production_batch_id`),
  ADD CONSTRAINT `batch_material_ibfk_2` FOREIGN KEY (`material_id`) REFERENCES `raw_material` (`material_id`);

--
-- Constraints for table `ccp_log`
--
ALTER TABLE `ccp_log`
  ADD CONSTRAINT `fk_ccp_log_batch` FOREIGN KEY (`production_batch_id`) REFERENCES `production_batch` (`production_batch_id`),
  ADD CONSTRAINT `fk_ccp_log_ccp_master` FOREIGN KEY (`ccp_master_id`) REFERENCES `ccp_master` (`ccp_master_id`),
  ADD CONSTRAINT `fk_ccp_log_staff` FOREIGN KEY (`staff_id`) REFERENCES `user` (`user_id`);

--
-- Constraints for table `corrective_action`
--
ALTER TABLE `corrective_action`
  ADD CONSTRAINT `corrective_action_ibfk_1` FOREIGN KEY (`ncr_id`) REFERENCES `ncr` (`ncr_id`);

--
-- Constraints for table `management_report`
--
ALTER TABLE `management_report`
  ADD CONSTRAINT `management_report_ibfk_1` FOREIGN KEY (`generated_by`) REFERENCES `user` (`user_id`);

--
-- Constraints for table `ncr`
--
ALTER TABLE `ncr`
  ADD CONSTRAINT `ncr_ibfk_1` FOREIGN KEY (`audit_id`) REFERENCES `audit` (`audit_id`);

--
-- Constraints for table `production_batch`
--
ALTER TABLE `production_batch`
  ADD CONSTRAINT `production_batch_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `product` (`product_id`),
  ADD CONSTRAINT `production_batch_ibfk_2` FOREIGN KEY (`staff_id`) REFERENCES `user` (`user_id`);

--
-- Constraints for table `product_ccp`
--
ALTER TABLE `product_ccp`
  ADD CONSTRAINT `fk_product_ccp_master` FOREIGN KEY (`ccp_master_id`) REFERENCES `ccp_master` (`ccp_master_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_product_ccp_product` FOREIGN KEY (`product_id`) REFERENCES `product` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `raw_material`
--
ALTER TABLE `raw_material`
  ADD CONSTRAINT `raw_material_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `supplier` (`supplier_id`);

--
-- Constraints for table `role_permission`
--
ALTER TABLE `role_permission`
  ADD CONSTRAINT `role_permission_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `role` (`role_id`);

--
-- Constraints for table `user`
--
ALTER TABLE `user`
  ADD CONSTRAINT `user_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `role` (`role_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;