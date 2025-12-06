<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['student_id'])) {
    header('Location: dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - OJT Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h1>Forgot Password</h1>
                <p>Reset your account password</p>
            </div>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error">
                    <?php 
                    echo $_SESSION['error'];
                    unset($_SESSION['error']);
                    ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?php 
                    echo $_SESSION['success'];
                    unset($_SESSION['success']);
                    ?>
                </div>
            <?php endif; ?>
            
            <?php if (!isset($_GET['token'])): ?>
                <!-- Step 1: Request Password Reset -->
                <form action="auth/forgot_password_handler.php" method="POST" class="login-form">
                    <div class="form-group">
                        <label for="student_id">Student ID <span style="color: red;">*</span></label>
                        <input type="text" id="student_id" name="student_id" 
                               placeholder="Enter your student ID" 
                               required
                               pattern="[0-9]{2}-[0-9]{5}"
                               title="Format: XX-XXXXX (e.g., 23-23001)">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address <span style="color: red;">*</span></label>
                        <input type="email" id="email" name="email" 
                               placeholder="Enter your registered email" required>
                        <small style="color: var(--text-secondary); font-size: 12px; display: block; margin-top: 4px;">
                            We'll send a password reset link to this email
                        </small>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block">Request Password Reset</button>
                </form>
            <?php else: ?>
                <!-- Step 2: Reset Password with Token -->
                <form action="auth/reset_password_handler.php" method="POST" class="login-form">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($_GET['token']); ?>">
                    
                    <div class="form-group">
                        <label for="new_password">New Password <span style="color: red;">*</span></label>
                        <input type="password" id="new_password" name="new_password" 
                               placeholder="Enter new password" 
                               required
                               minlength="6">
                        <small style="color: var(--text-secondary); font-size: 12px; display: block; margin-top: 4px;">
                            Minimum 6 characters
                        </small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password <span style="color: red;">*</span></label>
                        <input type="password" id="confirm_password" name="confirm_password" 
                               placeholder="Re-enter new password" 
                               required
                               minlength="6">
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block">Reset Password</button>
                </form>
            <?php endif; ?>
            
            <div class="login-footer" style="margin-top: 20px;">
                <p>Remember your password? <a href="index.php" style="color: var(--primary-color); font-weight: 600;">Login here</a></p>
                <p style="margin-top: 8px;">Don't have an account? <a href="register.php" style="color: var(--primary-color); font-weight: 600;">Register here</a></p>
            </div>
        </div>
    </div>
    
    <script>
        // Client-side password match validation for reset form
        const resetForm = document.querySelector('form[action="auth/reset_password_handler.php"]');
        if (resetForm) {
            resetForm.addEventListener('submit', function(e) {
                const password = document.getElementById('new_password').value;
                const confirmPassword = document.getElementById('confirm_password').value;
                
                if (password !== confirmPassword) {
                    e.preventDefault();
                    alert('Passwords do not match!');
                    document.getElementById('confirm_password').focus();
                }
            });
        }
    </script>
</body>
</html>
