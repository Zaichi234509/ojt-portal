-- ============================================
-- FINAL SETUP - Your table already has all columns!
-- ============================================
-- ✅ password_hash - EXISTS
-- ✅ email - EXISTS
-- ✅ is_registered - EXISTS
-- ✅ password_reset_token - EXISTS
-- ✅ token_expiry - EXISTS
-- 
-- You just need to:
-- 1. Add email addresses
-- 2. Add indexes
-- 3. Test registration
-- ============================================

-- STEP 1: Add email addresses to all students
-- This creates emails in format: studentid@student.edu
-- Example: 23-23001 becomes 2323001@student.edu

UPDATE `students` 
SET `email` = CONCAT(LOWER(REPLACE(`student_id`, '-', '')), '@student.edu') 
WHERE `email` IS NULL OR `email` = '';

-- STEP 2: Add indexes for better performance
-- Run these one at a time. If you get "duplicate key name" error, skip it.

-- Index on student_id
ALTER TABLE `students` ADD INDEX `idx_student_id` (`student_id`);

-- Index on email
ALTER TABLE `students` ADD INDEX `idx_email` (`email`);

-- Index on is_registered
ALTER TABLE `students` ADD INDEX `idx_is_registered` (`is_registered`);

-- Index on password_reset_token
ALTER TABLE `students` ADD INDEX `idx_reset_token` (`password_reset_token`);

-- ============================================
-- VERIFICATION: Check if everything is ready
-- ============================================

-- Check students with emails
SELECT `student_id`, `name`, `email`, `is_registered` 
FROM `students` 
ORDER BY `student_id` 
LIMIT 10;

-- Count students
SELECT 
    COUNT(*) as total_students,
    SUM(CASE WHEN `email` IS NOT NULL THEN 1 ELSE 0 END) as students_with_email,
    SUM(CASE WHEN `is_registered` = 1 THEN 1 ELSE 0 END) as registered_students,
    SUM(CASE WHEN `password_hash` IS NOT NULL THEN 1 ELSE 0 END) as students_with_password
FROM `students`;

-- ============================================
-- OPTIONAL: Register a test student manually
-- ============================================

-- This sets password to "password" for student 23-23001
UPDATE `students` 
SET `password_hash` = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    `is_registered` = 1 
WHERE `student_id` = '23-23001';

-- Now you can login with:
-- Student ID: 23-23001
-- Password: password

-- ============================================
-- YOU'RE READY!
-- ============================================
-- After running the above queries:
-- 1. Go to: http://localhost/Codes/student/register.php
-- 2. Register with any student ID from your database
-- 3. Use the auto-generated email (e.g., 2323001@student.edu)
-- 4. Create a password
-- 5. Login and test!
-- ============================================
