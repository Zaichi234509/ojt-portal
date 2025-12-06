<?php
session_start();

$host = 'localhost';
$dbname = 'OJT';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die('Connection failed: '.$conn->connect_error);
}

function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? 'user';
    $department_id = ($role === 'coordinator') ? ($_POST['department_id'] ?? null) : null;
    $is_adviser = isset($_POST['is_adviser']) && $_POST['is_adviser'] === '1';

    // Decide which registration page to return to on error/success
    // Advisers are registered via register_adviser.php by coordinators
    $register_page = $is_adviser ? 'register_adviser.php' : 'register.php';

    // Basic validation
    if ($username === '' || $email === '' || $password === '') {
        header('Location: ' . $register_page . '?error=' . urlencode('Please fill all required fields.'));
        exit;
    }

    if (!is_valid_email($email)) {
        header('Location: ' . $register_page . '?error=' . urlencode('Invalid email address.'));
        exit;
    }

    if ($password !== $confirm_password) {
        header('Location: ' . $register_page . '?error=' . urlencode('Passwords do not match.'));
        exit;
    }

    if (strlen($password) < 6) {
        header('Location: ' . $register_page . '?error=' . urlencode('Password must be at least 6 characters.'));
        exit;
    }

    // Additional validation for coordinators
    if ($role === 'coordinator' && empty($department_id)) {
        header('Location: ' . $register_page . '?error=' . urlencode('Please select a department for coordinator role.'));
        exit;
    }

    // Check if department exists (for coordinators)
    if ($role === 'coordinator') {
        $stmt = $conn->prepare("SELECT id FROM departments WHERE id = ? AND status = 'active' AND deleted_at IS NULL");
        $stmt->bind_param('i', $department_id);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows === 0) {
            $stmt->close();
            header('Location: ' . $register_page . '?error=' . urlencode('Invalid department selected.'));
            exit;
        }
        $stmt->close();
    }

    // Check username or email exists
    $stmt = $conn->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
    $stmt->bind_param('ss', $username, $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $stmt->close();
        header('Location: ' . $register_page . '?error=' . urlencode('Username or email already taken.'));
        exit;
    }
    $stmt->close();

    // Hash password and insert new user
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    if ($role === 'coordinator') {
        $stmt = $conn->prepare('INSERT INTO users (username, email, password_hash, role, department_id) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('ssssi', $username, $email, $password_hash, $role, $department_id);
    } else {
        $stmt = $conn->prepare('INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('ssss', $username, $email, $password_hash, $role);
    }

    if ($stmt->execute()) {
        $new_user_id = $conn->insert_id;
        $stmt->close();

        // Special handling: when a coordinator registers an adviser, also add to advisers table
        if ($is_adviser && isset($_SESSION['username']) && ($_SESSION['role'] ?? '') === 'coordinator') {
            // Get coordinator's department
            $coord_department_id = $_SESSION['department_id'] ?? null;
            if (!$coord_department_id) {
                // Fallback: look up from users table
                $uStmt = $conn->prepare('SELECT department_id FROM users WHERE id = ?');
                if ($uStmt) {
                    $uStmt->bind_param('i', $_SESSION['user_id']);
                    $uStmt->execute();
                    $res = $uStmt->get_result();
                    if ($res && $row = $res->fetch_assoc()) {
                        $coord_department_id = (int)$row['department_id'];
                    }
                    $uStmt->close();
                }
            }

            if ($coord_department_id) {
                $aStmt = $conn->prepare('INSERT INTO advisers (name, email, department_id) VALUES (?, ?, ?)');
                if ($aStmt) {
                    $aStmt->bind_param('ssi', $username, $email, $coord_department_id);
                    $aStmt->execute();
                    $aStmt->close();
                }
            }

            header('Location: register_adviser.php?msg=' . urlencode('Adviser registered successfully.'));
            exit;
        }

        // If an admin is registering a coordinator from the admin panel, send them back there
        if (isset($_SESSION['username']) && ($_SESSION['role'] ?? '') === 'admin' && $role === 'coordinator') {
            header('Location: admin_panel.php?msg=' . urlencode('Coordinator registered successfully.'));
        } else {
            // Default behavior: send new user to login page
            header('Location: login.php?msg=' . urlencode('Registration successful. Please login.'));
        }
        exit;
    } else {
        $stmt->close();
        header('Location: ' . $register_page . '?error=' . urlencode('Registration failed. Try again.'));
        exit;
    }
} else {
    header('Location: register.php');
    exit;
}
?>