# File Path Reference Guide

## 📂 Directory Structure

```
Codes/
├── admin/
│   └── PHP/
│       └── coordinator_documents.php  ← Coordinator is HERE
├── student/
│   ├── documents.php                  ← Student is HERE
│   └── actions/
│       └── upload_document.php        ← Upload script is HERE
└── uploads/
    └── student_documents/             ← Files are stored HERE
        ├── .htaccess
        ├── index.php
        └── [uploaded files]
```

---

## 🎯 Correct File Paths

### **1. Upload Path (from student/actions/upload_document.php)**
```php
$upload_dir = '../../uploads/student_documents/';
```
**Explanation:**
- `../` → Go up to `student/`
- `../../` → Go up to `Codes/`
- `../../uploads/student_documents/` → Access upload folder

**Result:** `Codes/uploads/student_documents/`

---

### **2. Student View Path (from student/documents.php)**
```php
<a href="../uploads/student_documents/<?php echo $filename; ?>">
```
**Explanation:**
- `../` → Go up to `Codes/`
- `../uploads/student_documents/` → Access upload folder

**Result:** `Codes/uploads/student_documents/[filename]`

---

### **3. Coordinator View Path (from admin/PHP/coordinator_documents.php)**
```php
<a href="../../uploads/student_documents/<?php echo $filename; ?>">
```
**Explanation:**
- `../` → Go up to `admin/`
- `../../` → Go up to `Codes/`
- `../../uploads/student_documents/` → Access upload folder

**Result:** `Codes/uploads/student_documents/[filename]`

---

## ❌ Common Mistakes

### **Wrong Coordinator Path:**
```php
// ❌ WRONG - Only goes up one level to admin/
<a href="../uploads/student_documents/file.pdf">

// This tries to access: Codes/admin/uploads/ (doesn't exist!)
```

### **Correct Coordinator Path:**
```php
// ✅ CORRECT - Goes up two levels to Codes/
<a href="../../uploads/student_documents/file.pdf">

// This accesses: Codes/uploads/student_documents/ (correct!)
```

---

## 🔍 Path Breakdown

### **From Coordinator (admin/PHP/coordinator_documents.php):**

| Path | Location Accessed |
|------|-------------------|
| `./` | `Codes/admin/PHP/` (current directory) |
| `../` | `Codes/admin/` (up one level) |
| `../../` | `Codes/` (up two levels) |
| `../../uploads/` | `Codes/uploads/` ✅ |
| `../uploads/` | `Codes/admin/uploads/` ❌ (doesn't exist) |

### **From Student (student/documents.php):**

| Path | Location Accessed |
|------|-------------------|
| `./` | `Codes/student/` (current directory) |
| `../` | `Codes/` (up one level) |
| `../uploads/` | `Codes/uploads/` ✅ |

---

## 🧪 Testing Paths

### **Test 1: Direct URL Access**
```
http://localhost/Codes/uploads/student_documents/1_Registration_1234567890.pdf
```
This should work if:
- ✅ File exists
- ✅ Apache can read the directory
- ✅ `.htaccess` allows the file type

### **Test 2: Student Portal**
```
URL: http://localhost/Codes/student/documents.php
Link: ../uploads/student_documents/[filename]
Full: http://localhost/Codes/uploads/student_documents/[filename] ✅
```

### **Test 3: Coordinator Portal**
```
URL: http://localhost/Codes/admin/PHP/coordinator_documents.php?program=1&section=1
Link: ../../uploads/student_documents/[filename]
Full: http://localhost/Codes/uploads/student_documents/[filename] ✅
```

---

## 📋 Quick Reference Table

| Context | File Location | Relative Path to Uploads |
|---------|--------------|--------------------------|
| **Upload Script** | `student/actions/` | `../../uploads/student_documents/` |
| **Student View** | `student/` | `../uploads/student_documents/` |
| **Coordinator View** | `admin/PHP/` | `../../uploads/student_documents/` |

---

## 🛠️ Troubleshooting

### **Problem: "File not found" or "404 Error"**

**Check:**
1. Does the file exist?
   ```bash
   dir C:\xampp\htdocs\Codes\uploads\student_documents\
   ```

2. Is the path correct in the database?
   ```sql
   SELECT file_path FROM student_documents WHERE student_id = 1;
   ```

3. Is the relative path correct?
   - Student: `../uploads/student_documents/[filename]`
   - Coordinator: `../../uploads/student_documents/[filename]`

### **Problem: "Access Denied" or "403 Error"**

**Check:**
1. Directory permissions:
   ```bash
   icacls "C:\xampp\htdocs\Codes\uploads\student_documents" /grant Everyone:(OI)(CI)F /T
   ```

2. `.htaccess` configuration allows the file type

3. No `index.php` blocking access (should only block directory listing)

---

## ✅ Verification Checklist

- [ ] Files upload to: `Codes/uploads/student_documents/`
- [ ] Database stores: `[student_id]_[type]_[timestamp].[ext]`
- [ ] Student path: `../uploads/student_documents/[filename]`
- [ ] Coordinator path: `../../uploads/student_documents/[filename]`
- [ ] `.htaccess` configured correctly
- [ ] Directory permissions set
- [ ] Files open in browser (not 404)

---

## 🎯 Summary

**The key difference:**
- **Student:** Up 1 level → `../`
- **Coordinator:** Up 2 levels → `../../`

Both should access: `Codes/uploads/student_documents/`

---

**All paths are now correct!** ✅
