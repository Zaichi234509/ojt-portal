<?php
session_start();
require_once '../../admin/PHP/DBconfig.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = trim($_POST['student_id']);
    $email = trim($_POST['email']);
    $gender = isset($_POST['gender']) ? trim($_POST['gender']) : '';
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    
    // Validation
    if (empty($student_id) || empty($email) || empty($gender) || empty($password) || empty($confirm_password)) {
        $_SESSION['error'] = 'All fields are required';
        header('Location: ../register.php');
        exit();
    }
    
    // Check password match
    if ($password !== $confirm_password) {
        $_SESSION['error'] = 'Passwords do not match';
        header('Location: ../register.php');
        exit();
    }
    
    // Check password length
    if (strlen($password) < 6) {
        $_SESSION['error'] = 'Password must be at least 6 characters long';
        header('Location: ../register.php');
        exit();
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = 'Invalid email address format';
        header('Location: ../register.php');
        exit();
    }

    // Validate gender value
    if (!in_array($gender, ['Male', 'Female'], true)) {
        $_SESSION['error'] = 'Invalid gender selected';
        header('Location: ../register.php');
        exit();
    }

    // Check if student exists in database with matching student_id and email
    $stmt = $conn->prepare("SELECT id, student_id, name, email, is_registered FROM students WHERE student_id = ? AND email = ?");
    $stmt->bind_param("ss", $student_id, $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        // Student ID or Email not found in database
        $_SESSION['error'] = 'Cannot find the Student ID or Email. Please contact your coordinator.';
        $stmt->close();
        header('Location: ../register.php');
        exit();
    }
    
    $student = $result->fetch_assoc();
    $stmt->close();
    
    // Check if student is already registered
    if ($student['is_registered'] == 1) {
        $_SESSION['error'] = 'This student account is already registered. Please login instead.';
        header('Location: ../register.php');
        exit();
    }
    
    // Hash the password
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Update student record with password, gender, and mark as registered
    $update_stmt = $conn->prepare("UPDATE students SET password_hash = ?, gender = ?, is_registered = 1 WHERE id = ?");
    $update_stmt->bind_param("ssi", $password_hash, $gender, $student['id']);
    
    if ($update_stmt->execute()) {
        // Log the registration activity
        $activity = "Student account registered successfully";
        $monitor_stmt = $conn->prepare("INSERT INTO monitoring (student_id, activity, remarks) VALUES (?, ?, 'Account created and password set')");
        $monitor_stmt->bind_param("is", $student['id'], $activity);
        $monitor_stmt->execute();
        $monitor_stmt->close();
        
        $_SESSION['success'] = 'Registration successful! You can now login with your credentials.';
        header('Location: ../index.php');
        exit();
    } else {
        $_SESSION['error'] = 'Registration failed. Please try again later.';
        header('Location: ../register.php');
        exit();
    }
    
    $update_stmt->close();
} else {
    header('Location: ../register.php');
    exit();
}
