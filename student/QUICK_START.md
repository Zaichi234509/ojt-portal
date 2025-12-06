# Quick Start Guide - Student Portal

## 🚀 Getting Started in 3 Steps

### Step 1: Start Your Server
```bash
1. Open XAMPP Control Panel
2. Start Apache
3. Start MySQL
```

### Step 2: Access the Portal
```
Open your browser and navigate to:
http://localhost/Codes/student/
```

### Step 3: Login
```
Student ID: 23-23001
Password: 23-23001
(Use any student ID from your database)
```

## 📱 Test on Mobile Device

### Option 1: Using Chrome DevTools
1. Open the portal in Chrome
2. Press F12 to open DevTools
3. Click the device toggle icon (Ctrl+Shift+M)
4. Select a mobile device (iPhone, Samsung, etc.)

### Option 2: On Your Phone
1. Find your computer's IP address:
   - Windows: Open CMD and type `ipconfig`
   - Look for IPv4 Address (e.g., 192.168.1.100)

2. On your phone's browser, navigate to:
   ```
   http://YOUR_IP_ADDRESS/Codes/student/
   ```
   Example: `http://192.168.1.100/Codes/student/`

3. Make sure your phone and computer are on the same WiFi network

## ✅ Available Test Accounts

Based on your database, you can login with any student from the database:
- 23-23001 (Juan Dela Cruz)
- 23-23002 (Boy Benta)
- 23-23003 (Aling Maliit)
- ... and 27 more students

**Password for all accounts**: Same as Student ID

## 🎯 Key Features to Test

### 1. Dashboard
- ✓ View OJT progress (hours completed)
- ✓ See document status summary
- ✓ Check recent activities
- ✓ View quick stats

### 2. Documents
- ✓ Upload documents (PDF, DOC, DOCX, JPG, PNG)
- ✓ Track submission status
- ✓ View coordinator remarks
- ✓ Re-submit rejected files

### 3. Announcements
- ✓ Read coordinator messages
- ✓ Mark as read
- ✓ View sender and timestamp

### 4. Profile
- ✓ View personal information
- ✓ Check academic details
- ✓ See OJT statistics
- ✓ Change password (demo only)

## 🔧 Troubleshooting

### Issue: "Connection failed"
**Solution**: 
- Check if MySQL is running in XAMPP
- Verify database name is "OJT" (case-sensitive on Linux)
- Check DBconfig.php settings

### Issue: "File upload failed"
**Solution**:
- Check folder permissions for `uploads/student_documents/`
- Verify file size is under 10MB
- Ensure file type is allowed (PDF, DOC, DOCX, JPG, PNG)

### Issue: "Page not found"
**Solution**:
- Verify Apache is running
- Check the URL path is correct
- Clear browser cache

### Issue: Can't access from phone
**Solution**:
- Ensure firewall allows incoming connections on port 80
- Verify both devices are on same network
- Use correct IP address

## 📊 Sample Data

Your database has:
- **3 Departments**: CBA, Tourism & Hospitality, Computer Studies
- **7 Programs**: BSBA, BSE, BSA, BSHM, BSTM, BSIT, BSIS
- **1 Section**: 4B (CBA - BSBA)
- **30 Students**: All in section 4B
- **1 Partner Company**: bsit (2025)

## 🎨 Responsive Breakpoints

The design adapts to these screen sizes:
- **Mobile**: 320px - 767px (Portrait phones)
- **Tablet**: 768px - 1023px (iPads, Android tablets)
- **Desktop**: 1024px+ (Laptops, monitors)

## 🔐 Security Notes

⚠️ **Current Setup (Development Only)**
- Passwords are currently Student IDs
- No encryption on passwords
- File uploads not validated deeply

✅ **For Production**
- Implement password hashing
- Add HTTPS (SSL certificate)
- Validate and sanitize all uploads
- Add CSRF protection
- Implement rate limiting

## 📞 Need Help?

1. Check the main README.md for detailed documentation
2. Review database structure in the SQL dump
3. Contact your coordinator for access issues
4. Check XAMPP error logs at: `xampp/apache/logs/error.log`

## 🎉 You're All Set!

The student portal is ready to use. Login and explore all the features. Happy testing!
