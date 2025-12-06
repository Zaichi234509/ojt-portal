# Student Portal - OJT Management System

## Overview
Mobile-responsive web application for students to manage their On-the-Job Training (OJT) requirements, submit documents, and track progress.

## Features

### 📱 Mobile-First Design
- Fully responsive layout optimized for mobile devices
- Bottom navigation for easy thumb access
- Touch-friendly interface elements
- Works seamlessly on tablets and desktops

### 🏠 Dashboard
- Real-time OJT hours progress tracker
- Visual progress bar showing completion percentage
- Quick stats for document status (Approved, Pending, Missing)
- Recent activity feed
- Unread announcements counter
- Company assignment display

### 📄 Document Management
- Submit 7 required OJT documents:
  - Registration Form
  - Monitoring Sheet
  - Recommendation Letter
  - Acceptance Letter
  - Training Plan
  - Document Viewer
  - MCA Form
- Upload files (PDF, DOC, DOCX, JPG, PNG)
- Track submission status (Missing, Pending, Approved, Rejected)
- View coordinator remarks
- Re-submit rejected documents

### 📢 Announcements
- View messages from coordinators
- Mark announcements as read
- Unread notification badges
- Chronological message display

### 👤 Profile
- View personal information
- Academic details (Department, Program, Section)
- OJT statistics
- Change password option

## Installation

### Prerequisites
- XAMPP (Apache + MySQL + PHP)
- Modern web browser

### Setup Steps

1. **Database Setup**
   - Ensure XAMPP MySQL is running
   - Import the provided SQL dump into your `ojt` database
   - Verify connection in `c:\xampp\htdocs\Codes\admin\PHP\DBconfig.php`

2. **File Upload Directory**
   - The system will auto-create the upload directory
   - Ensure write permissions for: `c:\xampp\htdocs\Codes\uploads\student_documents\`

3. **Access the Application**
   - Start Apache server in XAMPP
   - Navigate to: `http://localhost/Codes/student/`

## Login Credentials

**Default Login Method:**
- **Student ID**: Use your student ID from the database (e.g., `23-23001`)
- **Password**: Currently set to the same as Student ID (for demo purposes)

**Example Login:**
- Student ID: `23-23001`
- Password: `23-23001`

> ⚠️ **Security Note**: In production, implement proper password hashing by adding a password column to the students table and using PHP's `password_hash()` and `password_verify()` functions.

## Usage

### For Students

1. **Login**
   - Open the student portal
   - Enter your student ID and password
   - Click Login

2. **Track Progress**
   - View your dashboard for OJT hours completion
   - Check document submission status
   - Read new announcements

3. **Submit Documents**
   - Go to Documents page
   - Select document type
   - Choose file to upload
   - Submit for review

4. **Stay Updated**
   - Check announcements regularly
   - Mark messages as read
   - View coordinator feedback on documents

## File Structure

```
student/
├── index.php                 # Login page
├── dashboard.php             # Main dashboard
├── documents.php             # Document management
├── announcements.php         # Announcements viewer
├── profile.php              # Student profile
├── change_password.php      # Password change
├── auth/
│   ├── login.php           # Login handler
│   ├── logout.php          # Logout handler
│   └── check_auth.php      # Authentication check
├── actions/
│   ├── upload_document.php  # Document upload handler
│   ├── mark_read.php       # Mark announcement as read
│   └── update_password.php # Password update handler
├── includes/
│   ├── header.php          # Page header
│   └── nav.php             # Bottom navigation
├── assets/
│   └── css/
│       └── style.css       # Responsive styles
└── README.md               # This file
```

## Database Connection

The application uses the existing database configuration:
```php
// Located at: c:\xampp\htdocs\Codes\admin\PHP\DBconfig.php
$dbHost = 'localhost';
$dbName = 'OJT';
$dbUser  = 'root';
$dbPass = '';
```

## Key Database Tables Used

- `students` - Student information and OJT progress
- `student_documents` - Document submissions and status
- `announcements` - Messages from coordinators
- `announcement_recipients` - Announcement delivery tracking
- `monitoring` - Activity logging
- `sections` - Student section assignments
- `programs` - Academic programs
- `departments` - Department information

## Features to Implement (Production)

1. **Password Security**
   - Add password column to students table
   - Implement password hashing
   - Add password reset functionality

2. **File Management**
   - Implement file size limits
   - Add file type validation
   - Implement file compression

3. **Notifications**
   - Email notifications for announcements
   - Push notifications for document updates
   - SMS alerts for important updates

4. **Offline Support**
   - Progressive Web App (PWA) capabilities
   - Offline document viewing
   - Cache management

## Browser Compatibility

- Chrome (recommended)
- Firefox
- Safari (iOS)
- Edge
- Mobile browsers (Chrome Mobile, Safari Mobile)

## Mobile Testing

Test on various screen sizes:
- Mobile: 320px - 767px
- Tablet: 768px - 1023px
- Desktop: 1024px+

## Support

For technical issues or questions:
- Contact your department coordinator
- Refer to the main OJT Management System documentation

## Version

**Version 1.0.0** - Initial Release
- Complete student portal functionality
- Mobile-responsive design
- Document upload system
- Announcements integration

## License

Proprietary - Educational Institution Use Only
