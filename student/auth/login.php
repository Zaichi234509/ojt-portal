<?php
session_start();
require_once '../../admin/PHP/DBconfig.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = trim($_POST['student_id']);
    $password = trim($_POST['password']);
    
    if (empty($student_id) || empty($password)) {
        $_SESSION['error'] = 'Please fill in all fields';
        header('Location: ../index.php');
        exit();
    }
    
    // Query to get student details - only registered students
    $stmt = $conn->prepare("
        SELECT s.*, sec.name as section_name, p.name as program_name, d.name as department_name
        FROM students s
        LEFT JOIN sections sec ON s.section_id = sec.id
        LEFT JOIN programs p ON sec.program_id = p.id
        LEFT JOIN departments d ON p.department_id = d.id
        WHERE s.student_id = ? AND s.is_registered = 1
    ");
    $stmt->bind_param("s", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $student = $result->fetch_assoc();
        
        // Verify password using password_verify
        if (password_verify($password, $student['password_hash'])) {
            // Set session variables
            $_SESSION['student_id'] = $student['id'];
            $_SESSION['student_number'] = $student['student_id'];
            $_SESSION['student_name'] = $student['name'];
            $_SESSION['section_id'] = $student['section_id'];
            $_SESSION['section_name'] = $student['section_name'];
            $_SESSION['program_name'] = $student['program_name'];
            $_SESSION['department_name'] = $student['department_name'];
            
            // Log successful login
            $activity = "Student logged in successfully";
            $monitor_stmt = $conn->prepare("INSERT INTO monitoring (student_id, activity) VALUES (?, ?)");
            $monitor_stmt->bind_param("is", $student['id'], $activity);
            $monitor_stmt->execute();
            $monitor_stmt->close();
            
            header('Location: ../dashboard.php');
            exit();
        } else {
            $_SESSION['error'] = 'Invalid student ID or password';
            header('Location: ../index.php');
            exit();
        }
    } else {
        // Check if student exists but not registered
        $check_stmt = $conn->prepare("SELECT is_registered FROM students WHERE student_id = ?");
        $check_stmt->bind_param("s", $student_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows === 1) {
            $check_data = $check_result->fetch_assoc();
            if ($check_data['is_registered'] == 0) {
                $_SESSION['error'] = 'Account not registered. Please register first.';
            } else {
                $_SESSION['error'] = 'Invalid student ID or password';
            }
        } else {
            $_SESSION['error'] = 'Invalid student ID or password';
        }
        
        $check_stmt->close();
        header('Location: ../index.php');
        exit();
    }
    
    $stmt->close();
} else {
    header('Location: ../index.php');
    exit();
}
