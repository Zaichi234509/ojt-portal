<?php
session_start();
require_once '../../admin/PHP/DBconfig.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = trim($_POST['token']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);
    
    // Validation
    if (empty($token) || empty($new_password) || empty($confirm_password)) {
        $_SESSION['error'] = 'All fields are required';
        header('Location: ../forgot_password.php?token=' . urlencode($token));
        exit();
    }
    
    // Check password match
    if ($new_password !== $confirm_password) {
        $_SESSION['error'] = 'Passwords do not match';
        header('Location: ../forgot_password.php?token=' . urlencode($token));
        exit();
    }
    
    // Check password length
    if (strlen($new_password) < 6) {
        $_SESSION['error'] = 'Password must be at least 6 characters long';
        header('Location: ../forgot_password.php?token=' . urlencode($token));
        exit();
    }
    
    // Verify token and check if not expired
    $stmt = $conn->prepare("SELECT id, student_id, name, email FROM students WHERE password_reset_token = ? AND token_expiry > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        // Token invalid or expired
        $_SESSION['error'] = 'Invalid or expired reset link. Please request a new password reset.';
        $stmt->close();
        header('Location: ../forgot_password.php');
        exit();
    }
    
    $student = $result->fetch_assoc();
    $stmt->close();
    
    // Hash the new password
    $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
    
    // Update password and clear reset token
    $update_stmt = $conn->prepare("UPDATE students SET password_hash = ?, password_reset_token = NULL, token_expiry = NULL WHERE id = ?");
    $update_stmt->bind_param("si", $password_hash, $student['id']);
    
    if ($update_stmt->execute()) {
        // Log the password change
        $activity = "Password reset completed";
        $monitor_stmt = $conn->prepare("INSERT INTO monitoring (student_id, activity, remarks) VALUES (?, ?, 'Password successfully changed via reset link')");
        $monitor_stmt->bind_param("is", $student['id'], $activity);
        $monitor_stmt->execute();
        $monitor_stmt->close();
        
        $_SESSION['success'] = 'Password reset successful! You can now login with your new password.';
        header('Location: ../index.php');
        exit();
    } else {
        $_SESSION['error'] = 'Failed to reset password. Please try again later.';
        header('Location: ../forgot_password.php?token=' . urlencode($token));
        exit();
    }
    
    $update_stmt->close();
} else {
    header('Location: ../forgot_password.php');
    exit();
}
