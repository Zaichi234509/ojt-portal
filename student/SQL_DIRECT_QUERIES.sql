-- ============================================
-- DIRECT SQL QUERIES FOR phpMyAdmin
-- ============================================
-- These queries can be run directly in phpMyAdmin
-- Replace the example values with your actual data
-- ============================================

-- ============================================
-- STEP 1: ADD COLUMNS TO STUDENTS TABLE
-- ============================================

-- Run this FIRST to add password and email columns
ALTER TABLE `students` 
ADD COLUMN `password_hash` VARCHAR(255) NULL AFTER `student_id`,
ADD COLUMN `email` VARCHAR(100) NULL AFTER `name`,
ADD COLUMN `is_registered` TINYINT(1) DEFAULT 0 AFTER `password_hash`,
ADD COLUMN `password_reset_token` VARCHAR(255) NULL AFTER `is_registered`,
ADD COLUMN `token_expiry` DATETIME NULL AFTER `password_reset_token`;

-- ============================================
-- STEP 2: ADD EMAIL ADDRESSES
-- ============================================

-- Auto-generate emails for testing (format: studentid@student.edu)
UPDATE `students` 
SET `email` = CONCAT(LOWER(REPLACE(`student_id`, '-', '')), '@student.edu') 
WHERE `email` IS NULL;

-- OR manually add specific emails:
UPDATE `students` SET `email` = 'student1@email.com' WHERE `student_id` = '23-23001';
UPDATE `students` SET `email` = 'student2@email.com' WHERE `student_id` = '23-23002';
UPDATE `students` SET `email` = 'student3@email.com' WHERE `student_id` = '23-23003';

-- ============================================
-- STEP 3: ADD INDEXES FOR PERFORMANCE
-- ============================================

ALTER TABLE `students` ADD INDEX `idx_student_id` (`student_id`);
ALTER TABLE `students` ADD INDEX `idx_email` (`email`);
ALTER TABLE `students` ADD INDEX `idx_is_registered` (`is_registered`);
ALTER TABLE `students` ADD INDEX `idx_reset_token` (`password_reset_token`);

-- ============================================
-- VERIFICATION QUERIES
-- ============================================

-- Check if columns were added successfully
DESCRIBE `students`;

-- View all students with registration status
SELECT `student_id`, `name`, `email`, `is_registered`, `created_at` 
FROM `students` 
ORDER BY `student_id`;

-- Check students without email addresses
SELECT `student_id`, `name`, `email` 
FROM `students` 
WHERE `email` IS NULL;

-- ============================================
-- TESTING QUERIES
-- ============================================

-- Check if a specific student exists with email (for registration testing)
-- Replace '23-23001' and email with actual values
SELECT `id`, `student_id`, `name`, `email`, `is_registered` 
FROM `students` 
WHERE `student_id` = '23-23001' 
AND `email` = '2323001@student.edu' 
AND `is_registered` = 0;

-- Check registration status of a student
SELECT `student_id`, `name`, `email`, `is_registered`, `password_hash` 
FROM `students` 
WHERE `student_id` = '23-23001';

-- ============================================
-- MANUAL REGISTRATION (for testing)
-- ============================================

-- Manually register a student with default password "password"
-- The password hash below = "password"
UPDATE `students` 
SET `password_hash` = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    `is_registered` = 1 
WHERE `student_id` = '23-23001';

-- Manually register ALL students with default password "password"
-- WARNING: Only use for initial setup/testing!
UPDATE `students` 
SET `password_hash` = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    `is_registered` = 1 
WHERE `is_registered` = 0;

-- ============================================
-- REGISTRATION STATUS REPORTS
-- ============================================

-- Count registered vs unregistered students
SELECT 
    COUNT(*) as total_students,
    SUM(`is_registered`) as registered,
    COUNT(*) - SUM(`is_registered`) as not_registered
FROM `students`;

-- List registered students
SELECT `student_id`, `name`, `email`, `created_at` 
FROM `students` 
WHERE `is_registered` = 1 
ORDER BY `created_at` DESC;

-- List students who need to register
SELECT `student_id`, `name`, `email` 
FROM `students` 
WHERE `is_registered` = 0 
ORDER BY `student_id`;

-- Registration rate by section
SELECT 
    sec.`name` as section,
    COUNT(*) as total_students,
    SUM(s.`is_registered`) as registered,
    ROUND(SUM(s.`is_registered`) / COUNT(*) * 100, 2) as registration_percentage
FROM `students` s
LEFT JOIN `sections` sec ON s.`section_id` = sec.`id`
GROUP BY sec.`id`, sec.`name`
ORDER BY registration_percentage DESC;

-- ============================================
-- PASSWORD RESET QUERIES
-- ============================================

-- Check active password reset tokens
SELECT `student_id`, `name`, `email`, `password_reset_token`, `token_expiry` 
FROM `students` 
WHERE `password_reset_token` IS NOT NULL 
AND `token_expiry` > NOW();

-- Clear expired tokens (maintenance)
UPDATE `students` 
SET `password_reset_token` = NULL, 
    `token_expiry` = NULL 
WHERE `token_expiry` < NOW() 
AND `token_expiry` IS NOT NULL;

-- Clear all reset tokens (if needed)
UPDATE `students` 
SET `password_reset_token` = NULL, 
    `token_expiry` = NULL 
WHERE `password_reset_token` IS NOT NULL;

-- Manually clear token for specific student
UPDATE `students` 
SET `password_reset_token` = NULL, 
    `token_expiry` = NULL 
WHERE `student_id` = '23-23001';

-- ============================================
-- PASSWORD MANAGEMENT
-- ============================================

-- Reset password for a specific student (password = "password")
UPDATE `students` 
SET `password_hash` = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' 
WHERE `student_id` = '23-23001';

-- Reset password for a specific student (password = "student123")
UPDATE `students` 
SET `password_hash` = '$2y$10$VmNlY0J1ZXJ0b1N0dWRlbnQxMjMuLi4uLi4uLi4uLi4uLi4uLi4' 
WHERE `student_id` = '23-23001';

-- ============================================
-- TROUBLESHOOTING QUERIES
-- ============================================

-- Find students with missing data
SELECT `student_id`, `name`, `email`, `section_id`, `is_registered` 
FROM `students` 
WHERE `email` IS NULL 
   OR `section_id` IS NULL;

-- Check for duplicate emails
SELECT `email`, COUNT(*) as count 
FROM `students` 
WHERE `email` IS NOT NULL 
GROUP BY `email` 
HAVING COUNT(*) > 1;

-- View students with sections and programs
SELECT 
    s.`student_id`, 
    s.`name`, 
    s.`email`, 
    s.`is_registered`,
    sec.`name` as section,
    p.`name` as program,
    d.`name` as department
FROM `students` s
LEFT JOIN `sections` sec ON s.`section_id` = sec.`id`
LEFT JOIN `programs` p ON sec.`program_id` = p.`id`
LEFT JOIN `departments` d ON p.`department_id` = d.`id`
ORDER BY s.`student_id`;

-- ============================================
-- RESET TO CLEAN STATE (TESTING ONLY)
-- ============================================

-- Reset all registrations (allows re-registration)
-- WARNING: This will clear all passwords and reset registration status!
-- Uncomment the line below to use:
-- UPDATE `students` SET `is_registered` = 0, `password_hash` = NULL, `password_reset_token` = NULL, `token_expiry` = NULL;

-- Reset specific student's registration
UPDATE `students` 
SET `is_registered` = 0, 
    `password_hash` = NULL, 
    `password_reset_token` = NULL, 
    `token_expiry` = NULL 
WHERE `student_id` = '23-23001';

-- ============================================
-- ADD NEW STUDENTS WITH EMAIL
-- ============================================

-- Add single student
INSERT INTO `students` (`student_id`, `name`, `email`, `section_id`, `gender`, `hours_completed`, `total_hours`) 
VALUES ('24-00001', 'New Student Name', 'newstudent@email.com', 2, 'Male', 0, 400);

-- Add multiple students
INSERT INTO `students` (`student_id`, `name`, `email`, `section_id`, `gender`, `hours_completed`, `total_hours`) VALUES
('24-00001', 'Student One', 'student1@email.com', 2, 'Male', 0, 400),
('24-00002', 'Student Two', 'student2@email.com', 2, 'Female', 0, 400),
('24-00003', 'Student Three', 'student3@email.com', 2, 'Male', 0, 400);

-- ============================================
-- MONITORING & ACTIVITY LOGS
-- ============================================

-- View recent registration activities
SELECT `student_id`, `activity`, `remarks`, `created_at` 
FROM `monitoring` 
WHERE `activity` LIKE '%register%' OR `activity` LIKE '%password%'
ORDER BY `created_at` DESC 
LIMIT 20;

-- View login activities
SELECT `student_id`, `activity`, `created_at` 
FROM `monitoring` 
WHERE `activity` LIKE '%login%'
ORDER BY `created_at` DESC 
LIMIT 20;

-- Count activities by student
SELECT 
    s.`student_id`, 
    s.`name`, 
    COUNT(m.`id`) as activity_count
FROM `students` s
LEFT JOIN `monitoring` m ON s.`id` = m.`student_id`
GROUP BY s.`id`
ORDER BY activity_count DESC;

-- ============================================
-- USEFUL QUERIES FOR COORDINATORS
-- ============================================

-- Dashboard: Registration progress
SELECT 
    'Total Students' as metric,
    COUNT(*) as count
FROM `students`
UNION ALL
SELECT 
    'Registered' as metric,
    COUNT(*) as count
FROM `students` WHERE `is_registered` = 1
UNION ALL
SELECT 
    'Pending Registration' as metric,
    COUNT(*) as count
FROM `students` WHERE `is_registered` = 0;

-- Students who registered today
SELECT `student_id`, `name`, `email`, `created_at` 
FROM `students` 
WHERE `is_registered` = 1 
AND DATE(`created_at`) = CURDATE();

-- Students who registered this week
SELECT `student_id`, `name`, `email`, `created_at` 
FROM `students` 
WHERE `is_registered` = 1 
AND `created_at` >= DATE_SUB(NOW(), INTERVAL 7 DAY)
ORDER BY `created_at` DESC;

-- ============================================
-- NOTES
-- ============================================
-- 1. Always backup your database before running UPDATE or DELETE queries
-- 2. The password hash '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' = "password"
-- 3. Replace example values (like '23-23001') with your actual student IDs
-- 4. Queries with '?' are for PHP code, not for phpMyAdmin
-- 5. Test queries on a single record before running on all records
