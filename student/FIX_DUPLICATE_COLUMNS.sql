-- ============================================
-- FIX: Duplicate Column Error
-- ============================================
-- Error: #1060 - Duplicate column name 'is_registered'
-- This means some columns already exist in your table
-- ============================================

-- STEP 1: Check which columns already exist
-- Copy and paste this into phpMyAdmin to see your current table structure
DESCRIBE `students`;

-- Or use this to see column names only:
SHOW COLUMNS FROM `students`;

-- ============================================
-- STEP 2: Add columns ONE AT A TIME
-- Run each one individually. If you get "duplicate column" error, skip it.
-- ============================================

-- Add password_hash column (if it doesn't exist)
ALTER TABLE `students` 
ADD COLUMN `password_hash` VARCHAR(255) NULL AFTER `student_id`;

-- Add email column (if it doesn't exist)
ALTER TABLE `students` 
ADD COLUMN `email` VARCHAR(100) NULL AFTER `name`;

-- Add is_registered column (if it doesn't exist)
ALTER TABLE `students` 
ADD COLUMN `is_registered` TINYINT(1) DEFAULT 0 AFTER `password_hash`;

-- Add password_reset_token column (if it doesn't exist)
ALTER TABLE `students` 
ADD COLUMN `password_reset_token` VARCHAR(255) NULL AFTER `is_registered`;

-- Add token_expiry column (if it doesn't exist)
ALTER TABLE `students` 
ADD COLUMN `token_expiry` DATETIME NULL AFTER `password_reset_token`;

-- ============================================
-- STEP 3: Verify all columns were added
-- ============================================

SELECT 
    COLUMN_NAME, 
    DATA_TYPE, 
    IS_NULLABLE, 
    COLUMN_DEFAULT
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = 'OJT' 
AND TABLE_NAME = 'students'
AND COLUMN_NAME IN ('password_hash', 'email', 'is_registered', 'password_reset_token', 'token_expiry');

-- ============================================
-- ALTERNATIVE: Safe method using IF NOT EXISTS (MySQL 8.0.19+)
-- ============================================

-- If you're on MySQL 8.0.19 or later, you can use this:
-- ALTER TABLE `students` 
-- ADD COLUMN IF NOT EXISTS `password_hash` VARCHAR(255) NULL AFTER `student_id`,
-- ADD COLUMN IF NOT EXISTS `email` VARCHAR(100) NULL AFTER `name`,
-- ADD COLUMN IF NOT EXISTS `is_registered` TINYINT(1) DEFAULT 0 AFTER `password_hash`,
-- ADD COLUMN IF NOT EXISTS `password_reset_token` VARCHAR(255) NULL AFTER `is_registered`,
-- ADD COLUMN IF NOT EXISTS `token_expiry` DATETIME NULL AFTER `password_reset_token`;

-- ============================================
-- STEP 4: Add emails if columns exist but are empty
-- ============================================

UPDATE `students` 
SET `email` = CONCAT(LOWER(REPLACE(`student_id`, '-', '')), '@student.edu') 
WHERE `email` IS NULL OR `email` = '';

-- ============================================
-- STEP 5: Add indexes (run these one at a time too)
-- ============================================

-- Add index on student_id (if not exists)
-- Check first:
SHOW INDEX FROM `students` WHERE Key_name = 'idx_student_id';

-- If nothing returned, add it:
ALTER TABLE `students` ADD INDEX `idx_student_id` (`student_id`);

-- Add index on email (if not exists)
SHOW INDEX FROM `students` WHERE Key_name = 'idx_email';
ALTER TABLE `students` ADD INDEX `idx_email` (`email`);

-- Add index on is_registered (if not exists)
SHOW INDEX FROM `students` WHERE Key_name = 'idx_is_registered';
ALTER TABLE `students` ADD INDEX `idx_is_registered` (`is_registered`);

-- Add index on password_reset_token (if not exists)
SHOW INDEX FROM `students` WHERE Key_name = 'idx_reset_token';
ALTER TABLE `students` ADD INDEX `idx_reset_token` (`password_reset_token`);

-- ============================================
-- TROUBLESHOOTING
-- ============================================

-- If you accidentally added a column with wrong settings, drop it:
-- ALTER TABLE `students` DROP COLUMN `column_name`;

-- Example:
-- ALTER TABLE `students` DROP COLUMN `is_registered`;

-- Then add it again with correct settings:
-- ALTER TABLE `students` ADD COLUMN `is_registered` TINYINT(1) DEFAULT 0 AFTER `password_hash`;

-- ============================================
-- QUICK CHECK: See if setup is complete
-- ============================================

SELECT 
    COUNT(*) as students_with_email,
    SUM(CASE WHEN `is_registered` = 1 THEN 1 ELSE 0 END) as registered_count,
    SUM(CASE WHEN `password_hash` IS NOT NULL THEN 1 ELSE 0 END) as students_with_password
FROM `students`;

-- If all numbers look good, you're ready to test registration!
