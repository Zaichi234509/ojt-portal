<?php
session_start();
require_once 'auth/check_auth.php';
require_once '../admin/PHP/DBconfig.php';

$student_id = $_SESSION['student_id'];

// Get full student details
$query = "SELECT s.*, sec.name as section_name, p.name as program_name, 
          d.name as department_name, d.logo as department_logo
          FROM students s
          LEFT JOIN sections sec ON s.section_id = sec.id
          LEFT JOIN programs p ON sec.program_id = p.id
          LEFT JOIN departments d ON p.department_id = d.id
          WHERE s.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get document completion stats
$doc_query = "SELECT 
              COUNT(*) as total,
              SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved
              FROM student_documents WHERE student_id = ?";
$doc_stmt = $conn->prepare($doc_query);
$doc_stmt->bind_param("i", $student_id);
$doc_stmt->execute();
$doc_stats = $doc_stmt->get_result()->fetch_assoc();
$doc_stmt->close();
$progress = $student['total_hours'] > 0 ? ($student['hours_completed'] / $student['total_hours']) * 100 : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Student Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../admin/css/dash.css">
    <style>
        .profile-banner {
            background: white;
            border-radius: 12px;
            padding: 1.25rem;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        .profile-avatar {
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 600;
        }
        .profile-details h1 {
            font-size: 1.15rem;
            font-weight: 600;
            margin: 0 0 0.15rem 0;
            color: #1e293b;
        }
        .profile-details p {
            margin: 0;
            color: #64748b;
            font-size: 0.85rem;
        }
        .profile-badges {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-top: 0.5rem;
        }
        .profile-badges .badge {
            background: #f1f5f9;
            color: #475569;
            padding: 0.3rem 0.6rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.25rem;
        }
        .info-item {
            background: #f8fafc;
            padding: 1rem;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
        }
        .info-item .info-label {
            font-size: 0.8rem;
            color: #64748b;
            display: block;
            margin-bottom: 0.25rem;
        }
        .info-item .info-value {
            font-size: 1rem;
            font-weight: 600;
            color: #1e293b;
        }
        .progress-mini {
            height: 8px;
            background: #e2e8f0;
            border-radius: 4px;
            overflow: hidden;
            margin-top: 0.5rem;
        }
        .progress-mini .fill {
            height: 100%;
            background: linear-gradient(90deg, #10b981 0%, #34d399 100%);
            border-radius: 4px;
        }
    </style>
</head>
<body>

<header class="header">
    <a href="dashboard.php" class="header-logo-link">
        <img src="../admin/image/PLSP.png" alt="Logo" class="header-logo">
    </a>
    <div class="search-bar">
        <i class="bi bi-search"></i>
        <input type="text" placeholder="Search...">
    </div>
    <div class="header-icons">
        <a href="announcements.php" title="Announcements"><i class="bi bi-bell"></i></a>
        <a href="profile.php" title="Profile" class="active"><i class="bi bi-person-circle"></i></a>
    </div>
</header>

<div class="main-container">
    <nav class="sidebar">
        <ul>
            <li><a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li><a href="documents.php"><i class="bi bi-folder2-open"></i> Documents</a></li>
            <li><a href="announcements.php"><i class="bi bi-megaphone"></i> Announcements</a></li>
            <li><a href="attendance.php"><i class="bi bi-calendar-check"></i> Attendance</a></li>
            <li><a href="company.php"><i class="bi bi-building"></i> Company</a></li>
            <li><a href="partnerships.php"><i class="bi bi-people"></i> Partnerships</a></li>
            <li><a href="evaluation.php"><i class="bi bi-star"></i> Evaluation</a></li>
            <li><a href="profile.php" class="active"><i class="bi bi-person-circle"></i> Profile</a></li>
            <li><a href="auth/logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
        </ul>
    </nav>

    <main class="dashboard-content">
        <!-- Profile Banner -->
        <div class="profile-banner">
            <div class="profile-avatar">
                <?php echo strtoupper(substr($student['name'], 0, 1)); ?>
            </div>
            <div class="profile-details">
                <h1><?php echo htmlspecialchars($student['name']); ?></h1>
                <p class="mb-1"><i class="bi bi-person-badge me-1"></i><?php echo htmlspecialchars($student['student_id']); ?></p>
                <p class="small opacity-75 mb-2"><i class="bi bi-bank me-1"></i><?php echo htmlspecialchars($student['department_name'] ?? 'Department'); ?></p>
                <div class="profile-badges">
                    <span class="badge"><i class="bi bi-mortarboard me-1"></i><?php echo htmlspecialchars($student['program_name'] ?? 'N/A'); ?></span>
                    <span class="badge"><i class="bi bi-people me-1"></i><?php echo htmlspecialchars($student['section_name'] ?? 'N/A'); ?></span>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Personal Info -->
            <div class="col-lg-6">
                <div class="card card-glass h-100">
                    <div class="card-header">
                        <h3 class="mb-0"><i class="bi bi-person me-2"></i>Personal Information</h3>
                    </div>
                    <div class="card-body">
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-label">Full Name</span>
                                <span class="info-value"><?php echo htmlspecialchars($student['name']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Student ID</span>
                                <span class="info-value"><?php echo htmlspecialchars($student['student_id']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Gender</span>
                                <span class="info-value"><?php echo htmlspecialchars($student['gender'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Email</span>
                                <span class="info-value"><?php echo htmlspecialchars($student['email'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Department</span>
                                <span class="info-value"><?php echo htmlspecialchars($student['department_name'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Section</span>
                                <span class="info-value"><?php echo htmlspecialchars($student['section_name'] ?? 'N/A'); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- OJT Info -->
            <div class="col-lg-6">
                <div class="card card-glass h-100">
                    <div class="card-header">
                        <h3 class="mb-0"><i class="bi bi-briefcase me-2"></i>OJT Information</h3>
                    </div>
                    <div class="card-body">
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-label">Company</span>
                                <span class="info-value"><?php echo $student['company'] ? htmlspecialchars($student['company']) : 'Not Assigned'; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Hours Progress</span>
                                <span class="info-value"><?php echo $student['hours_completed']; ?> / <?php echo $student['total_hours']; ?> hrs</span>
                                <div class="progress-mini" title="<?php echo number_format($progress, 1); ?>% Complete" role="progressbar" aria-valuenow="<?php echo $progress; ?>" aria-valuemin="0" aria-valuemax="100">
                                    <div class="fill" style="width: <?php echo min($progress, 100); ?>%"></div>
                                </div>
                                <small class="text-muted"><?php echo number_format($progress, 1); ?>% complete</small>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Documents Submitted</span>
                                <span class="info-value"><?php echo $doc_stats['total'] ?? 0; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Documents Approved</span>
                                <span class="info-value"><?php echo $doc_stats['approved'] ?? 0; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Enrolled Since</span>
                                <span class="info-value"><?php echo date('M d, Y', strtotime($student['created_at'])); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Account Settings -->
            <div class="col-12">
                <div class="card card-glass">
                    <div class="card-header">
                        <h3 class="mb-0"><i class="bi bi-gear me-2"></i>Account Settings</h3>
                    </div>
                    <div class="card-body">
                        <div class="d-flex gap-3 flex-wrap">
                            <a href="change_password.php" class="btn btn-outline-success">
                                <i class="bi bi-key me-1"></i>Change Password
                            </a>
                            <a href="auth/logout.php" class="btn btn-outline-danger">
                                <i class="bi bi-box-arrow-right me-1"></i>Logout
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
