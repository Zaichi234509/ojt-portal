<?php
session_start();
require_once '../../admin/PHP/DBconfig.php';

if (!isset($_SESSION['student_id'])) {
    header('Location: ../index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = $_SESSION['student_id'];
    $document_type = $_POST['document_type'];
    
    // Validate file upload
    if (!isset($_FILES['document'])) {
        $_SESSION['error'] = 'No file uploaded. Please select a file.';
        header('Location: ../documents.php');
        exit();
    }
    
    $file = $_FILES['document'];
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        switch ($file['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $_SESSION['error'] = 'File is too large. Maximum size is 20MB.';
                break;
            case UPLOAD_ERR_NO_FILE:
                $_SESSION['error'] = 'No file was uploaded.';
                break;
            default:
                $_SESSION['error'] = 'Error uploading file. Please try again.';
        }
        header('Location: ../documents.php');
        exit();
    }
    
    // Validate file size (20MB max)
    $max_size = 20 * 1024 * 1024; // 20MB in bytes
    if ($file['size'] > $max_size) {
        $_SESSION['error'] = 'File is too large. Maximum size is 20MB.';
        header('Location: ../documents.php');
        exit();
    }
    
    // Get file extension (PDF only)
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['pdf'];
    
    if (!in_array($extension, $allowed_extensions)) {
        $_SESSION['error'] = 'Invalid file type. Only PDF files are allowed.';
        header('Location: ../documents.php');
        exit();
    }
    
    // Additional MIME type check for PDFs
    $allowed_mimes = [
        'application/pdf',
        'application/x-pdf',
        'application/octet-stream' // Some servers send this for PDFs
    ];
    
    if (!in_array($file['type'], $allowed_mimes)) {
        $_SESSION['error'] = 'Invalid file type detected. Please upload a valid PDF file.';
        header('Location: ../documents.php');
        exit();
    }
    
    // Create upload directory if it doesn't exist
    $upload_dir = '../../uploads/student_documents/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Generate unique filename (extension already validated above)
    $filename = $student_id . '_' . str_replace(' ', '_', $document_type) . '_' . time() . '.' . $extension;
    $file_path = $upload_dir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $file_path)) {
        // Check if document already exists
        $check_stmt = $conn->prepare("SELECT id FROM student_documents WHERE student_id = ? AND document_type = ?");
        $check_stmt->bind_param("is", $student_id, $document_type);
        $check_stmt->execute();
        $exists = $check_stmt->get_result()->num_rows > 0;
        $check_stmt->close();
        
        if ($exists) {
            // Update existing document
            $stmt = $conn->prepare("UPDATE student_documents SET status = 'Pending', date_submitted = CURDATE(), file_path = ?, updated_at = NOW() WHERE student_id = ? AND document_type = ?");
            $stmt->bind_param("sis", $filename, $student_id, $document_type);
        } else {
            // Insert new document
            $stmt = $conn->prepare("INSERT INTO student_documents (student_id, document_type, status, date_submitted, file_path) VALUES (?, ?, 'Pending', CURDATE(), ?)");
            $stmt->bind_param("iss", $student_id, $document_type, $filename);
        }
        
        if ($stmt->execute()) {
            // Log monitoring activity
            $activity = "Submitted " . $document_type . " document";
            $monitor_stmt = $conn->prepare("INSERT INTO monitoring (student_id, activity, document_type, status, submission_date) VALUES (?, ?, ?, 'Pending', CURDATE())");
            $monitor_stmt->bind_param("iss", $student_id, $activity, $document_type);
            $monitor_stmt->execute();
            $monitor_stmt->close();
            
            $_SESSION['success'] = 'Document submitted successfully!';
        } else {
            $_SESSION['error'] = 'Error saving document. Please try again.';
        }
        
        $stmt->close();
    } else {
        $_SESSION['error'] = 'Error uploading file. Please try again.';
    }
    
    header('Location: ../documents.php');
    exit();
} else {
    header('Location: ../documents.php');
    exit();
}
