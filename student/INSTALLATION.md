# Installation & Setup Guide

## 📋 Prerequisites Checklist

Before you begin, ensure you have:

- [ ] **XAMPP** installed (Apache + MySQL + PHP)
- [ ] **Modern web browser** (Chrome, Firefox, Safari, or Edge)
- [ ] **Database** named `OJT` created and populated with the SQL dump
- [ ] **Admin panel** already set up at `c:\xampp\htdocs\Codes\admin\`

---

## 🚀 Step-by-Step Installation

### Step 1: Verify Database Connection

1. **Check Database Configuration**
   ```
   File: c:\xampp\htdocs\Codes\admin\PHP\DBconfig.php
   
   Should contain:
   $dbHost = 'localhost';
   $dbName = 'OJT';
   $dbUser = 'root';
   $dbPass = '';
   ```

2. **Test Database Connection**
   - Open XAMPP Control Panel
   - Start MySQL
   - Open phpMyAdmin: `http://localhost/phpmyadmin`
   - Verify `OJT` database exists
   - Check if tables are present (students, student_documents, etc.)

### Step 2: Verify File Structure

Ensure your folder structure looks like this:

```
c:\xampp\htdocs\Codes\
├── admin\
│   └── PHP\
│       └── DBconfig.php    (existing)
├── student\               (NEW - just created)
│   ├── index.php
│   ├── dashboard.php
│   ├── documents.php
│   ├── announcements.php
│   ├── monitoring.php
│   ├── profile.php
│   ├── change_password.php
│   ├── config.php
│   ├── .htaccess
│   ├── auth\
│   ├── actions\
│   ├── includes\
│   └── assets\
└── uploads\               (will be created automatically)
    └── student_documents\ (auto-created on first upload)
```

### Step 3: Set Permissions (Important!)

The application needs write permissions for uploads:

**Windows Users:**
1. Right-click on `c:\xampp\htdocs\Codes\uploads` folder (create if not exists)
2. Properties → Security
3. Edit → Add → Everyone
4. Grant "Full Control"
5. Apply → OK

**Linux/Mac Users:**
```bash
sudo chmod -R 777 /path/to/Codes/uploads
```

### Step 4: Start XAMPP Services

1. Open **XAMPP Control Panel**
2. Click **Start** for **Apache**
3. Click **Start** for **MySQL**
4. Verify both are running (green highlighting)

### Step 5: Access the Portal

1. Open your web browser
2. Navigate to: `http://localhost/Codes/student/`
3. You should see the login page

### Step 6: First Login

Use any student from your database:

**Test Account:**
- **Student ID**: `23-23001`
- **Password**: `23-23001`

_(Password is currently the same as Student ID for demo purposes)_

---

## ✅ Verification Tests

### Test 1: Login Works
- [ ] Login page loads correctly
- [ ] Can login with valid credentials
- [ ] Error message shows for invalid credentials
- [ ] Redirects to dashboard after login

### Test 2: Dashboard Functions
- [ ] Student name displays correctly
- [ ] OJT hours show accurate data
- [ ] Progress bar renders
- [ ] Document stats are correct
- [ ] Recent activities display

### Test 3: Document Upload
- [ ] Can select a file
- [ ] Upload button works
- [ ] File saves to uploads folder
- [ ] Database record created
- [ ] Status updates to "Pending"

### Test 4: Navigation Works
- [ ] All 5 bottom nav items work
- [ ] Active state highlights correctly
- [ ] Pages load without errors

### Test 5: Mobile Responsive
- [ ] Open Chrome DevTools (F12)
- [ ] Toggle device mode (Ctrl+Shift+M)
- [ ] Test on iPhone SE (375px)
- [ ] Test on iPad (768px)
- [ ] All elements visible and functional

---

## 🔧 Troubleshooting Common Issues

### Issue 1: "Database connection failed"

**Cause**: MySQL not running or wrong credentials

**Solution**:
1. Start MySQL in XAMPP
2. Verify credentials in DBconfig.php
3. Check if database name is exactly "OJT" (case-sensitive on Linux)

### Issue 2: "Page not found" (404)

**Cause**: Incorrect URL or Apache not running

**Solution**:
1. Verify Apache is running
2. Check URL is: `http://localhost/Codes/student/`
3. Case sensitivity matters on Linux

### Issue 3: "Warning: session_start()"

**Cause**: Sessions folder doesn't have write permission

**Solution**:
```
Windows: C:\xampp\tmp
Linux: /tmp or /var/lib/php/sessions
```
Set permissions to 777

### Issue 4: "File upload failed"

**Cause**: Upload directory doesn't exist or no permissions

**Solution**:
1. Create folder: `c:\xampp\htdocs\Codes\uploads\student_documents\`
2. Set permissions to allow write access
3. Check PHP upload settings in php.ini:
   ```
   upload_max_filesize = 10M
   post_max_size = 10M
   ```

### Issue 5: "Call to undefined function mysqli_connect()"

**Cause**: PHP mysqli extension not enabled

**Solution**:
1. Open `C:\xampp\php\php.ini`
2. Find `;extension=mysqli`
3. Remove the semicolon: `extension=mysqli`
4. Restart Apache

### Issue 6: Styles not loading

**Cause**: CSS file path incorrect

**Solution**:
1. Check browser console (F12)
2. Verify path: `assets/css/style.css`
3. Clear browser cache (Ctrl+Shift+Delete)

### Issue 7: "Access denied" on mobile device

**Cause**: Firewall blocking port 80

**Solution** (Windows):
1. Windows Defender Firewall → Advanced Settings
2. Inbound Rules → New Rule
3. Port → TCP → 80
4. Allow the connection

### Issue 8: Student data not showing

**Cause**: Student not in database or wrong section

**Solution**:
1. Verify student exists in `students` table
2. Check student has a valid `section_id`
3. Verify section is linked to program and department

---

## 🔐 Security Checklist (Before Production)

- [ ] Change default database password
- [ ] Implement password hashing for students
- [ ] Enable HTTPS (SSL certificate)
- [ ] Update error reporting (hide errors)
- [ ] Set APP_ENVIRONMENT to 'production' in config.php
- [ ] Restrict upload directory access
- [ ] Implement CSRF protection
- [ ] Add rate limiting for login
- [ ] Regular database backups
- [ ] Update PHP to latest version

---

## 📊 Database Verification Queries

Run these in phpMyAdmin to verify data:

**Check Students:**
```sql
SELECT * FROM students LIMIT 10;
```

**Check Sections:**
```sql
SELECT s.*, sec.name as section_name, p.name as program_name
FROM students s
JOIN sections sec ON s.section_id = sec.id
JOIN programs p ON sec.program_id = p.id
LIMIT 10;
```

**Check Documents:**
```sql
SELECT * FROM student_documents WHERE student_id = 32;
```

**Check Announcements:**
```sql
SELECT a.*, ar.is_read
FROM announcements a
LEFT JOIN announcement_recipients ar ON a.id = ar.announcement_id
WHERE ar.recipient_id = 32;
```

---

## 🌐 Network Access Setup (Optional)

To access from other devices on your network:

### Step 1: Find Your IP Address

**Windows:**
```cmd
ipconfig
```
Look for "IPv4 Address" (e.g., 192.168.1.100)

**Mac/Linux:**
```bash
ifconfig
```

### Step 2: Configure Virtual Host (Optional)

Edit `C:\xampp\apache\conf\extra\httpd-vhosts.conf`:

```apache
<VirtualHost *:80>
    DocumentRoot "C:/xampp/htdocs/Codes/student"
    ServerName ojt-student.local
    <Directory "C:/xampp/htdocs/Codes/student">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Add to `C:\Windows\System32\drivers\etc\hosts`:
```
127.0.0.1 ojt-student.local
```

Access via: `http://ojt-student.local`

### Step 3: Access from Mobile

On your phone's browser:
```
http://YOUR_IP_ADDRESS/Codes/student/
Example: http://192.168.1.100/Codes/student/
```

---

## 📱 Testing on Real Mobile Devices

### iOS (iPhone/iPad)
1. Connect to same WiFi as computer
2. Open Safari
3. Enter: `http://YOUR_IP:80/Codes/student/`
4. Bookmark for quick access

### Android
1. Connect to same WiFi
2. Open Chrome
3. Enter: `http://YOUR_IP:80/Codes/student/`
4. Add to home screen for app-like experience

---

## 🎓 Sample Test Data

If you need to add test students:

```sql
INSERT INTO students (student_id, name, section_id, gender, hours_completed, total_hours)
VALUES 
('24-00001', 'Test Student 1', 2, 'Male', 150, 400),
('24-00002', 'Test Student 2', 2, 'Female', 200, 400);
```

Add test announcement:
```sql
-- First, insert announcement
INSERT INTO announcements (sender_id, title, message)
VALUES (4, 'Test Announcement', 'This is a test message for students.');

-- Then, link to students
INSERT INTO announcement_recipients (announcement_id, recipient_id, is_read)
VALUES 
(LAST_INSERT_ID(), 32, 0),
(LAST_INSERT_ID(), 33, 0);
```

---

## 📖 Additional Resources

- **Full Documentation**: README.md
- **Quick Start**: QUICK_START.md
- **Visual Guide**: VISUAL_GUIDE.md
- **Summary**: SUMMARY.md
- **This File**: INSTALLATION.md

---

## ✅ Installation Complete!

If all tests pass, your student portal is ready for use!

**Next Steps:**
1. Test all features thoroughly
2. Create user accounts for all students
3. Train coordinators on announcement system
4. Set up regular database backups
5. Plan for production deployment

**Need Help?**
- Check the troubleshooting section above
- Review error logs: `C:\xampp\apache\logs\error.log`
- Verify phpMyAdmin for database issues
- Test with different browsers

---

## 🎉 Success Checklist

You're ready to go when:

- [x] Database connected successfully
- [x] Login works with test account
- [x] Dashboard displays student data
- [x] Documents can be uploaded
- [x] All navigation works
- [x] Mobile responsive design confirmed
- [x] No PHP errors in logs
- [x] File uploads save correctly

**Congratulations! Your student portal is now operational! 🚀**
