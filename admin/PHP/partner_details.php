<?php
session_start();

// Require coordinator access
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'coordinator' || !isset($_SESSION['user_id'])) {
    header('Location: login.php?error=' . urlencode('Please log in as coordinator to view partner details.'));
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

// Get coordinator department
$coordinator_id = (int)($_SESSION['user_id'] ?? 0);
$department_id = null;

$stmt = $conn->prepare('SELECT department_id FROM users WHERE id = ?');
$stmt->bind_param('i', $coordinator_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res && $row = $res->fetch_assoc()) {
    $department_id = (int)$row['department_id'];
}
$stmt->close();

if (!$department_id) {
    $conn->close();
    die('Error: No department assigned to this coordinator.');
}

// Get partner id
$partner_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($partner_id <= 0) {
    $conn->close();
    die('Invalid partner ID.');
}

// Load partner details (partners table is not department-scoped, but we just show data)
$partner = null;
$stmt = $conn->prepare('SELECT id, name, year, website_url FROM partners WHERE id = ?');
$stmt->bind_param('i', $partner_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res && $row = $res->fetch_assoc()) {
    $partner = $row;
}
$stmt->close();

if (!$partner) {
    $conn->close();
    die('Partner not found.');
}

// Helper
function sanitize($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

$department_name = '';
$stmt = $conn->prepare('SELECT name FROM departments WHERE id = ?');
$stmt->bind_param('i', $department_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res && $row = $res->fetch_assoc()) {
    $department_name = $row['name'];
}
$stmt->close();

// Count approved students in this department associated with this partner (by name + year)
$student_count = 0;
$studentSql = "SELECT COUNT(DISTINCT s.id) AS cnt
               FROM students s
               LEFT JOIN sections sec ON s.section_id = sec.id
               LEFT JOIN programs pr ON sec.program_id = pr.id
               WHERE pr.department_id = ?
                 AND s.company_status = 'Approved'
                 AND s.company = ?
                 AND YEAR(s.created_at) = ?";
$stmt = $conn->prepare($studentSql);
if ($stmt) {
    $year = (int)$partner['year'];
    $name = $partner['name'];
    $stmt->bind_param('isi', $department_id, $name, $year);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $row = $res->fetch_assoc()) {
        $student_count = (int)($row['cnt'] ?? 0);
    }
    $stmt->close();
}

// Build a Google Maps URL either from stored website_url or partner name
$mapsUrl = '';
if (!empty($partner['website_url'])) {
    $mapsUrl = $partner['website_url'];
} else {
    $mapsQuery = urlencode($partner['name']);
    $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . $mapsQuery;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Partner Details - <?php echo sanitize($partner['name']); ?></title>
    <link rel="stylesheet" href="../css/dash.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
</head>
<body>
<header class="header">
    <a href="coordinator_panel.php" class="header-logo-link">
        <img src="../image/PLSP.png" alt="Logo" class="header-logo">
    </a>
    <div class="search-bar">
        <i class="bi bi-search"></i>
        <input type="text" id="headerSearch" placeholder="Search...">
    </div>
    <div class="header-icons">
        <a href="#" title="Notifications"><i class="bi bi-bell"></i></a>
        <a href="profile.php" title="Profile"><i class="bi bi-person-circle"></i></a>
    </div>
</header>
<div class="main-container">
    <nav class="sidebar">
        <ul>
            <li><a href="coordinator_panel.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li><a href="coordinator_announcement.php"><i class="bi bi-megaphone"></i> Announcement</a></li>
            <li><a href="coordinator_monitor.php"><i class="bi bi-clipboard-data"></i> Monitor</a></li>
            <li><a href="coordinator_documents.php"><i class="bi bi-folder"></i> Documents</a></li>
            <li><a href="coordinator_managesection.php"><i class="bi bi-people"></i> Manage Section</a></li>
            <li><a href="coordinator_partnership.php" class="active"><i class="bi bi-building"></i> Partnership</a></li>
            <li><a href="coordinator_company_approvals.php"><i class="bi bi-building-check"></i> Company Approvals</a></li>
            <li><a href="coordinator_evaluation.php"><i class="bi bi-star"></i> Evaluation</a></li>
            <li><a href="register_adviser.php"><i class="bi bi-person-plus"></i> Register Adviser</a></li>
            <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
        </ul>
    </nav>

    <main class="dashboard-content">
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="coordinator_partnership.php">Partnership</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo sanitize($partner['name']); ?></li>
            </ol>
        </nav>

        <header class="section-header mb-4">
            <div>
                <h1><i class="bi bi-building me-2"></i><?php echo sanitize($partner['name']); ?></h1>
                <p>Partner company details for <?php echo sanitize($department_name); ?> Department</p>
            </div>
            <a href="coordinator_partnership.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to Partnerships
            </a>
        </header>

        <div class="row g-4">
            <!-- Partner Info Card -->
            <div class="col-lg-8">
                <div class="card card-glass">
                    <div class="card-header">
                        <h3 class="mb-0"><i class="bi bi-info-circle me-2"></i>Partner Information</h3>
                    </div>
                    <div class="card-body">
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label text-muted small mb-1">Company Name</label>
                                    <p class="mb-0 fs-5 fw-semibold"><?php echo sanitize($partner['name']); ?></p>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-muted small mb-1">Partnership Year</label>
                                    <p class="mb-0 fs-5">
                                        <span class="badge badge-primary"><?php echo (int)$partner['year']; ?></span>
                                    </p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label text-muted small mb-1">Approved Students</label>
                                    <p class="mb-0">
                                        <span class="badge bg-success fs-6">
                                            <i class="bi bi-people me-1"></i><?php echo (int)$student_count; ?> student(s)
                                        </span>
                                    </p>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-muted small mb-1">Department</label>
                                    <p class="mb-0">
                                        <span class="badge badge-primary">
                                            <i class="bi bi-diagram-3 me-1"></i><?php echo sanitize($department_name); ?>
                                        </span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Location Card -->
            <div class="col-lg-4">
                <div class="card card-glass h-100">
                    <div class="card-header">
                        <h3 class="mb-0"><i class="bi bi-geo-alt me-2"></i>Location</h3>
                    </div>
                    <div class="card-body d-flex flex-column justify-content-center align-items-center text-center">
                        <i class="bi bi-pin-map" style="font-size: 3rem; color: var(--brand-green, #10b981);"></i>
                        <p class="mt-3 mb-3 text-muted">View the company location on Google Maps</p>
                        <?php if (!empty($mapsUrl)): ?>
                            <a href="<?php echo sanitize($mapsUrl); ?>" target="_blank" rel="noopener" class="btn btn-primary">
                                <i class="bi bi-geo-alt me-1"></i> Open in Google Maps
                            </a>
                        <?php else: ?>
                            <span class="text-muted">No location URL available.</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="stats-container mt-4">
            <div class="stat-card">
                <i class="bi bi-building text-primary" style="font-size: 2rem;"></i>
                <h3>Partner Since</h3>
                <p class="stat-value"><?php echo (int)$partner['year']; ?></p>
            </div>
            <div class="stat-card">
                <i class="bi bi-people text-success" style="font-size: 2rem;"></i>
                <h3>Approved Students</h3>
                <p class="stat-value"><?php echo (int)$student_count; ?></p>
            </div>
            <div class="stat-card">
                <i class="bi bi-diagram-3" style="font-size: 2rem; color: var(--brand-green, #10b981);"></i>
                <h3>Department</h3>
                <p class="stat-value" style="font-size: 1rem;"><?php echo sanitize($department_name); ?></p>
            </div>
        </div>
    </main>
</div>
</body>
</html>
