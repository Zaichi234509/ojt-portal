<?php
session_start();
require_once 'auth/check_auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - Student Portal</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Change Password</h1>
            <p>Update your account password</p>
        </div>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <form action="actions/update_password.php" method="POST">
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label for="current_password">Current Password</label>
                        <input type="password" id="current_password" name="current_password" 
                               placeholder="Enter current password" required>
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" 
                               placeholder="Enter new password" required minlength="6">
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 24px;">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" 
                               placeholder="Confirm new password" required minlength="6">
                    </div>
                    
                    <div style="display: flex; gap: 12px;">
                        <button type="submit" class="btn btn-primary" style="flex: 1;">Update Password</button>
                        <a href="profile.php" class="btn btn-outline" style="flex: 1; line-height: 1.5;">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h2>Password Requirements</h2>
            </div>
            <div class="card-body">
                <ul style="list-style: none; padding: 0;">
                    <li style="padding: 8px 0; color: var(--text-secondary);">✓ Minimum 6 characters</li>
                    <li style="padding: 8px 0; color: var(--text-secondary);">✓ Must match confirmation</li>
                </ul>
            </div>
        </div>
    </div>
    
    <?php include 'includes/nav.php'; ?>
</body>
</html>
