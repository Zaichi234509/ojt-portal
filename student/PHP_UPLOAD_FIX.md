# Fix PDF Upload Issues

## Quick Diagnosis

### Step 1: Run Test File
Visit: `http://localhost/Codes/student/test_upload.php`

This will show:
- PHP upload settings
- Upload directory status
- Allow you to test a PDF upload

---

## Common Issues & Fixes

### Issue 1: File Size Too Large

**Symptoms:**
- Large PDFs fail to upload
- Error: "File is too large"

**Fix - Edit `C:\xampp\php\php.ini`:**

Find and change these lines:
```ini
upload_max_filesize = 20M
post_max_size = 25M
max_execution_time = 300
max_input_time = 300
memory_limit = 256M
```

**After editing:**
1. Save the file
2. Restart Apache in XAMPP Control Panel
3. Test again

---

### Issue 2: Upload Directory Doesn't Exist

**Symptoms:**
- Error: "Error uploading file"
- Directory not found

**Fix - Create Directory Manually:**

```
C:\xampp\htdocs\Codes\uploads\student_documents\
```

1. Open: `C:\xampp\htdocs\Codes\`
2. Create folder: `uploads`
3. Inside `uploads`, create: `student_documents`
4. Right-click folder → Properties → Security
5. Give "Everyone" full control (for testing)

---

### Issue 3: Wrong MIME Type

**Symptoms:**
- Error: "Invalid file type detected"
- Works with some PDFs but not others

**Fix:**
Already fixed in the updated `upload_document.php` file!

The code now accepts:
- `application/pdf`
- `application/x-pdf`
- `application/octet-stream` (for PDFs)

---

### Issue 4: Browser Cache

**Symptoms:**
- Still shows old errors after fixing

**Fix:**
1. Clear browser cache (Ctrl + Shift + Delete)
2. Refresh page (Ctrl + F5)
3. Try upload again

---

## Testing Checklist

- [ ] Visit `test_upload.php`
- [ ] Check PHP settings are 20M+
- [ ] Check upload directory exists
- [ ] Check directory is writable
- [ ] Upload a test PDF
- [ ] See success message
- [ ] Go to documents.php
- [ ] Upload PDF to actual form
- [ ] Should work now!

---

## Verification Queries

After successful upload, check database:

```sql
-- See uploaded documents
SELECT 
    sd.id,
    s.student_id,
    s.name,
    sd.document_type,
    sd.status,
    sd.file_path,
    sd.date_submitted
FROM student_documents sd
JOIN students s ON sd.student_id = s.id
ORDER BY sd.date_submitted DESC;
```

Check files on disk:
```
C:\xampp\htdocs\Codes\uploads\student_documents\
```

---

## Still Not Working?

### Check Apache Error Log
Location: `C:\xampp\apache\logs\error.log`

Look for recent errors related to file uploads.

### Check PHP Error Log
Location: `C:\xampp\php\logs\php_error_log`

### Enable Detailed Errors

In `upload_document.php`, add at the top (after `<?php`):

```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', 'C:/xampp/htdocs/Codes/student/upload_errors.log');
```

This creates a log file with detailed errors.

---

## Quick Fix Summary

1. **Update php.ini** → Increase file size limits
2. **Restart Apache** → Apply changes
3. **Create upload folder** → `C:\xampp\htdocs\Codes\uploads\student_documents\`
4. **Test with test_upload.php** → Verify it works
5. **Try documents.php** → Should work now
6. **Delete test_upload.php** → Security

---

## Updated Code Features

The new `upload_document.php` now:
- ✅ Better error messages
- ✅ Accepts multiple PDF MIME types
- ✅ Validates by extension AND MIME type
- ✅ Shows specific error for each problem
- ✅ 10MB file size limit
- ✅ Creates upload directory automatically

---

## Security Notes

After testing:
1. **Delete** `test_upload.php`
2. Remove debugging code if added
3. Set proper folder permissions (not 777 in production)
4. Consider adding file scanning for production

---

**Most Common Fix:** Just increase `upload_max_filesize` in php.ini and restart Apache! 🚀
