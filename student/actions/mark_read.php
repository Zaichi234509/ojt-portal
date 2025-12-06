<?php
session_start();
require_once '../../admin/PHP/DBconfig.php';

if (!isset($_SESSION['student_id'])) {
    header('Location: ../index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = $_SESSION['student_id'];
    $announcement_id = $_POST['announcement_id'];
    
    $stmt = $conn->prepare("UPDATE announcement_recipients SET is_read = 1 WHERE announcement_id = ? AND recipient_id = ?");
    $stmt->bind_param("ii", $announcement_id, $student_id);
    $stmt->execute();
    $stmt->close();
}

header('Location: ../announcements.php');
exit();
