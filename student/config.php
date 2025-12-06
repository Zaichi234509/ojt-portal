<?php
/**
 * Student Portal Configuration
 * Central configuration file for constants and settings
 */

// Application Information
define('APP_NAME', 'OJT Student Portal');
define('APP_VERSION', '1.0.0');
define('APP_ENVIRONMENT', 'development'); // development, production

// Database Configuration (references main config)
require_once __DIR__ . '/../admin/PHP/DBconfig.php';

// File Upload Configuration
define('UPLOAD_DIR', __DIR__ . '/../uploads/student_documents/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB in bytes
define('ALLOWED_EXTENSIONS', ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png']);
define('ALLOWED_MIME_TYPES', [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'image/jpeg',
    'image/png'
]);

// Session Configuration
define('SESSION_TIMEOUT', 3600); // 1 hour in seconds
define('SESSION_NAME', 'OJT_STUDENT_SESSION');

// Pagination
define('ITEMS_PER_PAGE', 20);
define('ANNOUNCEMENTS_PER_PAGE', 10);
define('ACTIVITIES_PER_PAGE', 20);

// OJT Requirements
define('REQUIRED_HOURS', 400);
define('REQUIRED_DOCUMENTS', [
    'Registration',
    'Monitoring',
    'Recommendation',
    'Acceptance',
    'Training Plan',
    'Viewer',
    'MCA'
]);

// Document Status
define('STATUS_MISSING', 'Missing');
define('STATUS_PENDING', 'Pending');
define('STATUS_APPROVED', 'Approved');
define('STATUS_REJECTED', 'Rejected');

// Security
define('ENABLE_CSRF', true);
define('HASH_ALGORITHM', 'sha256');

// Display Settings
define('DATE_FORMAT', 'M d, Y');
define('DATETIME_FORMAT', 'M d, Y g:i A');
define('TIME_FORMAT', 'g:i A');

// Error Reporting
if (APP_ENVIRONMENT === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/logs/error.log');
}

// Helper Functions
function getAppUrl() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $path = dirname($_SERVER['SCRIPT_NAME']);
    return $protocol . '://' . $host . $path;
}

function formatDate($date, $format = DATE_FORMAT) {
    return date($format, strtotime($date));
}

function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function isAuthenticated() {
    return isset($_SESSION['student_id']);
}

function getCurrentStudent() {
    if (!isAuthenticated()) {
        return null;
    }
    return [
        'id' => $_SESSION['student_id'],
        'student_number' => $_SESSION['student_number'],
        'name' => $_SESSION['student_name'],
        'section_id' => $_SESSION['section_id']
    ];
}

function redirectTo($page) {
    header("Location: " . $page);
    exit();
}

function setFlashMessage($type, $message) {
    $_SESSION[$type] = $message;
}

function getFlashMessage($type) {
    if (isset($_SESSION[$type])) {
        $message = $_SESSION[$type];
        unset($_SESSION[$type]);
        return $message;
    }
    return null;
}

function calculateProgress($completed, $total) {
    if ($total == 0) return 0;
    return round(($completed / $total) * 100, 1);
}

function getFileExtension($filename) {
    return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
}

function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}

function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date(DATE_FORMAT, $time);
    }
}

// Initialize session
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Session timeout check
if (isAuthenticated()) {
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
        session_unset();
        session_destroy();
        redirectTo('index.php?timeout=1');
    }
    $_SESSION['last_activity'] = time();
}
