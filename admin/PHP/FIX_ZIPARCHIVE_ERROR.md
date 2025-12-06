# Fix "Class ZipArchive not found" Error

## ❌ Error Details

```
Fatal error: Uncaught Error: Class "ZipArchive" not found
```

**Cause:** PHP ZIP extension is not enabled in XAMPP.

---

## ✅ Solution: Enable ZIP Extension

### **Method 1: Enable via php.ini (Recommended)**

#### **Step 1: Open php.ini**

1. **Open XAMPP Control Panel**
2. **Click "Config" button** next to Apache
3. **Select "PHP (php.ini)"**
4. File opens in text editor

**Or manually open:**
```
C:\xampp\php\php.ini
```

#### **Step 2: Find and Enable ZIP Extension**

Press `Ctrl + F` and search for:
```
;extension=zip
```

**Change from:**
```ini
;extension=zip
```

**To (remove the semicolon):**
```ini
extension=zip
```

#### **Step 3: Save the File**

- **File → Save**
- Or press `Ctrl + S`

#### **Step 4: Restart Apache**

1. **Open XAMPP Control Panel**
2. **Click "Stop" on Apache**
3. Wait 3 seconds
4. **Click "Start" on Apache**

---

### **Method 2: Enable via XAMPP Control Panel**

Some XAMPP versions have PHP extensions manager:

1. Open XAMPP Control Panel
2. Click **"Shell"** button
3. Type:
   ```bash
   php --ini
   ```
4. Note the php.ini location
5. Edit and enable `extension=zip`
6. Restart Apache

---

## 🧪 Verify ZIP Extension is Loaded

### **Option 1: Create Test File**

Create `c:\xampp\htdocs\test_zip.php`:

```php
<?php
if (class_exists('ZipArchive')) {
    echo "✅ ZIP extension is ENABLED!";
    echo "<br>ZipArchive class is available.";
} else {
    echo "❌ ZIP extension is NOT enabled!";
    echo "<br>Please enable it in php.ini";
}

echo "<hr>";
echo "<h3>All Loaded Extensions:</h3>";
print_r(get_loaded_extensions());
?>
```

Visit: `http://localhost/test_zip.php`

### **Option 2: Check phpinfo()**

Create `c:\xampp\htdocs\info.php`:

```php
<?php
phpinfo();
?>
```

Visit: `http://localhost/info.php`

Search for **"zip"** - should show:
```
zip
Zip enabled
Zip version 1.x.x
```

---

## 📋 Other Required Extensions

While you're in php.ini, ensure these are also enabled for PhpSpreadsheet:

```ini
extension=gd
extension=xml
extension=xmlreader
extension=xmlwriter
extension=zip
extension=zlib
extension=mbstring
```

Find each line and remove the `;` at the beginning if present.

---

## 🔄 Complete Checklist

- [ ] Open `C:\xampp\php\php.ini`
- [ ] Find `;extension=zip`
- [ ] Change to `extension=zip` (remove semicolon)
- [ ] Save file
- [ ] Stop Apache in XAMPP
- [ ] Start Apache in XAMPP
- [ ] Create test_zip.php
- [ ] Visit http://localhost/test_zip.php
- [ ] See "ZIP extension is ENABLED"
- [ ] Delete test_zip.php
- [ ] Try Excel upload again

---

## 🚨 Still Not Working?

### **Check 1: Correct php.ini File**

XAMPP might have multiple php.ini files. Verify which one is being used:

Create `check_phpini.php`:
```php
<?php
echo "PHP ini file: " . php_ini_loaded_file();
?>
```

Visit: `http://localhost/check_phpini.php`

Make sure you edited the correct file shown.

### **Check 2: Extension File Exists**

Check if `php_zip.dll` exists:
```
C:\xampp\php\ext\php_zip.dll
```

If missing, your XAMPP installation might be corrupted. Reinstall XAMPP.

### **Check 3: Apache Error Log**

Check for errors:
```
C:\xampp\apache\logs\error.log
```

Look for ZIP-related errors.

### **Check 4: PHP Version**

Run in XAMPP Shell:
```bash
php -v
```

Make sure it's PHP 7.4 or higher.

---

## 🎯 Quick Fix Command

If you want to edit php.ini via command line:

1. Open XAMPP Shell
2. Run:
```bash
notepad C:\xampp\php\php.ini
```
3. Find `;extension=zip`
4. Remove semicolon
5. Save and close
6. Restart Apache

---

## 🔍 Windows Search Method

1. Press `Windows + S`
2. Search for: `php.ini`
3. Open the one in `C:\xampp\php\`
4. Find and enable `extension=zip`
5. Save
6. Restart Apache

---

## ✅ Success Indicators

After enabling ZIP extension, you should be able to:

✅ Upload Excel files (.xlsx)  
✅ Import student masterlist  
✅ Download sample format (Excel)  
✅ No "ZipArchive" errors  

---

## 📊 Common php.ini Extensions Section

Your php.ini should look like this (in Windows section):

```ini
;;;;;;;;;;;;;;;;;;;
; Module Settings ;
;;;;;;;;;;;;;;;;;;;

[Date]
date.timezone = Asia/Manila

[extension]
extension=curl
extension=fileinfo
extension=gd
extension=gettext
extension=mbstring
extension=exif
extension=mysqli
extension=openssl
extension=pdo_mysql
extension=zip        ; ← Make sure this is uncommented
extension=zlib
```

---

## 🎉 After Fix

Once ZIP extension is enabled:

1. ✅ Go to Section Management
2. ✅ Click "Download Excel Template" - should work
3. ✅ Upload student masterlist - should work
4. ✅ No more ZipArchive errors

---

## 💡 Prevention

To avoid this in future XAMPP installations:

1. After installing XAMPP
2. Immediately edit php.ini
3. Enable all common extensions:
   - zip
   - curl
   - gd
   - mbstring
   - mysqli
4. Restart Apache
5. Verify with phpinfo()

---

## 📞 Still Having Issues?

If ZIP extension won't enable:

1. **Check PHP version compatibility**
2. **Reinstall XAMPP** (clean install)
3. **Try different XAMPP version**
4. **Check Windows permissions** on php\ext folder
5. **Run XAMPP as Administrator**

---

**The fix is simple: Just enable the ZIP extension and restart Apache!** 🚀
