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
    <title>Student Registration - OJT Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <style>
        :root {
            --brand-green: #10b981;
            --brand-green-dark: #059669;
            --brand-green-light: #34d399;
            --neon-glow: 0 0 20px rgba(16, 185, 129, 0.4), 0 0 40px rgba(16, 185, 129, 0.2), 0 0 60px rgba(16, 185, 129, 0.1);
            --glass-bg: rgba(255, 255, 255, 0.95);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
            display: flex;
            flex-direction: column;
        }

        /* Header */
        .auth-header {
            padding: 1rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .auth-header a {
            display: flex;
            align-items: center;
            text-decoration: none;
        }

        .auth-header img {
            height: 50px;
            margin-right: 12px;
        }

        .auth-header .brand-text {
            color: white;
            font-size: 1.25rem;
            font-weight: 600;
        }

        /* Main Layout */
        .auth-container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }

        .auth-wrapper {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 4rem;
            max-width: 1200px;
            width: 100%;
            align-items: center;
        }

        /* Left Hero Section */
        .hero-section {
            color: white;
            padding: 2rem;
        }

        .hero-section h1 {
            font-size: 2.75rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            line-height: 1.2;
        }

        .hero-section h1 span {
            background: linear-gradient(135deg, var(--brand-green) 0%, var(--brand-green-light) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .hero-section p {
            font-size: 1.1rem;
            color: #94a3b8;
            margin-bottom: 2rem;
            line-height: 1.7;
        }

        .hero-steps {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
        }

        .hero-step {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            color: #cbd5e1;
        }

        .step-number {
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, var(--brand-green) 0%, var(--brand-green-dark) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.875rem;
            color: white;
            flex-shrink: 0;
        }

        .step-content h4 {
            color: white;
            font-size: 1rem;
            margin-bottom: 0.25rem;
        }

        .step-content p {
            font-size: 0.875rem;
            color: #94a3b8;
            margin: 0;
        }

        /* Right Form Section */
        .form-section {
            position: relative;
        }

        /* Neon Glow Animation */
        @keyframes neonPulse {
            0%, 100% {
                box-shadow: 0 0 20px rgba(16, 185, 129, 0.3), 
                            0 0 40px rgba(16, 185, 129, 0.15), 
                            0 0 60px rgba(16, 185, 129, 0.05),
                            inset 0 0 20px rgba(16, 185, 129, 0.03);
            }
            50% {
                box-shadow: 0 0 30px rgba(16, 185, 129, 0.5), 
                            0 0 60px rgba(16, 185, 129, 0.25), 
                            0 0 80px rgba(16, 185, 129, 0.1),
                            inset 0 0 30px rgba(16, 185, 129, 0.05);
            }
        }

        @keyframes borderGlow {
            0%, 100% { border-color: rgba(16, 185, 129, 0.3); }
            50% { border-color: rgba(16, 185, 129, 0.6); }
        }

        .register-card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 2.5rem;
            border: 2px solid rgba(16, 185, 129, 0.2);
            animation: neonPulse 3s ease-in-out infinite, borderGlow 3s ease-in-out infinite;
        }

        .register-card:hover {
            animation: none;
            box-shadow: var(--neon-glow);
            border-color: rgba(16, 185, 129, 0.5);
        }

        .card-header {
            text-align: center;
            margin-bottom: 1.5rem;
        }

        .card-header .logo {
            width: 60px;
            height: 60px;
            margin-bottom: 0.75rem;
        }

        .card-header h2 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 0.25rem;
        }

        .card-header p {
            color: #64748b;
            font-size: 0.85rem;
        }

        /* Alerts */
        .alert {
            padding: 0.75rem 1rem;
            border-radius: 10px;
            margin-bottom: 1.25rem;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626;
            border: 1px solid rgba(239, 68, 68, 0.2);
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            color: #059669;
            border: 1px solid rgba(16, 185, 129, 0.2);
        }

        /* Form */
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.4rem;
        }

        .form-group label .required {
            color: #ef4444;
        }

        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-group .input-icon {
            position: absolute;
            left: 0.875rem;
            color: #94a3b8;
            font-size: 1rem;
            z-index: 2;
            transition: color 0.2s;
        }

        .input-group input,
        .input-group select {
            width: 100%;
            padding: 0.75rem 0.875rem 0.75rem 2.5rem;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 0.95rem;
            background: #f8fafc;
            transition: all 0.3s ease;
        }

        .input-group select {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%2394a3b8' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.875rem center;
            padding-right: 2.5rem;
        }

        .input-group input:focus,
        .input-group select:focus {
            outline: none;
            border-color: var(--brand-green);
            background: white;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        .input-group:focus-within .input-icon {
            color: var(--brand-green);
        }

        .password-toggle {
            position: absolute;
            right: 0.875rem;
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 0.25rem;
            transition: color 0.2s;
        }

        .password-toggle:hover {
            color: var(--brand-green);
        }

        .form-hint {
            font-size: 0.75rem;
            color: #64748b;
            margin-top: 0.35rem;
        }

        /* Inline Validation */
        .validation-error {
            color: #dc2626;
            font-size: 0.75rem;
            margin-top: 0.35rem;
            display: none;
        }

        .input-group.error input,
        .input-group.error select {
            border-color: #ef4444;
        }

        .input-group.error + .validation-error {
            display: block;
        }

        /* Submit Button */
        .btn-submit {
            width: 100%;
            padding: 0.875rem;
            background: linear-gradient(135deg, var(--brand-green) 0%, var(--brand-green-dark) 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 0.5rem;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.4);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        /* Footer */
        .card-footer {
            text-align: center;
            margin-top: 1.25rem;
            padding-top: 1.25rem;
            border-top: 1px solid #e2e8f0;
        }

        .card-footer a {
            color: var(--brand-green);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s;
        }

        .card-footer a:hover {
            color: var(--brand-green-dark);
            text-decoration: underline;
        }

        .card-footer p {
            color: #64748b;
            font-size: 0.85rem;
            margin-bottom: 0.5rem;
        }

        .note-box {
            background: rgba(245, 158, 11, 0.1);
            border: 1px solid rgba(245, 158, 11, 0.2);
            color: #b45309;
            padding: 0.75rem;
            border-radius: 8px;
            font-size: 0.8rem;
            margin-top: 1rem;
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
        }

        .note-box i {
            margin-top: 2px;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .auth-wrapper {
                grid-template-columns: 1fr;
                gap: 2rem;
            }

            .hero-section {
                text-align: center;
                padding: 1rem;
            }

            .hero-section h1 {
                font-size: 2rem;
            }

            .hero-steps {
                max-width: 400px;
                margin: 0 auto;
                text-align: left;
            }
        }

        @media (max-width: 576px) {
            .auth-container {
                padding: 1rem;
            }

            .register-card {
                padding: 1.5rem;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .hero-section h1 {
                font-size: 1.5rem;
            }

            .hero-section {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="auth-header">
        <a href="index.php">
            <img src="../admin/image/PLSP.png" alt="PLSP Logo">
            <span class="brand-text">PLSP OJT Portal</span>
        </a>
    </header>

    <!-- Main Content -->
    <div class="auth-container">
        <div class="auth-wrapper">
            <!-- Left Hero Section -->
            <div class="hero-section">
                <h1>Create Your <span>Student Account</span></h1>
                <p>Register to access the OJT Management System and start your practicum journey.</p>
                
                <div class="hero-steps">
                    <div class="hero-step">
                        <span class="step-number">1</span>
                        <div class="step-content">
                            <h4>Get Added by Coordinator</h4>
                            <p>Your coordinator adds you to the system with your ID and email.</p>
                        </div>
                    </div>
                    <div class="hero-step">
                        <span class="step-number">2</span>
                        <div class="step-content">
                            <h4>Complete Registration</h4>
                            <p>Fill in your details and create a secure password.</p>
                        </div>
                    </div>
                    <div class="hero-step">
                        <span class="step-number">3</span>
                        <div class="step-content">
                            <h4>Access Your Dashboard</h4>
                            <p>Log in and start managing your OJT requirements.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Form Section -->
            <div class="form-section">
                <div class="register-card">
                    <div class="card-header">
                        <img src="../admin/image/plsplogo.jpg" alt="Logo" class="logo">
                        <h2>Student Registration</h2>
                        <p>Create your account to access the portal</p>
                    </div>

                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-error">
                            <i class="bi bi-exclamation-circle"></i>
                            <?php 
                            echo htmlspecialchars($_SESSION['error']);
                            unset($_SESSION['error']);
                            ?>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle"></i>
                            <?php 
                            echo htmlspecialchars($_SESSION['success']);
                            unset($_SESSION['success']);
                            ?>
                        </div>
                    <?php endif; ?>

                    <form action="auth/register.php" method="POST" id="registerForm">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Student ID <span class="required">*</span></label>
                                <div class="input-group">
                                    <i class="bi bi-person-badge input-icon"></i>
                                    <input type="text" id="student_id" name="student_id" 
                                           placeholder="e.g., 23-23001" 
                                           required
                                           pattern="[0-9]{2}-[0-9]{5}"
                                           title="Format: XX-XXXXX">
                                </div>
                                <p class="form-hint">Must be registered by your coordinator</p>
                            </div>

                            <div class="form-group">
                                <label>Email Address <span class="required">*</span></label>
                                <div class="input-group">
                                    <i class="bi bi-envelope input-icon"></i>
                                    <input type="email" id="email" name="email" 
                                           placeholder="your.email@example.com" required>
                                </div>
                                <p class="form-hint">Use registered email</p>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Gender <span class="required">*</span></label>
                            <div class="input-group">
                                <i class="bi bi-gender-ambiguous input-icon"></i>
                                <select id="gender" name="gender" required>
                                    <option value="" disabled selected>Select your gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Password <span class="required">*</span></label>
                                <div class="input-group">
                                    <i class="bi bi-lock input-icon"></i>
                                    <input type="password" id="password" name="password" 
                                           placeholder="Create password" 
                                           required
                                           minlength="6">
                                    <button type="button" class="password-toggle" onclick="togglePassword('password', 'toggleIcon1')">
                                        <i class="bi bi-eye" id="toggleIcon1"></i>
                                    </button>
                                </div>
                                <p class="form-hint">Minimum 6 characters</p>
                            </div>

                            <div class="form-group">
                                <label>Confirm Password <span class="required">*</span></label>
                                <div class="input-group" id="confirmGroup">
                                    <i class="bi bi-lock-fill input-icon"></i>
                                    <input type="password" id="confirm_password" name="confirm_password" 
                                           placeholder="Re-enter password" 
                                           required
                                           minlength="6">
                                    <button type="button" class="password-toggle" onclick="togglePassword('confirm_password', 'toggleIcon2')">
                                        <i class="bi bi-eye" id="toggleIcon2"></i>
                                    </button>
                                </div>
                                <p class="validation-error" id="passwordError">Passwords do not match</p>
                            </div>
                        </div>

                        <button type="submit" class="btn-submit">
                            <i class="bi bi-person-plus me-2"></i>Create Account
                        </button>
                    </form>

                    <div class="card-footer">
                        <p>Already have an account? <a href="index.php">Sign in here</a></p>
                        
                        <div class="note-box">
                            <i class="bi bi-info-circle"></i>
                            <span><strong>Note:</strong> Your student ID must be added to the system by your coordinator before you can register.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword(inputId, iconId) {
            const passwordInput = document.getElementById(inputId);
            const toggleIcon = document.getElementById(iconId);
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('bi-eye');
                toggleIcon.classList.add('bi-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('bi-eye-slash');
                toggleIcon.classList.add('bi-eye');
            }
        }

        // Real-time password validation
        const password = document.getElementById('password');
        const confirmPassword = document.getElementById('confirm_password');
        const confirmGroup = document.getElementById('confirmGroup');
        const passwordError = document.getElementById('passwordError');

        function validatePasswords() {
            if (confirmPassword.value && password.value !== confirmPassword.value) {
                confirmGroup.classList.add('error');
                passwordError.style.display = 'block';
            } else {
                confirmGroup.classList.remove('error');
                passwordError.style.display = 'none';
            }
        }

        password.addEventListener('input', validatePasswords);
        confirmPassword.addEventListener('input', validatePasswords);

        // Form submission validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            if (password.value !== confirmPassword.value) {
                e.preventDefault();
                confirmGroup.classList.add('error');
                passwordError.style.display = 'block';
                confirmPassword.focus();
            }
        });
    </script>
</body>
</html>
