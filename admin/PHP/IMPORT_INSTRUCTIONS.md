# Student Import Instructions

## 📥 How to Import Students via Excel

### Step 1: Download Sample Format
Click the **"Download Sample Format"** button to get the Excel template.

---

## 📋 Excel Format Required

The Excel file must have **exactly 3 columns** in this order:

| Column A | Column B | Column C |
|----------|----------|----------|
| Student_id | Email | Student_name |
| 23-23001 | 2323001@student.edu | Juan Dela Cruz |
| 23-23002 | 2323002@student.edu | Maria Santos |

### Column Details:

**Column A: Student_id**
- Format: `XX-XXXXX` (e.g., `23-23001`)
- Must be unique
- No duplicates allowed

**Column B: Email**
- Valid email format
- Institutional email preferred
- Example: `studentid@student.edu` or `student@email.com`

**Column C: Student_name**
- Full name of student
- First name and last name

---

## ✅ Sample Template Contents

When you download the sample, you'll see:

### Header Row (Row 1)
```
Student_id | Email | Student_name
```

### Sample Data (Rows 2-6)
```
23-23001 | 2323001@student.edu | Juan Dela Cruz
23-23002 | 2323002@student.edu | Maria Santos
23-23003 | 2323003@student.edu | Pedro Reyes
23-23004 | 2323004@student.edu | Ana Garcia
23-23005 | 2323005@student.edu | Jose Mendoza
```

### Instructions Section (Below data)
- Complete formatting guidelines
- Important notes and warnings

---

## 📝 Before Uploading

### 1. Prepare Your Excel File
- Keep the header row unchanged
- Delete sample data (rows 2-6)
- Add your actual student data

### 2. Verify Data
- ✅ No empty rows between students
- ✅ All student IDs are unique
- ✅ All emails are valid
- ✅ No missing names

### 3. Save File
- Save as `.xlsx` (Excel format)
- File name doesn't matter
- Keep file under 5MB

---

## 🚀 Upload Process

1. **Fill Section Details**
   - Enter Section Name (e.g., "BSIT 3-1")
   - Select Program from dropdown

2. **Upload Excel File**
   - Click the upload area
   - OR drag & drop your file
   - File should be `.xlsx`, `.xls`, or `.csv`

3. **Submit**
   - Click "Create Section & Import Students"
   - Wait for confirmation message

---

## ✅ Success Message

You should see:
```
Successfully imported X students into section 'BSIT 3-1'
```

Where X = number of students imported

---

## ❌ Common Errors & Fixes

### Error: "Duplicate student_id"
**Cause:** Student ID already exists in database
**Fix:** Check existing students or use different ID

### Error: "Invalid file format"
**Cause:** Wrong file type or corrupted file
**Fix:** Use the downloaded template and save as `.xlsx`

### Error: "Missing columns"
**Cause:** Header row modified or deleted
**Fix:** Download template again and don't change headers

### Error: "Empty rows detected"
**Cause:** Blank rows between student records
**Fix:** Remove all empty rows

---

## 📊 What Happens After Import

1. ✅ New section is created
2. ✅ All students are added to database
3. ✅ Students are assigned to the section
4. ✅ Gender defaults to "Male" (can edit later)
5. ✅ Students appear in section list

---

## 🔄 Re-importing or Adding More Students

**To add more students to existing section:**
1. Don't create new section
2. Use "Add Student" button in section view
3. Or manually add one by one

**To import a new batch:**
1. Create a new section name
2. Upload new Excel file
3. Students will be in separate section

---

## 💡 Best Practices

### Before Import:
- ✅ Verify all data is correct
- ✅ Remove test/sample data
- ✅ Check for duplicates
- ✅ Use consistent ID format

### During Import:
- ✅ One section at a time
- ✅ Maximum 500 students recommended
- ✅ Wait for confirmation message

### After Import:
- ✅ Verify student count
- ✅ Click "View" to check students
- ✅ Update any missing information

---

## 📧 Email Format Examples

### Institutional Email:
```
2323001@student.edu
juan.delacruz@university.edu.ph
```

### Personal Email:
```
juan.delacruz@gmail.com
maria.santos@yahoo.com
```

**Note:** Email is required but can be updated later in student management.

---

## 🔒 Important Notes

1. **Unique Student IDs**
   - Each student_id must be unique system-wide
   - Cannot have duplicates even in different sections

2. **Gender Default**
   - All imported students default to "Male"
   - Update manually after import if needed

3. **Section Assignment**
   - All students in one Excel file go to ONE section
   - To add to different sections, upload separately

4. **Email Registration**
   - Students need email to register for portal
   - Make sure emails are valid

5. **Transaction Safety**
   - Import is atomic (all or nothing)
   - If any error occurs, NO students are imported
   - Fix the error and try again

---

## 🎯 Quick Checklist

Before uploading, verify:

- [ ] Downloaded the sample template
- [ ] Removed sample data rows
- [ ] Added my actual student data
- [ ] Verified all student IDs are unique
- [ ] Checked all emails are valid
- [ ] No empty rows in the file
- [ ] Header row is unchanged
- [ ] Saved as `.xlsx` format
- [ ] Section name is entered
- [ ] Program is selected

**Ready to upload!** 🚀

---

## 📞 Need Help?

If you encounter issues:
1. Download template again
2. Check file format
3. Verify all columns exist
4. Contact system administrator

---

## 📈 Sample Scenarios

### Scenario 1: Importing 30 Students
```
Section: BSIT 3-1
Program: Bachelor of Science in Information Technology
File: BSIT-3-1-Students.xlsx (30 rows of data)
Result: Section created with 30 students
```

### Scenario 2: Large Import (200 Students)
```
Section: BSCS 4-A
Program: Bachelor of Science in Computer Science
File: BSCS-4-A-List.xlsx (200 rows)
Result: Success, all 200 students imported
```

### Scenario 3: Multiple Sections
```
Upload 1: BSIT 3-1 → 30 students
Upload 2: BSIT 3-2 → 28 students
Upload 3: BSIT 3-3 → 32 students
Result: 3 separate sections created
```

---

**Happy importing! 🎉**
