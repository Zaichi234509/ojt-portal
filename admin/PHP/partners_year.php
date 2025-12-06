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

if (!isset($_GET['year']) || !is_numeric($_GET['year'])) {
    die("Invalid year parameter.");
}

$year = (int)$_GET['year'];

// Fetch partners for the selected year with computed female/male counts from students
$stmt = $conn->prepare("
    SELECT p.id, p.name, p.logo_url,
           SUM(CASE WHEN s.gender = 'Female' THEN 1 ELSE 0 END) AS female_count,
           SUM(CASE WHEN s.gender = 'Male' THEN 1 ELSE 0 END)   AS male_count
    FROM partners p
    LEFT JOIN students s ON s.company_status = 'Approved'
                        AND s.company = p.name
                        AND YEAR(s.created_at) = p.year
    WHERE p.year = ?
    GROUP BY p.id, p.name, p.logo_url
    ORDER BY p.name
");
$stmt->bind_param('i', $year);
$stmt->execute();
$result = $stmt->get_result();

$partners = [];
while ($row = $result->fetch_assoc()) {
    $row['female_count'] = (int)($row['female_count'] ?? 0);
    $row['male_count']   = (int)($row['male_count'] ?? 0);
    $partners[] = $row;
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Partners in <?php echo escape($year); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" />
    <link rel="stylesheet" href="../css/dash.css" />
    <style>
        .partners-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
        }
        .partner-card {
            text-align: center;
            padding: 1.5rem;
            border-radius: 12px;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }
        .partner-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.15);
        }
        .partner-card img {
            width: 100px;
            height: 100px;
            object-fit: contain;
            margin-bottom: 1rem;
            border-radius: 8px;
            background: #f8fafc;
            padding: 0.5rem;
        }
        .partner-card h5 {
            font-size: 1.1rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 0.75rem;
        }
        .partner-stats {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 1rem;
            font-size: 0.875rem;
        }
        .partner-stats span {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            color: #64748b;
        }
        .partner-stats .female { color: #ec4899; }
        .partner-stats .male { color: #3b82f6; }
        .partner-stats .total { color: #10b981; font-weight: 600; }
    </style>
</head>
<body>
<header class="header">
    <a href="admin_panel.php" class="header-logo-link">
        <img src="../image/PLSP.png" alt="Logo" class="header-logo" />
    </a>
    <div class="search-bar">
        <i class="bi bi-search"></i>
        <input type="text" id="headerSearch" placeholder="Search partners..." onkeyup="filterPartners(this.value)">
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
                <li><a href="user_inbox.php"><i class="bi bi-inbox"></i> Inbox</a></li>
                <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <main class="dashboard-content">
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="partnership.php">Partnership</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo escape($year); ?></li>
            </ol>
        </nav>

        <header class="section-header mb-4">
            <div>
                <h1>Partners in <?php echo escape($year); ?></h1>
                <p>Companies that hosted OJT students this year.</p>
            </div>
        </header>

        <?php if (empty($partners)): ?>
            <div class="alert alert-info">No partnerships found for this year.</div>
        <?php else: ?>
            <div class="partners-grid">
                <?php foreach ($partners as $partner): ?>
                    <div class="partner-card card card-glass">
                        <a href="partners_programs.php?partner_id=<?php echo escape($partner['id']); ?>">
                            <img src="<?php echo escape($partner['logo_url'] ?: '../image/plsplogo.jpg'); ?>" alt="<?php echo escape($partner['name']); ?>">
                        </a>
                        <h5><?php echo escape($partner['name']); ?></h5>
                        <div class="partner-stats">
                            <span class="female"><i class="bi bi-gender-female"></i> <?php echo $partner['female_count']; ?></span>
                            <span class="male"><i class="bi bi-gender-male"></i> <?php echo $partner['male_count']; ?></span>
                            <span class="total"><i class="bi bi-people-fill"></i> <?php echo ($partner['female_count'] + $partner['male_count']); ?></span>
                        </div>
                        <a href="partners_programs.php?partner_id=<?php echo escape($partner['id']); ?>" class="btn btn-success btn-sm">
                            <i class="bi bi-eye me-1"></i> View Programs
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function filterPartners(query) {
    query = query.toLowerCase().trim();
    const cards = document.querySelectorAll('.partner-card');
    
    cards.forEach(card => {
        const text = card.textContent.toLowerCase();
        if (query === '' || text.includes(query)) {
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });
}
</script>
</body>
</html>