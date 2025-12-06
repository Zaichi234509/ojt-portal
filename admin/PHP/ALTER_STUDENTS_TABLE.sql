-- ============================================
-- AUTO-POPULATE DEPARTMENT & PROGRAM
-- SQL Queries to add missing columns to students table
-- ============================================

-- Check if students table has the required columns
-- Run this first to see what's missing
DESCRIBE `students`;

-- ============================================
-- ADD MISSING COLUMNS (if they don't exist)
-- Run these one at a time. Skip if column exists.
-- ============================================

-- Add department_id column (if missing)
ALTER TABLE `students` 
ADD COLUMN `department_id` INT(11) NULL AFTER `section_id`,
ADD INDEX `idx_department_id` (`department_id`);

-- Add program_id column (if missing)
ALTER TABLE `students` 
ADD COLUMN `program_id` INT(11) NULL AFTER `department_id`,
ADD INDEX `idx_program_id` (`program_id`);

-- ============================================
-- ADD FOREIGN KEY CONSTRAINTS (Optional but recommended)
-- ============================================

-- Foreign key for department_id
ALTER TABLE `students` 
ADD CONSTRAINT `fk_student_department` 
FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) 
ON DELETE SET NULL ON UPDATE CASCADE;

-- Foreign key for program_id
ALTER TABLE `students` 
ADD CONSTRAINT `fk_student_program` 
FOREIGN KEY (`program_id`) REFERENCES `programs`(`id`) 
ON DELETE SET NULL ON UPDATE CASCADE;

-- ============================================
-- UPDATE EXISTING STUDENTS (Set department & program)
-- ============================================

-- Update existing students to set department_id and program_id
-- based on their section's program and department
UPDATE `students` s
JOIN `sections` sec ON s.`section_id` = sec.`id`
JOIN `programs` p ON sec.`program_id` = p.`id`
SET 
    s.`department_id` = p.`department_id`,
    s.`program_id` = p.`id`
WHERE s.`department_id` IS NULL OR s.`program_id` IS NULL;

-- ============================================
-- VERIFICATION QUERIES
-- ============================================

-- Check if columns were added successfully
SELECT 
    COLUMN_NAME, 
    DATA_TYPE, 
    IS_NULLABLE,
    COLUMN_KEY
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = 'ojt' 
AND TABLE_NAME = 'students'
AND COLUMN_NAME IN ('department_id', 'program_id', 'section_id');

-- View students with their department, program, and section
SELECT 
    s.`student_id`,
    s.`name`,
    d.`name` as department,
    p.`name` as program,
    sec.`name` as section
FROM `students` s
LEFT JOIN `departments` d ON s.`department_id` = d.`id`
LEFT JOIN `programs` p ON s.`program_id` = p.`id`
LEFT JOIN `sections` sec ON s.`section_id` = sec.`id`
ORDER BY s.`student_id`
LIMIT 10;

-- Count students by department
SELECT 
    d.`name` as department,
    COUNT(s.`id`) as student_count
FROM `departments` d
LEFT JOIN `students` s ON d.`id` = s.`department_id`
GROUP BY d.`id`, d.`name`
ORDER BY student_count DESC;

-- Count students by program
SELECT 
    p.`name` as program,
    d.`name` as department,
    COUNT(s.`id`) as student_count
FROM `programs` p
LEFT JOIN `departments` d ON p.`department_id` = d.`id`
LEFT JOIN `students` s ON p.`id` = s.`program_id`
GROUP BY p.`id`, p.`name`, d.`name`
ORDER BY d.`name`, student_count DESC;

-- ============================================
-- TROUBLESHOOTING
-- ============================================

-- If you get "duplicate column" error, check existing columns:
SHOW COLUMNS FROM `students` LIKE '%department%';
SHOW COLUMNS FROM `students` LIKE '%program%';

-- If foreign key constraint fails, check data integrity:
-- Find students with invalid department_id
SELECT s.`id`, s.`student_id`, s.`department_id`
FROM `students` s
LEFT JOIN `departments` d ON s.`department_id` = d.`id`
WHERE s.`department_id` IS NOT NULL AND d.`id` IS NULL;

-- Find students with invalid program_id
SELECT s.`id`, s.`student_id`, s.`program_id`
FROM `students` s
LEFT JOIN `programs` p ON s.`program_id` = p.`id`
WHERE s.`program_id` IS NOT NULL AND p.`id` IS NULL;

-- ============================================
-- NOTES
-- ============================================
-- 1. department_id will be auto-populated from coordinator's department
-- 2. program_id will be auto-populated from selected program in form
-- 3. section_id will be auto-populated from created section
-- 4. All three values are set during student import
-- 5. Foreign keys ensure data integrity
