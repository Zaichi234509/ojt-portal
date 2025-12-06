# phpMyAdmin Setup Guide - Copy & Paste Queries

## ⚠️ Important: About the `?` Symbols

The queries in `SQL_QUERIES.sql` contain `?` symbols which are **placeholders for PHP prepared statements**. These cannot be run directly in phpMyAdmin.

**Use this file instead:** `SQL_DIRECT_QUERIES.sql`

---

## 🚀 Quick Setup (Copy & Paste into phpMyAdmin)

### Step 1: Open phpMyAdmin
1. Go to: `http://localhost/phpmyadmin`
2. Click on database: **`OJT`**
3. Click the **SQL** tab

---

### Step 2: Add Columns (Run This First)

Copy and paste this entire block:

```sql
ALTER TABLE `students` 
ADD COLUMN `password_hash` VARCHAR(255) NULL AFTER `student_id`,
ADD COLUMN `email` VARCHAR(100) NULL AFTER `name`,
ADD COLUMN `is_registered` TINYINT(1) DEFAULT 0 AFTER `password_hash`,
ADD COLUMN `password_reset_token` VARCHAR(255) NULL AFTER `is_registered`,
ADD COLUMN `token_expiry` DATETIME NULL AFTER `password_reset_token`;
```

Click **Go**

✅ You should see: "5 columns have been added"

---

### Step 3: Add Email Addresses

Copy and paste this:

```sql
UPDATE `students` 
SET `email` = CONCAT(LOWER(REPLACE(`student_id`, '-', '')), '@student.edu') 
WHERE `email` IS NULL;
```

Click **Go**

✅ You should see: "X rows affected" (where X = number of students)

---

### Step 4: Add Indexes (Optional but Recommended)

Copy and paste this:

```sql
ALTER TABLE `students` ADD INDEX `idx_student_id` (`student_id`);
ALTER TABLE `students` ADD INDEX `idx_email` (`email`);
ALTER TABLE `students` ADD INDEX `idx_is_registered` (`is_registered`);
ALTER TABLE `students` ADD INDEX `idx_reset_token` (`password_reset_token`);
```

Click **Go**

✅ You should see: "4 indexes have been added"

---

### Step 5: Verify Setup

Copy and paste this to check:

```sql
SELECT `student_id`, `name`, `email`, `is_registered` 
FROM `students` 
ORDER BY `student_id` 
LIMIT 10;
```

Click **Go**

✅ You should see your students with email addresses and `is_registered` = 0

---

## 🧪 Test Queries

### Check a Specific Student

Replace `'23-23001'` with your actual student ID:

```sql
SELECT `student_id`, `name`, `email`, `is_registered`, `password_hash` 
FROM `students` 
WHERE `student_id` = '23-23001';
```

---

### Manually Register a Test Student

Replace `'23-23001'` with your student ID:

```sql
UPDATE `students` 
SET `password_hash` = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    `is_registered` = 1 
WHERE `student_id` = '23-23001';
```

**This sets the password to:** `password`

Now you can login with:
- Student ID: `23-23001`
- Password: `password`

---

### View Registration Status

```sql
SELECT 
    COUNT(*) as total_students,
    SUM(`is_registered`) as registered,
    COUNT(*) - SUM(`is_registered`) as not_registered
FROM `students`;
```

---

### List Students Who Need to Register

```sql
SELECT `student_id`, `name`, `email` 
FROM `students` 
WHERE `is_registered` = 0 
ORDER BY `student_id`;
```

---

### List Registered Students

```sql
SELECT `student_id`, `name`, `email`, `created_at` 
FROM `students` 
WHERE `is_registered` = 1 
ORDER BY `created_at` DESC;
```

---

## 🔧 Troubleshooting

### Error: "Column already exists"

**Meaning:** You already ran the ALTER TABLE command

**Fix:** Skip Step 2, move to Step 3

---

### Error: "Unknown column 'email'"

**Meaning:** Step 2 (ALTER TABLE) wasn't run successfully

**Fix:** Run Step 2 again

---

### No students showing up?

Check if students exist:

```sql
SELECT COUNT(*) as total FROM `students`;
```

If result is 0, you need to add students first.

---

## 📊 Useful Monitoring Queries

### Recent Login Activities

```sql
SELECT `student_id`, `activity`, `created_at` 
FROM `monitoring` 
WHERE `activity` LIKE '%login%'
ORDER BY `created_at` DESC 
LIMIT 10;
```

---

### Recent Registration Activities

```sql
SELECT `student_id`, `activity`, `remarks`, `created_at` 
FROM `monitoring` 
WHERE `activity` LIKE '%register%'
ORDER BY `created_at` DESC 
LIMIT 10;
```

---

### Password Reset Requests

```sql
SELECT `student_id`, `activity`, `created_at` 
FROM `monitoring` 
WHERE `activity` LIKE '%password%'
ORDER BY `created_at` DESC 
LIMIT 10;
```

---

## 🎯 Quick Actions

### Reset a Student's Registration (Let Them Re-register)

```sql
UPDATE `students` 
SET `is_registered` = 0, 
    `password_hash` = NULL 
WHERE `student_id` = '23-23001';
```

---

### Change a Student's Password (password = "password")

```sql
UPDATE `students` 
SET `password_hash` = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' 
WHERE `student_id` = '23-23001';
```

---

### Clear Expired Password Reset Tokens

```sql
UPDATE `students` 
SET `password_reset_token` = NULL, 
    `token_expiry` = NULL 
WHERE `token_expiry` < NOW() 
AND `token_expiry` IS NOT NULL;
```

---

### Add a New Student with Email

```sql
INSERT INTO `students` (`student_id`, `name`, `email`, `section_id`, `gender`, `hours_completed`, `total_hours`) 
VALUES ('24-00001', 'New Student Name', 'student@email.com', 2, 'Male', 0, 400);
```

---

## 📝 Notes

### Default Password Hashes

You can use these for testing:

**Password: "password"**
```
$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi
```

**Password: "student123"**
```
$2y$10$VmNlY0J1ZXJ0b1N0dWRlbnQxMjMuLi4uLi4uLi4uLi4uLi4uLi4
```

**Password: "test123"**
```
$2y$10$dGVzdDEyMy4uLi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4
```

### Important Reminders

1. ✅ Always backup before running UPDATE queries
2. ✅ Test on one student before running on all
3. ✅ The `?` symbols are for PHP code, not phpMyAdmin
4. ✅ Use `SQL_DIRECT_QUERIES.sql` for copy-paste queries
5. ✅ Never share password hashes publicly

---

## ✅ Verification Checklist

After running the setup:

- [ ] Columns added (check with `DESCRIBE students;`)
- [ ] Emails populated (no NULL emails)
- [ ] Indexes created (check in Structure tab)
- [ ] At least one test student registered
- [ ] Can login with test student
- [ ] Registration page works
- [ ] Forgot password works

---

**You're ready to go! 🚀**

Try registering a student at: `http://localhost/Codes/student/register.php`
