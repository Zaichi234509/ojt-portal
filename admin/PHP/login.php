<?php
session_start();

// Generate a CSRF token for the login form
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (isset($_SESSION['username'])) {
    // Redirect logged in users according to role
    switch ($_SESSION['role']) {
        case 'admin':
            header('Location: admin_panel.php');
            break;
        case 'coordinator':
            header('Location: coordinator_panel.php');
            break;
        default:
            header('Location: user_panel.php');
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <link rel="stylesheet" href="css/login.css">
    <title>Login</title>
</head>
<body>
    <div class="container">
        <div class="login-box">
            <img src="../image/plsplogo.jpg" alt="logo" class="logo">
            <h2>OJT Portal Login</h2>
            <p class="subtitle">Admin & Coordinator Access</p>
            <?php
            if (isset($_GET['error'])) {
                echo '<div class="message error-message">' . htmlspecialchars($_GET['error']) . '</div>';
            }
            if (isset($_GET['msg'])) {
                echo '<div class="message success-message">' . htmlspecialchars($_GET['msg']) . '</div>';
            }
            ?>
            <form action="login_handler.php" method="post" autocomplete="off">
                <div class="form-group">
                    <input type="text" name="username" placeholder="Username" required autocomplete="username" />
                </div>
                <div class="form-group">
                    <input type="password" name="password" placeholder="Password" required autocomplete="current-password" />
                </div>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>" />
                <button type="submit" class="login-btn">Login</button>
            </form>
            <div class="links">
                <p><a href="password_reset_request.php">Forgot Password?</a></p>
            </div>
        </div>
    </div>
</body>
</html>