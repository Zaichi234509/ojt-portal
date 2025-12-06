# Quick Setup Guide - Registration System

## 🚀 3-Step Setup

### Step 1: Run SQL in phpMyAdmin ⚡

1. Open: `http://localhost/phpmyadmin`
2. Select database: `OJT`
3. Click **SQL** tab
4. Copy and paste this code:

```sql
-- Add new columns to students table
ALTER TABLE `students` 
ADD COLUMN `password_hash` VARCHAR(255) NULL AFTER `student_id`,
ADD COLUMN `email` VARCHAR(100) NULL AFTER `name`,
ADD COLUMN `is_registered` TINYINT(1) DEFAULT 0 AFTER `password_hash`,
ADD COLUMN `password_reset_token` VARCHAR(255) NULL AFTER `is_registered`,
ADD COLUMN `token_expiry` DATETIME NULL AFTER `password_reset_token`;

-- Add test email addresses (format: studentid@student.edu)
UPDATE `students` 
SET `email` = CONCAT(LOWER(REPLACE(`student_id`, '-', '')), '@student.edu') 
WHERE `email` IS NULL;

-- Add indexes for better performance
ALTER TABLE `students` ADD INDEX `idx_student_id` (`student_id`);
ALTER TABLE `students` ADD INDEX `idx_email` (`email`);
ALTER TABLE `students` ADD INDEX `idx_is_registered` (`is_registered`);
```

5. Click **Go**
6. You should see: "X rows affected" messages

---

### Step 2: Test Registration ✅

1. **Open registration page:**
   ```
   http://localhost/Codes/student/register.php
   ```

2. **Fill the form:**
   - **Student ID**: `23-23001` (any student from your database)
   - **Email**: `2323001@student.edu` (auto-generated format)
   - **Password**: `testpass123`
   - **Confirm Password**: `testpass123`

3. **Click Register**
   - Should see: "Registration successful!"
   - Redirected to login page

---

### Step 3: Test Login 🔐

1. **Go to login page:**
   ```
   http://localhost/Codes/student/
   ```

2. **Login with registered account:**
   - **Student ID**: `23-23001`
   - **Password**: `testpass123`

3. **Click Login**
   - Should redirect to dashboard
   - See your student information

---

## 🧪 Quick Tests

### ✅ Test Registration Validation

**Test 1: Invalid Student ID/Email**
```
Student ID: 99-99999
Email: wrong@email.com
Password: test123
Expected Result: "Cannot find the Student ID or Email"
```

**Test 2: Password Mismatch**
```
Student ID: 23-23002
Email: 2323002@student.edu
Password: pass123
Confirm: pass456
Expected Result: "Passwords do not match"
```

**Test 3: Already Registered**
```
Student ID: 23-23001 (if already registered)
Expected Result: "This student account is already registered"
```

### ✅ Test Forgot Password

1. **Go to:**
   ```
   http://localhost/Codes/student/forgot_password.php
   ```

2. **Request reset:**
   - Student ID: `23-23001`
   - Email: `2323001@student.edu`

3. **Click the reset link shown**

4. **Set new password:**
   - New Password: `newpass456`
   - Confirm: `newpass456`

5. **Login with new password**

---

## 📋 Error Messages & Fixes

### ❌ "Cannot find the Student ID or Email"

**Meaning:** Student not in database or email doesn't match

**Fix:**
1. Check if student exists:
   ```sql
   SELECT student_id, name, email FROM students WHERE student_id = '23-23001';
   ```

2. If email is NULL, add it:
   ```sql
   UPDATE students SET email = 'student@email.com' WHERE student_id = '23-23001';
   ```

### ❌ "Column 'password_hash' doesn't exist"

**Meaning:** SQL migration not run

**Fix:** Run Step 1 SQL queries again

### ❌ "Account not registered. Please register first."

**Meaning:** Student exists but hasn't registered yet

**Fix:** Student needs to visit `/register.php` first

---

## 🎯 For Your Existing Students

### Option 1: Auto-Register (Quick)

Register all existing students with default password:

```sql
UPDATE students 
SET password_hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    is_registered = 1 
WHERE is_registered = 0;
```
**Default password:** `password`

Tell students to:
1. Login with Student ID + password "password"
2. Go to Profile → Change Password

### Option 2: Let Students Register (Recommended)

1. Ensure all students have email addresses:
   ```sql
   SELECT student_id, name, email FROM students WHERE email IS NULL;
   ```

2. Add missing emails:
   ```sql
   UPDATE students SET email = 'actualemail@domain.com' WHERE student_id = 'XX-XXXXX';
   ```

3. Tell students to visit:
   ```
   http://localhost/Codes/student/register.php
   ```

---

## 📊 Check Registration Status

**View all registered students:**
```sql
SELECT student_id, name, email, is_registered 
FROM students 
ORDER BY is_registered DESC, student_id ASC;
```

**Count registrations:**
```sql
SELECT 
    COUNT(*) as total,
    SUM(is_registered) as registered,
    COUNT(*) - SUM(is_registered) as pending
FROM students;
```

**See who needs to register:**
```sql
SELECT student_id, name, email 
FROM students 
WHERE is_registered = 0;
```

---

## 🔗 New URLs Available

| Page | URL | Purpose |
|------|-----|---------|
| **Registration** | `/student/register.php` | New student signup |
| **Login** | `/student/index.php` | Login (updated) |
| **Forgot Password** | `/student/forgot_password.php` | Request password reset |
| **Dashboard** | `/student/dashboard.php` | After login |

---

## 📱 Updated Login Page

Your login page now has:
- ✅ **"Forgot your password?"** link → Password reset
- ✅ **"Register here"** link → New account creation
- ✅ Password authentication with bcrypt
- ✅ Better error messages

---

## 🎓 For Coordinators

### How to Add New Students

1. **Add to database via admin panel or SQL:**
   ```sql
   INSERT INTO students (student_id, name, email, section_id, gender, hours_completed, total_hours) 
   VALUES ('24-00001', 'John Doe', 'john.doe@email.com', 2, 'Male', 0, 400);
   ```

2. **Give student these instructions:**
   - Visit: `http://localhost/Codes/student/register.php`
   - Enter your Student ID: `24-00001`
   - Enter your Email: `john.doe@email.com`
   - Create a password (minimum 6 characters)
   - Click Register

3. **Student can now login and access the portal**

### Bulk Add Students with Emails

```sql
INSERT INTO students (student_id, name, email, section_id, gender) VALUES
('24-00001', 'Student One', 'student1@email.com', 2, 'Male'),
('24-00002', 'Student Two', 'student2@email.com', 2, 'Female'),
('24-00003', 'Student Three', 'student3@email.com', 2, 'Male');
```

---

## ✅ Verification Checklist

After setup, verify:

- [ ] SQL columns added successfully
- [ ] Can access registration page
- [ ] Can register a new account
- [ ] Can login with registered account
- [ ] Can request password reset
- [ ] Can change password from profile
- [ ] Error messages display correctly
- [ ] Session maintained after login
- [ ] Redirects work properly

---

## 🆘 Need Help?

### Check Error Logs
```
Location: C:\xampp\apache\logs\error.log
```

### Enable PHP Errors (Development Only)
In `c:\xampp\htdocs\Codes\student\config.php`:
```php
define('APP_ENVIRONMENT', 'development');
```

### Test Database Connection
Create `test_db.php`:
```php
<?php
require_once '../admin/PHP/DBconfig.php';
echo $conn ? "✅ Connected!" : "❌ Failed!";
?>
```

---

## 🎉 You're All Set!

Your student portal now has complete authentication:
- ✅ Registration system
- ✅ Secure login
- ✅ Password reset
- ✅ Password change
- ✅ Activity logging

**Test everything, then deploy! 🚀**
