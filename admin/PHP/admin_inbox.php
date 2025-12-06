<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'ojt');

// Check if admin is logged in
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Get all announcements sent by this admin
$stmt = $conn->prepare("SELECT a.id, a.title, a.message, a.created_at, a.attachment,
    COUNT(ar.id) AS total_sent,
    SUM(CASE WHEN ar.is_read = 1 THEN 1 ELSE 0 END) AS total_read
    FROM announcements a 
    LEFT JOIN announcement_recipients ar ON a.id = ar.announcement_id
    WHERE a.sender_id = ?
    GROUP BY a.id
    ORDER BY a.created_at DESC");
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$res = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inbox</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/dash.css" />
</head>
<body>

<!-- Header -->
<header class="header">
    <div class="header-left">
        <a href="admin_panel.php" class="header-logo-link">
            <img src="../image/PLSP.png" alt="Logo" class="header-logo">
        </a>
        <div class="header-title">
            <h2></h2>
            <p></p>
        </div>
    </div>

    <div class="search-bar">
        <input type="text" placeholder="Search...">
    </div>

    <div class="header-icons">
        <a href="#" title="Notifications"><i class="bi bi-bell"></i></a>
        <a href="profile.php" title="Profile"><i class="bi bi-person-circle"></i></a>
    </div>
</header>

<!-- Main Layout -->
<div class="main-container">
    <nav class="sidebar">
    <ul>
      <?php if ($_SESSION['role'] === 'admin'): ?>
        <li><a href="admin_panel.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
        <li><a href="documents.php"><i class="bi bi-folder"></i> Documents</a></li>
        <li><a href="monitoring.php"><i class="bi bi-clipboard-data"></i> Monitoring</a></li>
        <li><a href="partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
        <li><a href="manage.php"><i class="bi bi-diagram-3"></i> Departments</a></li>
        <li><a href="register.php"><i class="bi bi-person-plus"></i> Register Coordinator</a></li>
        <li><a href="admin_inbox.php" class="active"><i class="bi bi-envelope-paper"></i> Sent Announcements</a></li>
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

    <!-- Content -->
    <main class="dashboard-content">
        <h1>My Sent Announcements</h1>
        <a href="admin_send_announcement.php" class="btn btn-primary mb-3">Send New Announcement</a>
        <div class="table-wrapper mt-3">
            <table class="table table-striped table-bordered table-modern table-compact admin-inbox-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Message</th>
                        <th>Sent On</th>
                        <th>Total Sent</th>
                        <th>Read Count</th>
                        <th>Attachment</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($row = $res->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['title']); ?></td>
                        <td><?php echo nl2br(htmlspecialchars($row['message'])); ?></td>
                        <td><?php echo $row['created_at']; ?></td>
                        <td><?php echo $row['total_sent']; ?></td>
                        <td><?php echo $row['total_read']; ?></td>
                        <td>
                            <?php if (!empty($row['attachment'])): ?>
                                <a href="../<?php echo htmlspecialchars($row['attachment']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-paperclip"></i> Download
                                </a>
                            <?php else: ?>
                                None
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>

</div>

</body>
</html>
