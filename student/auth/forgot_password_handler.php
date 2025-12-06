<?php
session_start();
require_once '../../admin/PHP/DBconfig.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = trim($_POST['student_id']);
    $email = trim($_POST['email']);
    
    // Validation
    if (empty($student_id) || empty($email)) {
        $_SESSION['error'] = 'All fields are required';
        header('Location: ../forgot_password.php');
        exit();
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = 'Invalid email address format';
        header('Location: ../forgot_password.php');
        exit();
    }
    
    // Check if student exists with matching student_id and email AND is registered
    $stmt = $conn->prepare("SELECT id, student_id, name, email FROM students WHERE student_id = ? AND email = ? AND is_registered = 1");
    $stmt->bind_param("ss", $student_id, $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        // Student not found or not registered
        $_SESSION['error'] = 'Cannot find the Student ID or Email. Please check your credentials or register first.';
        $stmt->close();
        header('Location: ../forgot_password.php');
        exit();
    }
    
    $student = $result->fetch_assoc();
    $stmt->close();
    
    // Generate unique reset token
    $token = bin2hex(random_bytes(32));
    
    // Save token to database with 1 hour expiry
    $update_stmt = $conn->prepare("UPDATE students SET password_reset_token = ?, token_expiry = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?");
    $update_stmt->bind_param("si", $token, $student['id']);
    
    if ($update_stmt->execute()) {
        // Log the password reset request
        $activity = "Password reset requested";
        $monitor_stmt = $conn->prepare("INSERT INTO monitoring (student_id, activity, remarks) VALUES (?, ?, 'Password reset token generated')");
        $monitor_stmt->bind_param("is", $student['id'], $activity);
        $monitor_stmt->execute();
        $monitor_stmt->close();
        
        // In production, send email with reset link
        // For now, redirect to reset page with token
        $reset_url = "forgot_password.php?token=" . $token;
        
        $_SESSION['success'] = 'Password reset link generated! Use the link below to reset your password.';
        $_SESSION['reset_token'] = $token;
        $_SESSION['reset_link'] = $reset_url;
        
        header('Location: ../forgot_password_success.php');
        exit();
    } else {
        $_SESSION['error'] = 'Failed to generate reset link. Please try again later.';
        header('Location: ../forgot_password.php');
        exit();
    }
    
    $update_stmt->close();
} else {
    header('Location: ../forgot_password.php');
    exit();
}
