<?php
session_start();
require_once '../../admin/PHP/DBconfig.php';

if (!isset($_SESSION['student_id'])) {
    header('Location: ../index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = (int)$_SESSION['student_id'];
    $doc_id = isset($_POST['document_id']) ? (int)$_POST['document_id'] : 0;

    if ($doc_id <= 0) {
        $_SESSION['error'] = 'Invalid document selected.';
        header('Location: ../documents.php');
        exit();
    }

    // Load the document and verify ownership and status
    $stmt = $conn->prepare('SELECT id, student_id, file_path, status FROM student_documents WHERE id = ? AND student_id = ?');
    $stmt->bind_param('ii', $doc_id, $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $doc = $result->fetch_assoc();
    $stmt->close();

    if (!$doc) {
        $_SESSION['error'] = 'Document not found.';
        header('Location: ../documents.php');
        exit();
    }

    // Only allow deleting rejected documents
    if ($doc['status'] !== 'Rejected') {
        $_SESSION['error'] = 'Only rejected documents can be removed.';
        header('Location: ../documents.php');
        exit();
    }

    // Attempt to delete file from disk if it exists
    if (!empty($doc['file_path'])) {
        $file_path = '../../uploads/student_documents/' . $doc['file_path'];
        if (is_file($file_path)) {
            @unlink($file_path);
        }
    }

    // Delete the record so the requirement returns to Missing state
    $del = $conn->prepare('DELETE FROM student_documents WHERE id = ? AND student_id = ?');
    $del->bind_param('ii', $doc_id, $student_id);
    if ($del->execute()) {
        $_SESSION['success'] = 'Rejected document removed. You can upload a new file for this requirement.';
    } else {
        $_SESSION['error'] = 'Failed to remove document. Please try again.';
    }
    $del->close();

    header('Location: ../documents.php');
    exit();
}

header('Location: ../documents.php');
exit();
