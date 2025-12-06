<?php
session_start();
if (!isset($_SESSION['username']) || !in_array($_SESSION['role'], ['admin', 'user'])) {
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

function escape($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

if (!isset($_GET['partner_id']) || !is_numeric($_GET['partner_id'])) {
    die("Invalid partner ID.");
}

$partner_id = (int)$_GET['partner_id'];

// Get partner info (including year, used to filter student counts)
$stmt = $conn->prepare("SELECT id, name, logo_url, year FROM partners WHERE id = ?");
$stmt->bind_param('i', $partner_id);
$stmt->execute();
$partnerResult = $stmt->get_result();
if ($partnerResult->num_rows === 0) {
    die("Partner not found.");
}
$partner = $partnerResult->fetch_assoc();
$stmt->close();

// Get programs with male/female counts based on students assigned to this partner (by name + year)
$programs = [];
$stmt = $conn->prepare("
    SELECT p.id, p.name, p.logo_url,
           SUM(CASE WHEN s.gender = 'Female' THEN 1 ELSE 0 END) AS female_count,
           SUM(CASE WHEN s.gender = 'Male' THEN 1 ELSE 0 END)   AS male_count
    FROM programs p
    LEFT JOIN sections sec ON sec.program_id = p.id
    LEFT JOIN students s ON s.section_id = sec.id
        AND s.company_status = 'Approved'
        AND s.company = ?
        AND YEAR(s.created_at) = ?
    GROUP BY p.id, p.name, p.logo_url
    ORDER BY p.name
");
if ($stmt) {
    $year = (int)($partner['year'] ?? date('Y'));
    $name = $partner['name'];
    $stmt->bind_param('si', $name, $year);
    $stmt->execute();
    $programsResult = $stmt->get_result();
    while ($row = $programsResult->fetch_assoc()) {
        // Ensure counts are integers and not null
        $row['female_count'] = (int)($row['female_count'] ?? 0);
        $row['male_count']   = (int)($row['male_count'] ?? 0);
        $programs[] = $row;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Programs / Courses for <?php echo escape($partner['name']); ?></title>
    <link rel="stylesheet" href="../css/dash.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <style>
        .program-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
            border-radius: 16px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: 1px solid rgba(16, 185, 129, 0.1);
            height: 100%;
        }
        .program-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.12);
            border-color: rgba(16, 185, 129, 0.3);
        }
        .program-card img {
            width: 80px;
            height: 80px;
            object-fit: contain;
            margin-bottom: 1rem;
            border-radius: 12px;
            padding: 0.5rem;
            background: rgba(16, 185, 129, 0.05);
        }
        .program-card h5 {
            color: #1e293b;
            font-weight: 600;
            font-size: 1rem;
            margin-bottom: 1rem;
            min-height: 2.5rem;
        }
        .program-stats {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .program-stat {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.4rem 0.75rem;
            background: #f8fafc;
            border-radius: 8px;
            font-size: 0.875rem;
        }
        .program-stat.total {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            font-weight: 600;
        }
        .program-stat i {
            margin-right: 0.5rem;
        }
        .stat-label {
            display: flex;
            align-items: center;
        }
        .female-icon { color: #ec4899; }
        .male-icon { color: #3b82f6; }
    </style>
</head>
<body>
<header class="header">
    <a href="admin_panel.php" class="header-logo-link">
        <img src="../image/PLSP.png" alt="Logo" class="header-logo">
    </a>
    <div class="search-bar">
        <i class="bi bi-search"></i>
        <input type="text" id="headerSearch" placeholder="Search programs..." onkeyup="filterPrograms(this.value)">
    </div>
    <div class="header-icons">
        <a href="#" title="Notifications"><i class="bi bi-bell"></i></a>
        <a href="profile.php" title="Profile"><i class="bi bi-person-circle"></i></a>
    </div>
</header>

<div class="main-container">
    <nav class="sidebar">
        <ul>
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <li><a href="admin_panel.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li><a href="documents.php"><i class="bi bi-folder"></i> Documents</a></li>
                <li><a href="monitoring.php"><i class="bi bi-clipboard-data"></i> Monitoring</a></li>
                <li><a href="partnership.php" class="active"><i class="bi bi-building"></i> Partnership</a></li>
                <li><a href="manage.php"><i class="bi bi-diagram-3"></i> Departments</a></li>
                <li><a href="register.php"><i class="bi bi-person-plus"></i> Register Coordinator</a></li>
                <li><a href="admin_inbox.php"><i class="bi bi-envelope-paper"></i> Sent Announcements</a></li>
                <li><a href="admin_reports.php"><i class="bi bi-bar-chart"></i> Reports</a></li>
                <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
            <?php elseif ($_SESSION['role'] === 'user'): ?>
                <li><a href="user_panel.php"><i class="bi bi-person"></i> Dashboard</a></li>
                <li><a href="documents.php"><i class="bi bi-folder"></i> Documents</a></li>
                <li><a href="monitoring.php"><i class="bi bi-clipboard-data"></i> Monitoring</a></li>
                <li><a href="partnership.php" class="active"><i class="bi bi-building"></i> Partnership</a></li>
                <li><a href="manage.php"><i class="bi bi-diagram-3"></i> Departments</a></li>
                <li><a href="user_inbox.php"><i class="bi bi-inbox"></i> Inbox</a></li>
                <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <main class="dashboard-content">
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="partnership.php">Partnership</a></li>
                <li class="breadcrumb-item"><a href="partners_year.php?year=<?php echo (int)$partner['year']; ?>"><?php echo (int)$partner['year']; ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo escape($partner['name']); ?></li>
            </ol>
        </nav>

        <header class="section-header mb-4">
            <div>
                <h1><i class="bi bi-building me-2"></i><?php echo escape($partner['name']); ?></h1>
                <p>Programs and student distribution for this partner company (<?php echo (int)$partner['year']; ?>)</p>
            </div>
            <a href="partners_year.php?year=<?php echo (int)$partner['year']; ?>" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to Partners
            </a>
        </header>

        <!-- Summary Stats -->
        <?php 
        $totalFemale = 0;
        $totalMale = 0;
        foreach ($programs as $p) {
            $totalFemale += (int)$p['female_count'];
            $totalMale += (int)$p['male_count'];
        }
        $grandTotal = $totalFemale + $totalMale;
        ?>
        <div class="stats-container mb-4">
            <div class="stat-card">
                <i class="bi bi-book" style="font-size: 2rem; color: var(--brand-green, #10b981);"></i>
                <h3>Total Programs</h3>
                <p class="stat-value"><?php echo count($programs); ?></p>
            </div>
            <div class="stat-card">
                <i class="bi bi-gender-female" style="font-size: 2rem; color: #ec4899;"></i>
                <h3>Female Students</h3>
                <p class="stat-value"><?php echo $totalFemale; ?></p>
            </div>
            <div class="stat-card">
                <i class="bi bi-gender-male" style="font-size: 2rem; color: #3b82f6;"></i>
                <h3>Male Students</h3>
                <p class="stat-value"><?php echo $totalMale; ?></p>
            </div>
            <div class="stat-card">
                <i class="bi bi-people" style="font-size: 2rem; color: #10b981;"></i>
                <h3>Total Students</h3>
                <p class="stat-value"><?php echo $grandTotal; ?></p>
            </div>
        </div>

        <!-- Programs Grid -->
        <div class="card card-glass">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="mb-0"><i class="bi bi-collection me-2"></i>Programs / Courses</h3>
                <span class="badge badge-primary"><?php echo count($programs); ?> program(s)</span>
            </div>
            <div class="card-body">
                <?php if (empty($programs)): ?>
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-folder-x mb-3" style="font-size: 3rem;"></i>
                        <p class="mb-0">No programs found for this partner.</p>
                    </div>
                <?php else: ?>
                    <div class="row g-4" id="programsGrid">
                        <?php foreach ($programs as $program): 
                            $total = (int)$program['female_count'] + (int)$program['male_count'];
                        ?>
                            <div class="col-xl-3 col-lg-4 col-md-6 program-item">
                                <div class="program-card">
                                    <img src="<?php echo escape($program['logo_url'] ?: '../image/plsplogo.jpg'); ?>" 
                                         alt="<?php echo escape($program['name']); ?>">
                                    <h5><?php echo escape($program['name']); ?></h5>
                                    <div class="program-stats">
                                        <div class="program-stat">
                                            <span class="stat-label">
                                                <i class="bi bi-gender-female female-icon"></i> Female
                                            </span>
                                            <span><?php echo (int)$program['female_count']; ?></span>
                                        </div>
                                        <div class="program-stat">
                                            <span class="stat-label">
                                                <i class="bi bi-gender-male male-icon"></i> Male
                                            </span>
                                            <span><?php echo (int)$program['male_count']; ?></span>
                                        </div>
                                        <div class="program-stat total">
                                            <span class="stat-label">
                                                <i class="bi bi-people"></i> Total
                                            </span>
                                            <span><?php echo $total; ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<script>
function filterPrograms(query) {
    query = query.toLowerCase().trim();
    const items = document.querySelectorAll('.program-item');
    
    items.forEach(item => {
        const text = item.textContent.toLowerCase();
        if (query === '' || text.includes(query)) {
            item.style.display = '';
        } else {
            item.style.display = 'none';
        }
    });
}
</script>
</body>
</html>

<?php
$conn->close();
?>
