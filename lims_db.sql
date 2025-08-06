-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: 06 أغسطس 2025 الساعة 02:59
-- إصدار الخادم: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `lims_db`
--

-- --------------------------------------------------------

--
-- بنية الجدول `audit_log`
--

CREATE TABLE `audit_log` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `entity_type` varchar(50) DEFAULT NULL,
  `entity_id` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `audit_log`
--

INSERT INTO `audit_log` (`id`, `user_id`, `action`, `entity_type`, `entity_id`, `details`, `ip_address`, `created_at`) VALUES
(1, 1, 'LOGIN', 'USER', NULL, 'User logged in successfully', '127.0.0.1', '2025-08-06 00:11:36'),
(2, 1, 'LOGIN', 'USER', NULL, 'User logged in successfully', '::1', '2025-08-06 00:21:15'),
(3, 1, 'LOGOUT', 'USER', NULL, 'User logged out', '::1', '2025-08-06 00:21:50'),
(4, 1, 'LOGIN', 'USER', NULL, 'User logged in successfully', '::1', '2025-08-06 00:22:18'),
(5, 1, 'CREATE', 'SAMPLE', 1, 'Created new sample: WW-20250806-001', '127.0.0.1', '2025-08-06 00:37:58'),
(6, 1, 'LOGOUT', 'USER', NULL, 'User logged out', '127.0.0.1', '2025-08-06 00:40:02');

-- --------------------------------------------------------

--
-- بنية الجدول `chemicals`
--

CREATE TABLE `chemicals` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `chemical_formula` varchar(100) DEFAULT NULL,
  `cas_number` varchar(50) DEFAULT NULL,
  `concentration` varchar(50) DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `quantity` float DEFAULT NULL,
  `quantity_unit` varchar(50) DEFAULT NULL,
  `supplier` varchar(100) DEFAULT NULL,
  `date_received` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `storage_location` varchar(100) DEFAULT NULL,
  `hazard_information` text DEFAULT NULL,
  `msds_file` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `chemical_consumption`
--

CREATE TABLE `chemical_consumption` (
  `id` int(11) NOT NULL,
  `chemical_id` int(11) NOT NULL,
  `sample_id` int(11) DEFAULT NULL,
  `quantity_used` float NOT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `used_by` int(11) DEFAULT NULL,
  `used_date` date DEFAULT NULL,
  `purpose` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `permissions`
--

CREATE TABLE `permissions` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `module` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `permissions`
--

INSERT INTO `permissions` (`id`, `name`, `description`, `module`) VALUES
(1, 'view_samples', 'عرض العينات', 'samples'),
(2, 'create_samples', 'إنشاء عينات جديدة', 'samples'),
(3, 'edit_samples', 'تعديل العينات', 'samples'),
(4, 'delete_samples', 'حذف العينات', 'samples'),
(5, 'view_results', 'عرض النتائج', 'results'),
(6, 'create_results', 'إدخال نتائج جديدة', 'results'),
(7, 'edit_results', 'تعديل النتائج', 'results'),
(8, 'delete_results', 'حذف النتائج', 'results'),
(9, 'view_chemicals', 'عرض المواد الكيميائية', 'chemicals'),
(10, 'manage_chemicals', 'إدارة المواد الكيميائية', 'chemicals'),
(11, 'view_standards', 'عرض المعايير', 'standards'),
(12, 'manage_standards', 'إدارة المعايير', 'standards'),
(13, 'view_users', 'عرض المستخدمين', 'users'),
(14, 'manage_users', 'إدارة المستخدمين', 'users'),
(15, 'view_reports', 'عرض التقارير', 'reports'),
(16, 'manage_system', 'إدارة النظام', 'system'),
(17, 'view_audit_log', 'عرض سجل المراجعة', 'audit');

-- --------------------------------------------------------

--
-- بنية الجدول `results`
--

CREATE TABLE `results` (
  `id` int(11) NOT NULL,
  `sample_id` int(11) NOT NULL,
  `test_id` int(11) NOT NULL,
  `value` varchar(100) DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `is_within_range` tinyint(1) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `analyst_id` int(11) DEFAULT NULL,
  `test_date` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `roles`
--

INSERT INTO `roles` (`id`, `name`, `description`) VALUES
(1, 'مدير', 'مدير النظام مع كامل الصلاحيات'),
(2, 'محلل', 'محلل مختبر'),
(3, 'فني', 'فني مختبر');

-- --------------------------------------------------------

--
-- بنية الجدول `role_permissions`
--

CREATE TABLE `role_permissions` (
  `role_id` int(11) NOT NULL,
  `permission_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `role_permissions`
--

INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1, 1),
(1, 2),
(1, 3),
(1, 4),
(1, 5),
(1, 6),
(1, 7),
(1, 8),
(1, 9),
(1, 10),
(1, 11),
(1, 12),
(1, 13),
(1, 14),
(1, 15),
(1, 16),
(1, 17),
(2, 1),
(2, 2),
(2, 3),
(2, 5),
(2, 6),
(2, 7),
(2, 9),
(2, 11),
(3, 1),
(3, 2);

-- --------------------------------------------------------

--
-- بنية الجدول `samples`
--

CREATE TABLE `samples` (
  `id` int(11) NOT NULL,
  `sample_code` varchar(50) NOT NULL,
  `sample_type_id` int(11) DEFAULT NULL,
  `water_type_id` int(11) DEFAULT NULL,
  `location` text DEFAULT NULL,
  `collection_date` date DEFAULT NULL,
  `collection_time` time DEFAULT NULL,
  `received_date` date DEFAULT NULL,
  `collected_by` int(11) DEFAULT NULL,
  `analyst_id` int(11) DEFAULT NULL,
  `analysis_request_date` date DEFAULT NULL,
  `priority` varchar(20) DEFAULT 'عادية',
  `notes` text DEFAULT NULL,
  `status` varchar(50) DEFAULT 'جديدة',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `samples`
--

INSERT INTO `samples` (`id`, `sample_code`, `sample_type_id`, `water_type_id`, `location`, `collection_date`, `collection_time`, `received_date`, `collected_by`, `analyst_id`, `analysis_request_date`, `priority`, `notes`, `status`, `created_at`, `updated_at`) VALUES
(1, 'WW-20250806-001', 3, 3, 'مرحبا', '2025-08-06', '11:11:00', '2025-08-06', 2, 1, '2025-08-06', 'عاجلة', NULL, 'جديدة', '2025-08-06 00:37:58', '2025-08-06 00:37:58');

-- --------------------------------------------------------

--
-- بنية الجدول `sample_types`
--

CREATE TABLE `sample_types` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `code_prefix` varchar(10) DEFAULT 'SP'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `sample_types`
--

INSERT INTO `sample_types` (`id`, `name`, `description`, `code_prefix`) VALUES
(1, 'مياه شرب', 'عينات مياه الشرب', 'DR'),
(2, 'مياه صناعية', 'عينات المياه الصناعية', 'IN'),
(3, 'مياه الصرف', 'عينات مياه الصرف الصحي', 'WW');

-- --------------------------------------------------------

--
-- بنية الجدول `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `description`, `updated_at`) VALUES
(1, 'lab_name', 'مختبر تحاليل المياه', 'اسم المختبر', '2025-08-05 23:25:25'),
(2, 'lab_address', 'العنوان، المدينة، البلد', 'عنوان المختبر', '2025-08-05 23:25:25'),
(3, 'lab_phone', '+123456789', 'رقم هاتف المختبر', '2025-08-05 23:25:25'),
(4, 'lab_email', 'info@waterlab.com', 'البريد الإلكتروني للمختبر', '2025-08-05 23:25:25'),
(5, 'report_footer', 'جميع الحقوق محفوظة © مختبر تحاليل المياه', 'تذييل التقارير', '2025-08-05 23:25:25'),
(6, 'default_language', 'ar', 'اللغة الافتراضية للنظام', '2025-08-05 23:25:25');

-- --------------------------------------------------------

--
-- بنية الجدول `standards`
--

CREATE TABLE `standards` (
  `id` int(11) NOT NULL,
  `water_type_id` int(11) NOT NULL,
  `test_id` int(11) NOT NULL,
  `min_value` float DEFAULT NULL,
  `max_value` float DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `issuing_body` varchar(100) DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `version` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `standards`
--

INSERT INTO `standards` (`id`, `water_type_id`, `test_id`, `min_value`, `max_value`, `unit`, `issuing_body`, `issue_date`, `version`, `notes`, `active`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 0, 5, 'NTU', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(2, 2, 2, 0, 5, 'NTU', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(3, 3, 2, 0, 5, 'NTU', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(4, 1, 3, 0, 15, 'TCU', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(5, 2, 3, 0, 15, 'TCU', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(6, 3, 3, 0, 15, 'TCU', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(7, 1, 6, 6.5, 8.5, 'pH', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(8, 2, 6, 6.5, 8.5, 'pH', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(9, 3, 6, 6.5, 8.5, 'pH', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(10, 1, 8, 250, 1500, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(11, 2, 8, 250, 1500, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(12, 3, 8, 250, 1500, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(13, 1, 11, 0, 250, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(14, 2, 11, 0, 250, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(15, 3, 11, 0, 250, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(16, 1, 12, 0, 250, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(17, 2, 12, 0, 250, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(18, 3, 12, 0, 250, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(19, 1, 13, 0, 50, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(20, 2, 13, 0, 50, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(21, 3, 13, 0, 50, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(22, 1, 14, 0, 3, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(23, 2, 14, 0, 3, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(24, 3, 14, 0, 3, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(25, 1, 16, 0, 0.5, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(26, 2, 16, 0, 0.5, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(27, 3, 16, 0, 0.5, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(28, 1, 17, 0, 0.1, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(29, 2, 17, 0, 0.1, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(30, 3, 17, 0, 0.1, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(31, 1, 18, 0.7, 1.5, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(32, 2, 18, 0.7, 1.5, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(33, 3, 18, 0.7, 1.5, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(34, 1, 19, 0, 0.5, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(35, 2, 19, 0, 0.5, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(36, 3, 19, 0, 0.5, 'mg/L', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(37, 1, 20, 0, 0, 'CFU/100mL', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(38, 2, 20, 0, 0, 'CFU/100mL', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(39, 3, 20, 0, 0, 'CFU/100mL', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(40, 1, 21, 0, 0, 'CFU/100mL', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(41, 2, 21, 0, 0, 'CFU/100mL', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(42, 3, 21, 0, 0, 'CFU/100mL', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(43, 1, 22, 0, 0, 'CFU/100mL', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(44, 2, 22, 0, 0, 'CFU/100mL', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15'),
(45, 3, 22, 0, 0, 'CFU/100mL', 'WHO/EPA Standards', NULL, NULL, NULL, 1, '2025-08-05 23:29:15', '2025-08-05 23:29:15');

-- --------------------------------------------------------

--
-- بنية الجدول `tests`
--

CREATE TABLE `tests` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(50) DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `min_value` float DEFAULT NULL,
  `max_value` float DEFAULT NULL,
  `active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `tests`
--

INSERT INTO `tests` (`id`, `name`, `description`, `category`, `unit`, `min_value`, `max_value`, `active`) VALUES
(1, 'درجة الحرارة', 'قياس درجة حرارة العينة', 'فيزيائية', '°C', NULL, NULL, 1),
(2, 'العكارة', 'قياس عكارة الماء', 'فيزيائية', 'NTU', 0, 5, 1),
(3, 'اللون', 'قياس لون الماء', 'فيزيائية', 'TCU', 0, 15, 1),
(4, 'الرائحة', 'تقييم رائحة الماء', 'فيزيائية', '', NULL, NULL, 1),
(5, 'الطعم', 'تقييم طعم الماء', 'فيزيائية', '', NULL, NULL, 1),
(6, 'الأس الهيدروجيني (pH)', 'قياس درجة الحموضة', 'كيميائية', 'pH', 6.5, 8.5, 1),
(7, 'التوصيل الكهربائي', 'قياس التوصيل الكهربائي للماء', 'كيميائية', 'µS/cm', NULL, NULL, 1),
(8, 'المواد الصلبة الذائبة', 'قياس المواد الصلبة الذائبة', 'كيميائية', 'mg/L', 250, 1500, 1),
(9, 'العسر الكلي', 'قياس العسر الكلي للماء', 'كيميائية', 'mg/L as CaCO3', NULL, NULL, 1),
(10, 'القلوية', 'قياس القلوية الكلية', 'كيميائية', 'mg/L as CaCO3', NULL, NULL, 1),
(11, 'الكلوريد', 'قياس تركيز الكلوريد', 'كيميائية', 'mg/L', 0, 250, 1),
(12, 'الكبريتات', 'قياس تركيز الكبريتات', 'كيميائية', 'mg/L', 0, 250, 1),
(13, 'النترات', 'قياس تركيز النترات', 'كيميائية', 'mg/L', 0, 50, 1),
(14, 'النتريت', 'قياس تركيز النتريت', 'كيميائية', 'mg/L', 0, 3, 1),
(15, 'الأمونيا', 'قياس تركيز الأمونيا', 'كيميائية', 'mg/L', NULL, NULL, 1),
(16, 'الحديد', 'قياس تركيز الحديد', 'كيميائية', 'mg/L', 0, 0.5, 1),
(17, 'المنجنيز', 'قياس تركيز المنجنيز', 'كيميائية', 'mg/L', 0, 0.1, 1),
(18, 'الفلوريد', 'قياس تركيز الفلوريد', 'كيميائية', 'mg/L', 0.7, 1.5, 1),
(19, 'الكلور المتبقي', 'قياس تركيز الكلور المتبقي', 'كيميائية', 'mg/L', 0, 0.5, 1),
(20, 'البكتيريا القولونية الكلية', 'قياس البكتيريا القولونية الكلية', 'بكتريولوجية', 'CFU/100mL', 0, 0, 1),
(21, 'البكتيريا القولونية البرازية', 'قياس البكتيريا القولونية البرازية', 'بكتريولوجية', 'CFU/100mL', 0, 0, 1),
(22, 'الإشريكية القولونية', 'قياس بكتيريا الإشريكية القولونية', 'بكتريولوجية', 'CFU/100mL', 0, 0, 1),
(23, 'العدد الكلي للبكتيريا', 'قياس العدد الكلي للبكتيريا', 'بكتريولوجية', 'CFU/mL', NULL, NULL, 1);

-- --------------------------------------------------------

--
-- بنية الجدول `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role_id` int(11) DEFAULT NULL,
  `active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role_id`, `active`, `created_at`) VALUES
(1, 'أحمد محمد', 'ahmed@lab.com', '$2y$10$490eWuQComaeLfW1TlAfIOmH2fLeaJgGam9rWvtqVR908kTyc73Am', 2, 1, '2025-08-05 01:55:10'),
(2, 'فاطمة علي', 'fatima@lab.com', 'HASHED_PASSWORD_HERE', 2, 1, '2025-08-05 01:55:10'),
(3, 'محمد حسن', 'mohamed@lab.com', 'HASHED_PASSWORD_HERE', 3, 1, '2025-08-05 01:55:10');

-- --------------------------------------------------------

--
-- بنية الجدول `water_types`
--

CREATE TABLE `water_types` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `sample_type_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `water_types`
--

INSERT INTO `water_types` (`id`, `name`, `description`, `sample_type_id`) VALUES
(1, 'مياه الحنفية', 'مياه الشرب من الحنفية', 1),
(2, 'مياه معبأة', 'مياه الشرب المعبأة', 1),
(3, 'مياه الآبار', 'مياه الآبار الجوفية', 2);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_audit_log_user` (`user_id`);

--
-- Indexes for table `chemicals`
--
ALTER TABLE `chemicals`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `chemical_consumption`
--
ALTER TABLE `chemical_consumption`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_chem_consump_chemical` (`chemical_id`),
  ADD KEY `idx_chem_consump_user` (`used_by`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_permissions_name` (`name`);

--
-- Indexes for table `results`
--
ALTER TABLE `results`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_results_sample` (`sample_id`),
  ADD KEY `idx_results_test` (`test_id`),
  ADD KEY `idx_results_analyst` (`analyst_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`role_id`,`permission_id`),
  ADD KEY `idx_role_perm_permission` (`permission_id`);

--
-- Indexes for table `samples`
--
ALTER TABLE `samples`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_samples_code` (`sample_code`),
  ADD KEY `idx_samples_sample_type` (`sample_type_id`),
  ADD KEY `idx_samples_water_type` (`water_type_id`),
  ADD KEY `idx_samples_collected_by` (`collected_by`),
  ADD KEY `idx_samples_analyst` (`analyst_id`);

--
-- Indexes for table `sample_types`
--
ALTER TABLE `sample_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_settings_key` (`setting_key`);

--
-- Indexes for table `standards`
--
ALTER TABLE `standards`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_standards_water_test` (`water_type_id`,`test_id`),
  ADD KEY `idx_standards_test` (`test_id`);

--
-- Indexes for table `tests`
--
ALTER TABLE `tests`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_users_email` (`email`),
  ADD KEY `idx_users_role` (`role_id`);

--
-- Indexes for table `water_types`
--
ALTER TABLE `water_types`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_water_types_sample_type` (`sample_type_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `chemicals`
--
ALTER TABLE `chemicals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chemical_consumption`
--
ALTER TABLE `chemical_consumption`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `samples`
--
ALTER TABLE `samples`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `standards`
--
ALTER TABLE `standards`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=64;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
