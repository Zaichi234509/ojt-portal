-- ============================================
-- CREATE STUDENT_DOCUMENTS TABLE
-- Run this in phpMyAdmin to create the table
-- ============================================

-- Select the database first
USE `ojt`;

-- Check if table already exists
SHOW TABLES LIKE 'student_documents';

-- If table doesn't exist, create it
CREATE TABLE IF NOT EXISTS `student_documents` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `student_id` INT(11) NOT NULL,
  `document_type` VARCHAR(50) NOT NULL,
  `file_path` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('Pending','Approved','Rejected','Missing') DEFAULT 'Pending',
  `date_submitted` DATE DEFAULT NULL,
  `remarks` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_student_id` (`student_id`),
  KEY `idx_document_type` (`document_type`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_student_documents_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- VERIFY TABLE CREATION
-- ============================================

-- Check table structure
DESCRIBE `student_documents`;

-- Check if any data exists
SELECT COUNT(*) as total_documents FROM `student_documents`;

-- ============================================
-- SAMPLE DATA (Optional - for testing)
-- ============================================

-- Insert sample document for student ID 1
-- Replace with actual student ID from your students table
-- INSERT INTO `student_documents` 
-- (student_id, document_type, file_path, status, date_submitted, remarks)
-- VALUES 
-- (1, 'Registration', '1_Registration_1234567890.pdf', 'Pending', CURDATE(), 'Sample document');

-- ============================================
-- USEFUL QUERIES
-- ============================================

-- View all documents
SELECT 
    sd.id,
    s.student_id,
    s.name as student_name,
    sd.document_type,
    sd.file_path,
    sd.status,
    sd.date_submitted,
    sd.remarks
FROM student_documents sd
JOIN students s ON sd.student_id = s.id
ORDER BY sd.date_submitted DESC;

-- Count documents by type
SELECT 
    document_type,
    COUNT(*) as count,
    SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected
FROM student_documents
GROUP BY document_type;

-- View documents for specific student (replace 1 with actual student ID)
SELECT * FROM student_documents WHERE student_id = 1;

-- ============================================
-- TROUBLESHOOTING
-- ============================================

-- If foreign key fails, check if students table exists
SHOW TABLES LIKE 'students';

-- If students table doesn't have 'id' column, check structure
DESCRIBE students;

-- Drop table if you need to recreate it (BE CAREFUL - DELETES ALL DATA!)
-- DROP TABLE IF EXISTS `student_documents`;
