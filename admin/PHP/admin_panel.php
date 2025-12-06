<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Require extra admin verification before accessing the dashboard
$adminVerified = !empty($_SESSION['admin_verified']);
$verifiedTime = $_SESSION['admin_verified_time'] ?? 0;
$adminVerificationTTL = 600; // 10 minutes

if (!$adminVerified || (time() - $verifiedTime) > $adminVerificationTTL) {
    // Force re-verification
    $_SESSION['admin_verified'] = false;
    header('Location: admin_auth.php');
    exit;
}

// Database config
$host = 'localhost';
$dbname = 'ojt'; 
$dbuser = 'root';
$dbpass = '';

// Connect
$conn = new mysqli($host, $dbuser, $dbpass, $dbname);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

// Gather statistics for dashboard (example student stats)
$totalStudents = 0;
$maleStudents = 'N/A';
$femaleStudents = 'N/A';

$res = $conn->query("SELECT COUNT(*) as total FROM students");
if ($res) {
    $row = $res->fetch_assoc();
    $totalStudents = $row['total'] ?? 0;
}

$res = $conn->query("SELECT COUNT(*) as male FROM students WHERE gender = 'Male'");
if ($res) {
    $row = $res->fetch_assoc();
    $maleStudents = $row['male'] ?? 0;
}
$res = $conn->query("SELECT COUNT(*) as female FROM students WHERE gender = 'Female'");
if ($res) {
    $row = $res->fetch_assoc();
    $femaleStudents = $row['female'] ?? 0;
}

// Document statuses for dashboard (from student_documents)
$docStatuses = [
    'Approved' => 0,
    'Pending' => 0,
    'Rejected' => 0,
];
$statusList = implode("','", array_keys($docStatuses));
$sql = "SELECT status, COUNT(*) AS count FROM student_documents WHERE status IN ('$statusList') GROUP BY status";
$res = $conn->query($sql);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $status = $row['status'];
        $count = (int)$row['count'];
        if (isset($docStatuses[$status])) {
            $docStatuses[$status] = $count;
        }
    }
}

// Programs completion rates for dashboard, based on students' OJT hours per program
$programsCompletion = [];
$sql = "SELECT p.name,
        COUNT(s.id) AS total_students,
        SUM(CASE WHEN s.total_hours > 0 AND s.hours_completed >= s.total_hours THEN 1 ELSE 0 END) AS completed_students
        FROM programs p
        LEFT JOIN sections sec ON sec.program_id = p.id
        LEFT JOIN students s ON s.section_id = sec.id
        GROUP BY p.id
        ORDER BY p.name";
$res = $conn->query($sql);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $total = (int)$row['total_students'];
        $completed = (int)$row['completed_students'];
        $percentage = $total > 0 ? round(($completed / $total) * 100, 2) : 0.0;
        $programsCompletion[] = [
            'name' => $row['name'],
            'completion' => $percentage,
        ];
    }
}

// Close connection after main dashboard queries
$conn->close();

function sanitize($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../css/dash.css" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<header class="header">
    <div class="header-left">
        <img src="../image/PLSP.png" alt="Logo" class="header-logo" />
        <div class="header-title">
            <h2</h2>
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
            <li><a href="admin_panel.php" class="active"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li><a href="documents.php"><i class="bi bi-folder"></i> Documents</a></li>
            <li><a href="monitoring.php"><i class="bi bi-clipboard-data"></i> Monitoring</a></li>
            <li><a href="partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
            <li><a href="manage.php"><i class="bi bi-diagram-3"></i> Departments</a></li>
            <li><a href="register.php"><i class="bi bi-person-plus"></i> Register Coordinator</a></li>
            <li><a href="admin_inbox.php"><i class="bi bi-envelope-paper"></i> Sent Announcements</a></li>
            <li><a href="admin_reports.php"><i class="bi bi-bar-chart"></i> Reports</a></li>
            <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
        </ul>
    </nav>

    <main class="dashboard-content">
        <!-- Header section -->
        <header class="section-header">
            <div>
                <h1>Admin Dashboard</h1>
                <p>Overview of students, documents, and programs across all departments.</p>
            </div>
            <div class="header-meta">
                <span class="badge badge-primary">
                    <i class="bi bi-people me-1"></i> Students: <?php echo $totalStudents; ?>
                </span>
                <span class="badge badge-info">
                    <i class="bi bi-folder2-open me-1"></i> Documents: <?php echo array_sum($docStatuses); ?>
                </span>
            </div>
        </header>

        <!-- Key system KPIs -->
        <div class="stats-container">
            <div class="stat-card">
                <h3>Total Students</h3>
                <span class="stat-value"><?php echo $totalStudents; ?></span>
                <i class="bi bi-people stat-icon"></i>
            </div>
            <div class="stat-card">
                <h3>Male Students</h3>
                <span class="stat-value"><?php echo $maleStudents; ?></span>
                <i class="bi bi-gender-male stat-icon"></i>
            </div>
            <div class="stat-card">
                <h3>Female Students</h3>
                <span class="stat-value"><?php echo $femaleStudents; ?></span>
                <i class="bi bi-gender-female stat-icon"></i>
            </div>
            <div class="stat-card">
                <h3>Programs Tracked</h3>
                <span class="stat-value"><?php echo count($programsCompletion); ?></span>
                <i class="bi bi-mortarboard stat-icon"></i>
            </div>
        </div>

        <!-- Document status summary -->
        <div class="stats-container">
            <?php foreach ($docStatuses as $status => $count): ?>
                <div class="stat-card">
                    <h3><?php echo sanitize($status); ?> Documents</h3>
                    <span class="stat-value"><?php echo $count; ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Quick actions for admin -->
        <div class="card card-elevated">
            <div class="card-header">
                <h3>Quick Actions</h3>
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-3">
                    <a href="documents.php" class="btn btn-outline-success btn-sm">
                        <i class="bi bi-folder2-open me-1"></i> Manage Documents
                    </a>
                    <a href="monitoring.php" class="btn btn-outline-success btn-sm">
                        <i class="bi bi-clipboard-data me-1"></i> Monitor Students
                    </a>
                    <a href="manage.php" class="btn btn-outline-success btn-sm">
                        <i class="bi bi-diagram-3 me-1"></i> Manage Departments
                    </a>
                    <a href="register.php" class="btn btn-outline-success btn-sm">
                        <i class="bi bi-person-plus me-1"></i> Register Coordinator
                    </a>
                    <a href="partnership.php" class="btn btn-outline-success btn-sm">
                        <i class="bi bi-handshake me-1"></i> Manage Partnerships
                    </a>
                    <a href="admin_reports.php" class="btn btn-outline-success btn-sm">
                        <i class="bi bi-bar-chart me-1"></i> View Reports
                    </a>
                </div>
            </div>
        </div>

        <!-- Programs completion analytics -->
        <div class="charts-container">
            <div class="chart-container">
                <h3>Programs Completion Status</h3>
                <canvas id="sectionChart"></canvas>
            </div>
        </div>
    </main>

</div>
<!-- Logout Confirmation Modal -->
<div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="logoutModalLabel">Confirm Logout</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        Are you sure you want to log out?
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">No</button>
        <a href="logout.php" class="btn btn-danger">Yes</a>
      </div>
    </div>
  </div>
</div>

<script>
    const ctx = document.getElementById('sectionChart').getContext('2d');
    const data = {
        labels: <?php echo json_encode(array_column($programsCompletion, 'name')); ?>,
        datasets: [{
            label: 'Completion Rate (%)',
            data: <?php echo json_encode(array_column($programsCompletion, 'completion')); ?>,
            backgroundColor: 'rgba(54, 162, 235, 0.6)',
            borderColor: 'rgba(54, 162, 235, 1)',
            borderWidth: 1,
            borderRadius: 5,
            maxBarThickness: 40,
        }]
    };

    const config = {
        type: 'bar',
        data: data,
        options: {
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    ticks: {
                        callback: (value) => value + '%'
                    },
                    title: {
                        display: true,
                        text: 'Completion Rate (%)'
                    }
                }
            },
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: context => context.parsed.y + '%'
                    }
                }
            }
        }
    };

    const sectionChart = new Chart(ctx, config);
</script>

</body>
</html>
