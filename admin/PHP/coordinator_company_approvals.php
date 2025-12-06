<?php
session_start();

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'coordinator' || !isset($_SESSION['user_id'])) {
    header('Location: login.php?error=' . urlencode('Please log in as coordinator to access this page.'));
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

$coordinator_id = (int)($_SESSION['user_id'] ?? 0);
$department_id = null;
$department_name = '';

$stmt = $conn->prepare('SELECT department_id FROM users WHERE id = ?');
$stmt->bind_param('i', $coordinator_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res && $row = $res->fetch_assoc()) {
    $department_id = (int)$row['department_id'];
}
$stmt->close();

if (!$department_id) {
    die('Error: No department assigned to this coordinator.');
}

$stmt = $conn->prepare('SELECT name FROM departments WHERE id = ?');
$stmt->bind_param('i', $department_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res && $row = $res->fetch_assoc()) {
    $department_name = $row['name'];
}
$stmt->close();

$students = [];
$sql = "SELECT 
            s.id,
            s.student_id,
            s.name,
            s.company,
            s.company_lat,
            s.company_lng,
            s.company_status,
            sec.name AS section_name,
            p.name AS program_name
        FROM students s
        LEFT JOIN sections sec ON s.section_id = sec.id
        LEFT JOIN programs p ON sec.program_id = p.id
        WHERE sec.department_id = ?
          AND s.company IS NOT NULL
          AND (s.company_status IS NULL OR s.company_status = 'Pending')
        ORDER BY s.name";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $department_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $students[] = $row;
    }
}
$stmt->close();

function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($department_name); ?> - Company Approvals</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/dash.css">
    <style>
        .status-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        .status-pending { background-color: rgba(245, 158, 11, 0.15); color: #d97706; }
        .status-approved { background-color: rgba(16, 185, 129, 0.15); color: #059669; }
        .status-rejected { background-color: rgba(239, 68, 68, 0.15); color: #dc2626; }
    </style>
</head>
<body>
<header class="header">
    <a href="coordinator_panel.php" class="header-logo-link">
        <img src="../image/PLSP.png" alt="Logo" class="header-logo">
    </a>
    <div class="search-bar">
        <i class="bi bi-search"></i>
        <input type="text" id="headerSearch" placeholder="Search approvals..." onkeyup="filterApprovals(this.value)">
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
            <li><a href="coordinator_partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
            <li><a href="coordinator_company_approvals.php" class="active"><i class="bi bi-building-check"></i> Company Approvals</a></li>
            <li><a href="coordinator_evaluation.php"><i class="bi bi-star"></i> Evaluation</a></li>
            <li><a href="register_adviser.php"><i class="bi bi-person-plus"></i> Register Adviser</a></li>
            <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
        </ul>
    </nav>

    <main class="dashboard-content">
        <header class="section-header">
            <div>
                <h1>Pending Company Registrations</h1>
                <p>Review and approve or reject student OJT company registrations in your department.</p>
            </div>
        </header>

        <div class="table-wrapper">
            <table class="table table-striped table-bordered table-modern table-compact align-middle">
                <thead>
                        <tr>
                            <th>#</th>
                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Section</th>
                            <th>Program</th>
                            <th>Company</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($students)): ?>
                            <tr>
                                <td colspan="9" class="text-center">No pending company registrations found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($students as $index => $s): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td><?php echo e($s['student_id']); ?></td>
                                    <td><?php echo e($s['name']); ?></td>
                                    <td><?php echo e($s['section_name']); ?></td>
                                    <td><?php echo e($s['program_name']); ?></td>
                                    <td><?php echo e($s['company']); ?></td>
                                    <td>
                                        <?php if ($s['company_lat'] !== null && $s['company_lng'] !== null): ?>
                                            <a href="https://www.google.com/maps?q=<?php echo urlencode($s['company_lat'] . ',' . $s['company_lng']); ?>" target="_blank" rel="noopener">
                                                View on Map
                                            </a>
                                        <?php else: ?>
                                            N/A
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                            $status = $s['company_status'] ?: 'Pending';
                                            $class = 'status-badge status-pending';
                                            if ($status === 'Approved') $class = 'status-badge status-approved';
                                            elseif ($status === 'Rejected') $class = 'status-badge status-rejected';
                                        ?>
                                        <span class="<?php echo $class; ?>"><?php echo e($status); ?></span>
                                    </td>
                                    <td>
                                        <form method="post" action="update_company_status.php" class="d-inline">
                                            <input type="hidden" name="student_id" value="<?php echo (int)$s['id']; ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="btn btn-sm btn-success mb-1">Approve</button>
                                        </form>
                                        <form method="post" action="update_company_status.php" class="d-inline">
                                            <input type="hidden" name="student_id" value="<?php echo (int)$s['id']; ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn btn-sm btn-danger mb-1">Reject</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
<script>
// Search functionality for approvals table
function filterApprovals(query) {
    query = query.toLowerCase().trim();
    const rows = document.querySelectorAll('.table tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        if (query === '' || text.includes(query)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}
</script>
</body>
</html>
<?php
$conn->close();
?>
