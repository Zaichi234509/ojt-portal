<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'OJT');

if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

// Fetch student documents (students table uses `name`, expose it as `student_name`)
$students = $conn->query("SELECT d.*, s.name AS student_name FROM documents d JOIN students s ON d.student_id = s.id");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documents Overview</title>
    <link rel="stylesheet" href="../css/dash.css" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .page-header { margin: 20px 0; }
        .table thead th { white-space: nowrap; }
    </style>
</head>
<body>

<header class="header">
    <img src="../image/PLSP.png" alt="Logo" class="header-logo" />
    <div class="search-bar">
        <input type="text" placeholder="Search..." />
    </div>
    <div class="header-icons">
        <a href="#"><i class="bi bi-bell"></i></a>
        <a href="profile.php"><i class="bi bi-person-circle"></i></a>
    </div>
</header>

<div class="main-container">
    <nav class="sidebar">
        <ul>
            <li><a href="admin_panel.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li><a href="documents.php" class="active"><i class="bi bi-folder"></i> Documents</a></li>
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
        <div class="container-fluid my-4">
            <div class="d-flex justify-content-between align-items-center page-header">
                <h1 class="h3 mb-0"><i class="bi bi-folder2-open"></i> Documents Overview</h1>
            </div>

            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Student Name</th>
                                    <th>Certificate of Completion</th>
                                    <th>Daily Time Record</th>
                                    <th>Performance Evaluation</th>
                                    <th>Narrative Report</th>
                                    <th>Printed Journal</th>
                                    <th>Company Profile</th>
                                    <th>OJT Evaluation Form</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($student = $students->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($student['student_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <?php
                                        $fields = [
                                            'certificate_of_completion',
                                            'daily_time_record',
                                            'performance_evaluation',
                                            'narrative_report',
                                            'printed_journal',
                                            'company_profile',
                                            'ojt_evaluation_form'
                                        ];
                                        foreach ($fields as $doc_field):
                                            $file_path = $student[$doc_field];
                                        ?>
                                            <td>
                                                <?php if ($file_path !== 'Not Submitted' && $file_path !== '' && $file_path !== null): ?>
                                                    <a href="<?php echo htmlspecialchars($file_path, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" class="btn btn-sm btn-primary">
                                                        <i class="bi bi-eye"></i> View
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">Not Submitted</span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
$conn->close();
?>
