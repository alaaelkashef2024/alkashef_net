-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 20, 2025 at 02:18 PM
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
-- Database: `alkashef_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_menu`
--

CREATE TABLE `admin_menu` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `url` varchar(255) NOT NULL,
  `icon` varchar(50) DEFAULT 'fa-circle',
  `parent_id` int(11) DEFAULT 0,
  `sort_order` float DEFAULT 0,
  `status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_menu`
--

INSERT INTO `admin_menu` (`id`, `title`, `url`, `icon`, `parent_id`, `sort_order`, `status`, `created_at`) VALUES
(1, 'الرسائل', 'messages.php', 'fa-envelope', 0, 7, 1, '2025-08-20 11:00:12'),
(2, 'إدارة الرسائل', 'manage_messages.php', 'fa-envelope-open-text', 0, 7.5, 1, '2025-08-20 11:00:12'),
(3, 'الإشعارات', 'notifications.php', 'fa-bell', 0, 8, 1, '2025-08-20 11:00:12');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) UNSIGNED NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `parent_id` int(11) UNSIGNED DEFAULT NULL,
  `content_type_id` int(11) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`, `parent_id`, `content_type_id`, `created_at`, `updated_at`) VALUES
(1, 'برامج فيروسات', NULL, NULL, 4, '2025-08-19 10:56:19', '2025-08-19 10:56:19'),
(2, 'برامج صيانه 2025', NULL, NULL, 4, '2025-08-19 10:59:21', '2025-08-20 11:18:57'),
(3, 'مشغلات', NULL, NULL, 4, '2025-08-19 11:13:52', '2025-08-19 12:41:58'),
(4, 'مسلسلات عربي', NULL, NULL, 10, '2025-08-19 13:24:33', '2025-08-19 13:24:33'),
(5, 'مسلسلات هندي', NULL, NULL, 10, '2025-08-19 13:24:47', '2025-08-19 13:24:47');

-- --------------------------------------------------------

--
-- Table structure for table `comments`
--

CREATE TABLE `comments` (
  `id` int(11) UNSIGNED NOT NULL,
  `content_id` int(11) UNSIGNED NOT NULL,
  `user_id` int(11) UNSIGNED NOT NULL,
  `comment` text NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `comments`
--

INSERT INTO `comments` (`id`, `content_id`, `user_id`, `comment`, `status`, `created_at`, `updated_at`) VALUES
(3, 3, 3, 'rere', 0, '2025-08-19 14:04:32', '2025-08-19 14:04:32'),
(4, 3, 3, 'erer', 1, '2025-08-19 14:04:46', '2025-08-19 14:06:45'),
(5, 4, 1, 'ي', 1, '2025-08-19 14:32:46', '2025-08-19 14:32:46');

-- --------------------------------------------------------

--
-- Table structure for table `content`
--

CREATE TABLE `content` (
  `id` int(11) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `content_type_id` int(11) UNSIGNED NOT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `thumbnail` varchar(255) DEFAULT NULL,
  `user_id` int(11) UNSIGNED NOT NULL,
  `views` int(11) UNSIGNED DEFAULT 0,
  `downloads` int(11) UNSIGNED DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `content`
--

INSERT INTO `content` (`id`, `title`, `description`, `content_type_id`, `file_name`, `thumbnail`, `user_id`, `views`, `downloads`, `status`, `created_at`, `updated_at`) VALUES
(2, 'capcut', 'برنامج التعديل علي الفيديو', 4, '68a4719296e33.apk', '68a4719291e1c.jpg', 1, 3, 1, 1, '2025-08-19 12:44:02', '2025-08-19 13:20:05'),
(3, 'video show', 'برنامج خطير', 4, '68a471f04bcd7.pdf', '68a471f049fc4.jpeg', 1, 11, 6, 1, '2025-08-19 12:45:36', '2025-08-19 14:04:46'),
(4, 'رد قلبي', 'قصه المسلسل hgjj  ijfivf ifvf vfivf vfvfi fivn v jn\\r\\nحجم المسلسل (320 m)\\r\\nهدد الحلقات (30)', 10, '68a47b927639c.mp4', '68a47b927138f.jpeg', 1, 11, 2, 1, '2025-08-19 13:26:42', '2025-08-19 14:34:12');

-- --------------------------------------------------------

--
-- Table structure for table `content_categories`
--

CREATE TABLE `content_categories` (
  `id` int(11) UNSIGNED NOT NULL,
  `content_id` int(11) UNSIGNED NOT NULL,
  `category_id` int(11) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `content_categories`
--

INSERT INTO `content_categories` (`id`, `content_id`, `category_id`, `created_at`) VALUES
(1, 2, 3, '2025-08-19 12:44:02'),
(2, 3, 3, '2025-08-19 12:45:36'),
(3, 4, 4, '2025-08-19 13:26:42');

-- --------------------------------------------------------

--
-- Table structure for table `content_types`
--

CREATE TABLE `content_types` (
  `id` int(11) UNSIGNED NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` varchar(255) NOT NULL,
  `folder_name` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `icon` varchar(50) DEFAULT 'fa-folder',
  `sort_order` int(11) DEFAULT 0,
  `status` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `content_types`
--

INSERT INTO `content_types` (`id`, `name`, `description`, `folder_name`, `created_at`, `icon`, `sort_order`, `status`) VALUES
(1, 'أفلام', 'محتوى الأفلام', 'movies', '2025-08-19 10:38:22', 'fa-folder', 0, 1),
(2, 'أغاني', 'محتوى الأغاني', 'music', '2025-08-19 10:38:22', 'fa-folder', 0, 1),
(3, 'برامج كمبيوتر', 'برامج الكمبيوتر', 'software', '2025-08-19 10:38:22', 'fa-folder', 0, 1),
(4, 'تطبيقات موبايل', 'تطبيقات الهاتف المحمول', 'mobile_apps', '2025-08-19 10:38:22', 'fa-folder', 0, 1),
(5, 'إسلاميات', 'محتوى إسلامي', 'islamic', '2025-08-19 10:38:22', 'fa-folder', 0, 1),
(6, 'ألعاب', 'ألعاب إلكترونية', 'games', '2025-08-19 10:38:22', 'fa-folder', 0, 1),
(7, 'مقالات', 'مقالات متنوعة', 'articles', '2025-08-19 10:38:22', 'fa-folder', 0, 1),
(9, 'برامج', 'كل برامج الكمبيوتر تجدها هنا في الموقع وبشكل مستمر مع التحديث دائما', 'pro', '2025-08-19 12:21:53', 'fa-folder', 9, 1),
(10, 'مسلسلات', 'كل المسلسلات', 'mosalsalat', '2025-08-19 13:23:53', 'fa-folder', 0, 1);

-- --------------------------------------------------------

--
-- Table structure for table `global_notifications`
--

CREATE TABLE `global_notifications` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `type` varchar(50) NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` int(11) NOT NULL,
  `permission_key` varchar(100) NOT NULL,
  `permission_name` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `permission_key`, `permission_name`, `created_at`) VALUES
(1, 'manage_messages', 'إدارة الرسائل', '2025-08-20 11:00:12'),
(2, 'send_notifications', 'إرسال الإشعارات', '2025-08-20 11:00:12'),
(3, 'send_messages', 'إرسال رسائل للمستخدمين', '2025-08-20 11:00:12');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) UNSIGNED NOT NULL,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text NOT NULL,
  `setting_description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_description`, `created_at`, `updated_at`) VALUES
(1, 'site_name', 'الكاشف نت', 'اسم الموقع', '2025-08-19 11:15:59', '2025-08-19 11:15:59'),
(2, 'site_description', 'موقع متخصص في تقديم محتوى متنوع من أفلام، أغاني، برامج، تطبيقات، إسلاميات، ألعاب ومقالات', 'وصف الموقع', '2025-08-19 11:15:59', '2025-08-19 11:15:59'),
(3, 'site_email', 'info@alkashef.net', 'البريد الإلكتروني للموقع', '2025-08-19 11:15:59', '2025-08-19 11:15:59'),
(4, 'site_phone', '+123456789', 'رقم هاتف الموقع', '2025-08-19 11:15:59', '2025-08-19 11:15:59'),
(5, 'site_address', '123 شارع الرئيسي، المدينة، البلد', 'عنوان الموقع', '2025-08-19 11:15:59', '2025-08-19 11:15:59'),
(6, 'facebook_url', 'https://facebook.com/', 'رابط صفحة الفيسبوك', '2025-08-19 11:15:59', '2025-08-19 11:15:59'),
(7, 'twitter_url', 'https://twitter.com/', 'رابط حساب تويتر', '2025-08-19 11:15:59', '2025-08-19 11:15:59'),
(8, 'instagram_url', 'https://instagram.com/', 'رابط حساب انستغرام', '2025-08-19 11:15:59', '2025-08-19 11:15:59'),
(9, 'youtube_url', 'https://youtube.com/', 'رابط قناة يوتيوب', '2025-08-19 11:15:59', '2025-08-19 11:15:59'),
(10, 'items_per_page', '10', 'عدد العناصر في الصفحة الواحدة', '2025-08-19 11:15:59', '2025-08-19 14:05:42'),
(11, 'allow_comments', '1', 'السماح بالتعليقات (0: لا، 1: نعم)', '2025-08-19 11:15:59', '2025-08-19 11:15:59'),
(12, 'auto_approve_comments', '0', 'الموافقة التلقائية على التعليقات (0: لا، 1: نعم)', '2025-08-19 11:15:59', '2025-08-19 14:04:20'),
(13, 'maintenance_mode', '0', 'وضع الصيانة (0: مفعل، 1: معطل)', '2025-08-19 11:15:59', '2025-08-20 12:15:35'),
(14, 'maintenance_message', 'الموقع قيد الصيانة حاليًا، يرجى المحاولة لاحقًا.', 'رسالة وضع الصيانة', '2025-08-19 11:15:59', '2025-08-19 11:15:59'),
(15, 'maintenance_end_date', '2025-08-21T04:00', NULL, '2025-08-20 11:29:47', '2025-08-20 11:31:17');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `user_type` tinyint(1) NOT NULL DEFAULT 3,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `email`, `full_name`, `user_type`, `status`, `created_at`, `updated_at`) VALUES
(1, 'admin', '$2y$10$W.3Q4wWUB71KglRTuD7tq.CSY9zxP9O0OXtgW5ueK4IiXeAHHefWi', 'admin@example.com', 'مدير النظام', 1, 1, '2025-08-19 10:38:22', '2025-08-19 10:38:22'),
(2, 'emad', '$2y$10$tr.B3HQUg0ZEzJLetHa0Bu3t2CEGYngHz725ZR5NvpocHse0wz5/u', 'emad2@gmail.com', 'عماد الكاشف', 2, 1, '2025-08-19 10:58:10', '2025-08-20 11:17:55'),
(3, 'alaa', '$2y$10$FgS7GRNai16kbgvBQ9wXK.5BovTDVbiGvnXHKSOp0ww5MkC/XeR4i', 'alaa@gmail.com', 'علاء الكاشف', 3, 1, '2025-08-19 11:02:05', '2025-08-19 13:59:35');

-- --------------------------------------------------------

--
-- Table structure for table `user_permissions`
--

CREATE TABLE `user_permissions` (
  `id` int(11) UNSIGNED NOT NULL,
  `user_id` int(11) UNSIGNED NOT NULL,
  `permission_name` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_permissions`
--

INSERT INTO `user_permissions` (`id`, `user_id`, `permission_name`, `created_at`) VALUES
(26, 2, 'user_view', '2025-08-20 12:15:55'),
(27, 2, 'user_disable', '2025-08-20 12:15:55');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_menu`
--
ALTER TABLE `admin_menu`
  ADD PRIMARY KEY (`id`),
  ADD KEY `parent_id` (`parent_id`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `parent_id` (`parent_id`),
  ADD KEY `content_type_id` (`content_type_id`);

--
-- Indexes for table `comments`
--
ALTER TABLE `comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `content_id` (`content_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `content`
--
ALTER TABLE `content`
  ADD PRIMARY KEY (`id`),
  ADD KEY `content_type_id` (`content_type_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `content_categories`
--
ALTER TABLE `content_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `content_category` (`content_id`,`category_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `content_types`
--
ALTER TABLE `content_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `global_notifications`
--
ALTER TABLE `global_notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `permission_key` (`permission_key`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_permissions`
--
ALTER TABLE `user_permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_permission` (`user_id`,`permission_name`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_menu`
--
ALTER TABLE `admin_menu`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `comments`
--
ALTER TABLE `comments`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `content`
--
ALTER TABLE `content`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `content_categories`
--
ALTER TABLE `content_categories`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `content_types`
--
ALTER TABLE `content_types`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `global_notifications`
--
ALTER TABLE `global_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `user_permissions`
--
ALTER TABLE `user_permissions`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `categories_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `categories_ibfk_2` FOREIGN KEY (`content_type_id`) REFERENCES `content_types` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `comments`
--
ALTER TABLE `comments`
  ADD CONSTRAINT `comments_ibfk_1` FOREIGN KEY (`content_id`) REFERENCES `content` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `content`
--
ALTER TABLE `content`
  ADD CONSTRAINT `content_ibfk_1` FOREIGN KEY (`content_type_id`) REFERENCES `content_types` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `content_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `content_categories`
--
ALTER TABLE `content_categories`
  ADD CONSTRAINT `content_categories_ibfk_1` FOREIGN KEY (`content_id`) REFERENCES `content` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `content_categories_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_permissions`
--
ALTER TABLE `user_permissions`
  ADD CONSTRAINT `user_permissions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
