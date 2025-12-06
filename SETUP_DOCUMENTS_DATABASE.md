# 🗄️ Student Documents Database Setup Guide

## Quick Setup (3 Steps)

### **Step 1: Check Current Setup**
Visit this URL in your browser:
```
http://localhost/Codes/CHECK_DATABASE_SETUP.php
```

This will show you what's missing and what needs to be created.

---

### **Step 2: Create the Table**

#### **Option A: Using phpMyAdmin (Recommended)**

1. Open phpMyAdmin:
   ```
   http://localhost/phpmyadmin
   ```

2. Select database: **`ojt`** (or **`OJT`**)

3. Click the **"SQL"** tab

4. Copy and paste this SQL:
   ```sql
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
     CONSTRAINT `fk_student_documents_student` 
       FOREIGN KEY (`student_id`) 
       REFERENCES `students` (`id`) 
       ON DELETE CASCADE ON UPDATE CASCADE
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
   ```

5. Click **"Go"**

6. You should see: ✅ **"Query OK"**

#### **Option B: Using SQL File**

1. Open the file: `CREATE_STUDENT_DOCUMENTS_TABLE.sql`

2. Copy all the SQL commands

3. Run in phpMyAdmin as described above

---

### **Step 3: Verify Setup**

1. Refresh the check page:
   ```
   http://localhost/Codes/CHECK_DATABASE_SETUP.php
   ```

2. You should see:
   - ✅ Database connection - OK
   - ✅ Students table - EXISTS
   - ✅ student_documents table - EXISTS
   - ✅ Upload directory - EXISTS

---

## 📋 Table Structure Explained

### **Columns:**

| Column | Type | Purpose |
|--------|------|---------|
| `id` | INT | Primary key (auto-increment) |
| `student_id` | INT | Links to students table |
| `document_type` | VARCHAR(50) | Type of document (Registration, MCA, etc.) |
| `file_path` | VARCHAR(255) | Filename stored in uploads folder |
| `status` | ENUM | Pending / Approved / Rejected / Missing |
| `date_submitted` | DATE | When student uploaded |
| `remarks` | TEXT | Coordinator's feedback |
| `created_at` | TIMESTAMP | Record creation time |
| `updated_at` | TIMESTAMP | Last update time |

### **Indexes:**
- Primary key on `id`
- Index on `student_id` (for fast lookups)
- Index on `document_type` (for filtering)
- Index on `status` (for status queries)

### **Foreign Key:**
- Links `student_id` to `students.id`
- CASCADE delete (if student deleted, documents deleted too)

---

## 🧪 Test After Setup

### **Test 1: Check Table**
In phpMyAdmin SQL tab:
```sql
DESCRIBE student_documents;
```
Should show all columns.

### **Test 2: Insert Test Data**
```sql
-- Replace student_id with actual ID from students table
INSERT INTO `student_documents` 
(student_id, document_type, file_path, status, date_submitted)
VALUES 
(1, 'Registration', 'test_file.pdf', 'Pending', CURDATE());
```

### **Test 3: Query Test Data**
```sql
SELECT * FROM student_documents;
```
Should show your test record.

### **Test 4: Clean Up Test**
```sql
DELETE FROM student_documents WHERE file_path = 'test_file.pdf';
```

---

## 🔍 Useful Queries

### **View All Documents with Student Names:**
```sql
SELECT 
    sd.id,
    s.student_id,
    s.name as student_name,
    sd.document_type,
    sd.file_path,
    sd.status,
    sd.date_submitted
FROM student_documents sd
JOIN students s ON sd.student_id = s.id
ORDER BY sd.date_submitted DESC;
```

### **Count Documents by Status:**
```sql
SELECT 
    status,
    COUNT(*) as count
FROM student_documents
GROUP BY status;
```

### **Documents for Specific Student:**
```sql
-- Replace 'YOUR-STUDENT-ID' with actual student_id
SELECT * 
FROM student_documents 
WHERE student_id = (SELECT id FROM students WHERE student_id = 'YOUR-STUDENT-ID');
```

### **Pending Documents:**
```sql
SELECT 
    s.student_id,
    s.name,
    sd.document_type,
    sd.date_submitted
FROM student_documents sd
JOIN students s ON sd.student_id = s.id
WHERE sd.status = 'Pending'
ORDER BY sd.date_submitted ASC;
```

---

## 🚨 Troubleshooting

### **Error: Table already exists**
✅ **Good!** Table is already created. Skip to Step 3.

### **Error: Cannot add foreign key constraint**
**Cause:** `students` table doesn't have `id` column or structure mismatch.

**Fix:**
```sql
-- Check students table structure
DESCRIBE students;

-- If 'id' column exists, try without foreign key:
CREATE TABLE `student_documents` (
  -- ... same columns as above ...
  -- Remove the CONSTRAINT line
);
```

### **Error: Unknown database 'ojt'**
**Cause:** Database name is different.

**Fix:** Check your database name:
```sql
SHOW DATABASES;
```
Use the correct name (might be `OJT` with capitals).

### **No records showing**
**Cause:** Students haven't uploaded yet.

**Solution:**
1. Login to student portal
2. Go to Documents page
3. Upload a test file
4. Check if it appears in database

---

## 📂 Complete Setup Checklist

- [ ] phpMyAdmin accessible
- [ ] Database `ojt` exists
- [ ] Table `students` exists
- [ ] Table `student_documents` created
- [ ] Foreign key constraint working
- [ ] Upload directory exists: `C:\xampp\htdocs\Codes\uploads\student_documents\`
- [ ] Upload directory has write permissions
- [ ] Test upload works
- [ ] Files visible in coordinator portal
- [ ] Status update works

---

## 🎯 Quick Command Reference

### **Create Table:**
```sql
CREATE TABLE IF NOT EXISTS `student_documents` (...);
```

### **Drop Table (DANGER - Deletes all data!):**
```sql
DROP TABLE IF EXISTS `student_documents`;
```

### **Check if Table Exists:**
```sql
SHOW TABLES LIKE 'student_documents';
```

### **View Table Structure:**
```sql
DESCRIBE student_documents;
```

### **Count Records:**
```sql
SELECT COUNT(*) FROM student_documents;
```

---

## ✅ After Setup

Once everything is set up:

1. **Students can:**
   - Upload documents through their portal
   - See submission status
   - Re-submit rejected documents

2. **Coordinators can:**
   - View all student documents
   - Approve/Reject submissions
   - Add remarks/feedback
   - Download files

3. **System tracks:**
   - Who uploaded what
   - When it was submitted
   - Current status
   - Coordinator actions

---

## 📞 Need Help?

If you see errors:
1. Run `CHECK_DATABASE_SETUP.php` first
2. Check the error message
3. Look for the error in Troubleshooting section above
4. Check phpMyAdmin error logs

---

**Setup Complete!** 🎉

The database is ready for student document management!
