<?php
session_start();

if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'adviser') {
    header('Location: login.php');
    exit;
}

$host = 'localhost';
$dbname = 'OJT';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

$user_id = (int)($_SESSION['user_id'] ?? 0);

// Fetch sections assigned to this adviser with department and program info.
// section_adviser.adviser_id points to advisers.id, so we join users -> advisers
// by matching either email or username to adviser email/name for the logged-in user.
$sections = [];
if ($user_id > 0) {
    $sql = "SELECT 
                s.id AS section_id,
                s.name AS section_name,
                p.id AS program_id,
                p.name AS program_name,
                d.id AS department_id,
                d.name AS department_name
            FROM users u
            JOIN advisers a 
                ON (a.email = u.email OR a.name = u.username)
            JOIN section_adviser sa ON sa.adviser_id = a.id
            JOIN sections s ON sa.section_id = s.id
            JOIN programs p ON s.program_id = p.id
            JOIN departments d ON p.department_id = d.id
            WHERE u.id = ?
            ORDER BY d.name, p.name, s.name";

    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $sections[] = $row;
        }
        $stmt->close();
    }
}

// Fetch students per section
$studentsBySection = [];
if (!empty($sections)) {
    $stmt = $conn->prepare('SELECT id, student_id, name, hours_completed, total_hours FROM students WHERE section_id = ? ORDER BY name');
    if ($stmt) {
        foreach ($sections as $sec) {
            $sid = (int)$sec['section_id'];
            $stmt->bind_param('i', $sid);
            $stmt->execute();
            $res = $stmt->get_result();
            $students = [];
            while ($row = $res->fetch_assoc()) {
                $students[] = $row;
            }
            $studentsBySection[$sid] = $students;
        }
        $stmt->close();
    }
}

function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adviser Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background-color: #f8f9fa; }
        .header {
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px 30px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        .header-logo { height: 60px; }
        .main-container { display: flex; min-height: calc(100vh - 80px); }
        .sidebar {
            width: 240px;
            background: #0da80d;
            color: #fff;
            padding: 20px 15px;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.2);
        }
        .sidebar ul { list-style: none; padding: 0; margin: 0; }
        .sidebar li { margin-bottom: 10px; }
        .sidebar a {
            display: block;
            padding: 10px 12px;
            border-radius: 8px;
            color: #fff;
            text-decoration: none;
            font-weight: 600;
        }
        .sidebar a:hover, .sidebar a.active { background: #2c3e50; }
        .content { flex-grow: 1; padding: 25px; }
        .section-card { margin-bottom: 20px; border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,0.08); }
        .progress { height: 18px; }
        @media (max-width: 768px) {
            .main-container { flex-direction: column; }
            .sidebar { width: 100%; }
        }
    </style>
</head>
<body>
<header class="header">
    <img src="../image/PLSP.png" alt="Logo" class="header-logo">
    <h4 class="mb-0">Adviser Panel</h4>
    <div>
        <span class="me-3"><i class="bi bi-person-circle"></i> <?php echo e($_SESSION['username'] ?? 'Adviser'); ?></span>
        <a href="logout.php" class="btn btn-outline-danger btn-sm"><i class="bi bi-box-arrow-right"></i> Log Out</a>
    </div>
</header>
<div class="main-container">
    <nav class="sidebar">
        <ul>
            <li><a href="adviser_panel.php" class="active"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
        </ul>
    </nav>
    <div class="content">
        <h2 class="mb-4">My Sections &amp; Students</h2>
        <?php if (empty($sections)): ?>
            <div class="alert alert-info">No sections have been assigned to you yet. Please contact your coordinator.</div>
        <?php else: ?>
            <?php foreach ($sections as $sec): 
                $sid = (int)$sec['section_id'];
                $students = $studentsBySection[$sid] ?? [];
            ?>
                <div class="card section-card">
                    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0"><?php echo e($sec['section_name']); ?></h5>
                            <small><?php echo e($sec['program_name']); ?> &mdash; <?php echo e($sec['department_name']); ?></small>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($students)): ?>
                            <p class="text-muted mb-0">No students found in this section.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Student ID</th>
                                            <th>Name</th>
                                            <th>OJT Hours</th>
                                            <th style="min-width:160px;">Progress</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($students as $st): 
                                            $completed = (float)$st['hours_completed'];
                                            $total = (float)$st['total_hours'];
                                            $pct = $total > 0 ? round(($completed / $total) * 100) : 0;
                                        ?>
                                            <tr>
                                                <td><?php echo e($st['student_id']); ?></td>
                                                <td><?php echo e($st['name']); ?></td>
                                                <td><?php echo $completed; ?> / <?php echo $total; ?></td>
                                                <td>
                                                    <div class="progress">
                                                        <div class="progress-bar <?php echo $pct >= 100 ? 'bg-success' : 'bg-primary'; ?>" role="progressbar" style="width: <?php echo $pct; ?>%;" aria-valuenow="<?php echo $pct; ?>" aria-valuemin="0" aria-valuemax="100">
                                                            <?php echo $pct; ?>%
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <a href="view_student_documents.php?student_id=<?php echo (int)$st['id']; ?>&section_id=<?php echo $sid; ?>&program_id=<?php echo (int)$sec['program_id']; ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-file-earmark-text"></i> View Documents
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
