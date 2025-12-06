<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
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

$deptReports = [];
$deptSql = "SELECT id, name FROM departments ORDER BY name";
$res = $conn->query($deptSql);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $deptId = (int)$row['id'];
        $deptReports[$deptId] = [
            'name'      => $row['name'],
            'training'  => [],
            'locations' => [],
        ];

        $stmt = $conn->prepare("SELECT s.duty_position, COUNT(*) AS cnt
                                FROM students s
                                LEFT JOIN sections sec ON s.section_id = sec.id
                                WHERE sec.department_id = ?
                                  AND s.duty_position IS NOT NULL
                                  AND s.duty_position <> ''
                                GROUP BY s.duty_position
                                ORDER BY cnt DESC");
        if ($stmt) {
            $stmt->bind_param('i', $deptId);
            $stmt->execute();
            $resTrain = $stmt->get_result();
            if ($resTrain) {
                while ($tRow = $resTrain->fetch_assoc()) {
                    $deptReports[$deptId]['training'][$tRow['duty_position']] = (int)$tRow['cnt'];
                }
            }
            $stmt->close();
        }

        // Only load HTI locations for departments that actually have student training data
        if (!empty($deptReports[$deptId]['training'])) {
            $stmt = $conn->prepare("SELECT location_area AS area,
                                            COUNT(*) AS cnt
                                     FROM partners
                                     WHERE department_id = ?
                                       AND location_area IS NOT NULL
                                       AND location_area <> ''
                                     GROUP BY area
                                     ORDER BY cnt DESC");
            if ($stmt) {
                $stmt->bind_param('i', $deptId);
                $stmt->execute();
                $resLoc = $stmt->get_result();
                if ($resLoc) {
                    while ($lRow = $resLoc->fetch_assoc()) {
                        $deptReports[$deptId]['locations'][$lRow['area']] = (int)$lRow['cnt'];
                    }
                }
                $stmt->close();
            }
        }
    }
}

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
    <title>Admin Reports</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" />
    <link rel="stylesheet" href="../css/dash.css" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<header class="header">
    <a href="admin_panel.php" class="header-logo-link">
        <img src="../image/PLSP.png" alt="Logo" class="header-logo" />
    </a>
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
            <li><a href="documents.php"><i class="bi bi-folder"></i> Documents</a></li>
            <li><a href="monitoring.php"><i class="bi bi-clipboard-data"></i> Monitoring</a></li>
            <li><a href="partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
            <li><a href="manage.php"><i class="bi bi-diagram-3"></i> Departments</a></li>
            <li><a href="register.php"><i class="bi bi-person-plus"></i> Register Coordinator</a></li>
            <li><a href="admin_inbox.php"><i class="bi bi-envelope-paper"></i> Sent Announcements</a></li>
            <li><a href="admin_reports.php" class="active"><i class="bi bi-bar-chart"></i> Reports</a></li>
            <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
        </ul>
    </nav>

    <main class="dashboard-content">
        <header class="section-header mb-4">
            <div>
                <h1>Reports & Analytics</h1>
                <p>Training assignments and HTI locations for each department.</p>
            </div>
        </header>

        <div class="chart-container card card-glass p-4">
            <div class="accordion" id="deptReportsAccordion">
                <?php foreach ($deptReports as $deptId => $dept): ?>
                    <div class="accordion-item mb-2">
                        <h2 class="accordion-header" id="heading-<?php echo $deptId; ?>">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-<?php echo $deptId; ?>" aria-expanded="false" aria-controls="collapse-<?php echo $deptId; ?>">
                                <?php echo sanitize($dept['name']); ?>
                            </button>
                        </h2>
                        <div id="collapse-<?php echo $deptId; ?>" class="accordion-collapse collapse" aria-labelledby="heading-<?php echo $deptId; ?>" data-bs-parent="#deptReportsAccordion">
                            <div class="accordion-body">
                                <div class="mb-4">
                                    <h5>Training Assignments / Duties</h5>
                                    <canvas id="trainingChart-dept-<?php echo $deptId; ?>" height="120"></canvas>
                                </div>
                                <div>
                                    <h5>HTI Location (Partners)</h5>
                                    <canvas id="locationChart-dept-<?php echo $deptId; ?>" height="120"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
</div>

<script>
const deptReports = <?php echo json_encode($deptReports); ?>;

function buildPercentData(countsObj) {
    const labels = Object.keys(countsObj || {});
    const counts = labels.map(k => countsObj[k]);
    const total  = counts.reduce((a, b) => a + b, 0) || 1;
    const percents = counts.map(c => +(c / total * 100).toFixed(1));
    return { labels, counts, percents };
}

Object.keys(deptReports).forEach((deptId) => {
    const report = deptReports[deptId];

    const trainData   = buildPercentData(report.training);
    const trainCanvas = document.getElementById(`trainingChart-dept-${deptId}`);
    if (trainCanvas && trainData.labels.length > 0) {
        const ctxTrain    = trainCanvas.getContext('2d');
        const trainLabels = trainData.labels.map((lbl, idx) => `${lbl} (${trainData.percents[idx]}%)`);

        new Chart(ctxTrain, {
            type: 'bar',
            data: {
                labels: trainLabels,
                datasets: [{
                    label: 'Share of Assignments (%)',
                    data: trainData.percents,
                    backgroundColor: 'rgba(128, 0, 128, 0.6)',
                    borderColor: 'rgba(128, 0, 128, 1)',
                    borderWidth: 1,
                    borderRadius: 4,
                    maxBarThickness: 30,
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
                                const pct = trainData.percents[idx];
                                const count = trainData.counts[idx];
                                return `${pct}% (${count} students)`;
                            }
                        }
                    }
                }
            }
        });
    }

    const locData   = buildPercentData(report.locations);
    const locCanvas = document.getElementById(`locationChart-dept-${deptId}`);
    if (locCanvas && locData.labels.length > 0) {
        const ctxLoc    = locCanvas.getContext('2d');
        const locLabels = locData.labels.map((lbl, idx) => `${lbl} (${locData.percents[idx]}%)`);

        new Chart(ctxLoc, {
            type: 'bar',
            data: {
                labels: locLabels,
                datasets: [{
                    label: 'Share of Partners (%)',
                    data: locData.percents,
                    backgroundColor: 'rgba(75, 192, 192, 0.6)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 1,
                    borderRadius: 4,
                    maxBarThickness: 30,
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
                                const pct = locData.percents[idx];
                                const count = locData.counts[idx];
                                return `${pct}% (${count} partners)`;
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
