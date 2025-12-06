<?php
session_start();

// Only admins can access this page
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Generate CSRF token for this form
if (empty($_SESSION['admin_csrf_token'])) {
    $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
}

$host = 'localhost';
$dbname = 'ojt';
$dbuser = 'root';
$dbpass = '';

$error = '';

// Simple brute-force protection for admin verification
if (!isset($_SESSION['admin_auth_attempts'])) {
    $_SESSION['admin_auth_attempts'] = ['count' => 0, 'last' => 0];
}

$now = time();
$maxAttempts = 5;
$lockoutSeconds = 600; // 10 minutes

$attemptData = $_SESSION['admin_auth_attempts'];
if ($attemptData['count'] >= $maxAttempts && ($now - $attemptData['last']) < $lockoutSeconds) {
    $error = 'Too many attempts. Please try again later.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    $password = $_POST['password'] ?? '';
    $csrf = $_POST['csrf_token'] ?? '';

    // CSRF check
    if (!hash_equals($_SESSION['admin_csrf_token'] ?? '', $csrf)) {
        $error = 'Invalid request.';
    } elseif (empty($password)) {
        $error = 'Please enter your password.';
    } else {
        $conn = new mysqli($host, $dbuser, $dbpass, $dbname);
        if ($conn->connect_error) {
            $error = 'Database connection failed.';
        } else {
            $stmt = $conn->prepare('SELECT password_hash FROM users WHERE username = ? AND role = ? LIMIT 1');
            if ($stmt) {
                $role = 'admin';
                $stmt->bind_param('ss', $_SESSION['username'], $role);
                $stmt->execute();
                $stmt->store_result();

                if ($stmt->num_rows === 1) {
                    $stmt->bind_result($password_hash);
                    $stmt->fetch();

                    if (password_verify($password, $password_hash)) {
                        $_SESSION['admin_verified'] = true;
                        $_SESSION['admin_verified_time'] = $now;

                        // Reset attempts on success
                        $_SESSION['admin_auth_attempts'] = ['count' => 0, 'last' => 0];

                        // One-time token
                        unset($_SESSION['admin_csrf_token']);
                        header('Location: admin_panel.php');
                        exit;
                    } else {
                        $error = 'Incorrect password.';
                    }
                } else {
                    $error = 'Account not found.';
                }

                $stmt->close();
            } else {
                $error = 'Database error.';
            }
            $conn->close();
        }
    }

    // Increment attempts if there was an error during POST handling
    if ($error !== '') {
        $attemptData = $_SESSION['admin_auth_attempts'];
        $attemptData['count']++;
        $attemptData['last'] = $now;
        $_SESSION['admin_auth_attempts'] = $attemptData;
    }
}

function h($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Admin Verification</title>
    <link rel="stylesheet" href="css/login.css">
    <style>
        .message {
            padding: 10px;
            margin: 10px 0;
            border-radius: 4px;
            text-align: center;
        }
        .error-message {
            background-color: #ffebee;
            color: #c62828;
            border: 1px solid #ef9a9a;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-box">
            <h2>Confirm Admin Access</h2>
            <p>Please re-enter your password to continue to the Admin Panel.</p>
            <?php if (!empty($error)): ?>
                <div class="message error-message"><?php echo h($error); ?></div>
            <?php endif; ?>
            <form action="admin_auth.php" method="post" autocomplete="off">
                <div class="form-group">
                    <input type="password" name="password" placeholder="Password" required autocomplete="current-password" />
                </div>
                <input type="hidden" name="csrf_token" value="<?php echo h($_SESSION['admin_csrf_token'] ?? ''); ?>" />
                <button type="submit" class="login-btn">Verify</button>
            </form>
            <div class="links">
                <p><a href="admin_panel.php">Back to Dashboard</a></p>
            </div>
        </div>
    </div>
</body>
</html>
