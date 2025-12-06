<?php
session_start();
require_once '../../admin/PHP/DBconfig.php';

if (!isset($_SESSION['student_id'])) {
    header('Location: ../index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = $_SESSION['student_id'];

    if (!isset($_FILES['documents'])) {
        $_SESSION['error'] = 'No files uploaded. Please select at least one PDF file.';
        header('Location: ../documents.php');
        exit();
    }

    $files = $_FILES['documents'];

    // Normalize file arrays
    $fileCount = is_array($files['name']) ? count($files['name']) : 0;
    if ($fileCount === 0) {
        $_SESSION['error'] = 'No files uploaded. Please select at least one PDF file.';
        header('Location: ../documents.php');
        exit();
    }

    $max_size = 20 * 1024 * 1024; // 20MB
    $allowed_extensions = ['pdf'];
    $allowed_mimes = [
        'application/pdf',
        'application/x-pdf',
        'application/octet-stream'
    ];

    // Mapping of keywords to document types
    $typeMap = [
        // Registration
        'registration'  => 'Registration',
        'reg'           => 'Registration',

        // Monitoring
        'monitor'       => 'Monitoring',
        'mon'           => 'Monitoring',

        // Recommendation
        'recommend'     => 'Recommendation',
        'rec'           => 'Recommendation',

        // Acceptance
        'acceptance'    => 'Acceptance',
        'acc'           => 'Acceptance',

        // Training Plan
        'training'      => 'Training Plan',
        'train'         => 'Training Plan',
        'tp'            => 'Training Plan',
        'plan'          => 'Training Plan',

        // Viewer / Document Viewer
        'viewer'        => 'Viewer',
        'view'          => 'Viewer',

        // MCA form
        'mca'           => 'MCA',
        'mcaf'          => 'MCA',
    ];

    // Ensure upload directory exists
    $upload_dir = '../../uploads/student_documents/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $successCount = 0;
    $errorMessages = [];

    for ($i = 0; $i < $fileCount; $i++) {
        $origName = $files['name'][$i];
        $tmpName  = $files['tmp_name'][$i];
        $error    = $files['error'][$i];
        $size     = $files['size'][$i];
        $type     = $files['type'][$i];

        if ($error === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        if ($error !== UPLOAD_ERR_OK) {
            $errorMessages[] = $origName . ': Error uploading file.';
            continue;
        }

        if ($size > $max_size) {
            $errorMessages[] = $origName . ': File is too large. Maximum size is 20MB.';
            continue;
        }

        $extension = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($extension, $allowed_extensions)) {
            $errorMessages[] = $origName . ': Invalid file type. Only PDF files are allowed.';
            continue;
        }

        if (!in_array($type, $allowed_mimes)) {
            $errorMessages[] = $origName . ': Invalid file type detected. Please upload a valid PDF file.';
            continue;
        }

        // Detect document type from filename
        $lowerName = strtolower($origName);
        $document_type = null;
        foreach ($typeMap as $keyword => $detectedType) {
            if (strpos($lowerName, $keyword) !== false) {
                $document_type = $detectedType;
                break;
            }
        }

        if ($document_type === null) {
            $errorMessages[] = $origName . ': Could not detect which requirement this file belongs to. Please rename the file to include the requirement name (e.g., registration, monitoring, mca).';
            continue;
        }

        // Generate unique filename
        $filename = $student_id . '_' . str_replace(' ', '_', $document_type) . '_' . time() . '_' . $i . '.' . $extension;
        $file_path = $upload_dir . $filename;

        if (!move_uploaded_file($tmpName, $file_path)) {
            $errorMessages[] = $origName . ': Error saving file on the server.';
            continue;
        }

        // Check if document already exists
        $check_stmt = $conn->prepare("SELECT id FROM student_documents WHERE student_id = ? AND document_type = ?");
        $check_stmt->bind_param("is", $student_id, $document_type);
        $check_stmt->execute();
        $exists = $check_stmt->get_result()->num_rows > 0;
        $check_stmt->close();

        if ($exists) {
            $stmt = $conn->prepare("UPDATE student_documents SET status = 'Pending', date_submitted = CURDATE(), file_path = ?, updated_at = NOW() WHERE student_id = ? AND document_type = ?");
            $stmt->bind_param("sis", $filename, $student_id, $document_type);
        } else {
            $stmt = $conn->prepare("INSERT INTO student_documents (student_id, document_type, status, date_submitted, file_path) VALUES (?, ?, 'Pending', CURDATE(), ?)");
            $stmt->bind_param("iss", $student_id, $document_type, $filename);
        }

        if ($stmt->execute()) {
            $activity = 'Submitted ' . $document_type . ' document (bulk upload)';
            $monitor_stmt = $conn->prepare("INSERT INTO monitoring (student_id, activity, document_type, status, submission_date) VALUES (?, ?, ?, 'Pending', CURDATE())");
            $monitor_stmt->bind_param("iss", $student_id, $activity, $document_type);
            $monitor_stmt->execute();
            $monitor_stmt->close();

            $successCount++;
        } else {
            $errorMessages[] = $origName . ': Error saving document data to database.';
        }

        $stmt->close();
    }

    if ($successCount > 0) {
        $_SESSION['success'] = $successCount . ' document(s) uploaded successfully!';
    }

    if (!empty($errorMessages)) {
        $combined = isset($_SESSION['error']) && $_SESSION['error'] !== '' ? $_SESSION['error'] . ' ' : '';
        $combined .= implode(' ', $errorMessages);
        $_SESSION['error'] = $combined;
    }

    header('Location: ../documents.php');
    exit();
}

header('Location: ../documents.php');
exit();
