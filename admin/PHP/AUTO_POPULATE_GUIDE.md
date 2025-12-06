# Auto-Populate Department, Program & Section Guide

## ✅ What's Implemented

The system now **automatically populates** `department_id`, `program_id`, and `section_id` for every student during import based on the coordinator who uploads the masterlist.

---

## 🎯 How It Works

### **Auto-Population Logic:**

```
┌─────────────────────────────────────────────┐
│ Coordinator Logs In                         │
│ ↓                                            │
│ System gets coordinator's department_id     │
│ ↓                                            │
│ Coordinator selects program from dropdown   │
│ ↓                                            │
│ Coordinator uploads student masterlist      │
│ ↓                                            │
│ System creates section                      │
│ ↓                                            │
│ For each student in Excel:                  │
│   ✓ department_id = coordinator's dept      │
│   ✓ program_id = selected program           │
│   ✓ section_id = newly created section      │
│   ✓ email = from Excel                      │
│   ✓ hours_completed = 0                     │
│   ✓ total_hours = 400                       │
│   ✓ gender = Male (default)                 │
└─────────────────────────────────────────────┘
```

---

## 📊 Database Changes Required

### **Step 1: Add Columns to students Table**

Run these queries in phpMyAdmin:

```sql
-- Add department_id column
ALTER TABLE `students` 
ADD COLUMN `department_id` INT(11) NULL AFTER `section_id`,
ADD INDEX `idx_department_id` (`department_id`);

-- Add program_id column
ALTER TABLE `students` 
ADD COLUMN `program_id` INT(11) NULL AFTER `department_id`,
ADD INDEX `idx_program_id` (`program_id`);
```

### **Step 2: Add Foreign Key Constraints (Optional)**

```sql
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
```

### **Step 3: Update Existing Students**

```sql
-- Auto-populate department and program for existing students
UPDATE `students` s
JOIN `sections` sec ON s.`section_id` = sec.`id`
JOIN `programs` p ON sec.`program_id` = p.`id`
SET 
    s.`department_id` = p.`department_id`,
    s.`program_id` = p.`id`
WHERE s.`department_id` IS NULL OR s.`program_id` IS NULL;
```

---

## 🔄 Complete students Table Structure

After running the SQL queries, your `students` table will have:

```
students
├── id (Primary Key)
├── student_id (Unique)
├── password_hash
├── is_registered
├── password_reset_token
├── token_expiry
├── name
├── email
├── section_id          ← Links to sections table
├── department_id       ← ✨ NEW: Auto-populated
├── program_id          ← ✨ NEW: Auto-populated
├── gender
├── company
├── hours_completed
├── total_hours
└── created_at
```

---

## 📝 Code Changes Made

### **1. Updated INSERT Statement**

**Old:**
```php
INSERT INTO students (student_id, name, section_id, gender) 
VALUES (?, ?, ?, ?)
```

**New:**
```php
INSERT INTO students (student_id, name, email, section_id, department_id, program_id, gender, hours_completed, total_hours) 
VALUES (?, ?, ?, ?, ?, ?, ?, 0, 400)
```

### **2. Auto-Population Code**

```php
// Get coordinator's department
$department_id = $_SESSION['department_id'];

// Get selected program from form
$program_id = $_POST['program_id'];

// Create section
$section_id = $conn->insert_id;

// Insert student with auto-populated values
$stmt->bind_param("sssiiis", 
    $student_id,      // From Excel
    $name,            // From Excel
    $email,           // From Excel
    $section_id,      // Auto: Created section
    $department_id,   // Auto: Coordinator's department
    $program_id,      // Auto: Selected program
    $gender           // Default: Male
);
```

### **3. Duplicate Detection**

Added check to skip existing student IDs:

```php
// Check if student_id already exists
$check_stmt = $conn->prepare("SELECT id FROM students WHERE student_id = ?");
$check_stmt->bind_param("s", $student_id);
$check_stmt->execute();
if ($check_stmt->get_result()->num_rows > 0) {
    $skipped_count++;
    continue; // Skip duplicate
}
```

### **4. Enhanced Success Message**

```php
"Successfully imported 30 students into section 'BSIT 3-1' (2 duplicate student IDs skipped)"
```

---

## 🎨 UI Changes

### **Info Alert Added:**

```
┌────────────────────────────────────────────────────┐
│ ℹ️ Auto-populated: Students will be automatically │
│ assigned to your department (BSITE Department)     │
│ and the selected program below.                    │
└────────────────────────────────────────────────────┘
```

This appears at the top of the form to inform coordinators.

---

## 🧪 Testing Workflow

### **Test the Auto-Population:**

1. **Login as Coordinator**
   - Department: BSITE

2. **Go to Section Management**
   - See info message with your department name

3. **Fill Form:**
   - Section Name: `BSIT 3-1`
   - Program: `Bachelor of Science in Information Technology`

4. **Upload Masterlist:**
   - 30 students in Excel

5. **Submit**

6. **Verify Database:**
   ```sql
   SELECT 
       s.student_id,
       s.name,
       d.name as department,
       p.name as program,
       sec.name as section
   FROM students s
   JOIN departments d ON s.department_id = d.id
   JOIN programs p ON s.program_id = p.id
   JOIN sections sec ON s.section_id = sec.id
   WHERE sec.name = 'BSIT 3-1';
   ```

7. **Expected Result:**
   - All 30 students have:
     - ✅ `department_id` = BSITE's ID
     - ✅ `program_id` = BSIT's ID
     - ✅ `section_id` = BSIT 3-1's ID

---

## 📊 Example Data Flow

### **Scenario: BSITE Coordinator Imports Students**

**Coordinator:**
- Name: Prof. Juan Dela Cruz
- Department: BSITE (department_id = 2)

**Form Selection:**
- Section: BSIT 3-1
- Program: BS Information Technology (program_id = 5)

**Excel Data:**
```
Student_id | Email                | Student_name
23-23001   | 2323001@student.edu  | Pedro Santos
23-23002   | 2323002@student.edu  | Maria Garcia
```

**Database After Import:**

```sql
-- students table
+-----+------------+---------------------+------------+---------------+------------+--------+
| id  | student_id | email               | section_id | department_id | program_id | name   |
+-----+------------+---------------------+------------+---------------+------------+--------+
| 101 | 23-23001   | 2323001@student.edu | 15         | 2             | 5          | Pedro  |
| 102 | 23-23002   | 2323002@student.edu | 15         | 2             | 5          | Maria  |
+-----+------------+---------------------+------------+---------------+------------+--------+
```

Where:
- `section_id = 15` → BSIT 3-1
- `department_id = 2` → BSITE Department
- `program_id = 5` → BS Information Technology

---

## 🔍 Verification Queries

### **Check Student Assignment:**

```sql
-- View students with full details
SELECT 
    s.student_id,
    s.name,
    d.name as department,
    p.name as program,
    sec.name as section,
    s.email
FROM students s
LEFT JOIN departments d ON s.department_id = d.id
LEFT JOIN programs p ON s.program_id = p.id
LEFT JOIN sections sec ON s.section_id = sec.id
ORDER BY s.created_at DESC
LIMIT 20;
```

### **Count by Department:**

```sql
SELECT 
    d.name as department,
    COUNT(s.id) as student_count
FROM departments d
LEFT JOIN students s ON d.id = s.department_id
GROUP BY d.id
ORDER BY student_count DESC;
```

### **Count by Program:**

```sql
SELECT 
    p.name as program,
    d.name as department,
    COUNT(s.id) as student_count
FROM programs p
JOIN departments d ON p.department_id = d.id
LEFT JOIN students s ON p.id = s.program_id
GROUP BY p.id
ORDER BY student_count DESC;
```

---

## ✅ Benefits

### **1. Data Consistency**
- ✅ No manual entry errors
- ✅ Department always correct
- ✅ Program matches section

### **2. Simplified Workflow**
- ✅ Coordinator doesn't enter dept manually
- ✅ System knows coordinator's dept
- ✅ Auto-assigns to correct dept

### **3. Better Reporting**
- ✅ Query students by department
- ✅ Query students by program
- ✅ Cross-department analytics

### **4. Data Integrity**
- ✅ Foreign key constraints
- ✅ No orphaned records
- ✅ Cascade updates

---

## 🚨 Important Notes

### **1. Column Order Matters**

If columns already exist, the ALTER query will fail. Run one at a time and skip duplicates.

### **2. Existing Students**

Run the UPDATE query to populate dept/program for students already in the database.

### **3. Coordinator Assignment**

Ensure all coordinators have `department_id` in the `users` table.

### **4. Program Selection**

The dropdown only shows programs in the coordinator's department.

---

## 📋 Complete SQL Script

Save as `ALTER_STUDENTS_TABLE.sql`:

```sql
-- Check existing structure
DESCRIBE `students`;

-- Add columns (skip if exists)
ALTER TABLE `students` 
ADD COLUMN `department_id` INT(11) NULL AFTER `section_id`,
ADD INDEX `idx_department_id` (`department_id`);

ALTER TABLE `students` 
ADD COLUMN `program_id` INT(11) NULL AFTER `department_id`,
ADD INDEX `idx_program_id` (`program_id`);

-- Add foreign keys (optional)
ALTER TABLE `students` 
ADD CONSTRAINT `fk_student_department` 
FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) 
ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE `students` 
ADD CONSTRAINT `fk_student_program` 
FOREIGN KEY (`program_id`) REFERENCES `programs`(`id`) 
ON DELETE SET NULL ON UPDATE CASCADE;

-- Update existing students
UPDATE `students` s
JOIN `sections` sec ON s.`section_id` = sec.`id`
JOIN `programs` p ON sec.`program_id` = p.`id`
SET 
    s.`department_id` = p.`department_id`,
    s.`program_id` = p.`id`
WHERE s.`department_id` IS NULL OR s.`program_id` IS NULL;

-- Verify
SELECT 
    s.student_id,
    s.name,
    d.name as department,
    p.name as program,
    sec.name as section
FROM students s
LEFT JOIN departments d ON s.department_id = d.id
LEFT JOIN programs p ON s.program_id = p.id
LEFT JOIN sections sec ON s.section_id = sec.id
LIMIT 10;
```

---

## 🎉 Summary

**What happens now when a coordinator uploads a masterlist:**

1. ✅ System gets coordinator's `department_id`
2. ✅ Coordinator selects `program_id` from dropdown
3. ✅ System creates new section
4. ✅ Each student gets:
   - `department_id` from coordinator
   - `program_id` from selection
   - `section_id` from new section
   - `email` from Excel
   - Default values for hours

**No manual entry needed! Fully automated! 🚀**
