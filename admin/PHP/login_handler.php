<?php
session_start();

$host = 'localhost';
$dbname = 'ojt';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die('Connection failed: '.$conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Single shared login page for all roles
    $login_page = 'login.php';

    // CSRF token check
    if (!isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        header('Location: ' . $login_page . '?error=' . urlencode('Invalid request.'));
        exit;
    }

    // Simple brute-force protection using session-based counters per username
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = [];
    }

    $now = time();
    $maxAttempts = 5;
    $lockoutSeconds = 600; // 10 minutes

    if (!empty($username) && isset($_SESSION['login_attempts'][$username])) {
        $attemptData = $_SESSION['login_attempts'][$username];
        if ($attemptData['count'] >= $maxAttempts && ($now - $attemptData['last']) < $lockoutSeconds) {
            header('Location: ' . $login_page . '?error=' . urlencode('Invalid username or password.'));
            exit;
        }
    }

    if (empty($username) || empty($password)) {
        header('Location: ' . $login_page . '?error=' . urlencode('Invalid username or password.'));
        exit;
    }

    // Prepare statement with department_id included
    $stmt = $conn->prepare('SELECT id, username, email, password_hash, role, department_id FROM users WHERE username = ? LIMIT 1');

    if (!$stmt) {
        header('Location: login.php?error=' . urlencode('Database error. Please try again later.'));
        exit;
    }
    
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        $stmt->bind_result($id, $uname, $email, $password_hash, $role, $department_id);
        $stmt->fetch();

        if (password_verify($password, $password_hash)) {
            // For advisers stored with role 'user', upgrade role if they exist in advisers table
            if ($role === 'user') {
                $aStmt = $conn->prepare('SELECT id FROM advisers WHERE email = ? OR name = ? LIMIT 1');
                if ($aStmt) {
                    $aStmt->bind_param('ss', $email, $uname);
                    $aStmt->execute();
                    $aRes = $aStmt->get_result();
                    if ($aRes && $aRes->num_rows > 0) {
                        $role = 'adviser';
                    }
                    $aStmt->close();
                }
            }

            // Password matches, set session variables and redirect based on actual role
            $_SESSION['user_id'] = $id;
            $_SESSION['username'] = $uname;
            $_SESSION['role'] = $role;

            $_SESSION['department_id'] = $department_id; // Store department_id for coordinators

            // Reset login attempts on successful login
            if (!empty($username) && isset($_SESSION['login_attempts'][$username])) {
                unset($_SESSION['login_attempts'][$username]);
            }

            // Redirect based on role
            switch ($role) {
                case 'admin':
                    header('Location: admin_panel.php');
                    break;
                case 'coordinator':
                    header('Location: coordinator_panel.php');
                    break;
                case 'adviser':
                    header('Location: adviser_panel.php');
                    break;
                default:
                    header('Location: adviser_panel.php');
            }
            exit;
        } else {
            // Password doesn't match
            if (!empty($username)) {
                $data = $_SESSION['login_attempts'][$username] ?? ['count' => 0, 'last' => 0];
                $data['count']++;
                $data['last'] = $now;
                $_SESSION['login_attempts'][$username] = $data;
            }

            header('Location: ' . $login_page . '?error=' . urlencode('Invalid username or password.'));
            exit;
        }
    } else {
        // No matching user
        if (!empty($username)) {
            $data = $_SESSION['login_attempts'][$username] ?? ['count' => 0, 'last' => 0];
            $data['count']++;
            $data['last'] = $now;
            $_SESSION['login_attempts'][$username] = $data;
        }

        header('Location: ' . $login_page . '?error=' . urlencode('Invalid username or password.'));
        exit;
    }
} else {
    // Only POST requests allowed
    header('Location: login.php');
    exit;
}
?>