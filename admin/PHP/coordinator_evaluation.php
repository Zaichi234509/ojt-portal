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

// Fetch partners (companies) for evaluation
$partners = [];
$sql = "SELECT id, name FROM partners ORDER BY name";
$stmt = $conn->prepare($sql);
$stmt->execute();
$res = $stmt->get_result();
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $partners[] = $row;
    }
}
$stmt->close();

// Fetch distinct approved student-selected companies for this department
$studentCompanies = [];
$sql = "SELECT DISTINCT s.company AS name
        FROM students s
        LEFT JOIN sections sec ON s.section_id = sec.id
        WHERE sec.department_id = ?
          AND s.company IS NOT NULL
          AND s.company_status = 'Approved'
        ORDER BY s.company";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $department_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $studentCompanies[] = $row['name'];
    }
}
$stmt->close();

// Build combined options list for select
$companyOptions = [];
foreach ($partners as $p) {
    $companyOptions[] = [
        'value' => 'partner-' . (int)$p['id'],
        'label' => $p['name'],
    ];
}
foreach ($studentCompanies as $name) {
    $companyOptions[] = [
        'value' => 'student-' . $name,
        'label' => $name . ' (Student Company)',
    ];
}

$successMsg = '';
$errorMsg = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected_company  = $_POST['company_id'] ?? '';
    $overall     = isset($_POST['rating_overall']) ? (int)$_POST['rating_overall'] : 0;
    $comm        = isset($_POST['rating_communication']) && $_POST['rating_communication'] !== '' ? (int)$_POST['rating_communication'] : null;
    $training    = isset($_POST['rating_training_quality']) && $_POST['rating_training_quality'] !== '' ? (int)$_POST['rating_training_quality'] : null;
    $work_env    = isset($_POST['rating_work_environment']) && $_POST['rating_work_environment'] !== '' ? (int)$_POST['rating_work_environment'] : null;
    $strengths   = trim($_POST['strengths'] ?? '');
    $weaknesses  = trim($_POST['weaknesses'] ?? '');
    $recs        = trim($_POST['recommendations'] ?? '');

    $company_name = null;
    $company_id = 0;

    if (is_string($selected_company) && strpos($selected_company, 'partner-') === 0) {
        // For partners, use the name from the partners array to store in company_name
        $partnerIdFromSelect = (int)substr($selected_company, strlen('partner-'));
        foreach ($partners as $p) {
            if ((int)$p['id'] === $partnerIdFromSelect) {
                $company_name = $p['name'];
                $company_id = (int)$p['id'];
                break;
            }
        }
    } elseif (is_string($selected_company) && strpos($selected_company, 'student-') === 0) {
        $company_name = substr($selected_company, strlen('student-'));
    }

    if ($company_name !== null && $company_name !== '' && $overall >= 1 && $overall <= 5) {
        $sql = "INSERT INTO company_evaluations
                (company_id, coordinator_id, department_id,
                 rating_overall, rating_communication,
                 rating_training_quality, rating_work_environment,
                 strengths, weaknesses, recommendations)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            $errorMsg = 'Error preparing statement.';
        } else {
            $stmt->bind_param(
                'iiiiiiisss',
                $company_id,
                $coordinator_id,
                $department_id,
                $overall,
                $comm,
                $training,
                $work_env,
                $strengths,
                $weaknesses,
                $recs
            );
            if ($stmt->execute()) {
                $successMsg = 'Evaluation submitted successfully.';
            } else {
                $errorMsg = 'Error saving evaluation.';
            }
            $stmt->close();
        }
    } else {
        $errorMsg = 'Please select a company and provide an overall rating between 1 and 5.';
    }
}

// Fetch recent evaluations for this coordinator's department
$recentEvaluations = [];
$evalSql = "SELECT ce.*, p.name AS partner_name
            FROM company_evaluations ce
            LEFT JOIN partners p ON ce.company_id = p.id
            WHERE ce.department_id = ?
            ORDER BY ce.created_at DESC
            LIMIT 20";
$stmt = $conn->prepare($evalSql);
if ($stmt) {
    $stmt->bind_param('i', $department_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $recentEvaluations[] = $row;
        }
    }
    $stmt->close();
}

function sanitize($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo sanitize($department_name); ?>  Company Evaluation</title>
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
        <input type="text" id="headerSearch" placeholder="Search evaluations..." onkeyup="filterEvaluations(this.value)">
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
            <li><a href="coordinator_monitor.php"><i class="bi bi-clipboard-data"></i> Monitor</a></li>
            <li><a href="coordinator_documents.php"><i class="bi bi-folder"></i> Documents</a></li>
            <li><a href="coordinator_managesection.php"><i class="bi bi-people"></i> Manage Section</a></li>
            <li><a href="coordinator_partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
            <li><a href="coordinator_company_approvals.php"><i class="bi bi-building"></i> Company Approvals</a></li>
            <li><a href="coordinator_evaluation.php" class="active"><i class="bi bi-star"></i> Evaluation</a></li>
            <li><a href="register_adviser.php"><i class="bi bi-person-plus"></i> Register Adviser</a></li>
            <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
        </ul>
    </nav>

    <main class="dashboard-content">
        <header class="section-header">
            <div>
                <h1><i class="bi bi-star me-2"></i>Company Evaluation</h1>
                <p>Evaluate partner companies and track performance for your department.</p>
            </div>
        </header>

        <?php if (!empty($successMsg)): ?>
            <div class="alert alert-success"><i class="bi bi-check-circle me-2"></i><?php echo sanitize($successMsg); ?></div>
        <?php endif; ?>

        <?php if (!empty($errorMsg)): ?>
            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i><?php echo sanitize($errorMsg); ?></div>
        <?php endif; ?>

        <div class="card card-glass mb-4">
            <div class="card-header">
                <h3 class="mb-0"><i class="bi bi-clipboard-check me-2"></i>Submit Company Evaluation</h3>
            </div>
            <div class="card-body">
                <form method="post">
                    <div class="mb-3">
                        <label class="form-label"><i class="bi bi-building me-1"></i>Company / Partner</label>
                        <select name="company_id" class="form-select" required>
                            <option value="">Select a company or partner...</option>
                            <?php foreach ($companyOptions as $opt): ?>
                                <option value="<?php echo sanitize($opt['value']); ?>">
                                    <?php echo sanitize($opt['label']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-3 col-sm-6 mb-3">
                            <label class="form-label">Overall Rating (1–5) <span class="text-danger">*</span></label>
                            <input type="number" name="rating_overall" class="form-control" min="1" max="5" placeholder="1–5" required>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <label class="form-label">Communication (1–5)</label>
                            <input type="number" name="rating_communication" class="form-control" min="1" max="5" placeholder="1–5">
                        </div>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <label class="form-label">Training Quality (1–5)</label>
                            <input type="number" name="rating_training_quality" class="form-control" min="1" max="5" placeholder="1–5">
                        </div>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <label class="form-label">Work Environment (1–5)</label>
                            <input type="number" name="rating_work_environment" class="form-control" min="1" max="5" placeholder="1–5">
                        </div>
                    </div>
                    <small class="text-muted d-block mb-4"><i class="bi bi-info-circle me-1"></i>Rating scale: 1 = Poor, 3 = Average, 5 = Excellent</small>

                    <div class="mb-3">
                        <label class="form-label"><i class="bi bi-hand-thumbs-up me-1"></i>Strengths</label>
                        <textarea name="strengths" class="form-control" rows="3" placeholder="What are the strengths of this company?"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label"><i class="bi bi-hand-thumbs-down me-1"></i>Weaknesses</label>
                        <textarea name="weaknesses" class="form-control" rows="3" placeholder="What areas need improvement?"></textarea>
                    </div>

                    <div class="mb-4">
                        <label class="form-label"><i class="bi bi-lightbulb me-1"></i>Recommendations</label>
                        <textarea name="recommendations" class="form-control" rows="3" placeholder="Recommendations (e.g., continue partnership, conditions, etc.)"></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary"><i class="bi bi-send me-2"></i>Submit Evaluation</button>
                </form>
            </div>
        </div>

        <div class="card card-glass">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="mb-0"><i class="bi bi-table me-2"></i>Recent Evaluations</h3>
                <span class="badge bg-secondary"><?php echo count($recentEvaluations); ?> records</span>
            </div>
            <div class="card-body">
                <?php if (!empty($recentEvaluations)): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-sm align-middle table-modern">
                            <thead>
                                <tr>
                                    <th>Company</th>
                                    <th class="text-center">Overall</th>
                                    <th class="text-center">Communication</th>
                                    <th class="text-center">Training Quality</th>
                                    <th class="text-center">Work Environment</th>
                                    <th>Created At</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentEvaluations as $ev): ?>
                                    <tr>
                                        <td>
                                            <i class="bi bi-building me-1 text-muted"></i>
                                            <?php
                                                $name = $ev['partner_name'];
                                                if (!$name || $ev['company_id'] == 0) {
                                                    $name = 'Student Company / Unlinked';
                                                }
                                                echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
                                            ?>
                                        </td>
                                        <td class="text-center"><span class="badge badge-rating-overall"><?php echo (int)$ev['rating_overall']; ?></span></td>
                                        <td class="text-center"><?php echo $ev['rating_communication'] !== null ? (int)$ev['rating_communication'] : '<span class="text-dark">–</span>'; ?></td>
                                        <td class="text-center"><?php echo $ev['rating_training_quality'] !== null ? (int)$ev['rating_training_quality'] : '<span class="text-dark">–</span>'; ?></td>
                                        <td class="text-center"><?php echo $ev['rating_work_environment'] !== null ? (int)$ev['rating_work_environment'] : '<span class="text-dark">–</span>'; ?></td>
                                        <td><i class="bi bi-clock me-1 text-muted"></i><?php echo date('M j, Y g:i A', strtotime($ev['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-clipboard-x mb-2" style="font-size: 2rem;"></i>
                        <p class="mb-0">No evaluations yet. Submit your first company evaluation to see it here.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
<script>
// Search functionality for evaluations
function filterEvaluations(query) {
    query = query.toLowerCase().trim();
    const rows = document.querySelectorAll('.table tbody tr');
    const cards = document.querySelectorAll('.card');
    
    // Filter table rows
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        if (query === '' || text.includes(query)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
    
    // Also filter cards if needed
    cards.forEach(card => {
        const text = card.textContent.toLowerCase();
        if (query === '' || text.includes(query)) {
            card.style.opacity = '1';
        } else {
            card.style.opacity = '0.3';
        }
    });
}
</script>
</body>
</html>
