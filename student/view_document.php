<?php
session_start();
require_once '../admin/PHP/DBconfig.php';

if (!isset($_SESSION['student_id'])) {
    header('Location: index.php');
    exit();
}

$student_id = $_SESSION['student_id'];
$doc_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($doc_id <= 0) {
    http_response_code(400);
    echo 'Invalid document.';
    exit();
}

$stmt = $conn->prepare('SELECT file_path FROM student_documents WHERE id = ? AND student_id = ? LIMIT 1');
$stmt->bind_param('ii', $doc_id, $student_id);
$stmt->execute();
$result = $stmt->get_result();
$doc = $result ? $result->fetch_assoc() : null;
$stmt->close();

if (!$doc || empty($doc['file_path'])) {
    http_response_code(404);
    echo 'Document not found.';
    exit();
}

$baseDir = realpath(__DIR__ . '/../uploads/student_documents');
$fileName = $doc['file_path'];
$filePath = realpath($baseDir . DIRECTORY_SEPARATOR . $fileName);

// Security: ensure path is inside the uploads directory
if ($filePath === false || strpos($filePath, $baseDir) !== 0 || !is_file($filePath)) {
    http_response_code(404);
    echo 'File not found.';
    exit();
}

$extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

// Basic content-type mapping
$mime = 'application/octet-stream';
switch ($extension) {
    case 'pdf':
        $mime = 'application/pdf';
        break;
    case 'jpg':
    case 'jpeg':
        $mime = 'image/jpeg';
        break;
    case 'png':
        $mime = 'image/png';
        break;
    case 'doc':
        $mime = 'application/msword';
        break;
    case 'docx':
        $mime = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
        break;
}

header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="' . basename($fileName) . '"');
header('Content-Length: ' . filesize($filePath));
header('X-Content-Type-Options: nosniff');

readfile($filePath);
exit();
