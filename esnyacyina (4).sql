-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 01, 2026 at 12:57 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `esnyacyina`
--

-- --------------------------------------------------------

--
-- Table structure for table `accountants`
--

CREATE TABLE `accountants` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT 'default.png',
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `accountants`
--

INSERT INTO `accountants` (`id`, `username`, `password`, `full_name`, `email`, `phone`, `profile_image`, `status`, `created_at`, `updated_at`) VALUES
(5, 'isaac', '$2y$10$6/KlMIKubNn.pcMrAoRgf.iEPwh9cDCrcpHl7qjtjd76WDbU/0m1y', 'isaac', 'isaaac@gmail.com', '0798802971', '6a8ec4cda7e57.jpg', 'active', '2026-08-26 10:49:50', '2026-08-31 20:02:00');

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `deputies`
--

CREATE TABLE `deputies` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `category_id` int(10) UNSIGNED DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `full_name`, `username`, `password`, `created_at`) VALUES
(1, 'NIYIKIZA Isaie', 'isaie', '$2y$10$FLiCdkoJClSWGMrNL953lOn8juBZ4NP0HjmcqropsME3Kik007xwi', '2026-08-09 11:42:40');

-- --------------------------------------------------------

--
-- Table structure for table `assessments`
--

CREATE TABLE `assessments` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `teacher` varchar(100) NOT NULL,
  `teacher_id` int(11) NOT NULL DEFAULT 0,
  `access_code` varchar(10) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('draft','published') DEFAULT 'draft',
  `published_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assessments`
--

INSERT INTO `assessments` (`id`, `name`, `teacher`, `teacher_id`, `access_code`, `created_at`, `status`, `published_at`) VALUES
(11, 'history assesment', 'kim', 8, '7C10D525', '2026-08-31 20:12:23', 'draft', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `broadcast_chats`
--

CREATE TABLE `broadcast_chats` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `sender_name` varchar(100) NOT NULL,
  `sender_role` varchar(20) NOT NULL,
  `reply_to_id` int(11) DEFAULT NULL,
  `message` text NOT NULL,
  `media_url` varchar(255) DEFAULT NULL,
  `media_type` enum('text','image','video','audio') DEFAULT 'text',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `broadcast_chats`
--

INSERT INTO `broadcast_chats` (`id`, `sender_id`, `sender_name`, `sender_role`, `reply_to_id`, `message`, `media_url`, `media_type`, `created_at`) VALUES
(11, 1, 'NIYIKIZA Isaie', 'admin', NULL, 'hello', NULL, 'text', '2026-08-30 10:19:18'),
(14, 7, 'sally', 'teacher', NULL, 'we are going to make new program here at school', NULL, 'text', '2026-08-30 10:27:37'),
(15, 1, 'NIYIKIZA Isaie', 'admin', 14, 'which one', NULL, 'text', '2026-08-30 10:27:48'),
(17, 1, 'NIYIKIZA Isaie', 'admin', NULL, 'hi', NULL, 'text', '2026-08-30 10:32:16'),
(18, 7, 'sally', 'teacher', NULL, 'helllo every one iwant to inform you that  at  12/12/2026 we have metting', NULL, 'text', '2026-08-30 10:32:56'),
(20, 7, 'sally', 'teacher', NULL, 'every ine get inside', NULL, 'text', '2026-08-30 10:49:11'),
(25, 7, 'sally', 'teacher', NULL, 'gelo', NULL, 'text', '2026-08-30 10:49:54'),
(26, 7, 'sally', 'teacher', NULL, 'hiii', NULL, 'text', '2026-08-30 10:50:02'),
(27, 7, 'sally', 'teacher', NULL, 'hi', NULL, 'text', '2026-08-30 10:54:37'),
(28, 7, 'sally', 'teacher', NULL, 'evey one can submit the message to my account', NULL, 'text', '2026-08-30 10:57:49'),
(29, 7, 'sally', 'teacher', NULL, 'so submiting the message', NULL, 'text', '2026-08-30 11:00:25'),
(30, 7, 'sally', 'teacher', NULL, 'every one get message', NULL, 'text', '2026-08-30 11:03:24'),
(31, 7, 'sally', 'teacher', NULL, 'happy', NULL, 'text', '2026-08-30 11:07:13'),
(32, 8, 'kim', 'teacher', NULL, 'hi every one please', NULL, 'text', '2026-08-30 11:09:58'),
(33, 8, 'kim', 'teacher', NULL, 'weee', NULL, 'text', '2026-08-30 11:14:31'),
(34, 7, 'sally', 'teacher', NULL, 'hhhhhhhhhhhhhhhhhhhh', NULL, 'text', '2026-08-30 11:16:12'),
(39, 1, 'NIYIKIZA Isaie', 'admin', NULL, 'hello  every one', NULL, 'text', '2026-08-30 11:24:28'),
(40, 26, 'keza', 'student', NULL, 'we want to mkae the good relation ship with this', NULL, 'text', '2026-08-31 20:24:47'),
(41, 26, 'keza', 'student', NULL, 'by using this system', NULL, 'text', '2026-08-31 20:24:50'),
(42, 8, 'kim', 'teacher', 41, 'ooooooooooo  it is good things and good idea', NULL, 'text', '2026-08-31 20:25:20');

-- --------------------------------------------------------

--
-- Table structure for table `cat_marks`
--

CREATE TABLE `cat_marks` (
  `id` int(11) NOT NULL,
  `category_name` varchar(255) DEFAULT NULL,
  `total_marks` float DEFAULT NULL,
  `class_id` int(11) DEFAULT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `year` varchar(20) DEFAULT NULL,
  `term` varchar(20) DEFAULT NULL,
  `teacher_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cat_marks`
--

INSERT INTO `cat_marks` (`id`, `category_name`, `total_marks`, `class_id`, `subject_id`, `year`, `term`, `teacher_id`, `created_at`) VALUES
(28, 'exam', 100, 7, 6, '2024-2025', '2024-2025 - Term 1', 7, '2026-08-30 17:58:30'),
(29, 'exam', 100, 7, 5, '2024-2025', '2024-2025 - Term 1', 7, '2026-08-30 18:00:14'),
(30, 'exam', 100, 7, 6, '2024-2025', '2024-2025 - Term 2', 7, '2026-08-30 18:03:28'),
(32, 'exam', 100, 7, 5, '2024-2025', '2024-2025 - Term 2', 7, '2026-08-30 18:05:53'),
(33, 'exam', 100, 7, 6, '2024-2025', '2024-2025 - Term 3', 7, '2026-08-30 18:07:12'),
(34, 'Quiz', 50, 7, 6, '2025-2026', '2025-2026 - Term 1', 7, '2026-09-01 08:41:14'),
(35, 'homework', 20, 7, 5, '2025-2026', '2025-2026 - Term 1', 7, '2026-09-01 08:41:39'),
(36, 'exam', 100, 7, 5, '2025-2026', '2025-2026 - Term 1', 7, '2026-09-01 08:43:26'),
(37, 'exam', 100, 7, 6, '2025-2026', '2025-2026 - Term 1', 7, '2026-09-01 08:43:53'),
(38, 'exam', 100, 7, 6, '2025-2026', '2025-2026 - Term 2', 7, '2026-09-01 08:45:19'),
(39, 'exam', 100, 7, 5, '2025-2026', '2025-2026 - Term 2', 7, '2026-09-01 08:46:03'),
(40, 'homework', 20, 7, 6, '2025-2026', '2025-2026 - Term 2', 7, '2026-09-01 08:46:55'),
(41, 'exercises', 10, 7, 5, '2025-2026', '2025-2026 - Term 2', 7, '2026-09-01 08:51:23'),
(46, 'exam', 80, 7, 6, '2025-2026', '2025-2026 - Term 3', 7, '2026-09-01 09:00:03'),
(47, 'exam', 100, 7, 5, '2025-2026', '2025-2026 - Term 3', 8, '2026-09-01 09:03:50');

-- --------------------------------------------------------

--
-- Table structure for table `chat_typing`
--

CREATE TABLE `chat_typing` (
  `user_id` int(11) NOT NULL,
  `user_name` varchar(100) DEFAULT NULL,
  `user_role` varchar(20) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `id` int(10) UNSIGNED NOT NULL,
  `class_name` varchar(100) NOT NULL,
  `category_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`id`, `class_name`, `category_id`, `created_at`) VALUES
(7, 'S1', 8, '2026-08-25 17:32:43'),
(10, 'S3', 8, '2026-08-27 12:50:17'),
(11, 'S2', 8, '2026-09-01 09:27:31');

-- --------------------------------------------------------

--
-- Table structure for table `class_categories`
--

CREATE TABLE `class_categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `class_categories`
--

INSERT INTO `class_categories` (`id`, `category_name`, `created_at`) VALUES
(8, 'O LEVEL', '2026-08-25 17:32:35');

-- --------------------------------------------------------

--
-- Table structure for table `class_students`
--

CREATE TABLE `class_students` (
  `id` int(10) UNSIGNED NOT NULL,
  `class_id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `class_subjects`
--

CREATE TABLE `class_subjects` (
  `id` int(10) UNSIGNED NOT NULL,
  `class_id` int(10) UNSIGNED NOT NULL,
  `subject_id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `discipline_row`
--

CREATE TABLE `discipline_row` (
  `id` int(11) NOT NULL,
  `law_category_id` int(11) NOT NULL,
  `discipline_row` varchar(255) NOT NULL,
  `discipline_marks` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `discipline_row`
--

INSERT INTO `discipline_row` (`id`, `law_category_id`, `discipline_row`, `discipline_marks`, `created_at`) VALUES
(2, 2, 'her at school every one herei nthe school every onecan just use the engish  languages', 2, '2026-08-30 08:16:46'),
(3, 2, 'her at school every one herei nthe school every onecan just use the engish  languages', 2, '2026-08-30 08:20:49'),
(11, 1, 'every one can obey anather here at school', 2, '2026-08-30 08:52:12');

-- --------------------------------------------------------

--
-- Table structure for table `law_category`
--

CREATE TABLE `law_category` (
  `id` int(11) NOT NULL,
  `row_category` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `law_category`
--

INSERT INTO `law_category` (`id`, `row_category`, `created_at`) VALUES
(1, 'RELATIONSHIP LOWS', '2026-08-30 08:11:49'),
(2, 'languages', '2026-08-30 08:16:07');

-- --------------------------------------------------------

--
-- Table structure for table `marks_categories`
--

CREATE TABLE `marks_categories` (
  `id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `total_marks` decimal(10,2) NOT NULL DEFAULT 0.00,
  `class_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `academic_year` varchar(20) DEFAULT NULL,
  `term` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `marks_categories`
--

INSERT INTO `marks_categories` (`id`, `category_name`, `total_marks`, `class_id`, `subject_id`, `teacher_id`, `academic_year`, `term`, `created_at`) VALUES
(49, 'exam', 100.00, 7, 5, 8, '2020-2021,', 'term 2', '2026-08-27 18:31:25');

-- --------------------------------------------------------

--
-- Table structure for table `marks_entries`
--

CREATE TABLE `marks_entries` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `marks` decimal(5,2) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `user_type` enum('student','teacher') NOT NULL,
  `sender_id` int(11) DEFAULT NULL,
  `sender_type` varchar(30) DEFAULT NULL,
  `transaction_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `user_type`, `sender_id`, `sender_type`, `transaction_id`, `title`, `message`, `is_read`, `created_at`) VALUES
(138, 12, 'student', NULL, NULL, 15, 'Transaction Update', 'Updated transaction status: $0.00 out of $100,000.00 paid for \"school fees\".', 0, '2026-08-26 18:53:12'),
(140, 12, 'student', NULL, NULL, 15, 'Transaction Update', 'Updated transaction status: $0.00 out of $100,000.00 paid for \"school fees\".', 0, '2026-08-26 18:53:23'),
(142, 12, 'student', NULL, NULL, 15, 'Transaction Update', 'Updated transaction status: $100.00 out of $100,000.00 paid for \"school fees\".', 0, '2026-08-26 19:43:30'),
(144, 12, 'student', NULL, NULL, 15, 'Transaction Update', 'Updated transaction status: $1,000.00 out of $100,000.00 paid for \"school fees\".', 0, '2026-08-26 19:43:50'),
(146, 12, 'student', NULL, NULL, 16, 'New Transaction Assigned', 'A new transaction \"salary\" was created for you. You need to pay $20,000.00.', 0, '2026-08-26 19:48:46'),
(148, 12, 'student', NULL, NULL, 16, 'Transaction Update', 'Updated transaction status: $0.00 out of $20,000.00 paid for \"salary\".', 0, '2026-08-26 19:49:01'),
(150, 15, 'student', NULL, NULL, 17, 'New Transaction Assigned', 'A new transaction \"FATE\" was created for you. You need to pay $10.00.', 0, '2026-08-27 13:54:12'),
(151, 16, 'student', NULL, NULL, 17, 'New Transaction Assigned', 'A new transaction \"FATE\" was created for you. You need to pay $10.00.', 0, '2026-08-27 13:54:12'),
(152, 15, 'student', NULL, NULL, 17, 'Transaction Update', 'Updated transaction status: $0.00 out of $10.00 paid for \"FATE\".', 0, '2026-08-27 13:54:28'),
(153, 16, 'student', NULL, NULL, 17, 'Transaction Update', 'Updated transaction status: $10.00 out of $10.00 paid for \"FATE\".', 0, '2026-08-27 13:54:28'),
(154, 15, 'student', NULL, NULL, 17, 'Transaction Update', 'Updated transaction status: $10.00 out of $10.00 paid for \"FATE\".', 0, '2026-08-27 13:54:43'),
(155, 16, 'student', NULL, NULL, 17, 'Transaction Update', 'Updated transaction status: $9.00 out of $10.00 paid for \"FATE\".', 0, '2026-08-27 13:54:43'),
(156, 22, 'student', NULL, NULL, 18, 'New Transaction Assigned', 'A new transaction \"FATE\" was created for you. You need to pay $10,000.00.', 0, '2026-08-31 20:03:10'),
(157, 23, 'student', NULL, NULL, 18, 'New Transaction Assigned', 'A new transaction \"FATE\" was created for you. You need to pay $10,000.00.', 0, '2026-08-31 20:03:11'),
(158, 24, 'student', NULL, NULL, 18, 'New Transaction Assigned', 'A new transaction \"FATE\" was created for you. You need to pay $10,000.00.', 0, '2026-08-31 20:03:11'),
(159, 25, 'student', NULL, NULL, 18, 'New Transaction Assigned', 'A new transaction \"FATE\" was created for you. You need to pay $10,000.00.', 0, '2026-08-31 20:03:11'),
(162, 22, 'student', NULL, NULL, 18, 'Transaction Update', 'Updated transaction status: $0.00 out of $10,000.00 paid for \"FATE\".', 0, '2026-08-31 20:05:24'),
(163, 23, 'student', NULL, NULL, 18, 'Transaction Update', 'Updated transaction status: $0.00 out of $10,000.00 paid for \"FATE\".', 0, '2026-08-31 20:05:25'),
(164, 24, 'student', NULL, NULL, 18, 'Transaction Update', 'Updated transaction status: $0.00 out of $10,000.00 paid for \"FATE\".', 0, '2026-08-31 20:05:25'),
(165, 25, 'student', NULL, NULL, 18, 'Transaction Update', 'Updated transaction status: $0.00 out of $10,000.00 paid for \"FATE\".', 0, '2026-08-31 20:05:25'),
(168, 22, 'student', NULL, NULL, 18, 'Transaction Update', 'Updated transaction status: $0.00 out of $10,000.00 paid for \"FATE\".', 0, '2026-08-31 20:05:36'),
(169, 23, 'student', NULL, NULL, 18, 'Transaction Update', 'Updated transaction status: $0.00 out of $10,000.00 paid for \"FATE\".', 0, '2026-08-31 20:05:36'),
(170, 24, 'student', NULL, NULL, 18, 'Transaction Update', 'Updated transaction status: $0.00 out of $10,000.00 paid for \"FATE\".', 0, '2026-08-31 20:05:36'),
(171, 25, 'student', NULL, NULL, 18, 'Transaction Update', 'Updated transaction status: $0.00 out of $10,000.00 paid for \"FATE\".', 0, '2026-08-31 20:05:36'),
(174, 8, 'teacher', NULL, NULL, 19, 'New Transaction Assigned', 'A new transaction \"salary_janurualy\" was created for you. You need to receive $10.00.', 1, '2026-08-31 20:09:16'),
(175, 7, 'teacher', NULL, NULL, 19, 'New Transaction Assigned', 'A new transaction \"salary_janurualy\" was created for you. You need to receive $10.00.', 0, '2026-08-31 20:09:16'),
(176, 8, 'teacher', NULL, NULL, 19, 'Transaction Update', 'Updated transaction status: $5.00 out of $10.00 received for \"salary_janurualy\".', 1, '2026-08-31 20:09:51'),
(177, 7, 'teacher', NULL, NULL, 19, 'Transaction Update', 'Updated transaction status: $0.00 out of $10.00 received for \"salary_janurualy\".', 0, '2026-08-31 20:09:51');

-- --------------------------------------------------------

--
-- Table structure for table `parents`
--

CREATE TABLE `parents` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `full_name` varchar(150) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `parents`
--

INSERT INTO `parents` (`id`, `username`, `password`, `student_id`, `full_name`, `email`, `phone`, `profile_image`, `status`, `created_at`, `updated_at`) VALUES
(8, 'sally', '$2y$10$F6gsWeNvGljra.oGgS.xnO61nftPVjTdCyuEdwaie4qfBhM8/DMDK', 22, NULL, NULL, NULL, NULL, 'active', '2026-08-30 16:50:56', '2026-08-30 16:50:56'),
(9, 'isaie', '$2y$10$62akAEBq.PIO7g/RqO1NIuEWr7JkNHK/E9sn2dH7TTeOkLpkVVnU2', 27, NULL, NULL, NULL, NULL, 'active', '2026-08-31 19:49:53', '2026-08-31 19:49:53');

-- --------------------------------------------------------

--
-- Table structure for table `questions`
--

CREATE TABLE `questions` (
  `id` int(11) NOT NULL,
  `assessment_id` int(11) NOT NULL,
  `question_text` text NOT NULL,
  `option_a` varchar(255) DEFAULT NULL,
  `option_b` varchar(255) DEFAULT NULL,
  `option_c` varchar(255) DEFAULT NULL,
  `option_d` varchar(255) DEFAULT NULL,
  `option_e` varchar(255) DEFAULT NULL,
  `option_f` varchar(255) DEFAULT NULL,
  `correct_answers` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`correct_answers`)),
  `correct_answer` tinyint(4) NOT NULL,
  `time_limit` int(11) DEFAULT 30
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `questions`
--

INSERT INTO `questions` (`id`, `assessment_id`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `option_e`, `option_f`, `correct_answers`, `correct_answer`, `time_limit`) VALUES
(26, 11, 'Who is presedent of rwanda', 'kagame poul', 'kg', 'kimana', 'emmy', '', '', '[\"0\"]', 0, 100),
(27, 11, 'which  true answer for the all number of district we found in rwanda', '30', '20', '10', '25', '', '', '[\"0\"]', 0, 100),
(28, 11, 'which is number of the province we found inrwanda', '5', '4', '6', '2', '', '', '[\"0\"]', 0, 100);

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(10) UNSIGNED NOT NULL,
  `student_name` varchar(150) NOT NULL,
  `dob` date NOT NULL,
  `father_name` varchar(150) DEFAULT NULL,
  `mother_name` varchar(150) DEFAULT NULL,
  `class_id` int(10) UNSIGNED NOT NULL,
  `gender` varchar(20) NOT NULL,
  `parent_phone` varchar(30) NOT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `student_code` varchar(100) NOT NULL,
  `username` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `student_name`, `dob`, `father_name`, `mother_name`, `class_id`, `gender`, `parent_phone`, `photo`, `student_code`, `username`, `created_at`) VALUES
(22, 'sally', '2026-08-30', 'kimana', 'koko', 11, 'Male', '1000', 'uploads/students/student_1788079249_f06ffb2a.jpeg', 'NYCYN001', 'sally', '2026-08-30 08:40:49'),
(23, 'kim', '2026-08-30', 'kkimana', 'kkimana', 11, 'Female', '1928374', 'uploads/students/student_1788112759_cba126d7.jpeg', 'NYCYN002', 'kim', '2026-08-30 17:59:19'),
(24, 'UMUHOZA Angel', '2026-08-31', 'kimana', 'koko', 11, 'Male', '0729898989', 'uploads/students/student_1788205403_9e1eee8f.jpeg', 'NYCYN003', 'angel', '2026-08-31 19:43:23'),
(25, 'kimana', '2026-08-31', 'kimana', 'koko', 10, 'Male', '0729898989', 'uploads/students/student_1788205436_59f7f5a5.jpg', 'NYCYN004', 'kimana', '2026-08-31 19:43:56'),
(26, 'keza', '2026-08-31', 'kimana', 'koko', 10, 'Male', '1000', 'uploads/students/student_1788205511_d161cd90.jpeg', 'NYCYN005', 'keza', '2026-08-31 19:45:11'),
(27, 'isaie', '2026-08-31', 'kimana', 'koko', 10, 'Female', '1000', 'uploads/students/student_1788205545_41019f3d.jpeg', 'NYCYN006', 'isaie', '2026-08-31 19:45:45');

-- --------------------------------------------------------

--
-- Table structure for table `student_answers`
--

CREATE TABLE `student_answers` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `assessment_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `selected_option` int(11) NOT NULL,
  `is_correct` tinyint(1) DEFAULT 0,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_answers`
--

INSERT INTO `student_answers` (`id`, `student_id`, `assessment_id`, `question_id`, `selected_option`, `is_correct`, `submitted_at`) VALUES
(17, 27, 11, 26, -1, 0, '2026-08-31 20:18:18'),
(18, 27, 11, 27, -1, 0, '2026-08-31 20:18:18'),
(19, 27, 11, 28, -1, 0, '2026-08-31 20:18:18'),
(20, 26, 11, 26, -1, 0, '2026-08-31 20:22:37'),
(21, 26, 11, 27, -1, 0, '2026-08-31 20:22:37'),
(22, 26, 11, 28, -1, 0, '2026-08-31 20:22:37');

-- --------------------------------------------------------

--
-- Table structure for table `student_results`
--

CREATE TABLE `student_results` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `assessment_id` int(11) NOT NULL,
  `total_questions` int(11) DEFAULT 0,
  `correct_answers` int(11) DEFAULT 0,
  `score_percentage` int(11) DEFAULT 0,
  `completed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_results`
--

INSERT INTO `student_results` (`id`, `student_id`, `assessment_id`, `total_questions`, `correct_answers`, `score_percentage`, `completed_at`) VALUES
(25, 27, 11, 15, 0, 0, '2026-08-31 20:18:18'),
(26, 26, 11, 15, 0, 0, '2026-08-31 20:22:37');

-- --------------------------------------------------------

--
-- Table structure for table `student_sessions`
--

CREATE TABLE `student_sessions` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `assessment_id` int(11) NOT NULL,
  `access_code` varchar(10) NOT NULL,
  `status` enum('active','in_progress','completed','abandoned') DEFAULT 'active',
  `started_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_activity` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_sessions`
--

INSERT INTO `student_sessions` (`id`, `student_id`, `assessment_id`, `access_code`, `status`, `started_at`, `last_activity`, `completed_at`, `ip_address`, `user_agent`) VALUES
(26, 10, 10, '05916613', 'completed', '2026-08-25 13:29:19', '2026-08-25 13:29:33', '2026-08-25 13:29:33', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:154.0) Gecko/20100101 Firefox/154.0'),
(27, 27, 11, '7C10D525', 'completed', '2026-08-31 20:18:01', '2026-08-31 20:18:18', '2026-08-31 20:18:18', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36'),
(28, 26, 11, '7C10D525', 'completed', '2026-08-31 20:22:27', '2026-08-31 20:22:37', '2026-08-31 20:22:37', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0');

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `id` int(10) UNSIGNED NOT NULL,
  `subject_name` varchar(150) NOT NULL,
  `subject_code` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`id`, `subject_name`, `subject_code`, `description`, `created_at`) VALUES
(5, 'chemistry', 'chem001', 'help  leaner to study about chemicals', '2026-08-25 17:38:23'),
(6, 'BIOLOGY', 'bol002', 'Help student to study about  Bio organisms', '2026-08-25 17:38:57');

-- --------------------------------------------------------

--
-- Table structure for table `subject_teachers`
--

CREATE TABLE `subject_teachers` (
  `id` int(10) UNSIGNED NOT NULL,
  `subject_id` int(10) UNSIGNED NOT NULL,
  `teacher_id` int(10) UNSIGNED NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `schedule` varchar(255) DEFAULT NULL,
  `classroom` varchar(100) DEFAULT NULL,
  `semester` varchar(50) DEFAULT NULL,
  `academic_year` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subject_teacher_assignments`
--

CREATE TABLE `subject_teacher_assignments` (
  `id` int(10) UNSIGNED NOT NULL,
  `subject_id` int(10) UNSIGNED NOT NULL,
  `teacher_id` int(10) UNSIGNED NOT NULL,
  `assigned_by` int(10) UNSIGNED DEFAULT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subject_teacher_assignments`
--

INSERT INTO `subject_teacher_assignments` (`id`, `subject_id`, `teacher_id`, `assigned_by`, `assigned_at`, `is_active`) VALUES
(15, 6, 7, 1, '2026-08-25 17:50:12', 1),
(16, 5, 8, 1, '2026-08-25 17:59:23', 1),
(17, 5, 7, 1, '2026-08-30 07:33:04', 1);

-- --------------------------------------------------------

--
-- Table structure for table `teachers`
--

CREATE TABLE `teachers` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `teachers`
--

INSERT INTO `teachers` (`id`, `full_name`, `username`, `password`, `profile_image`, `created_at`) VALUES
(7, 'sally', 'sally', '$2y$10$aNnyJEJDvw97x8Vh.hFUbO3ZRocP6KJnfXiec6bHuG0ySGlthVL5q', 'uploads/teacher_profile/39836f529fc6b695353a7d422c63eee2.jpg', '2026-08-25 17:37:24'),
(8, 'kim', 'kim', '$2y$10$/pU8yGVsHY/YO6rERhtQ0.8mtd7c7WO3iAX7.K/Nn979g01iiSvtC', 'uploads/teacher_profile/b2b94b1947cfa2aed6d405f64d5002f7.jpg', '2026-08-25 17:37:47');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `transaction_name` varchar(255) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `transaction_type` enum('in','out') NOT NULL,
  `related_to` enum('student','teacher') NOT NULL,
  `related_id` int(11) NOT NULL,
  `class_id` int(11) DEFAULT NULL,
  `all_classes` tinyint(1) DEFAULT 0,
  `created_by` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `transaction_name`, `total_amount`, `transaction_type`, `related_to`, `related_id`, `class_id`, `all_classes`, `created_by`, `created_at`, `updated_at`) VALUES
(15, 'school fees', 100000.00, 'in', 'student', 0, NULL, 1, 5, '2026-08-26 12:52:53', NULL),
(16, 'salary', 20000.00, 'in', 'student', 0, NULL, 1, 5, '2026-08-26 21:48:46', NULL),
(17, 'FATE', 10.00, 'in', 'student', 0, 10, 0, 5, '2026-08-27 15:54:12', NULL),
(18, 'FATE', 10000.00, 'in', 'student', 0, NULL, 1, 5, '2026-08-31 22:03:10', NULL),
(19, 'salary_janurualy', 10.00, 'out', 'teacher', 0, NULL, 0, 5, '2026-08-31 22:09:15', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `transaction_assignees`
--

CREATE TABLE `transaction_assignees` (
  `id` int(11) NOT NULL,
  `transaction_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `user_type` enum('student','teacher') NOT NULL,
  `amount_settled` decimal(12,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transaction_assignees`
--

INSERT INTO `transaction_assignees` (`id`, `transaction_id`, `user_id`, `user_type`, `amount_settled`) VALUES
(32, 15, 12, 'student', 1000.00),
(33, 15, 13, 'student', 100000.00),
(34, 16, 12, 'student', 0.00),
(35, 16, 13, 'student', 900.00),
(36, 17, 15, 'student', 10.00),
(37, 17, 16, 'student', 9.00),
(38, 18, 22, 'student', 0.00),
(39, 18, 23, 'student', 0.00),
(40, 18, 24, 'student', 0.00),
(41, 18, 25, 'student', 0.00),
(42, 18, 26, 'student', 0.00),
(43, 18, 27, 'student', 5000.00),
(44, 19, 8, 'teacher', 5.00),
(45, 19, 7, 'teacher', 0.00);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `accountants`
--
ALTER TABLE `accountants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_admin_username` (`username`);

--
-- Indexes for table `deputies`
--
ALTER TABLE `deputies`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_deputy_username` (`username`);

--
-- Indexes for table `assessments`
--
ALTER TABLE `assessments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `broadcast_chats`
--
ALTER TABLE `broadcast_chats`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `cat_marks`
--
ALTER TABLE `cat_marks`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `chat_typing`
--
ALTER TABLE `chat_typing`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_classes_category` (`category_id`);

--
-- Indexes for table `class_categories`
--
ALTER TABLE `class_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_category_name` (`category_name`);

--
-- Indexes for table `class_students`
--
ALTER TABLE `class_students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_class_student` (`class_id`,`student_id`),
  ADD KEY `fk_clst_student` (`student_id`);

--
-- Indexes for table `class_subjects`
--
ALTER TABLE `class_subjects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_class_subject` (`class_id`,`subject_id`),
  ADD KEY `fk_cs_subject` (`subject_id`);

--
-- Indexes for table `discipline_row`
--
ALTER TABLE `discipline_row`
  ADD PRIMARY KEY (`id`),
  ADD KEY `law_category_id` (`law_category_id`);

--
-- Indexes for table `law_category`
--
ALTER TABLE `law_category`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `marks_categories`
--
ALTER TABLE `marks_categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_teacher` (`teacher_id`),
  ADD KEY `idx_class` (`class_id`),
  ADD KEY `idx_subject` (`subject_id`),
  ADD KEY `idx_class_subject` (`class_id`,`subject_id`);

--
-- Indexes for table `marks_entries`
--
ALTER TABLE `marks_entries`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_student_category` (`student_id`,`category_id`),
  ADD KEY `idx_student_id` (`student_id`),
  ADD KEY `idx_category_id` (`category_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `parents`
--
ALTER TABLE `parents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_username` (`username`),
  ADD KEY `idx_student_id` (`student_id`);

--
-- Indexes for table `questions`
--
ALTER TABLE `questions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `assessment_id` (`assessment_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_student_code` (`student_code`),
  ADD UNIQUE KEY `uq_student_username` (`username`),
  ADD KEY `idx_students_class` (`class_id`);

--
-- Indexes for table `student_answers`
--
ALTER TABLE `student_answers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `student_results`
--
ALTER TABLE `student_results`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_result` (`student_id`,`assessment_id`);

--
-- Indexes for table `student_sessions`
--
ALTER TABLE `student_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_code` (`access_code`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_subject_code` (`subject_code`);

--
-- Indexes for table `subject_teachers`
--
ALTER TABLE `subject_teachers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_subject_teachers` (`subject_id`,`teacher_id`),
  ADD KEY `fk_st_teacher` (`teacher_id`);

--
-- Indexes for table `subject_teacher_assignments`
--
ALTER TABLE `subject_teacher_assignments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_subject_teacher_assignment` (`subject_id`,`teacher_id`),
  ADD KEY `idx_sta_teacher` (`teacher_id`),
  ADD KEY `idx_sta_admin` (`assigned_by`);

--
-- Indexes for table `teachers`
--
ALTER TABLE `teachers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_teacher_username` (`username`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `related_id` (`related_id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `transaction_assignees`
--
ALTER TABLE `transaction_assignees`
  ADD PRIMARY KEY (`id`),
  ADD KEY `transaction_id` (`transaction_id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `accountants`
--
ALTER TABLE `accountants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `deputies`
--
ALTER TABLE `deputies`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `assessments`
--
ALTER TABLE `assessments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `broadcast_chats`
--
ALTER TABLE `broadcast_chats`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT for table `cat_marks`
--
ALTER TABLE `cat_marks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `classes`
--
ALTER TABLE `classes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `class_categories`
--
ALTER TABLE `class_categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `class_students`
--
ALTER TABLE `class_students`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `class_subjects`
--
ALTER TABLE `class_subjects`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `discipline_row`
--
ALTER TABLE `discipline_row`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `law_category`
--
ALTER TABLE `law_category`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `marks_categories`
--
ALTER TABLE `marks_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;

--
-- AUTO_INCREMENT for table `marks_entries`
--
ALTER TABLE `marks_entries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=178;

--
-- AUTO_INCREMENT for table `parents`
--
ALTER TABLE `parents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `questions`
--
ALTER TABLE `questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `student_answers`
--
ALTER TABLE `student_answers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `student_results`
--
ALTER TABLE `student_results`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `student_sessions`
--
ALTER TABLE `student_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `subject_teachers`
--
ALTER TABLE `subject_teachers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subject_teacher_assignments`
--
ALTER TABLE `subject_teacher_assignments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `teachers`
--
ALTER TABLE `teachers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `transaction_assignees`
--
ALTER TABLE `transaction_assignees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `classes`
--
ALTER TABLE `classes`
  ADD CONSTRAINT `fk_classes_category` FOREIGN KEY (`category_id`) REFERENCES `class_categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `class_students`
--
ALTER TABLE `class_students`
  ADD CONSTRAINT `fk_clst_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_clst_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `class_subjects`
--
ALTER TABLE `class_subjects`
  ADD CONSTRAINT `fk_cs_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cs_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `discipline_row`
--
ALTER TABLE `discipline_row`
  ADD CONSTRAINT `discipline_row_ibfk_1` FOREIGN KEY (`law_category_id`) REFERENCES `law_category` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `questions`
--
ALTER TABLE `questions`
  ADD CONSTRAINT `questions_ibfk_1` FOREIGN KEY (`assessment_id`) REFERENCES `assessments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `fk_students_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `subject_teachers`
--
ALTER TABLE `subject_teachers`
  ADD CONSTRAINT `fk_st_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_st_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `subject_teacher_assignments`
--
ALTER TABLE `subject_teacher_assignments`
  ADD CONSTRAINT `fk_sta_admin` FOREIGN KEY (`assigned_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sta_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sta_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
