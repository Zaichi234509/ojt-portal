<?php
session_start();

if (!isset($_SESSION['username'])) {
    header('Location: login.php?error=' . urlencode("Please log in to access the dashboard."));
    exit;
}

if ($_SESSION['role'] !== 'coordinator') {
    header('Location: login.php?error=' . urlencode("Unauthorized access. Coordinator role required."));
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
$coordinator_id = $_SESSION['user_id'] ?? null;
$department_id = null;

if ($coordinator_id) {
    $stmt = $conn->prepare("SELECT department_id FROM users WHERE id = ?");
    $stmt->bind_param("i", $coordinator_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $department_id = $row['department_id'];
    }
    $stmt->close();
}

if (!$department_id) {
    die("Error: NO DEPARTMENT EXISTS FOR THIS COORDINATOR.");
}

// Get department name
$department_name = '';
$stmt = $conn->prepare("SELECT name FROM departments WHERE id = ?");
$stmt->bind_param("i", $department_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $department_name = $row['name'];
}
$stmt->close();

// Get programs for this department (for targeting by program)
$programs = [];
$stmt = $conn->prepare("SELECT id, name FROM programs WHERE department_id = ?");
$stmt->bind_param("i", $department_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $programs[] = $row;
    }
}
$stmt->close();

// Get announcements: those sent by this coordinator OR sent to this coordinator as recipient
$announcements = [];
$stmt = $conn->prepare("
    SELECT DISTINCT a.id, a.title, a.message, a.created_at, a.sender_id, a.attachment,
           COALESCE(ar.is_read, 0) AS is_read
    FROM announcements a
    LEFT JOIN announcement_recipients ar ON a.id = ar.announcement_id AND ar.recipient_id = ?
    WHERE a.sender_id = ? OR ar.recipient_id = ?
    ORDER BY a.created_at DESC
");
$stmt->bind_param("iii", $coordinator_id, $coordinator_id, $coordinator_id);

$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $announcements[] = $row;
    }
}
$stmt->close();

// Separate into inbox (received) and outbox (sent) for display
$inboxAnnouncements = [];
$outboxAnnouncements = [];
$unreadInboxCount = 0;
foreach ($announcements as $a) {
    if ((int)$a['sender_id'] === (int)$coordinator_id) {
        $outboxAnnouncements[] = $a;
    } else {
        $inboxAnnouncements[] = $a;
        if (empty($a['is_read'])) {
            $unreadInboxCount++;
        }
    }
}

$inboxTotal = count($inboxAnnouncements);
$outboxTotal = count($outboxAnnouncements);

function sanitize($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo sanitize($department_name); ?> Announcements</title>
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
        <input type="text" id="headerSearch" placeholder="Search announcements..." onkeyup="filterAnnouncements(this.value)">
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
            <li><a href="coordinator_announcement.php" class="active"><i class="bi bi-megaphone"></i> Announcement</a></li>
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

        <header class="section-header">
            <div>
                <h1>Announcements</h1>
                <p>Create and manage announcements for your programs.</p>
            </div>
        </header>

        <div class="card card-glass mb-4">

            <div class="card-header d-flex align-items-center justify-content-between">

                <h3 class="mb-0"><i class="bi bi-megaphone me-2"></i>Create New Announcement</h3>

            </div>

            <div class="card-body">

                <?php if (!empty($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['error']); ?></div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
                <form action="process_announcement.php" method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="title" class="form-label">Title</label>
                        <input type="text" class="form-control" id="title" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label for="program_id" class="form-label">Target Program</label>
                        <select class="form-select" id="program_id" name="program_id" required>
                            <option value="" disabled selected>Select program</option>
                            <?php foreach ($programs as $program): ?>
                                <option value="<?php echo (int)$program['id']; ?>">
                                    <?php echo sanitize($program['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="message" class="form-label">Message</label>
                        <textarea class="form-control" id="message" name="message" rows="3" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="attachment" class="form-label">Attachment (optional)</label>
                        <input type="file" class="form-control" id="attachment" name="attachment" accept=".pdf,application/pdf">
                    </div>
                    <button type="submit" class="btn btn-primary">Post Announcement</button>
                </form>
            </div>
        </div>

        <!-- Inbox (received announcements) -->
        <div class="card card-glass mb-4">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h3 class="mb-1"><i class="bi bi-inbox me-2"></i>Inbox</h3>
                    <p class="mb-0 text-muted small">Announcements sent to you by administrators or other coordinators.</p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary"><?php echo $unreadInboxCount; ?> new</span>
                    <span class="badge bg-secondary"><?php echo $inboxTotal; ?> total</span>
                </div>
            </div>

            <div class="card-body">
                <?php if (empty($inboxAnnouncements)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-inbox mb-2" style="font-size: 2rem;"></i>
                        <p class="mb-0">You're all caught up. No received announcements.</p>
                    </div>

                <?php else: ?>
                    <form action="coordinator_announcement_action.php" method="POST">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-muted small">Select inbox announcements to delete using the checkboxes.</span>
                            <button type="submit" name="action" value="bulk_delete" class="btn btn-sm btn-danger"
                                    onclick="return confirm('Delete selected announcements?');">
                                Delete Selected
                            </button>
                        </div>

                        <div class="list-group list-group-flush">
                            <?php foreach ($inboxAnnouncements as $announcement): ?>
                                <div class="list-group-item d-flex flex-column gap-2 announcement-card border-0 rounded-3 shadow-sm mb-2<?php echo empty($announcement['is_read']) ? ' bg-light border-start border-4 border-primary' : ''; ?>">

                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="form-check me-2">
                                            <input class="form-check-input" type="checkbox" name="announcement_ids[]"
                                                   value="<?php echo (int)$announcement['id']; ?>">
                                        </div>
                                        <div class="flex-grow-1">
                                            <h5 class="mb-1">
                                                <?php echo sanitize($announcement['title']); ?>
                                                <?php if (empty($announcement['is_read'])): ?>
                                                    <span class="badge bg-primary ms-2">New</span>
                                                <?php endif; ?>
                                            </h5>
                                            <p class="mb-2 text-muted small"><?php echo sanitize($announcement['message']); ?></p>
                                            <small class="text-muted d-flex align-items-center gap-1">
                                                <i class="bi bi-clock"></i>
                                                <?php echo date('F j, Y g:i a', strtotime($announcement['created_at'])); ?>
                                            </small>

                                            <?php if (!empty($announcement['attachment'])): ?>
                                                <div class="mt-2">
                                                    <a href="../<?php echo sanitize($announcement['attachment']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-paperclip"></i> Download Attachment
                                                    </a>
                                                </div>
                                            <?php endif; ?>

                                        </div>
                                    </div>
                                    <div class="mt-2 d-flex flex-wrap gap-2 ms-4">

                                        <form action="coordinator_announcement_action.php" method="POST" class="d-inline">
                                            <input type="hidden" name="announcement_id" value="<?php echo (int)$announcement['id']; ?>">
                                            <input type="hidden" name="action" value="mark_read">
                                            <button type="submit" class="btn btn-sm btn-outline-success">
                                                Mark as Read
                                            </button>
                                        </form>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-secondary btn-forward-announcement"
                                                data-title="<?php echo htmlspecialchars($announcement['title'], ENT_QUOTES, 'UTF-8'); ?>"
                                                data-message="<?php echo htmlspecialchars($announcement['message'], ENT_QUOTES, 'UTF-8'); ?>">
                                            Forward
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Outbox (sent announcements) -->
        <div class="card card-glass">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h3 class="mb-1"><i class="bi bi-send me-2"></i>Sent Announcements</h3>
                    <p class="mb-0 text-muted small">Announcements you have sent to your programs.</p>
                </div>
                <span class="badge bg-secondary"><?php echo $outboxTotal; ?> sent</span>
            </div>

            <div class="card-body">
                <?php if (empty($outboxAnnouncements)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-send mb-2" style="font-size: 2rem;"></i>
                        <p class="mb-0">You haven't sent any announcements yet.</p>
                    </div>

                <?php else: ?>
                    <form action="coordinator_announcement_action.php" method="POST">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-muted small">Select sent announcements to delete using the checkboxes.</span>
                            <button type="submit" name="action" value="bulk_delete" class="btn btn-sm btn-danger"
                                    onclick="return confirm('Delete selected announcements?');">
                                Delete Selected
                            </button>
                        </div>

                        <div class="list-group list-group-flush">
                            <?php foreach ($outboxAnnouncements as $announcement): ?>
                                <div class="list-group-item d-flex flex-column gap-2 announcement-card border-0 rounded-3 shadow-sm mb-2">

                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="form-check me-2">
                                            <input class="form-check-input" type="checkbox" name="announcement_ids[]"
                                                   value="<?php echo (int)$announcement['id']; ?>">
                                        </div>
                                        <div class="flex-grow-1">
                                            <h5 class="mb-1"><?php echo sanitize($announcement['title']); ?></h5>
                                            <p class="mb-2 text-muted small"><?php echo sanitize($announcement['message']); ?></p>
                                            <small class="text-muted d-flex align-items-center gap-1">
                                                <i class="bi bi-clock"></i>
                                                <?php echo date('F j, Y g:i a', strtotime($announcement['created_at'])); ?>
                                            </small>

                                            <?php if (!empty($announcement['attachment'])): ?>
                                                <div class="mt-2">
                                                    <a href="../<?php echo sanitize($announcement['attachment']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-paperclip"></i> Download Attachment
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-2 d-flex flex-wrap gap-2 ms-4">

                                    <form action="coordinator_announcement_action.php" method="POST" class="d-inline">
                                        <input type="hidden" name="announcement_id" value="<?php echo (int)$announcement['id']; ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            Delete
                                        </button>
                                    </form>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-secondary btn-forward-announcement"
                                            data-title="<?php echo htmlspecialchars($announcement['title'], ENT_QUOTES, 'UTF-8'); ?>"
                                            data-message="<?php echo htmlspecialchars($announcement['message'], ENT_QUOTES, 'UTF-8'); ?>">
                                        Forward
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const forwardButtons = document.querySelectorAll('.btn-forward-announcement');
    const titleInput = document.getElementById('title');
    const messageInput = document.getElementById('message');

    forwardButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const title = this.getAttribute('data-title') || '';
            const message = this.getAttribute('data-message') || '';

            if (titleInput) titleInput.value = title;
            if (messageInput) messageInput.value = message;

            // Scroll to the form so the coordinator sees it's pre-filled
            const form = titleInput ? titleInput.closest('form') : null;
            if (form) {
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });
});

// Search functionality for announcements
function filterAnnouncements(query) {
    query = query.toLowerCase().trim();
    const items = document.querySelectorAll('.list-group-item');
    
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