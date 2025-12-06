# Student Registration & Password Reset Guide

## 🎯 Overview

Complete authentication system with registration, login, and password reset functionality for the student portal.

---

## 📋 Features Implemented

### ✅ Student Registration
- **Validation**: Student ID and Email must exist in database
- **Security**: Password hashing with bcrypt
- **Verification**: Checks if already registered
- **Error Handling**: Clear error messages

### ✅ Secure Login
- **Authentication**: Password verification using `password_verify()`
- **Session Management**: Secure session handling
- **Activity Logging**: Login activities tracked
- **Status Check**: Only registered students can login

### ✅ Password Reset
- **Token-Based**: Secure reset tokens (64 characters)
- **Time-Limited**: Tokens expire after 1 hour
- **Validation**: Student ID and Email verification
- **Security**: One-time use tokens

---

## 🗄️ Database Setup

### Step 1: Run SQL Migrations

Open phpMyAdmin and run these queries on your `OJT` database:

```sql
-- Add password and registration columns
ALTER TABLE `students` 
ADD COLUMN `password_hash` VARCHAR(255) NULL AFTER `student_id`,
ADD COLUMN `email` VARCHAR(100) NULL AFTER `name`,
ADD COLUMN `is_registered` TINYINT(1) DEFAULT 0 AFTER `password_hash`,
ADD COLUMN `password_reset_token` VARCHAR(255) NULL AFTER `is_registered`,
ADD COLUMN `token_expiry` DATETIME NULL AFTER `password_reset_token`;

-- Add email addresses (for testing - update with real emails)
UPDATE `students` 
SET `email` = CONCAT(LOWER(REPLACE(`student_id`, '-', '')), '@student.edu') 
WHERE `email` IS NULL;

-- Add indexes for performance
ALTER TABLE `students` ADD INDEX `idx_student_id` (`student_id`);
ALTER TABLE `students` ADD INDEX `idx_email` (`email`);
ALTER TABLE `students` ADD INDEX `idx_is_registered` (`is_registered`);
ALTER TABLE `students` ADD INDEX `idx_reset_token` (`password_reset_token`);
```

### Step 2: Verify Structure

Check the `students` table structure:

```sql
DESCRIBE students;
```

You should see these new columns:
- `password_hash` VARCHAR(255)
- `email` VARCHAR(100)
- `is_registered` TINYINT(1)
- `password_reset_token` VARCHAR(255)
- `token_expiry` DATETIME

---

## 🚀 How It Works

### 1️⃣ Student Registration Flow

```
1. Student visits: /student/register.php
2. Enters: Student ID, Email, Password, Confirm Password
3. System validates:
   ✓ All fields filled
   ✓ Passwords match
   ✓ Email format valid
   ✓ Student ID + Email exist in database
   ✓ Not already registered
4. System creates:
   ✓ Hashed password
   ✓ Sets is_registered = 1
   ✓ Logs activity
5. Redirects to login page
```

**Error Messages:**
- ❌ "Cannot find the Student ID or Email" - Not in database
- ❌ "This student account is already registered" - Already signed up
- ❌ "Passwords do not match" - Confirmation doesn't match
- ❌ "All fields are required" - Missing information

### 2️⃣ Login Flow

```
1. Student visits: /student/index.php
2. Enters: Student ID, Password
3. System checks:
   ✓ Student exists
   ✓ is_registered = 1
   ✓ Password matches hash
4. Creates session
5. Redirects to dashboard
```

**Error Messages:**
- ❌ "Account not registered. Please register first." - Not registered
- ❌ "Invalid student ID or password" - Wrong credentials

### 3️⃣ Password Reset Flow

```
Step 1: Request Reset
1. Visit: /student/forgot_password.php
2. Enter: Student ID, Email
3. System validates:
   ✓ Student exists
   ✓ Is registered
   ✓ Email matches
4. Generates secure token (64 chars)
5. Saves token + expiry (1 hour)
6. Shows reset link

Step 2: Reset Password
1. Click reset link with token
2. Enter: New Password, Confirm Password
3. System validates:
   ✓ Token exists
   ✓ Token not expired
   ✓ Passwords match
4. Updates password
5. Clears token
6. Redirects to login
```

**Error Messages:**
- ❌ "Cannot find the Student ID or Email" - Not found
- ❌ "Invalid or expired reset link" - Token expired/used
- ❌ "Passwords do not match" - Confirmation failed

---

## 📱 User Interface

### Registration Page
- Clean form with 4 fields
- Real-time client-side validation
- Helpful instructions
- Link back to login

### Login Page
- Student ID + Password
- "Forgot Password" link
- "Register here" link

### Forgot Password Page
- Two-step process
- Email would be sent (production)
- Token-based reset
- Security tips

### Success Page
- Reset link display
- Expiry information
- Security warnings

---

## 🔒 Security Features

### Password Hashing
```php
// Registration & Password Change
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// Login Verification
password_verify($password, $password_hash)
```

### Token Generation
```php
// 64-character random token
$token = bin2hex(random_bytes(32));
```

### SQL Injection Prevention
```php
// Prepared statements everywhere
$stmt = $conn->prepare("SELECT * FROM students WHERE student_id = ?");
$stmt->bind_param("s", $student_id);
```

### Session Security
- Session timeout (1 hour)
- Secure session name
- Activity logging

---

## 🧪 Testing Guide

### Test Registration

1. **Valid Registration**
   ```
   Student ID: 23-23001
   Email: 2323001@student.edu (or email from database)
   Password: testpass123
   Confirm: testpass123
   Expected: Success → Redirect to login
   ```

2. **Invalid Student ID/Email**
   ```
   Student ID: 99-99999
   Email: wrong@email.com
   Expected: "Cannot find the Student ID or Email"
   ```

3. **Already Registered**
   ```
   Student ID: 23-23001 (if already registered)
   Expected: "This student account is already registered"
   ```

4. **Password Mismatch**
   ```
   Password: pass123
   Confirm: pass456
   Expected: "Passwords do not match"
   ```

### Test Login

1. **Valid Login (Registered User)**
   ```
   Student ID: 23-23001
   Password: testpass123
   Expected: Success → Dashboard
   ```

2. **Unregistered User**
   ```
   Student ID: 23-23002 (not registered)
   Password: anything
   Expected: "Account not registered. Please register first."
   ```

3. **Wrong Password**
   ```
   Student ID: 23-23001
   Password: wrongpass
   Expected: "Invalid student ID or password"
   ```

### Test Password Reset

1. **Request Reset (Valid)**
   ```
   Student ID: 23-23001
   Email: 2323001@student.edu
   Expected: Success → Reset link shown
   ```

2. **Invalid Student/Email**
   ```
   Student ID: 99-99999
   Email: wrong@email.com
   Expected: "Cannot find the Student ID or Email"
   ```

3. **Reset with Valid Token**
   ```
   Click reset link
   New Password: newpass123
   Confirm: newpass123
   Expected: Success → Redirect to login
   ```

4. **Expired Token**
   ```
   Wait 1+ hour, then try reset link
   Expected: "Invalid or expired reset link"
   ```

---

## 📊 Database Queries Reference

All queries are documented in `SQL_QUERIES.sql`

### Key Queries:

**Check Registration Status:**
```sql
SELECT id, student_id, name, email, is_registered 
FROM students 
WHERE student_id = '23-23001';
```

**View Registered Students:**
```sql
SELECT student_id, name, email, is_registered, created_at 
FROM students 
WHERE is_registered = 1;
```

**View Pending Registrations:**
```sql
SELECT student_id, name, email 
FROM students 
WHERE is_registered = 0;
```

**Check Active Reset Tokens:**
```sql
SELECT student_id, name, email, token_expiry 
FROM students 
WHERE password_reset_token IS NOT NULL 
AND token_expiry > NOW();
```

**Clear Expired Tokens (Maintenance):**
```sql
UPDATE students 
SET password_reset_token = NULL, token_expiry = NULL 
WHERE token_expiry < NOW() AND token_expiry IS NOT NULL;
```

---

## 📂 Files Created

```
student/
├── register.php                          # Registration page
├── forgot_password.php                   # Password reset request
├── forgot_password_success.php           # Reset link display
├── SQL_QUERIES.sql                       # All SQL queries
├── REGISTRATION_GUIDE.md                 # This file
├── auth/
│   ├── register.php                      # Registration handler
│   ├── login.php                         # Login handler (updated)
│   ├── forgot_password_handler.php       # Reset request handler
│   └── reset_password_handler.php        # Password reset handler
└── actions/
    └── update_password.php               # Change password (updated)
```

---

## ⚙️ Configuration

### Email Setup (Production)

In production, you should send actual emails for password reset:

```php
// In forgot_password_handler.php, add:
use PHPMailer\PHPMailer\PHPMailer;

$mail = new PHPMailer(true);
$mail->setFrom('noreply@ojt.edu', 'OJT System');
$mail->addAddress($student['email'], $student['name']);
$mail->Subject = 'Password Reset Request';
$mail->Body = "Click here to reset: https://yourdomain.com/student/forgot_password.php?token=$token";
$mail->send();
```

### Environment Variables

Create `.env` file:
```
DB_HOST=localhost
DB_NAME=OJT
DB_USER=root
DB_PASS=
SESSION_TIMEOUT=3600
TOKEN_EXPIRY=3600
```

---

## 🔧 Troubleshooting

### Issue: "Cannot find the Student ID or Email"

**Causes:**
1. Student not added to database by coordinator
2. Email not set in database
3. Typo in Student ID or Email

**Solutions:**
1. Verify student exists:
   ```sql
   SELECT * FROM students WHERE student_id = '23-23001';
   ```
2. Add email if NULL:
   ```sql
   UPDATE students SET email = 'student@email.com' WHERE student_id = '23-23001';
   ```

### Issue: Password reset link doesn't work

**Causes:**
1. Token expired (>1 hour)
2. Token already used
3. Database not updated

**Solutions:**
1. Request new reset link
2. Check token expiry:
   ```sql
   SELECT token_expiry FROM students WHERE student_id = '23-23001';
   ```

### Issue: Can't login after registration

**Causes:**
1. `is_registered` not set to 1
2. Password not hashed correctly

**Solutions:**
1. Check registration status:
   ```sql
   SELECT is_registered, password_hash FROM students WHERE student_id = '23-23001';
   ```
2. Manually set registered:
   ```sql
   UPDATE students SET is_registered = 1 WHERE student_id = '23-23001';
   ```

---

## 📈 Analytics & Monitoring

### Track Registration Activity

```sql
-- Count registered students
SELECT COUNT(*) as registered_count 
FROM students 
WHERE is_registered = 1;

-- Recent registrations
SELECT student_id, name, created_at 
FROM students 
WHERE is_registered = 1 
ORDER BY created_at DESC 
LIMIT 10;

-- Registration rate by section
SELECT sec.name, 
       COUNT(*) as total,
       SUM(is_registered) as registered,
       ROUND(SUM(is_registered) / COUNT(*) * 100, 2) as percentage
FROM students s
JOIN sections sec ON s.section_id = sec.id
GROUP BY sec.id;
```

### Monitor Password Resets

```sql
-- Recent password reset activities
SELECT student_id, activity, created_at 
FROM monitoring 
WHERE activity LIKE '%password%' 
ORDER BY created_at DESC 
LIMIT 20;

-- Active reset tokens
SELECT COUNT(*) as active_tokens 
FROM students 
WHERE password_reset_token IS NOT NULL 
AND token_expiry > NOW();
```

---

## ✅ Deployment Checklist

- [ ] Run SQL migrations on production database
- [ ] Update email addresses for all students
- [ ] Configure email server (SMTP/PHPMailer)
- [ ] Set up HTTPS/SSL certificate
- [ ] Test registration with real emails
- [ ] Test password reset email delivery
- [ ] Enable error logging
- [ ] Set session timeout appropriately
- [ ] Add rate limiting for registration
- [ ] Monitor failed login attempts
- [ ] Regular token cleanup (cron job)

---

## 🎓 Coordinator Instructions

### Adding Students for Registration

1. **Add student to database:**
   ```sql
   INSERT INTO students (student_id, name, email, section_id, gender) 
   VALUES ('24-00001', 'New Student', 'student@email.com', 2, 'Male');
   ```

2. **Provide credentials:**
   - Give student their Student ID
   - Verify email address
   - Direct to: `http://yoursite.com/student/register.php`

3. **Monitor registrations:**
   ```sql
   SELECT student_id, name, email, is_registered 
   FROM students 
   ORDER BY created_at DESC;
   ```

### Helping with Password Reset

1. **Verify student identity**
2. **Check registration status:**
   ```sql
   SELECT is_registered FROM students WHERE student_id = 'XX-XXXXX';
   ```
3. **Manually reset if needed:**
   ```sql
   UPDATE students 
   SET password_hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' 
   WHERE student_id = 'XX-XXXXX';
   -- Default password: "password"
   ```

---

## 🎉 Success!

Your student portal now has:
- ✅ Secure registration system
- ✅ Password authentication
- ✅ Password reset functionality
- ✅ Complete activity logging
- ✅ Error handling & validation
- ✅ Mobile-responsive design

**Students can now independently register and manage their accounts!**
