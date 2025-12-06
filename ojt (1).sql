-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 02, 2025 at 04:33 PM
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
-- Database: `ojt`
--

-- --------------------------------------------------------

--
-- Table structure for table `advisers`
--

CREATE TABLE `advisers` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `advisers`
--

INSERT INTO `advisers` (`id`, `name`, `email`, `department_id`, `created_at`) VALUES
(1, 'adviser101', 'adviser@edu.ph', 5, '2025-11-23 16:00:35'),
(2, 'songoku', 'songoku@edu.ph', 5, '2025-12-02 12:10:53'),
(3, 'picolo', 'picolo@adviser.edu', 5, '2025-12-02 12:19:19'),
(4, 'rendel', 'rendel@edu.ph', 5, '2025-12-02 12:41:25');

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`id`, `sender_id`, `attachment`, `title`, `message`, `created_at`) VALUES
(9, 1, NULL, 'boss', 'bomba', '2025-11-23 14:56:21'),
(12, 1, NULL, 'Shoppee sale', 'Buy 1 Get All', '2025-11-29 15:43:28'),
(15, 1, 'uploads/announcements/reg_1764653814.pdf', 'reg', 'dl', '2025-12-02 05:36:54');

-- --------------------------------------------------------

--
-- Table structure for table `announcement_recipients`
--

CREATE TABLE `announcement_recipients` (
  `id` int(11) NOT NULL,
  `announcement_id` int(11) NOT NULL,
  `recipient_id` int(11) NOT NULL,
  `is_read` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `announcement_recipients`
--

INSERT INTO `announcement_recipients` (`id`, `announcement_id`, `recipient_id`, `is_read`) VALUES
(61, 9, 3, 0),
(62, 9, 4, 0),
(63, 9, 5, 0),
(64, 9, 6, 0),
(65, 9, 7, 0),
(66, 9, 8, 0),
(83, 12, 6, 0),
(84, 12, 7, 0),
(85, 12, 10, 1),
(101, 15, 6, 0),
(102, 15, 7, 0),
(103, 15, 10, 1);

-- --------------------------------------------------------

--
-- Table structure for table `attendance_logs`
--

CREATE TABLE `attendance_logs` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `log_date` date NOT NULL,
  `time_in` datetime DEFAULT NULL,
  `time_out` datetime DEFAULT NULL,
  `status` varchar(20) DEFAULT 'present',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_logs`
--

INSERT INTO `attendance_logs` (`id`, `student_id`, `log_date`, `time_in`, `time_out`, `status`, `created_at`, `updated_at`) VALUES
(2, 149, '2025-12-02', '2025-12-02 22:59:38', '2025-12-02 23:03:55', 'present', '2025-12-02 22:59:38', '2025-12-02 23:03:55');

-- --------------------------------------------------------

--
-- Table structure for table `company_evaluations`
--

CREATE TABLE `company_evaluations` (
  `id` int(11) NOT NULL,
  `company_id` int(11) NOT NULL,
  `coordinator_id` int(11) NOT NULL,
  `department_id` int(11) NOT NULL,
  `rating_overall` tinyint(4) NOT NULL,
  `rating_communication` tinyint(4) DEFAULT NULL,
  `rating_training_quality` tinyint(4) DEFAULT NULL,
  `rating_work_environment` tinyint(4) DEFAULT NULL,
  `strengths` text DEFAULT NULL,
  `weaknesses` text DEFAULT NULL,
  `recommendations` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `company_evaluations`
--

INSERT INTO `company_evaluations` (`id`, `company_id`, `coordinator_id`, `department_id`, `rating_overall`, `rating_communication`, `rating_training_quality`, `rating_work_environment`, `strengths`, `weaknesses`, `recommendations`, `created_at`) VALUES
(1, 5, 0, 5, 1, 1, 1, 1, '1', '1', '1', '2025-11-29 16:51:04'),
(2, 5, 6, 5, 1, 1, 1, 1, '1', '1', '1', '2025-11-29 16:54:44'),
(3, 5, 6, 5, 1, 1, 1, 1, '1', '1', '1', '2025-11-29 16:58:20'),
(4, 5, 6, 5, 1, 1, 1, 1, '1', '1', '1', '2025-11-29 17:09:53'),
(5, 0, 6, 5, 1, 1, 1, 1, '11', '1', '1', '2025-11-29 17:18:20'),
(6, 0, 6, 5, 1, 1, 1, 1, '1', '1', '1', '2025-11-29 17:26:04'),
(7, 0, 6, 5, 1, 1, 1, 1, '1', '1', '1', '2025-11-29 17:26:48'),
(8, 7, 6, 5, 1, 1, 1, 1, '1', '1', '1', '2025-11-29 17:32:51'),
(9, 8, 6, 5, 5, 5, 5, 5, '5', '5', '5', '2025-11-29 17:37:13'),
(10, 8, 6, 5, 5, 5, 5, 5, '5', '5', '5', '2025-11-29 17:37:19'),
(11, 8, 6, 5, 1, 1, 1, 1, '1', '1', '1', '2025-11-29 17:39:18');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `name`, `logo`, `status`, `created_at`, `deleted_at`) VALUES
(3, 'CBA', NULL, 'active', '2025-06-06 06:12:57', NULL),
(4, 'Tourism and Hospitality Management', NULL, 'active', '2025-06-06 11:30:31', NULL),
(5, 'Computer Studies and Technology', NULL, 'active', '2025-06-06 12:50:11', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `documents`
--

CREATE TABLE `documents` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `document_name` varchar(150) NOT NULL,
  `status` enum('Not Signed In','Approved','Pending','Rejected') DEFAULT 'Pending',
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `department_id` int(11) DEFAULT NULL,
  `certificate_of_completion` varchar(255) DEFAULT NULL,
  `daily_time_record` enum('Not Signed In','Approved','Pending','Rejected') DEFAULT 'Pending',
  `performance_evaluation` enum('Not Signed In','Approved','Pending','Rejected') DEFAULT 'Pending',
  `narrative_report` enum('Not Signed In','Approved','Pending','Rejected') DEFAULT 'Pending',
  `printed_journal` enum('Not Signed In','Approved','Pending','Rejected') DEFAULT 'Pending',
  `company_profile` enum('Not Signed In','Approved','Pending','Rejected') DEFAULT 'Pending',
  `ojt_program_evaluation` enum('Not Signed In','Approved','Pending','Rejected') DEFAULT 'Pending',
  `ojt_evaluation_form` enum('Not Signed In','Approved','Pending','Rejected') DEFAULT 'Pending',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `monitoring`
--

CREATE TABLE `monitoring` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `activity` varchar(255) NOT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `document_type` varchar(50) DEFAULT NULL,
  `status` varchar(20) DEFAULT NULL,
  `submission_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `monitoring`
--

INSERT INTO `monitoring` (`id`, `student_id`, `activity`, `remarks`, `created_at`, `document_type`, `status`, `submission_date`) VALUES
(62, 147, 'Student account registered successfully', 'Account created and password set', '2025-12-02 14:21:11', NULL, NULL, NULL),
(63, 147, 'Student logged in successfully', NULL, '2025-12-02 14:21:21', NULL, NULL, NULL),
(64, 148, 'Student account registered successfully', 'Account created and password set', '2025-12-02 14:26:48', NULL, NULL, NULL),
(65, 148, 'Student logged in successfully', NULL, '2025-12-02 14:27:00', NULL, NULL, NULL),
(66, 149, 'Student account registered successfully', 'Account created and password set', '2025-12-02 14:32:32', NULL, NULL, NULL),
(67, 149, 'Student logged in successfully', NULL, '2025-12-02 14:32:42', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `partners`
--

CREATE TABLE `partners` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `year` year(4) NOT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `logo_url` varchar(255) DEFAULT NULL,
  `website_url` varchar(255) DEFAULT NULL,
  `location_area` varchar(100) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `female_count` int(11) DEFAULT 0,
  `male_count` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `partners`
--

INSERT INTO `partners` (`id`, `name`, `year`, `logo`, `created_at`, `logo_url`, `website_url`, `location_area`, `department_id`, `female_count`, `male_count`) VALUES
(5, '7/11', '2025', NULL, '2025-11-29 14:40:54', NULL, 'https://www.google.com/maps/@14.0573797,121.3315347,17z', '', 5, 0, 0),
(6, 'diwata overload', '2025', NULL, '2025-11-29 15:00:46', NULL, 'https://www.google.com/maps/@14.5494917,120.9831514,17z', 'Diwata Pares Overload', 5, 0, 0),
(7, 'Dali', '2025', NULL, '2025-11-29 17:32:02', NULL, NULL, NULL, NULL, 0, 0),
(8, 'Triple R', '2025', NULL, '2025-11-29 17:36:57', NULL, NULL, NULL, NULL, 0, 0),
(9, 'Alfamart', '2025', NULL, '2025-12-01 07:48:58', NULL, NULL, NULL, NULL, 0, 0),
(10, 'DPWH', '2025', NULL, '2025-12-02 14:22:54', NULL, NULL, NULL, NULL, 0, 0),
(11, 'Bamboo in', '2025', NULL, '2025-12-02 14:56:29', NULL, 'https://www.google.com/maps/@14.6076545,120.9909566,17z', '', 5, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `programs`
--

CREATE TABLE `programs` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `department_id` int(11) NOT NULL,
  `logo_url` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `female_count` int(11) DEFAULT 0,
  `male_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `programs`
--

INSERT INTO `programs` (`id`, `name`, `department_id`, `logo_url`, `status`, `female_count`, `male_count`, `created_at`) VALUES
(3, 'BSBA', 3, NULL, 'active', 0, 0, '2025-06-06 06:13:10'),
(4, 'BSE', 3, NULL, 'active', 0, 0, '2025-06-06 06:13:15'),
(5, 'BSA', 3, NULL, 'active', 0, 0, '2025-06-06 06:17:55'),
(6, 'BS Hospitality Management', 4, NULL, 'active', 0, 0, '2025-06-06 11:30:44'),
(7, 'BS Tourism Management', 4, NULL, 'active', 0, 0, '2025-06-06 11:30:55'),
(8, 'BS Information Technology', 5, NULL, 'active', 0, 0, '2025-06-06 12:50:25'),
(9, 'BS Information System', 5, NULL, 'active', 0, 0, '2025-06-06 12:50:35');

-- --------------------------------------------------------

--
-- Table structure for table `sections`
--

CREATE TABLE `sections` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `department_id` int(11) NOT NULL,
  `program_id` int(11) DEFAULT NULL,
  `adviser_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sections`
--

INSERT INTO `sections` (`id`, `name`, `department_id`, `program_id`, `adviser_id`, `created_at`) VALUES
(11, '4 A', 5, 8, NULL, '2025-11-25 14:31:54'),
(12, '4 A', 3, 3, NULL, '2025-11-26 05:48:42'),
(13, '4 B', 5, 8, NULL, '2025-11-29 14:06:43');

-- --------------------------------------------------------

--
-- Table structure for table `section_adviser`
--

CREATE TABLE `section_adviser` (
  `section_id` int(11) NOT NULL,
  `adviser_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `section_adviser`
--

INSERT INTO `section_adviser` (`section_id`, `adviser_id`) VALUES
(11, 1),
(13, 4);

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `is_registered` tinyint(1) DEFAULT 0,
  `password_reset_token` varchar(255) DEFAULT NULL,
  `token_expiry` datetime DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `section_id` int(11) NOT NULL,
  `department_id` int(11) DEFAULT NULL,
  `program_id` int(11) DEFAULT NULL,
  `gender` enum('Male','Female') NOT NULL DEFAULT 'Male',
  `company` varchar(100) DEFAULT NULL,
  `company_address` varchar(255) DEFAULT NULL,
  `company_lat` decimal(10,7) DEFAULT NULL,
  `company_lng` decimal(10,7) DEFAULT NULL,
  `company_status` varchar(20) DEFAULT NULL,
  `duty_position` varchar(100) DEFAULT NULL,
  `hours_completed` int(11) DEFAULT 0,
  `total_hours` int(11) DEFAULT 400,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `student_id`, `password_hash`, `is_registered`, `password_reset_token`, `token_expiry`, `name`, `email`, `section_id`, `department_id`, `program_id`, `gender`, `company`, `company_address`, `company_lat`, `company_lng`, `company_status`, `duty_position`, `hours_completed`, `total_hours`, `created_at`) VALUES
(147, '23-23001', '$2y$10$JHDlFKaa3IZiOqzgCshfKugnykYreNKfBIv/5DqKLwsLEtju.qFKm', 1, NULL, NULL, 'Juan Dela Cruz', '2323001@student.edu', 13, 5, 8, 'Male', 'DPWH', 'san pablo city', 14.0545072, 121.3296991, 'Approved', 'IT, Web Development, Graphic and Media Field', 0, 400, '2025-12-02 14:20:39'),
(148, '23-23002', '$2y$10$AHvQu6efTvU1NKLs/W5Y/ul.0C7Zdm5ByikpeampL.lQ8LsLg4Qom', 1, NULL, NULL, 'Maria Santos', '2323002@student.edu', 13, 5, 8, 'Female', 'DPWH', 'san pablo city', 14.0530335, 121.3454356, 'Approved', 'Teaching and Education Field', 0, 400, '2025-12-02 14:20:39'),
(149, '23-23003', '$2y$10$vBW3jJj8Mo5VHUrHX2nFYeX7JTQubYtqYfNXjSpHyNHpe4Vjk.UHe', 1, NULL, NULL, 'Pedro Reyes', '2323003@student.edu', 13, 5, 8, 'Male', 'DPWH', 'san pablo ctiy', 14.0523570, 121.3449685, 'Approved', 'Tourism and Hospitality Management', 0, 400, '2025-12-02 14:20:39'),
(150, '23-23004', NULL, 0, NULL, NULL, 'Ana Garcia', '2323004@student.edu', 13, 5, 8, 'Male', NULL, NULL, NULL, NULL, NULL, NULL, 0, 400, '2025-12-02 14:20:39'),
(151, '23-23005', NULL, 0, NULL, NULL, 'Jose Mendoza', '2323005@student.edu', 13, 5, 8, 'Male', NULL, NULL, NULL, NULL, NULL, NULL, 0, 400, '2025-12-02 14:20:39'),
(152, '25-25001', NULL, 0, NULL, NULL, 'Student 1', '2525001@student.edu', 13, 5, 8, 'Male', NULL, NULL, NULL, NULL, NULL, NULL, 0, 400, '2025-12-02 14:20:39'),
(153, '25-25002', NULL, 0, NULL, NULL, 'Student 2', '2525002@student.edu', 13, 5, 8, 'Male', NULL, NULL, NULL, NULL, NULL, NULL, 0, 400, '2025-12-02 14:20:39'),
(154, '25-25003', NULL, 0, NULL, NULL, 'Student 3', '2525003@student.edu', 13, 5, 8, 'Male', NULL, NULL, NULL, NULL, NULL, NULL, 0, 400, '2025-12-02 14:20:39'),
(155, '25-25004', NULL, 0, NULL, NULL, 'Student 4', '2525004@student.edu', 13, 5, 8, 'Male', NULL, NULL, NULL, NULL, NULL, NULL, 0, 400, '2025-12-02 14:20:39'),
(156, '25-25005', NULL, 0, NULL, NULL, 'Student 5', '2525005@student.edu', 13, 5, 8, 'Male', NULL, NULL, NULL, NULL, NULL, NULL, 0, 400, '2025-12-02 14:20:39'),
(157, '25-25006', NULL, 0, NULL, NULL, 'Student 6', '2525006@student.edu', 13, 5, 8, 'Male', NULL, NULL, NULL, NULL, NULL, NULL, 0, 400, '2025-12-02 14:20:39'),
(158, '25-25007', NULL, 0, NULL, NULL, 'Student 7', '2525007@student.edu', 13, 5, 8, 'Male', NULL, NULL, NULL, NULL, NULL, NULL, 0, 400, '2025-12-02 14:20:39'),
(159, '25-25008', NULL, 0, NULL, NULL, 'Student 8', '2525008@student.edu', 13, 5, 8, 'Male', NULL, NULL, NULL, NULL, NULL, NULL, 0, 400, '2025-12-02 14:20:39'),
(160, '25-25009', NULL, 0, NULL, NULL, 'Student 9', '2525009@student.edu', 13, 5, 8, 'Male', NULL, NULL, NULL, NULL, NULL, NULL, 0, 400, '2025-12-02 14:20:39'),
(161, '25-25010', NULL, 0, NULL, NULL, 'Student 10', '2525010@student.edu', 13, 5, 8, 'Male', NULL, NULL, NULL, NULL, NULL, NULL, 0, 400, '2025-12-02 14:20:39');

-- --------------------------------------------------------

--
-- Table structure for table `student_documents`
--

CREATE TABLE `student_documents` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `document_type` enum('Registration','Monitoring','Recommendation','Acceptance','Training Plan','Viewer','MCA') NOT NULL,
  `status` enum('Approved','Pending','Missing') DEFAULT 'Missing',
  `date_submitted` date DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_programs`
--

CREATE TABLE `student_programs` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `program_id` int(11) DEFAULT NULL,
  `completed` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','user','coordinator') NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `department_id` int(11) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `role`, `created_at`, `department_id`, `phone`) VALUES
(1, 'admin', 'jastinetolentino4@gmail.com', '$2y$10$hMvtDveQ/qJEZ1smP4BfLu0xIajV9TTyU9X6PXiphy.l31ZzcrZiO', 'admin', '2025-06-06 04:32:14', NULL, NULL),
(3, 'ccstcoordinator', 'CCSTOJTCOORDINATOR@gmail.com', '$2y$10$pbAyKsZn13dyQKXpElSPKesz.bzaOSFDKW/6qp3DiOUf7U1nBQ9uq', 'coordinator', '2025-06-06 07:29:19', NULL, NULL),
(4, 'cbacoordinators', 'cbacoordinators@gmail.com', '$2y$10$6zVg/9Ofuu2/XjD/F8xMc.R2btnQOgKLjSW0HQrYKeWfb.2o2j07y', 'coordinator', '2025-06-06 08:33:16', 3, NULL),
(5, 'hmcoordinator', 'hmcoordinator@gmail.com', '$2y$10$Nb2vjfSZISKmZ9gjjxVGaOqrKZsjEkrrgteZbXMEtQhxLXjClCwHS', 'coordinator', '2025-06-06 11:38:36', 4, NULL),
(6, 'ccstcoordinato', 'ccstcoordinator@gmail.com', '$2y$10$h83WHNNZtKIxy3nVXoW3J.mk0qCAHDi92Y1usWJJJhC0.XCLzwPLS', 'coordinator', '2025-06-06 12:52:04', 5, NULL),
(7, 'ccst', 'ccst@gmail.com', '$2y$10$11zCCYHxI570bsGQ1ud2wexMZj9Vri1HO6iiO59JSOojd4pigHwa.', 'coordinator', '2025-11-23 08:34:49', 5, NULL),
(8, 'berting bakal', 'bertingbakal@edu.ph', '$2y$10$R469nGwGwiN44RiiftHuXOsuRB1K9SOCAxmNmq3hueexfGD/hIVJq', 'coordinator', '2025-11-23 12:01:56', 4, NULL),
(9, 'bentong balintong', 'bentongbalintong@edu.ph', '$2y$10$apGlyvHwSPrL.hIx0LS9hO7nvoqyJZt4rl3wQPNhU9EDeaPGVcNre', 'user', '2025-11-23 12:07:37', NULL, NULL),
(10, 'majinbo', 'majinbo@edu.ph', '$2y$10$z9xTFqFpYE1JCBoa1kG8EOBLCtjBOnvnmYkHnDwFk3jPkA.z06376', 'coordinator', '2025-11-23 13:25:44', 5, NULL),
(11, 'jet2', 'jet2@edu.ph', '$2y$10$vJnNI5w2j7p2rLFQucZ0JOoVccUZIu0Z/QFZRLlVyw0Zni8o6.2bq', 'user', '2025-11-23 15:45:21', NULL, NULL),
(12, 'adviser101', 'adviser@edu.ph', '$2y$10$20pkCqmU49ezO3bbPXNuKeOL3mpiEyhyYl8sxXhDxoM3pfuSGL0Ly', 'user', '2025-11-23 16:00:35', NULL, NULL),
(13, 'bulma', 'bulma@adviser.edu', '$2y$10$Qo0yMoZQ2I9Gz79iHu95keTffb1kUgsM00Syo1gyQPHeo9jRLtYWy', 'user', '2025-12-02 05:58:20', NULL, NULL),
(16, 'rendel', 'rendel@edu.ph', '$2y$10$D/Elf8CbXp.c4X8zTtQtMe8gnzAOaS3ARTm7Fa6NwPIzObUl/6/12', 'user', '2025-12-02 12:41:25', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `advisers`
--
ALTER TABLE `advisers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `announcement_recipients`
--
ALTER TABLE `announcement_recipients`
  ADD PRIMARY KEY (`id`),
  ADD KEY `announcement_id` (`announcement_id`);

--
-- Indexes for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_attendance_student` (`student_id`);

--
-- Indexes for table `company_evaluations`
--
ALTER TABLE `company_evaluations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `documents`
--
ALTER TABLE `documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `monitoring`
--
ALTER TABLE `monitoring`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `partners`
--
ALTER TABLE `partners`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `programs`
--
ALTER TABLE `programs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `sections`
--
ALTER TABLE `sections`
  ADD PRIMARY KEY (`id`),
  ADD KEY `department_id` (`department_id`),
  ADD KEY `fk_program` (`program_id`),
  ADD KEY `fk_sections_adviser` (`adviser_id`);

--
-- Indexes for table `section_adviser`
--
ALTER TABLE `section_adviser`
  ADD PRIMARY KEY (`section_id`,`adviser_id`),
  ADD KEY `adviser_id` (`adviser_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD KEY `section_id` (`section_id`),
  ADD KEY `idx_student_id` (`student_id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_is_registered` (`is_registered`),
  ADD KEY `idx_reset_token` (`password_reset_token`),
  ADD KEY `idx_department_id` (`department_id`),
  ADD KEY `idx_program_id` (`program_id`);

--
-- Indexes for table `student_documents`
--
ALTER TABLE `student_documents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id` (`student_id`,`document_type`);

--
-- Indexes for table `student_programs`
--
ALTER TABLE `student_programs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `program_id` (`program_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `department_id` (`department_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `advisers`
--
ALTER TABLE `advisers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `announcement_recipients`
--
ALTER TABLE `announcement_recipients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=104;

--
-- AUTO_INCREMENT for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `company_evaluations`
--
ALTER TABLE `company_evaluations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `documents`
--
ALTER TABLE `documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `monitoring`
--
ALTER TABLE `monitoring`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=68;

--
-- AUTO_INCREMENT for table `partners`
--
ALTER TABLE `partners`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `programs`
--
ALTER TABLE `programs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `sections`
--
ALTER TABLE `sections`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=162;

--
-- AUTO_INCREMENT for table `student_documents`
--
ALTER TABLE `student_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `student_programs`
--
ALTER TABLE `student_programs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `advisers`
--
ALTER TABLE `advisers`
  ADD CONSTRAINT `fk_advisers_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `announcement_recipients`
--
ALTER TABLE `announcement_recipients`
  ADD CONSTRAINT `fk_announcement_recipients` FOREIGN KEY (`announcement_id`) REFERENCES `announcements` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  ADD CONSTRAINT `fk_attendance_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `documents`
--
ALTER TABLE `documents`
  ADD CONSTRAINT `fk_documents_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_documents_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `monitoring`
--
ALTER TABLE `monitoring`
  ADD CONSTRAINT `fk_monitoring_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `programs`
--
ALTER TABLE `programs`
  ADD CONSTRAINT `fk_program_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`),
  ADD CONSTRAINT `fk_programs_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sections`
--
ALTER TABLE `sections`
  ADD CONSTRAINT `fk_sections_adviser` FOREIGN KEY (`adviser_id`) REFERENCES `advisers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sections_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sections_program` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `section_adviser`
--
ALTER TABLE `section_adviser`
  ADD CONSTRAINT `fk_section_adviser_adviser` FOREIGN KEY (`adviser_id`) REFERENCES `advisers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_section_adviser_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `fk_students_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_documents`
--
ALTER TABLE `student_documents`
  ADD CONSTRAINT `fk_student_documents` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_programs`
--
ALTER TABLE `student_programs`
  ADD CONSTRAINT `fk_student_programs_program` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_student_programs_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
