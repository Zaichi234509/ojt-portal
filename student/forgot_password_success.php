<?php
session_start();

// Redirect if no reset token in session
if (!isset($_SESSION['reset_token'])) {
    header('Location: forgot_password.php');
    exit();
}

$reset_link = isset($_SESSION['reset_link']) ? $_SESSION['reset_link'] : '';
$token = $_SESSION['reset_token'];

// Clear the session variables after displaying
unset($_SESSION['reset_token']);
unset($_SESSION['reset_link']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Link Generated - OJT Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h1>Password Reset Link</h1>
                <p>Your password reset link is ready</p>
            </div>
            
            <div class="alert alert-success">
                <strong>Success!</strong> Your password reset link has been generated.
            </div>
            
            <div style="background: var(--background); padding: 20px; border-radius: 8px; margin: 20px 0;">
                <p style="margin-bottom: 12px; color: var(--text-secondary); font-size: 14px;">
                    <strong>Note:</strong> In production, this link would be sent to your email. 
                    For now, click the button below to reset your password.
                </p>
                
                <p style="margin-bottom: 12px; color: var(--text-secondary); font-size: 14px;">
                    This link will expire in <strong>1 hour</strong>.
                </p>
                
                <a href="<?php echo htmlspecialchars($reset_link); ?>" class="btn btn-primary btn-block" style="margin-top: 16px;">
                    Reset My Password
                </a>
            </div>
            
            <div style="background: #FEF3C7; border-left: 4px solid #F59E0B; padding: 12px; border-radius: 4px; margin-top: 16px;">
                <p style="color: #92400E; font-size: 13px; margin: 0;">
                    <strong>⚠️ Security Tip:</strong> Never share this reset link with anyone. 
                    If you didn't request this, please contact your coordinator immediately.
                </p>
            </div>
            
            <div class="login-footer" style="margin-top: 20px;">
                <p><a href="index.php" style="color: var(--primary-color); font-weight: 600;">← Back to Login</a></p>
            </div>
        </div>
    </div>
</body>
</html>
