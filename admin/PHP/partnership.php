<?php
session_start();
if (!isset($_SESSION['username']) || !in_array($_SESSION['role'], ['admin', 'user'])) {
    header('Location: login.php');
    exit;
}

$host = 'localhost'; 
$dbname = 'ojt'; 
$dbuser = 'root'; 
$dbpass = ''; 
$conn = new mysqli($host, $dbuser, $dbpass, $dbname); 
if ($conn->connect_error) { 
    die('Database connection failed: ' . $conn->connect_error); 
} 

// Get distinct partnership years from partners table 
$years = []; 
$res = $conn->query("SELECT DISTINCT year FROM partners ORDER BY year"); 
if ($res) { 
    while ($row = $res->fetch_assoc()) { 
        $years[] = $row['year']; 
    } 
} 
$conn->close(); 

function escape($str) { 
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8'); 
}
?> 

<!DOCTYPE html> 
<html lang="en"> 
<head>
    <meta charset="UTF-8"> 
    <title>Partnership</title> 
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/dash.css"> 
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body> 
<header class="header"> 
    <a href="admin_panel.php" class="header-logo-link">
        <img src="../image/PLSP.png" alt="Logo" class="header-logo">
    </a>
    <div class="search-bar"> <input type="text" placeholder="Search..."></div> 
    <div class="header-icons">
        <a href="#"><i class="bi bi-bell"></i></a> 
        <a href="profile.php"><i class="bi bi-person-circle"></i></a> 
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
        <header class="section-header mb-4">
            <div>
                <h1>Partnership Years</h1>
                <p>Select a year to view partner companies.</p>
            </div>
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="manage_partners.php" class="btn btn-success">Manage Partners</a>
            <?php endif; ?>
        </header>

        <div class="folder-grid">
            <?php if (empty($years)): ?>
                <div class="alert alert-info w-100">No partnership years found.</div>
            <?php else: ?>
                <?php foreach ($years as $year): ?>
                    <a class="folder" href="partners_year.php?year=<?php echo escape($year); ?>">
                        <i class="bi bi-calendar-event"></i>
                        <span><?php echo escape($year); ?></span>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main> 
</div>
</body>
</html>
