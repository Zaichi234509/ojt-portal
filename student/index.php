<?php
session_start();

// Redirect to login if not authenticated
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
    <title>Student Portal - OJT Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <style>
        :root {
            --brand-green: #10b981;
            --brand-green-dark: #059669;
            --brand-green-light: #34d399;
            --neon-glow: 0 0 20px rgba(16, 185, 129, 0.4), 0 0 40px rgba(16, 185, 129, 0.2), 0 0 60px rgba(16, 185, 129, 0.1);
            --glass-bg: rgba(255, 255, 255, 0.95);
            --glass-border: rgba(255, 255, 255, 0.2);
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
            overflow-x: hidden;
        }
        
        /* Animated Background */
        .bg-animation {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            overflow: hidden;
            z-index: 0;
        }
        
        .bg-animation .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.5;
            animation: float 20s ease-in-out infinite;
        }
        
        .bg-animation .orb-1 {
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(16, 185, 129, 0.3) 0%, transparent 70%);
            top: -100px;
            right: -100px;
            animation-delay: 0s;
        }
        
        .bg-animation .orb-2 {
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(59, 130, 246, 0.2) 0%, transparent 70%);
            bottom: -50px;
            left: -50px;
            animation-delay: -5s;
            animation-duration: 25s;
        }
        
        .bg-animation .orb-3 {
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(16, 185, 129, 0.25) 0%, transparent 70%);
            top: 50%;
            left: 30%;
            animation-delay: -10s;
            animation-duration: 18s;
        }
        
        @keyframes float {
            0%, 100% { transform: translate(0, 0) scale(1); }
            25% { transform: translate(30px, -30px) scale(1.05); }
            50% { transform: translate(-20px, 20px) scale(0.95); }
            75% { transform: translate(20px, 10px) scale(1.02); }
        }
        
        /* Entrance Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes fadeInLeft {
            from {
                opacity: 0;
                transform: translateX(-40px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes fadeInRight {
            from {
                opacity: 0;
                transform: translateX(40px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes scaleIn {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        /* Header */
        .auth-header {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            padding: 1.25rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            z-index: 10;
        }

        .auth-header .logo-link {
            display: flex;
            align-items: center;
            text-decoration: none;
            animation: fadeInUp 0.6s ease-out;
            transition: transform 0.3s ease;
        }
        
        .auth-header .logo-link:hover {
            transform: scale(1.05);
        }

        .auth-header img {
            height: 40px;
        }

        .auth-header .brand-text {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.8rem;
            font-weight: 500;
            letter-spacing: 2px;
            text-transform: uppercase;
            animation: fadeInUp 0.6s ease-out 0.1s both;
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
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            max-width: 1100px;
            width: 100%;
            align-items: center;
        }

        /* Left Hero Section */
        .hero-section {
            color: white;
            padding: 2rem;
            position: relative;
            z-index: 1;
        }

        .hero-section h1 {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            line-height: 1.2;
            animation: fadeInLeft 0.8s ease-out;
        }

        .hero-section h1 span {
            background: linear-gradient(135deg, var(--brand-green) 0%, var(--brand-green-light) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .hero-section p {
            font-size: 1.125rem;
            color: #94a3b8;
            margin-bottom: 2rem;
            line-height: 1.7;
            animation: fadeInLeft 0.8s ease-out 0.2s both;
        }

        .hero-features {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .hero-feature {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: #cbd5e1;
            padding: 0.5rem 0.75rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            animation: fadeInLeft 0.6s ease-out both;
        }
        
        .hero-feature:nth-child(1) { animation-delay: 0.4s; }
        .hero-feature:nth-child(2) { animation-delay: 0.5s; }
        .hero-feature:nth-child(3) { animation-delay: 0.6s; }
        .hero-feature:nth-child(4) { animation-delay: 0.7s; }
        
        .hero-feature:hover {
            background: rgba(255, 255, 255, 0.05);
            transform: translateX(8px);
        }

        .hero-feature i {
            color: var(--brand-green);
            font-size: 1.25rem;
            transition: transform 0.3s ease;
        }
        
        .hero-feature:hover i {
            transform: scale(1.2);
        }

        /* Right Form Section */
        .form-section {
            position: relative;
            z-index: 1;
            animation: fadeInRight 0.8s ease-out 0.3s both;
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

        .login-card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 3rem;
            border: 2px solid rgba(16, 185, 129, 0.2);
            animation: neonPulse 3s ease-in-out infinite, borderGlow 3s ease-in-out infinite;
        }

        .login-card:hover {
            animation: none;
            box-shadow: var(--neon-glow);
            border-color: rgba(16, 185, 129, 0.5);
        }

        .card-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .card-header .logo {
            width: 70px;
            height: 70px;
            margin-bottom: 1rem;
        }

        .card-header h2 {
            font-size: 1.75rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 0.5rem;
        }

        .card-header p {
            color: #64748b;
            font-size: 0.9rem;
        }

        /* Alerts */
        .alert {
            padding: 0.875rem 1rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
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

        /* Form Inputs */
        .form-group {
            margin-bottom: 1.25rem;
        }

        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-group .input-icon {
            position: absolute;
            left: 1rem;
            color: #94a3b8;
            font-size: 1.1rem;
            z-index: 2;
            transition: color 0.2s;
        }

        .input-group input {
            width: 100%;
            padding: 0.875rem 1rem 0.875rem 2.75rem;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1rem;
            background: #f8fafc;
            transition: all 0.3s ease;
        }

        .input-group input:focus {
            outline: none;
            border-color: var(--brand-green);
            background: white;
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.1);
        }

        .input-group input:focus + .input-icon,
        .input-group:focus-within .input-icon {
            color: var(--brand-green);
        }

        .password-toggle {
            position: absolute;
            right: 1rem;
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

        /* Submit Button */
        .btn-submit {
            width: 100%;
            padding: 0.875rem;
            background: linear-gradient(135deg, var(--brand-green) 0%, var(--brand-green-dark) 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .btn-submit::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s ease;
        }
        
        .btn-submit:hover::before {
            left: 100%;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.4);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        /* Footer Links */
        .card-footer {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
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
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
        }

        .hint-text {
            background: rgba(16, 185, 129, 0.08);
            color: #059669;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            font-size: 0.8rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .auth-wrapper {
                grid-template-columns: 1fr;
                gap: 2rem;
            }

            .hero-section {
                text-align: center;
            }

            .hero-section h1 {
                font-size: 2.25rem;
            }

            .hero-features {
                align-items: center;
            }
        }

        @media (max-width: 576px) {
            .auth-container {
                padding: 1rem;
            }

            .login-card {
                padding: 2rem 1.5rem;
            }

            .hero-section h1 {
                font-size: 1.75rem;
            }
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
    <div class="bg-animation">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>
    </div>

    <!-- Header -->
    <header class="auth-header">
        <a href="index.php" class="logo-link">
            <img src="../admin/image/PLSP.png" alt="PLSP Logo">
        </a>
        <span class="brand-text">PLSP OJT Portal</span>
    </header>

    <!-- Main Content -->
    <div class="auth-container">
        <div class="auth-wrapper">
            <!-- Left Hero Section -->
            <div class="hero-section">
                <h1>Welcome to Your <span>OJT Journey</span></h1>
                <p>Access your On-the-Job Training portal to track your progress, submit documents, and connect with your coordinators.</p>
                
                <div class="hero-features">
                    <div class="hero-feature">
                        <i class="bi bi-clock-history"></i>
                        <span>Track your training hours in real-time</span>
                    </div>
                    <div class="hero-feature">
                        <i class="bi bi-file-earmark-arrow-up"></i>
                        <span>Submit and manage your documents</span>
                    </div>
                    <div class="hero-feature">
                        <i class="bi bi-building"></i>
                        <span>Register your company placement</span>
                    </div>
                    <div class="hero-feature">
                        <i class="bi bi-graph-up-arrow"></i>
                        <span>Monitor your OJT progress</span>
                    </div>
                </div>
            </div>

            <!-- Right Form Section -->
            <div class="form-section">
                <div class="login-card">
                    <div class="card-header">
                        <img src="../admin/image/plsplogo.jpg" alt="Logo" class="logo">
                        <h2>Student Sign In</h2>
                        <p>Enter your credentials to continue</p>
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

                    <div class="hint-text">
                        <i class="bi bi-info-circle"></i>
                        Use the credentials provided by your coordinator.
                    </div>

                    <form action="auth/login.php" method="POST">
                        <div class="form-group">
                            <div class="input-group">
                                <i class="bi bi-person-badge input-icon"></i>
                                <input type="text" id="student_id" name="student_id" 
                                       placeholder="Student ID (e.g., 23-23001)" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="input-group">
                                <i class="bi bi-lock input-icon"></i>
                                <input type="password" id="password" name="password" 
                                       placeholder="Password" required>
                                <button type="button" class="password-toggle" onclick="togglePassword()">
                                    <i class="bi bi-eye" id="toggleIcon"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn-submit">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                        </button>
                    </form>

                    <div class="card-footer">
                        <p><a href="forgot_password.php">Forgot your password?</a></p>
                        <p style="margin-top: 1rem;">Don't have an account? <a href="register.php">Create one</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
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
    </script>
</body>
</html>
