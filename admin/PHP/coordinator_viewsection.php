<?php
session_start();

// Require coordinator access
if (!isset($_SESSION['username'])) {
    header('Location: login.php?error=' . urlencode('Please log in to access section details.'));
    exit;
}

if ($_SESSION['role'] !== 'coordinator') {
    header('Location: login.php?error=' . urlencode('Unauthorized access. Coordinator role required.'));
    exit;
}

$host = 'localhost';
$dbname = 'OJT';
$dbuser = 'root';
$dbpass = '';

$conn = new mysqli($host, $dbuser, $dbpass, $dbname);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

// Get coordinator's department
$coordinator_id = $_SESSION['user_id'] ?? null;
$department_id = null;
$department_name = '';

if ($coordinator_id) {
    $stmt = $conn->prepare('SELECT department_id FROM users WHERE id = ?');
    $stmt->bind_param('i', $coordinator_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $row = $result->fetch_assoc()) {
        $department_id = (int)$row['department_id'];
    }
    $stmt->close();

    if ($department_id) {
        $stmt = $conn->prepare('SELECT name FROM departments WHERE id = ?');
        $stmt->bind_param('i', $department_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $row = $result->fetch_assoc()) {
            $department_name = $row['name'];
        }
        $stmt->close();
    }
}

if (!$department_id) {
    die('Error: No department assigned to this coordinator.');
}

// Get program and section id from query
$program_id = isset($_GET['program']) ? (int)$_GET['program'] : 0;

// Support both 'section' and legacy 'id' for section id
$section_id = 0;
if (isset($_GET['section'])) {
    $section_id = (int)$_GET['section'];
} elseif (isset($_GET['id'])) {
    $section_id = (int)$_GET['id'];
}
if ($section_id <= 0) {
    die('Invalid section ID.');
}

// Load section details and ensure it belongs to this coordinator's department
$section = null;
$stmt = $conn->prepare('
    SELECT s.id, s.name, p.name AS program_name
    FROM sections s
    LEFT JOIN programs p ON s.program_id = p.id
    WHERE s.id = ? AND s.department_id = ?
');
if (!$stmt) {
    die('Prepare failed: ' . $conn->error);
}
$stmt->bind_param('ii', $section_id, $department_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result && $row = $result->fetch_assoc()) {
    $section = $row;
}
$stmt->close();

if (!$section) {
    die('Section not found or not in your department.');
}

// Load students in this section
$students = [];
$stmt = $conn->prepare('
    SELECT id, student_id, name, email, gender, hours_completed, total_hours
    FROM students
    WHERE section_id = ?
    ORDER BY name
');
if (!$stmt) {
    die('Prepare failed: ' . $conn->error);
}
$stmt->bind_param('i', $section_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
}
$stmt->close();

function sanitize($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo sanitize($section['name']); ?> - Section Details</title>
    <link rel="stylesheet" href="../css/dash.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
</head>
<body>
<header class="header">
    <a href="coordinator_panel.php" class="header-logo-link">
        <img src="../image/PLSP.png" alt="Logo" class="header-logo">
    </a>
    <div class="header-title">
        <h2><?php echo sanitize($department_name); ?> Department</h2>
        <p>Section: <?php echo sanitize($section['name']); ?></p>
    </div>
    <div class="header-icons">
        <a href="#"><i class="bi bi-bell"></i></a>
        <a href="profile.php"><i class="bi bi-person-circle"></i></a>
    </div>
</header>
<div class="main-container">
    <nav class="sidebar">
        <ul>
            <li><a href="coordinator_panel.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li><a href="coordinator_announcement.php"><i class="bi bi-megaphone"></i> Announcement</a></li>
            <li><a href="coordinator_monitor.php" class="active"><i class="bi bi-clipboard-data"></i> Monitor</a></li>
            <li><a href="coordinator_documents.php"><i class="bi bi-folder"></i> Documents</a></li>
            <li><a href="coordinator_managesection.php"><i class="bi bi-people"></i> Manage Section</a></li>
            <li><a href="coordinator_partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
            <li><a href="coordinator_company_approvals.php"><i class="bi bi-building-check"></i> Company Approvals</a></li>
            <li><a href="coordinator_evaluation.php"><i class="bi bi-star"></i> Evaluation</a></li>
            <li><a href="register_adviser.php"><i class="bi bi-person-plus"></i> Register Adviser</a></li>
            <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
        </ul>
    </nav>

    <main class="dashboard-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h1 class="h3 mb-1">Section: <?php echo sanitize($section['name']); ?></h1>
                    <p class="mb-0 text-muted">
                        Program: <?php echo sanitize($section['program_name'] ?? 'N/A'); ?>
                    </p>
                </div>
                <a href="coordinator_monitor.php?program=<?php echo (int)$program_id; ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Sections
                </a>
            </div>

            <div class="card card-glass">
                <div class="card-header">
                    <h3 class="mb-0">Students in this Section</h3>
                </div>
                <div class="card-body">
                    <?php if (empty($students)): ?>
                        <div class="alert alert-info mb-0">
                            No students found in this section.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover align-middle mb-0 table-modern table-compact">
                                <thead style="color: #ffffff !important;">
                                    <tr>
                                        <th style="color: #ffffff !important;">#</th>
                                        <th style="color: #ffffff !important;">Student ID</th>
                                        <th style="color: #ffffff !important;">Name</th>
                                        <th style="color: #ffffff !important;">Email</th>
                                        <th style="color: #ffffff !important;">Gender</th>
                                        <th style="color: #ffffff !important;">Hours Completed</th>
                                        <th style="color: #ffffff !important;">Total Hours</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $i = 1; foreach ($students as $stu): ?>
                                        <tr>
                                            <td><?php echo $i++; ?></td>
                                            <td><?php echo sanitize($stu['student_id']); ?></td>
                                            <td><?php echo sanitize($stu['name']); ?></td>
                                            <td><?php echo sanitize($stu['email']); ?></td>
                                            <td><?php echo sanitize($stu['gender']); ?></td>
                                            <td><?php echo (int)$stu['hours_completed']; ?></td>
                                            <td><?php echo (int)$stu['total_hours']; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>
</body>
</html>
