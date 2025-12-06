<?php
session_start();
// Only allow logged-in admins to access coordinator registration
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php');
    exit;
}

// Database connection
$host = 'localhost';
$dbname = 'OJT';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die('Connection failed: '.$conn->connect_error);
}

// Fetch departments for coordinator selection
$departments = [];
$result = $conn->query("SELECT id, name FROM departments WHERE status = 'active' AND deleted_at IS NULL");
if ($result) {
    $departments = $result->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Coordinator Registration</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" />
<link rel="stylesheet" href="../css/dash.css" />
<style>
  .register-card {
    max-width: 440px;
    margin: 2rem auto;
    border-radius: 16px;
    box-shadow: 0 10px 40px rgba(15, 23, 42, 0.12), 0 2px 8px rgba(15, 23, 42, 0.08);
    transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1), 
                box-shadow 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    backdrop-filter: blur(12px);
  }
  .register-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 20px 50px rgba(15, 23, 42, 0.18), 0 4px 12px rgba(15, 23, 42, 0.12);
  }
  .register-logo {
    width: 72px;
    margin-bottom: 0.5rem;
  }
  .register-title {
    font-size: 1.75rem;
    font-weight: 600;
    color: #1e293b;
    margin-bottom: 0.25rem;
    letter-spacing: -0.02em;
  }
  .register-subtitle {
    font-size: 0.875rem;
    color: #64748b;
    margin-bottom: 1.5rem;
  }
  .register-form .input-group {
    margin-bottom: 1rem;
  }
  .register-form .input-group-text {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-right: none;
    color: #64748b;
    transition: all 0.2s ease;
  }
  .register-form .form-control,
  .register-form .form-select {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    padding: 0.65rem 0.875rem;
    font-size: 0.9375rem;
    transition: all 0.2s ease;
  }
  .register-form .form-control:focus,
  .register-form .form-select:focus {
    background: #fff;
    border-color: #10b981;
    box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
  }
  .register-form .form-control:focus ~ .input-group-text,
  .register-form .input-group:focus-within .input-group-text {
    border-color: #10b981;
    color: #10b981;
  }
  .password-toggle {
    background: transparent;
    border: none;
    color: #64748b;
    cursor: pointer;
    padding: 0 0.75rem;
    transition: color 0.2s ease;
  }
  .password-toggle:hover {
    color: #10b981;
  }
  .register-btn {
    width: 100%;
    padding: 0.75rem;
    font-weight: 600;
    font-size: 0.9375rem;
    border-radius: 8px;
    transition: all 0.2s ease;
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    border: none;
  }
  .register-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
    background: linear-gradient(135deg, #059669 0%, #047857 100%);
  }
  .register-footer {
    margin-top: 1.5rem;
    font-size: 0.875rem;
    color: #64748b;
  }
  .register-footer a {
    color: #10b981;
    text-decoration: none;
    font-weight: 500;
    transition: color 0.2s ease;
  }
  .register-footer a:hover {
    color: #059669;
    text-decoration: underline;
  }
  .helper-text {
    font-size: 0.75rem;
    color: #94a3b8;
    margin-top: 0.25rem;
    margin-bottom: 1rem;
  }
</style>
</head>
<body>
<header class="header">
    <div class="header-left">
        <a href="admin_panel.php" class="header-logo-link">
            <img src="../image/PLSP.png" alt="Logo" class="header-logo">
        </a>
        <div class="header-title">
            <h2></h2>
            <p></p>
        </div>
    </div>
    <div class="search-bar">
        <input type="text" placeholder="Search..." />
    </div>
    <div class="header-icons">
        <a href="#" title="Notifications"><i class="bi bi-bell"></i></a>
        <a href="profile.php" title="Profile"><i class="bi bi-person-circle"></i></a>
    </div>
</header>

<div class="main-container">
    <nav class="sidebar">
        <ul>
            <li><a href="admin_panel.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li><a href="documents.php"><i class="bi bi-folder"></i> Documents</a></li>
            <li><a href="monitoring.php"><i class="bi bi-clipboard-data"></i> Monitoring</a></li>
            <li><a href="partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
            <li><a href="manage.php"><i class="bi bi-diagram-3"></i> Departments</a></li>
            <li><a href="register.php" class="active"><i class="bi bi-person-plus"></i> Register Coordinator</a></li>
            <li><a href="admin_inbox.php"><i class="bi bi-envelope-paper"></i> Sent Announcements</a></li>
            <li><a href="admin_reports.php"><i class="bi bi-bar-chart"></i> Reports</a></li>
            <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
        </ul>
    </nav>

    <main class="dashboard-content">
        <header class="section-header mb-4">
            <div>
                <h1>Register Coordinator</h1>
                <p>Create a new coordinator account and assign a department.</p>
            </div>
        </header>

        <div class="card card-glass register-card">
            <div class="card-body register-form text-center">
                <img src="../image/plsplogo.jpg" alt="logo" class="register-logo">
                <h2 class="register-title">Coordinator Registration</h2>
                <p class="register-subtitle">Create an account for department coordinators</p>
                <?php
                if (isset($_GET['error'])) {
                    echo '<div class="alert alert-danger mb-3">' . htmlspecialchars($_GET['error']) . '</div>';
                }
                if (isset($_GET['msg'])) {
                    echo '<div class="alert alert-success mb-3">' . htmlspecialchars($_GET['msg']) . '</div>';
                }
                ?>
                <form action="register_handler.php" method="post" autocomplete="off">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" name="username" class="form-control" placeholder="Full Name" required autocomplete="name" />
                    </div>

                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" name="email" class="form-control" placeholder="Email Address" required autocomplete="email" />
                    </div>

                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" id="password" class="form-control" placeholder="Password" required autocomplete="new-password" />
                        <button type="button" class="password-toggle" onclick="togglePassword('password', this)">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>

                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Confirm Password" required autocomplete="new-password" />
                        <button type="button" class="password-toggle" onclick="togglePassword('confirm_password', this)">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>

                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-diagram-3"></i></span>
                        <select name="department_id" class="form-select" required>
                          <option value="">Select Department</option>
                          <?php foreach ($departments as $dept): ?>
                            <option value="<?= $dept['id'] ?>"><?= htmlspecialchars($dept['name']) ?></option>
                          <?php endforeach; ?>
                        </select>
                    </div>
                    <p class="helper-text">Each coordinator must belong to one active department</p>

                    <input type="hidden" name="role" value="coordinator" />

                    <button type="submit" class="btn btn-success register-btn">
                        <i class="bi bi-person-plus me-2"></i>Create Account
                    </button>
                </form>
                <p class="register-footer">Already have an account? <a href="login.php">Login here</a></p>
            </div>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePassword(id, button) {
    const passwordInput = document.getElementById(id);
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        button.innerHTML = '<i class="bi bi-eye-slash"></i>';
    } else {
        passwordInput.type = 'password';
        button.innerHTML = '<i class="bi bi-eye"></i>';
    }
}
</script>
</body>
</html>