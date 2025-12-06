<?php
session_start();

// Require coordinator access
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'coordinator' || !isset($_SESSION['user_id'])) {
    header('Location: login.php?error=' . urlencode('Please log in as coordinator to access this dashboard.'));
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

// Initialize messages for OJT total hours updates
$successMessage = '';
$errorMessage = '';

// Get coordinator's department
$coordinator_id = (int)$_SESSION['user_id'];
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

// Load programs for this coordinator's department (for the OJT hours setting form)
$programs = [];
$stmt = $conn->prepare('SELECT id, name FROM programs WHERE department_id = ? ORDER BY name');
$stmt->bind_param('i', $department_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $programs[] = $row;
    }
}
$stmt->close();

// Handle setting total OJT hours per program (for all students in that program within this coordinator's department)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_total_hours'])) {
    $programId = isset($_POST['program_id']) ? (int)$_POST['program_id'] : 0;
    $totalHours = isset($_POST['total_hours']) ? (int)$_POST['total_hours'] : 0;

    if ($programId <= 0 || $totalHours <= 0) {
        $errorMessage = 'Please select a program and enter a positive number of hours.';
    } else {
        // Make sure the program belongs to this coordinator's department
        $stmtCheck = $conn->prepare('SELECT id FROM programs WHERE id = ? AND department_id = ?');
        $stmtCheck->bind_param('ii', $programId, $department_id);
        $stmtCheck->execute();
        $resCheck = $stmtCheck->get_result();
        if ($resCheck && $resCheck->num_rows > 0) {
            $stmtUpdate = $conn->prepare('UPDATE students s
                JOIN sections sec ON s.section_id = sec.id
                SET s.total_hours = ?
                WHERE sec.program_id = ? AND sec.department_id = ?');
            $stmtUpdate->bind_param('iii', $totalHours, $programId, $department_id);
            if ($stmtUpdate->execute()) {
                $successMessage = 'Total OJT hours updated successfully for the selected program.';
            } else {
                $errorMessage = 'Failed to update total OJT hours. Please try again.';
            }
            $stmtUpdate->close();
        } else {
            $errorMessage = 'Invalid program selected.';
        }
        $stmtCheck->close();
    }
}

// --- Basic student stats (scoped to coordinator's department) ---
$totalStudents = 0;
$maleStudents = 0;
$femaleStudents = 0;

$sql = "SELECT COUNT(s.id) AS total,
               SUM(CASE WHEN s.gender = 'Male' THEN 1 ELSE 0 END) AS male,
               SUM(CASE WHEN s.gender = 'Female' THEN 1 ELSE 0 END) AS female
        FROM students s
        LEFT JOIN sections sec ON s.section_id = sec.id
        WHERE sec.department_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $department_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res && $row = $res->fetch_assoc()) {
    $totalStudents = (int)($row['total'] ?? 0);
    $maleStudents = (int)($row['male'] ?? 0);
    $femaleStudents = (int)($row['female'] ?? 0);
}
$stmt->close();

// --- Document status counts ---
// Approved / Pending: TOTAL document records by status in this department
// Missing: number of distinct students with no submitted documents at all.
$docStatuses = [
    'Approved' => 0,
    'Pending'  => 0,
    'Missing'  => 0,
];

// Count TOTAL documents per status (Approved, Pending, Missing rows in student_documents)
$sql = "SELECT sd.status, COUNT(*) AS cnt
        FROM student_documents sd
        JOIN students s ON sd.student_id = s.id
        JOIN sections sec ON s.section_id = sec.id
        WHERE sec.department_id = ?
        GROUP BY sd.status";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $department_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $status = $row['status'];
        $cnt = (int)$row['cnt'];
        if ($status === 'Approved' || $status === 'Pending' || $status === 'Missing') {
            $docStatuses[$status] = $cnt;
        }
    }
}
$stmt->close();

// Compute Missing as students with NO submitted documents at all in this department
$missingCount = 0;
$sql = "SELECT COUNT(DISTINCT s.id) AS missing
        FROM students s
        LEFT JOIN sections sec ON s.section_id = sec.id
        LEFT JOIN student_documents sd ON sd.student_id = s.id
        WHERE sec.department_id = ? AND sd.id IS NULL";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $department_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res && $row = $res->fetch_assoc()) {
    $missingCount = (int)($row['missing'] ?? 0);
}
$stmt->close();
$docStatuses['Missing'] = $missingCount;

// --- Program completion based on OJT hours (per program in this department) ---
$programCompletion = [];
$totalStudentsAll = 0;
$totalCompletedAll = 0;
$sql = "SELECT p.name,
               COUNT(s.id) AS total_students,
               SUM(CASE WHEN s.total_hours > 0 AND s.hours_completed >= s.total_hours THEN 1 ELSE 0 END) AS completed_students
        FROM programs p
        LEFT JOIN sections sec ON sec.program_id = p.id AND sec.department_id = ?
        LEFT JOIN students s ON s.section_id = sec.id
        WHERE p.department_id = ?
        GROUP BY p.id
        ORDER BY p.name";
$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $department_id, $department_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $total = (int)$row['total_students'];
        $completed = (int)$row['completed_students'];
        $pct = $total > 0 ? round(($completed / $total) * 100, 2) : 0.0;

        $programCompletion[] = [
            'name'       => $row['name'],
            'completion' => $pct,
        ];

        $totalStudentsAll  += $total;
        $totalCompletedAll += $completed;
    }
}
$stmt->close();

// --- Training assignments / duties based on students.duty_position (per department) ---
$trainingDuties = [];
$sql = "SELECT s.duty_position, COUNT(*) AS cnt
        FROM students s
        LEFT JOIN sections sec ON s.section_id = sec.id
        WHERE sec.department_id = ?
          AND s.duty_position IS NOT NULL
          AND s.duty_position <> ''
        GROUP BY s.duty_position
        ORDER BY cnt DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $department_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $trainingDuties[$row['duty_position']] = (int)$row['cnt'];
    }
}
$stmt->close();

// --- HTI Location analytics based on partners.location_area (per department) ---
// Partners with no location_area are grouped under 'Unspecified'
$locationStats = [];
$sql = "SELECT CASE
                WHEN location_area IS NULL OR location_area = '' THEN 'Unspecified'
                ELSE location_area
            END AS area,
            COUNT(*) AS cnt
        FROM partners
        WHERE (department_id = ? OR department_id IS NULL)
        GROUP BY area
        ORDER BY cnt DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $department_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $locationStats[$row['area']] = (int)$row['cnt'];
    }
}
$stmt->close();

$conn->close();

function sanitize($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo sanitize($department_name); ?> Coordinator Dashboard</title>
    <link rel="stylesheet" href="../css/dash.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<header class="header">
    <a href="coordinator_panel.php" class="header-logo-link">
        <img src="../image/PLSP.png" alt="Logo" class="header-logo">
    </a>
    <div class="search-bar">
        <i class="bi bi-search"></i>
        <input type="text" id="headerSearch" placeholder="Search dashboard..." onkeyup="filterDashboard(this.value)">
    </div>
    <div class="header-icons">
        <a href="#"><i class="bi bi-bell"></i></a>
        <a href="profile.php"><i class="bi bi-person-circle"></i></a>
    </div>
</header>

<div class="main-container">
    <nav class="sidebar">
        <ul>
            <li><a href="coordinator_panel.php" class="active"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li><a href="coordinator_announcement.php"><i class="bi bi-megaphone"></i> Announcement</a></li>
            <li><a href="coordinator_monitor.php"><i class="bi bi-clipboard-data"></i> Monitor</a></li>
            <li><a href="coordinator_documents.php"><i class="bi bi-folder"></i> Documents</a></li>
            <li><a href="coordinator_managesection.php"><i class="bi bi-people"></i> Manage Section</a></li>
            <li><a href="coordinator_partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
            <li><a href="coordinator_company_approvals.php"><i class="bi bi-building"></i> Company Approvals</a></li>
            <li><a href="coordinator_evaluation.php"><i class="bi bi-star"></i> Evaluation</a></li>
            <li><a href="register_adviser.php"><i class="bi bi-person-plus"></i> Register Adviser</a></li>
            <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
        </ul>
    </nav>

    <main class="dashboard-content">
        <h1><?php echo sanitize($department_name); ?> Overview</h1>
        <p>Key statistics for your department.</p>

        <?php if (!empty($errorMessage)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo sanitize($errorMessage); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card mb-4 shadow-sm border-0">
            <div class="card-header d-flex justify-content-between align-items-center text-white" style="background-color: #0da80d;">
                <div>
                    <h5 class="mb-0">Set OJT Total Hours per Program</h5>
                    <small class="text-white">This will update the required OJT hours for all students in the selected program.</small>
                </div>
                <i class="bi bi-clock-history fs-4 text-white-50"></i>
            </div>
            <div class="card-body bg-light">
                <form method="post" id="hoursForm">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <label for="program_id" class="form-label">Program</label>
                            <select name="program_id" id="program_id" class="form-select" required>
                                <option value="">Select a program</option>
                                <?php foreach ($programs as $prog): ?>
                                    <option value="<?php echo (int)$prog['id']; ?>"><?php echo sanitize($prog['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="total_hours" class="form-label">Total OJT Hours</label>
                            <input type="number" min="1" name="total_hours" id="total_hours" class="form-control" placeholder="e.g. 486" required>
                        </div>
                        <div class="col-md-3 d-grid">
                            <button type="button" id="btnSaveHours" class="btn btn-primary fw-semibold">Save Hours</button>
                            <button type="submit" name="set_total_hours" value="1" id="hiddenSubmitHours" style="display:none;"></button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Confirm Save Hours Modal -->
        <div class="modal fade" id="confirmHoursModal" tabindex="-1" aria-labelledby="confirmHoursModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-warning border-0">
                        <h5 class="modal-title text-dark fw-semibold d-flex align-items-center gap-2" id="confirmHoursModalLabel">
                            <span class="badge bg-dark text-warning rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">!</span>
                            Confirm Update
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body text-center py-4">
                        <p class="mb-2 fs-5">Are you sure you want to update the total OJT hours for the selected program?</p>
                        <p class="text-muted mb-0">This will apply to <span class="fw-semibold">all students</span> under the selected program.</p>
                    </div>
                    <div class="modal-footer justify-content-center border-0 pb-4">
                        <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal">No, Cancel</button>
                        <button type="button" class="btn btn-primary px-4" id="confirmHoursYes">Yes, Save</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Student stats -->
        <div class="stats-container mb-4">
            <div class="stat-card bg-primary text-white">
                <h3>Total Students</h3>
                <p class="stat-value"><?php echo $totalStudents; ?></p>
            </div>
            <div class="stat-card bg-info text-white">
                <h3>Male Students</h3>
                <p class="stat-value"><?php echo $maleStudents; ?></p>
            </div>
            <div class="stat-card bg-danger text-white">
                <h3>Female Students</h3>
                <p class="stat-value"><?php echo $femaleStudents; ?></p>
            </div>
        </div>

        <!-- Document status -->
        <div class="stats-container mb-4">
            <?php foreach ($docStatuses as $status => $count): ?>
                <div class="stat-card">
                    <h3><?php echo sanitize($status); ?></h3>
                    <p class="stat-value"><?php echo $count; ?></p>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Charts row -->
        <div class="row">
            <div class="col-md-6">
                <div class="chart-container">
                    <h3>Document Status Distribution</h3>
                    <canvas id="docStatusPie"></canvas>
                </div>
            </div>
            <div class="col-md-6">
                <div class="chart-container">
                    <h3>Program Completion (OJT Hours)</h3>
                    <canvas id="programChart"></canvas>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-12">
                <div class="chart-container">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h3 class="mb-0">Training Assignments / Duties</h3>
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-secondary" id="downloadTrainingCsv">Download CSV</button>
                            <button type="button" class="btn btn-outline-secondary" id="downloadTrainingPng">Download PNG</button>
                        </div>
                    </div>
                    <canvas id="trainingDutiesChart"></canvas>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-12">
                <div class="chart-container">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h3 class="mb-0">HTI Location (Partners)</h3>
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-secondary" id="downloadHtiCsv">Download CSV</button>
                            <button type="button" class="btn btn-outline-secondary" id="downloadHtiPng">Download PNG</button>
                        </div>
                    </div>
                    <canvas id="htiLocationChart"></canvas>
                </div>
            </div>
        </div>
    </main>
</div>
<?php if (!empty($successMessage)): ?>
    <!-- OJT Hours Update Success Modal -->
    <div class="modal fade" id="hoursSuccessModal" tabindex="-1" aria-labelledby="hoursSuccessModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-success border-0">
                    <h5 class="modal-title text-white fw-semibold d-flex align-items-center gap-2" id="hoursSuccessModalLabel">
                        <span class="badge bg-light text-success rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                            ✓
                        </span>
                        Update Successful
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <p class="fs-5 mb-1"><?php echo sanitize($successMessage); ?></p>
                    <p class="text-muted mb-0">Students can now see their updated OJT total hours.</p>
                </div>
                <div class="modal-footer justify-content-center border-0 pb-4">
                    <button type="button" class="btn btn-success px-4" data-bs-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Pie chart for document statuses (with percentages in labels)
const docCtx = document.getElementById('docStatusPie').getContext('2d');
const rawDocLabels = <?php echo json_encode(array_keys($docStatuses)); ?>;
const docData      = <?php echo json_encode(array_values($docStatuses)); ?>;
const docTotal     = docData.reduce((a, b) => a + b, 0) || 1;
const docLabels    = rawDocLabels.map((lbl, idx) => {
    const pct = ((docData[idx] / docTotal) * 100).toFixed(1);
    return `${lbl} (${pct}%)`;
});

new Chart(docCtx, {
    type: 'pie',
    data: {
        labels: docLabels,
        datasets: [{
            data: docData,
            backgroundColor: [
                '#28a745', // Approved
                '#ffc107', // Pending
                '#dc3545', // Rejected
                '#6c757d', // Missing
            ],
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'bottom' },
        }
    }
});

// HTI Location horizontal bar chart (partners per location area, in percentages)
const htiCtx = document.getElementById('htiLocationChart').getContext('2d');
const htiAreas = <?php echo json_encode(array_keys($locationStats)); ?>;
const htiCounts = <?php echo json_encode(array_values($locationStats)); ?>;
const htiTotal = htiCounts.reduce((a, b) => a + b, 0) || 1;
const htiPercents = htiCounts.map(c => +(c / htiTotal * 100).toFixed(1));
const htiLabels = htiAreas.map((area, idx) => `${area} (${htiPercents[idx]}%)`);

new Chart(htiCtx, {
    type: 'bar',
    data: {
        labels: htiLabels,
        datasets: [{
            label: 'Share of Partners (%)',
            data: htiPercents,
            backgroundColor: 'rgba(128, 0, 128, 0.6)',
            borderColor: 'rgba(128, 0, 128, 1)',
            borderWidth: 1,
            borderRadius: 6,
            maxBarThickness: 30
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        scales: {
            x: {
                beginAtZero: true,
                max: 100,
                ticks: {
                    stepSize: 10,
                    callback: (value) => value + '%'
                },
                title: {
                    display: true,
                    text: 'Percentage of Partners'
                }
            }
        },
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: (ctx) => {
                        const idx = ctx.dataIndex;
                        const pct = htiPercents[idx];
                        const count = htiCounts[idx];
                        return `${pct}% (${count} partners)`;
                    }
                }
            }
        }
    }
});

// Bar chart for program completion per program
const ctx = document.getElementById('programChart').getContext('2d');
const progLabels = <?php echo json_encode(array_column($programCompletion, 'name')); ?>;
const progData   = <?php echo json_encode(array_column($programCompletion, 'completion')); ?>;

new Chart(ctx, {
    type: 'bar',
    data: {
        labels: progLabels,
        datasets: [{
            label: 'Completion Rate (%)',
            data: progData,
            backgroundColor: 'rgba(54, 162, 235, 0.6)',
            borderColor: 'rgba(54, 162, 235, 1)',
            borderWidth: 1,
            borderRadius: 5,
            maxBarThickness: 40,
        }]
    },
    options: {
        responsive: true,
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
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: (ctx) => ctx.parsed.y + '%'
                }
            }
        }
    }
});

// Horizontal bar chart for training assignments / duties (from students.duty_position) in percentages
const trainingCtx = document.getElementById('trainingDutiesChart').getContext('2d');
const trainingAreas  = <?php echo json_encode(array_keys($trainingDuties)); ?>;
const trainingCounts = <?php echo json_encode(array_values($trainingDuties)); ?>;
const trainingTotal  = trainingCounts.reduce((a, b) => a + b, 0) || 1;
const trainingPercents = trainingCounts.map(c => +(c / trainingTotal * 100).toFixed(1));
const trainingLabels = trainingAreas.map((area, idx) => `${area} (${trainingPercents[idx]}%)`);

new Chart(trainingCtx, {
    type: 'bar',
    data: {
        labels: trainingLabels,
        datasets: [{
            label: 'Share of Assignments (%)',
            data: trainingPercents,
            backgroundColor: 'rgba(128, 0, 128, 0.6)',
            borderColor: 'rgba(128, 0, 128, 1)',
            borderWidth: 1,
            borderRadius: 6,
            maxBarThickness: 30
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        scales: {
            x: {
                beginAtZero: true,
                max: 100,
                ticks: {
                    stepSize: 10,
                    callback: (value) => value + '%'
                },
                title: {
                    display: true,
                    text: 'Percentage of Students'
                }
            }
        },
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: (ctx) => {
                        const idx = ctx.dataIndex;
                        const pct = trainingPercents[idx];
                        const count = trainingCounts[idx];
                        return `${pct}% (${count} students)`;
                    }
                }
            }
        }
    }
});

// --- CSV download helpers for HTI Location and Training Assignments ---
function downloadCsv(filename, rows) {
    const processValue = (v) => {
        if (v === null || v === undefined) return '';
        const s = String(v).replace(/"/g, '""');
        return '"' + s + '"';
    };
    const csvContent = rows.map(r => r.map(processValue).join(',')).join('\r\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
}

document.getElementById('downloadHtiCsv')?.addEventListener('click', function () {
    const rows = [['Location Area', 'Partners', 'Percentage']];
    htiAreas.forEach((area, idx) => {
        rows.push([area, htiCounts[idx], htiPercents[idx]]);
    });
    downloadCsv('hti_locations.csv', rows);
});

document.getElementById('downloadTrainingCsv')?.addEventListener('click', function () {
    const rows = [['Duty / Position', 'Students', 'Percentage']];
    trainingAreas.forEach((area, idx) => {
        rows.push([area, trainingCounts[idx], trainingPercents[idx]]);
    });
    downloadCsv('training_assignments.csv', rows);
});

// PNG downloads (current visual state of the charts)
document.getElementById('downloadHtiPng')?.addEventListener('click', function () {
    const canvas = document.getElementById('htiLocationChart');
    if (!canvas) return;
    const link = document.createElement('a');
    link.href = canvas.toDataURL('image/png');
    link.download = 'hti_locations.png';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
});

document.getElementById('downloadTrainingPng')?.addEventListener('click', function () {
    const canvas = document.getElementById('trainingDutiesChart');
    if (!canvas) return;
    const link = document.createElement('a');
    link.href = canvas.toDataURL('image/png');
    link.download = 'training_assignments.png';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
});

// Confirmation modal for saving OJT hours
document.addEventListener('DOMContentLoaded', function () {
    var btnSave = document.getElementById('btnSaveHours');
    var hiddenSubmit = document.getElementById('hiddenSubmitHours');
    var modalEl = document.getElementById('confirmHoursModal');

    if (!btnSave || !hiddenSubmit || !modalEl || typeof bootstrap === 'undefined' || !bootstrap.Modal) {
        return;
    }

    var confirmModal = new bootstrap.Modal(modalEl);
    var btnYes = document.getElementById('confirmHoursYes');

    btnSave.addEventListener('click', function (e) {
        e.preventDefault();
        confirmModal.show();
    });

    if (btnYes) {
        btnYes.addEventListener('click', function () {
            confirmModal.hide();
            hiddenSubmit.click();
        });
    }
});

document.addEventListener('DOMContentLoaded', function () {
    var shouldShow = <?php echo !empty($successMessage) ? 'true' : 'false'; ?>;
    if (!shouldShow) return;

    var modalEl = document.getElementById('hoursSuccessModal');
    if (!modalEl || typeof bootstrap === 'undefined' || !bootstrap.Modal) return;

    var modal = new bootstrap.Modal(modalEl);
    modal.show();
});

document.getElementById('downloadTrainingPng')?.addEventListener('click', function () {
    const canvas = document.getElementById('trainingDutiesChart');
    if (!canvas) return;
    const link = document.createElement('a');
    link.href = canvas.toDataURL('image/png');
    link.download = 'training_assignments.png';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
});

// Dashboard search functionality
function filterDashboard(query) {
    query = query.toLowerCase().trim();
    const cards = document.querySelectorAll('.stat-card, .card');
    
    cards.forEach(card => {
        const text = card.textContent.toLowerCase();
        if (query === '' || text.includes(query)) {
            card.style.display = '';
            card.style.opacity = '1';
        } else {
            card.style.opacity = '0.3';
        }
    });
}
</script>

</body>
</html>
