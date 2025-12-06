<?php
session_start();
require_once '../../admin/PHP/DBconfig.php';

if (!isset($_SESSION['student_id'])) {
    header('Location: ../index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = $_SESSION['student_id'];
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate inputs
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $_SESSION['error'] = 'All fields are required.';
        header('Location: ../change_password.php');
        exit();
    }
    
    if ($new_password !== $confirm_password) {
        $_SESSION['error'] = 'New passwords do not match.';
        header('Location: ../change_password.php');
        exit();
    }
    
    if (strlen($new_password) < 6) {
        $_SESSION['error'] = 'Password must be at least 6 characters long.';
        header('Location: ../change_password.php');
        exit();
    }
    
    // Get current password hash from database
    $stmt = $conn->prepare("SELECT password_hash FROM students WHERE id = ?");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $_SESSION['error'] = 'Student account not found.';
        $stmt->close();
        header('Location: ../change_password.php');
        exit();
    }
    
    $student = $result->fetch_assoc();
    $stmt->close();
    
    // Verify current password
    if (!password_verify($current_password, $student['password_hash'])) {
        $_SESSION['error'] = 'Current password is incorrect.';
        header('Location: ../change_password.php');
        exit();
    }
    
    // Hash new password
    $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
    
    // Update password in database
    $update_stmt = $conn->prepare("UPDATE students SET password_hash = ? WHERE id = ?");
    $update_stmt->bind_param("si", $new_password_hash, $student_id);
    
    if ($update_stmt->execute()) {
        // Log the password change
        $activity = "Password changed successfully";
        $monitor_stmt = $conn->prepare("INSERT INTO monitoring (student_id, activity, remarks) VALUES (?, ?, 'Password updated from profile settings')");
        $monitor_stmt->bind_param("is", $student_id, $activity);
        $monitor_stmt->execute();
        $monitor_stmt->close();
        
        $_SESSION['success'] = 'Password updated successfully!';
    } else {
        $_SESSION['error'] = 'Failed to update password. Please try again.';
    }
    
    $update_stmt->close();
    header('Location: ../change_password.php');
    exit();
} else {
    header('Location: ../change_password.php');
    exit();
}
