<?php
session_start();
require_once 'auth/check_auth.php';
require_once '../admin/PHP/DBconfig.php';

$student_id = $_SESSION['student_id'];

// Get all announcements for this student
$query = "SELECT a.*, ar.is_read, u.username as sender_name
          FROM announcement_recipients ar
          JOIN announcements a ON ar.announcement_id = a.id
          JOIN users u ON a.sender_id = u.id
          WHERE ar.recipient_id = ?
          ORDER BY a.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$announcements = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - Student Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../admin/css/dash.css">
    <style>
        /* Filter Tabs */
        .filter-tabs {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-bottom: 1.25rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }
        .filter-tab {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            border: 1px solid #e2e8f0;
            background: white;
            color: #64748b;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
        .filter-tab:hover {
            border-color: #10b981;
            color: #10b981;
        }
        .filter-tab.active {
            background: #10b981;
            border-color: #10b981;
            color: white;
        }
        .filter-tab .count {
            background: rgba(0,0,0,0.1);
            padding: 0.15rem 0.5rem;
            border-radius: 10px;
            font-size: 0.7rem;
        }
        .filter-tab.active .count {
            background: rgba(255,255,255,0.25);
        }

        /* Announcement Cards */
        .ann-card {
            background: rgba(255,255,255,0.95);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            border: 1px solid rgba(16, 185, 129, 0.1);
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
            transition: all 0.2s;
        }
        .ann-card:hover {
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.1);
        }
        .ann-card.unread {
            border-left: 4px solid #10b981;
            background: rgba(16, 185, 129, 0.03);
        }
        .ann-card.hidden { display: none; }
        .ann-card .ann-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 0.5rem;
            gap: 1rem;
        }
        .ann-card .ann-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: #1e293b;
            margin: 0;
            flex: 1;
        }
        .ann-card .ann-badges {
            display: flex;
            gap: 0.5rem;
            flex-shrink: 0;
        }
        .ann-card .new-badge {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .ann-card .attachment-badge {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
            padding: 0.25rem 0.5rem;
            border-radius: 20px;
            font-size: 0.7rem;
        }
        .ann-card .ann-meta {
            display: flex;
            gap: 1.25rem;
            margin-bottom: 0.75rem;
            font-size: 0.8rem;
            color: #94a3b8;
            flex-wrap: wrap;
        }
        .ann-card .ann-meta span {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
        .ann-card .ann-body {
            color: #475569;
            line-height: 1.75;
            margin-bottom: 1rem;
            font-size: 0.95rem;
        }
        .ann-card .ann-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
            padding-top: 0.75rem;
            border-top: 1px solid #f1f5f9;
        }
        .ann-card .ann-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        /* Empty & No Results */
        .empty-state, .no-results {
            text-align: center;
            padding: 4rem 2rem;
            color: #64748b;
        }
        .empty-state i, .no-results i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.3;
            display: block;
        }
        .no-results { display: none; }
        .no-results.show { display: block; }
    </style>
</head>
<body>

<header class="header">
    <a href="dashboard.php" class="header-logo-link">
        <img src="../admin/image/PLSP.png" alt="Logo" class="header-logo">
    </a>
    <div class="search-bar">
        <i class="bi bi-search"></i>
        <input type="text" placeholder="Search announcements..." id="searchAnn" onkeyup="filterAnn(this.value)">
    </div>
    <div class="header-icons">
        <a href="announcements.php" title="Announcements" class="active"><i class="bi bi-bell"></i></a>
        <a href="profile.php" title="Profile"><i class="bi bi-person-circle"></i></a>
    </div>
</header>

<div class="main-container">
    <nav class="sidebar">
        <ul>
            <li><a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li><a href="documents.php"><i class="bi bi-folder2-open"></i> Documents</a></li>
            <li><a href="announcements.php" class="active"><i class="bi bi-megaphone"></i> Announcements</a></li>
            <li><a href="attendance.php"><i class="bi bi-calendar-check"></i> Attendance</a></li>
            <li><a href="company.php"><i class="bi bi-building"></i> Company</a></li>
            <li><a href="partnerships.php"><i class="bi bi-people"></i> Partnerships</a></li>
            <li><a href="evaluation.php"><i class="bi bi-star"></i> Evaluation</a></li>
            <li><a href="profile.php"><i class="bi bi-person-circle"></i> Profile</a></li>
            <li><a href="auth/logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
        </ul>
    </nav>

    <main class="dashboard-content">
        <header class="section-header mb-4">
            <div>
                <h1><i class="bi bi-megaphone me-2"></i>Announcements</h1>
                <p>Messages and updates from your coordinator</p>
            </div>
            <span class="badge badge-primary"><?php echo $announcements->num_rows; ?> messages</span>
        </header>

        <?php
        // Store announcements in array and count for filters
        $annArray = [];
        $unreadCount = 0;
        $attachmentCount = 0;
        
        if ($announcements->num_rows > 0) {
            while ($ann = $announcements->fetch_assoc()) {
                $annArray[] = $ann;
                if (!$ann['is_read']) $unreadCount++;
                if (!empty($ann['attachment'])) $attachmentCount++;
            }
        }
        ?>
        <div class="card card-glass">
            <div class="card-body" id="annList">
                <?php if (count($annArray) > 0): ?>
                    <!-- Filter Tabs -->
                    <div class="filter-tabs">
                        <button class="filter-tab active" data-filter="all">
                            <i class="bi bi-inbox"></i> All
                            <span class="count"><?php echo count($annArray); ?></span>
                        </button>
                        <button class="filter-tab" data-filter="unread">
                            <i class="bi bi-envelope"></i> Unread
                            <span class="count"><?php echo $unreadCount; ?></span>
                        </button>
                        <button class="filter-tab" data-filter="attachment">
                            <i class="bi bi-paperclip"></i> With Attachments
                            <span class="count"><?php echo $attachmentCount; ?></span>
                        </button>
                    </div>

                    <div id="annCards">
                        <?php foreach ($annArray as $ann): ?>
                            <?php 
                            $hasAttachment = !empty($ann['attachment']);
                            $isUnread = !$ann['is_read'];
                            ?>
                            <div class="ann-card <?php echo $isUnread ? 'unread' : ''; ?>" 
                                 data-title="<?php echo strtolower(htmlspecialchars($ann['title'])); ?>"
                                 data-unread="<?php echo $isUnread ? '1' : '0'; ?>"
                                 data-attachment="<?php echo $hasAttachment ? '1' : '0'; ?>">
                                <div class="ann-header">
                                    <h3 class="ann-title"><?php echo htmlspecialchars($ann['title']); ?></h3>
                                    <div class="ann-badges">
                                        <?php if ($hasAttachment): ?>
                                            <span class="attachment-badge"><i class="bi bi-paperclip"></i></span>
                                        <?php endif; ?>
                                        <?php if ($isUnread): ?>
                                            <span class="new-badge">New</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="ann-meta">
                                    <span><i class="bi bi-person-circle"></i><?php echo htmlspecialchars($ann['sender_name']); ?></span>
                                    <span><i class="bi bi-calendar3"></i><?php echo date('M d, Y', strtotime($ann['created_at'])); ?></span>
                                    <span><i class="bi bi-clock"></i><?php echo date('g:i A', strtotime($ann['created_at'])); ?></span>
                                </div>
                                <div class="ann-body">
                                    <?php echo nl2br(htmlspecialchars($ann['message'])); ?>
                                </div>
                                <div class="ann-footer">
                                    <div class="ann-actions">
                                        <?php if ($hasAttachment): ?>
                                            <a href="../<?php echo htmlspecialchars($ann['attachment']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-download me-1"></i>Download Attachment
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($isUnread): ?>
                                        <form action="actions/mark_read.php" method="POST" class="d-inline ms-auto">
                                            <input type="hidden" name="announcement_id" value="<?php echo $ann['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-success">
                                                <i class="bi bi-check2-circle me-1"></i>Mark as Read
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted small ms-auto"><i class="bi bi-check2-all me-1"></i>Read</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- No Results -->
                    <div class="no-results" id="noResults">
                        <i class="bi bi-search"></i>
                        <h4>No matching announcements</h4>
                        <p>Try a different filter or search term</p>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="bi bi-inbox"></i>
                        <h4>No Announcements</h4>
                        <p>You don't have any announcements yet. Check back later!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
let currentFilter = 'all';
let currentSearch = '';

// Filter tabs
document.querySelectorAll('.filter-tab').forEach(tab => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        currentFilter = tab.dataset.filter;
        applyFilters();
    });
});

// Search input
document.getElementById('searchAnn')?.addEventListener('input', function() {
    currentSearch = this.value.toLowerCase().trim();
    applyFilters();
});

function applyFilters() {
    let visibleCount = 0;
    document.querySelectorAll('.ann-card').forEach(card => {
        const title = card.dataset.title || '';
        const isUnread = card.dataset.unread === '1';
        const hasAttachment = card.dataset.attachment === '1';
        
        const matchesSearch = !currentSearch || title.includes(currentSearch);
        let matchesFilter = true;
        
        if (currentFilter === 'unread') matchesFilter = isUnread;
        else if (currentFilter === 'attachment') matchesFilter = hasAttachment;
        
        if (matchesSearch && matchesFilter) {
            card.classList.remove('hidden');
            visibleCount++;
        } else {
            card.classList.add('hidden');
        }
    });
    
    const noResults = document.getElementById('noResults');
    if (noResults) {
        noResults.classList.toggle('show', visibleCount === 0);
    }
}

// Legacy function
function filterAnn(query) {
    currentSearch = query.toLowerCase().trim();
    applyFilters();
}
</script>
</body>
</html>
