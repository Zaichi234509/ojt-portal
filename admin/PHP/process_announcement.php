<?php
session_start();

// Ensure only coordinators can send these announcements
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'coordinator' || !isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$host = 'localhost';
$dbname = 'OJT';
$dbuser = 'root';
$dbpass = '';

$conn = new mysqli($host, $dbuser, $dbpass, $dbname);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

$coordinator_id = (int)$_SESSION['user_id'];

// Find coordinator's department
$department_id = null;
$stmt = $conn->prepare('SELECT department_id FROM users WHERE id = ?');
if (!$stmt) {
    die('Prepare failed: ' . $conn->error);
}
$stmt->bind_param('i', $coordinator_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result && $row = $result->fetch_assoc()) {
    $department_id = (int)$row['department_id'];
}
$stmt->close();

if (!$department_id) {
    die('Error: NO DEPARTMENT EXISTS FOR THIS COORDINATOR.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $program_id = isset($_POST['program_id']) ? (int)$_POST['program_id'] : 0;

    if ($title === '' || $message === '' || $program_id <= 0) {
        $_SESSION['error'] = 'Title, target program, and message are required.';
        header('Location: coordinator_announcement.php');
        exit;
    }

    // Handle optional file attachment (PDF only)
    $attachment_path = null;
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../uploads/announcements/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $originalName = basename($_FILES['attachment']['name']);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        // allow only PDF files
        if ($extension !== 'pdf') {
            $_SESSION['error'] = 'Only PDF files are allowed as attachments.';
            header('Location: coordinator_announcement.php');
            exit;
        }

        $safeName = preg_replace('/[^A-Za-z0-9_\.-]/', '_', pathinfo($originalName, PATHINFO_FILENAME));
        $newFileName = $safeName . '_' . time() . ($extension ? '.' . $extension : '');
        $targetPath = $uploadDir . $newFileName;

        if (move_uploaded_file($_FILES['attachment']['tmp_name'], $targetPath)) {
            $attachment_path = 'uploads/announcements/' . $newFileName;
        }
    }

    // Insert announcement
    $stmt = $conn->prepare('INSERT INTO announcements (title, message, sender_id, attachment) VALUES (?, ?, ?, ?)');
    if (!$stmt) {
        die('Prepare failed: ' . $conn->error);
    }
    $stmt->bind_param('ssis', $title, $message, $coordinator_id, $attachment_path);
    if (!$stmt->execute()) {
        die('Execute failed: ' . $stmt->error);
    }

    $announcement_id = $stmt->insert_id;
    $stmt->close();

    // Get all STUDENTS in the selected program (via sections -> programs)
    // recipient_id in announcement_recipients must match students.id (stored in $_SESSION['student_id'])
    $stmt = $conn->prepare('
        SELECT s.id
        FROM students s
        LEFT JOIN sections sec ON s.section_id = sec.id
        WHERE sec.program_id = ?
    ');
    if (!$stmt) {
        die('Prepare failed: ' . $conn->error);
    }
    $stmt->bind_param('i', $program_id);
    if (!$stmt->execute()) {
        die('Execute failed: ' . $stmt->error);
    }
    $result = $stmt->get_result();

    // Insert recipients for each matching student
    while ($row = $result->fetch_assoc()) {
        $recipient_id = (int)$row['id']; // this matches $_SESSION['student_id']
        $stmt2 = $conn->prepare('INSERT INTO announcement_recipients (announcement_id, recipient_id) VALUES (?, ?)');
        if (!$stmt2) {
            die('Prepare failed: ' . $conn->error);
        }
        $stmt2->bind_param('ii', $announcement_id, $recipient_id);
        if (!$stmt2->execute()) {
            die('Execute failed: ' . $stmt2->error);
        }
        $stmt2->close();
    }

    $stmt->close();

    $_SESSION['success'] = 'Announcement sent to students in your department.';
    header('Location: coordinator_announcement.php');
    exit;
}

header('Location: coordinator_announcement.php');
exit;
