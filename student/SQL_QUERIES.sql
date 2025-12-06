-- ============================================
-- SQL QUERIES FOR STUDENT REGISTRATION & PASSWORD RESET
-- ============================================
-- ⚠️ IMPORTANT: This file contains PHP prepared statement queries
-- The "?" symbols are placeholders used in PHP code, NOT for phpMyAdmin
-- 
-- To run queries directly in phpMyAdmin, use: SQL_DIRECT_QUERIES.sql
-- ============================================

-- 1. ADD PASSWORD COLUMN TO STUDENTS TABLE
-- Run this first to enable password functionality
ALTER TABLE `students` 
ADD COLUMN `password_hash` VARCHAR(255) NULL AFTER `student_id`,
ADD COLUMN `email` VARCHAR(100) NULL AFTER `name`,
ADD COLUMN `is_registered` TINYINT(1) DEFAULT 0 AFTER `password_hash`,
ADD COLUMN `password_reset_token` VARCHAR(255) NULL AFTER `is_registered`,
ADD COLUMN `token_expiry` DATETIME NULL AFTER `password_reset_token`;

-- 2. ADD EMAIL ADDRESSES TO EXISTING STUDENTS (Optional - for testing)
-- Update with actual email addresses
UPDATE `students` SET `email` = CONCAT(LOWER(REPLACE(`student_id`, '-', '')), '@student.edu') WHERE `email` IS NULL;

-- ============================================
-- QUERIES USED IN REGISTRATION PROCESS
-- ============================================

-- Check if student exists by Student ID and Email (for registration validation)
-- Used in: auth/register.php
SELECT id, student_id, name, email, is_registered 
FROM students 
WHERE student_id = ? AND email = ? AND is_registered = 0;

-- Register student (set password)
-- Used in: auth/register.php
UPDATE students 
SET password_hash = ?, is_registered = 1 
WHERE id = ?;

-- ============================================
-- QUERIES USED IN LOGIN PROCESS
-- ============================================

-- Login - Get student with password verification
-- Used in: auth/login.php
SELECT s.*, sec.name as section_name, p.name as program_name, d.name as department_name
FROM students s
LEFT JOIN sections sec ON s.section_id = sec.id
LEFT JOIN programs p ON sec.program_id = p.id
LEFT JOIN departments d ON p.department_id = d.id
WHERE s.student_id = ? AND s.is_registered = 1;

-- ============================================
-- QUERIES USED IN PASSWORD RESET
-- ============================================

-- Verify student for password reset (forgot password)
-- Used in: auth/forgot_password_handler.php
SELECT id, student_id, name, email 
FROM students 
WHERE student_id = ? AND email = ? AND is_registered = 1;

-- Save password reset token
-- Used in: auth/forgot_password_handler.php
UPDATE students 
SET password_reset_token = ?, token_expiry = DATE_ADD(NOW(), INTERVAL 1 HOUR) 
WHERE id = ?;

-- Verify reset token
-- Used in: auth/reset_password_handler.php
SELECT id, student_id, name, email 
FROM students 
WHERE password_reset_token = ? AND token_expiry > NOW();

-- Update password with token
-- Used in: auth/reset_password_handler.php
UPDATE students 
SET password_hash = ?, password_reset_token = NULL, token_expiry = NULL 
WHERE id = ?;

-- Update password from profile (change password)
-- Used in: actions/update_password.php
UPDATE students 
SET password_hash = ? 
WHERE id = ?;

-- ============================================
-- HELPER QUERIES
-- ============================================

-- Check if student ID exists (any status)
SELECT id, student_id, name, email, is_registered 
FROM students 
WHERE student_id = ?;

-- Get student by email
SELECT id, student_id, name, email, is_registered 
FROM students 
WHERE email = ?;

-- Get all unregistered students (for admin reports)
SELECT student_id, name, email, created_at 
FROM students 
WHERE is_registered = 0 
ORDER BY created_at DESC;

-- Clear expired tokens (cleanup job)
UPDATE students 
SET password_reset_token = NULL, token_expiry = NULL 
WHERE token_expiry < NOW() AND token_expiry IS NOT NULL;

-- ============================================
-- INDEXES FOR PERFORMANCE (Optional but recommended)
-- ============================================

-- Add indexes for faster lookups
ALTER TABLE `students` ADD INDEX `idx_student_id` (`student_id`);
ALTER TABLE `students` ADD INDEX `idx_email` (`email`);
ALTER TABLE `students` ADD INDEX `idx_is_registered` (`is_registered`);
ALTER TABLE `students` ADD INDEX `idx_reset_token` (`password_reset_token`);

-- ============================================
-- TEST DATA (for development/testing)
-- ============================================

-- Register a test student manually
UPDATE students 
SET password_hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password: "password"
    is_registered = 1 
WHERE student_id = '23-23001';

-- Reset all registrations (for testing)
-- WARNING: Use with caution!
-- UPDATE students SET is_registered = 0, password_hash = NULL WHERE 1=1;

-- ============================================
-- NOTES
-- ============================================
-- 1. Always use prepared statements to prevent SQL injection
-- 2. Use password_hash() and password_verify() for passwords
-- 3. Never store plain text passwords
-- 4. Reset tokens should expire after 1 hour
-- 5. Email should be unique (consider adding UNIQUE constraint)
