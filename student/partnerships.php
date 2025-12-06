<?php
session_start();
require_once 'auth/check_auth.php';
require_once '../admin/PHP/DBconfig.php';

$student_id = $_SESSION['student_id'];

// Get student details including department information
$stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Resolve student's department_id reliably (fallback via sections/programs if needed)
$student_department_id = null;
if ($student) {
    if (!empty($student['department_id'])) {
        $student_department_id = (int)$student['department_id'];
    } else {
        $fallback_stmt = $conn->prepare("SELECT p.department_id 
                                         FROM students s
                                         LEFT JOIN sections sec ON s.section_id = sec.id
                                         LEFT JOIN programs p ON sec.program_id = p.id
                                         WHERE s.id = ? LIMIT 1");
        if ($fallback_stmt) {
            $fallback_stmt->bind_param("i", $student_id);
            $fallback_stmt->execute();
            $fb_res = $fallback_stmt->get_result();
            if ($fb_row = $fb_res->fetch_assoc()) {
                if (!empty($fb_row['department_id'])) {
                    $student_department_id = (int)$fb_row['department_id'];
                }
            }
            $fallback_stmt->close();
        }
    }
}

// Get OJT partner companies, grouped by year, based primarily on the partners table.
// We LEFT JOIN students to count how many approved students from the student's
// department are associated with each partner (by name + year).
$partners_by_year = [];

if ($student_department_id) {
    $partners_stmt = $conn->prepare("SELECT 
                                         p.year AS year,
                                         p.name AS name,
                                         COALESCE(p.website_url, '') AS website_url,
                                         COUNT(DISTINCT CASE 
                                             WHEN pr.department_id = ? 
                                                  AND s.company_status = 'Approved' 
                                             THEN s.id 
                                             ELSE NULL 
                                         END) AS student_count
                                     FROM partners p
                                     LEFT JOIN students s 
                                       ON s.company = p.name
                                      AND YEAR(s.created_at) = p.year
                                     LEFT JOIN sections sec ON s.section_id = sec.id
                                     LEFT JOIN programs pr ON sec.program_id = pr.id
                                     GROUP BY p.year, p.name, p.website_url
                                     ORDER BY p.year DESC, p.name");
    if ($partners_stmt) {
        $partners_stmt->bind_param("i", $student_department_id);
        $partners_stmt->execute();
        $partners_result = $partners_stmt->get_result();
        while ($row = $partners_result->fetch_assoc()) {
            $year = (int)$row['year'];
            if (!isset($partners_by_year[$year])) {
                $partners_by_year[$year] = [];
            }
            $partners_by_year[$year][] = [
                'name' => $row['name'],
                'website_url' => $row['website_url'],
                'student_count' => (int)$row['student_count'],
            ];
        }
        $partners_stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Partnerships - Student Portal</title>
    <link rel="stylesheet" href="../admin/css/dash.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" />
    <style>
        .year-folder-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 1rem;
        }
        .year-folder-item {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            border-radius: 8px;
            padding: 12px 14px;
            background: #f8f9fa;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .year-folder-item-title {
            font-weight: 600;
            margin-bottom: 4px;
        }
        .year-folder-item-sub {
            font-size: 0.85rem;
            color: #6c757d;
        }
        .year-folder-actions {
            margin-top: 8px;
            display: flex;
            justify-content: flex-end;
        }
    </style>
</head>
<body>

<header class="header">
    <a href="dashboard.php" class="header-logo-link">
        <img src="../admin/image/PLSP.png" alt="Logo" class="header-logo">
    </a>
    <div class="search-bar">
        <i class="bi bi-search"></i>
        <input type="text" placeholder="Search partnerships...">
    </div>
    <div class="header-icons">
        <a href="announcements.php" title="Announcements"><i class="bi bi-bell"></i></a>
        <a href="profile.php" title="Profile"><i class="bi bi-person-circle"></i></a>
    </div>
</header>

<div class="main-container">
    <nav class="sidebar">
        <ul>
            <li><a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li><a href="documents.php"><i class="bi bi-folder2-open"></i> Documents</a></li>
            <li><a href="announcements.php"><i class="bi bi-megaphone"></i> Announcements</a></li>
            <li><a href="attendance.php"><i class="bi bi-calendar-check"></i> Attendance</a></li>
            <li><a href="company.php"><i class="bi bi-building"></i> Company</a></li>
            <li><a href="partnerships.php" class="active"><i class="bi bi-people"></i> Partnerships</a></li>
            <li><a href="evaluation.php"><i class="bi bi-star"></i> Evaluation</a></li>
            <li><a href="profile.php"><i class="bi bi-person-circle"></i> Profile</a></li>
            <li><a href="auth/logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
        </ul>
    </nav>

    <main class="dashboard-content">
        <style>
            .partner-card {
                background: rgba(255,255,255,0.95);
                border-radius: 12px;
                padding: 1.25rem;
                border: 1px solid rgba(16, 185, 129, 0.1);
                box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
                transition: all 0.2s;
            }
            .partner-card:hover {
                box-shadow: 0 4px 20px rgba(15, 23, 42, 0.1);
                border-color: rgba(16, 185, 129, 0.3);
            }
            .partner-card.popular {
                border-left: 4px solid #10b981;
            }
            .partner-card .partner-name {
                font-weight: 600;
                color: #1e293b;
                font-size: 1rem;
                display: flex;
                align-items: center;
                gap: 0.5rem;
                margin-bottom: 0.5rem;
            }
            .partner-card .partner-name i { color: #10b981; }
            .partner-card .student-count {
                font-size: 0.85rem;
                color: #64748b;
                margin-bottom: 0.75rem;
            }
            .partner-card .student-count.high { color: #10b981; font-weight: 500; }
            .partner-card .partner-actions { display: flex; gap: 0.5rem; flex-wrap: wrap; }
            .year-section.hidden { display: none; }
            .filter-row {
                display: flex;
                gap: 1rem;
                align-items: center;
                flex-wrap: wrap;
                margin-bottom: 1.5rem;
            }
        </style>
        
        <header class="section-header mb-4">
            <div>
                <h1><i class="bi bi-people me-2"></i>OJT Partnerships</h1>
                <p>Partner companies available for your department</p>
            </div>
        </header>

        <?php if (empty($partners_by_year)): ?>
            <div class="card card-glass">
                <div class="card-body text-center py-5">
                    <i class="bi bi-building text-muted" style="font-size: 4rem; opacity: 0.3;"></i>
                    <h4 class="mt-3">No Partnerships Found</h4>
                    <p class="text-muted">No partnership data available for your department yet.</p>
                </div>
            </div>
        <?php else: ?>
            <?php 
            $totalPartners = 0;
            foreach ($partners_by_year as $partners) $totalPartners += count($partners);
            $years = array_keys($partners_by_year);
            ?>
            
            <!-- Filters -->
            <div class="card card-glass mb-4">
                <div class="card-body">
                    <div class="filter-row">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-funnel text-muted"></i>
                            <label class="form-label mb-0 fw-medium">Filter by Year:</label>
                        </div>
                        <select id="yearFilter" class="form-select" style="width: auto; min-width: 150px;">
                            <option value="all">All Years (<?php echo $totalPartners; ?> partners)</option>
                            <?php foreach ($years as $y): ?>
                                <option value="<?php echo $y; ?>">Year <?php echo $y; ?> (<?php echo count($partners_by_year[$y]); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <div class="ms-auto">
                            <input type="text" id="searchPartner" class="form-control" placeholder="Search company..." style="width: 220px;">
                        </div>
                    </div>
                </div>
            </div>

            <?php foreach ($partners_by_year as $year => $partners): ?>
                <div class="card card-glass mb-3 year-section" data-year="<?php echo $year; ?>">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="mb-0"><i class="bi bi-calendar3 me-2"></i>Year <?php echo htmlspecialchars($year); ?></h3>
                        <span class="badge bg-secondary"><?php echo count($partners); ?> partners</span>
                    </div>
                    <div class="card-body">
                        <div class="year-folder-grid">
                            <?php foreach ($partners as $partner): ?>
                                <?php
                                    $count = isset($partner['student_count']) ? (int)$partner['student_count'] : 0;
                                    $isPopular = $count >= 5;
                                    $mapsQuery = urlencode($partner['name']);
                                    $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . $mapsQuery;
                                    $websiteUrl = !empty($partner['website_url']) ? $partner['website_url'] : '';
                                ?>
                                <div class="partner-card <?php echo $isPopular ? 'popular' : ''; ?>" data-name="<?php echo strtolower(htmlspecialchars($partner['name'])); ?>">
                                    <div class="partner-name">
                                        <i class="bi bi-building"></i>
                                        <?php echo htmlspecialchars($partner['name']); ?>
                                    </div>
                                    <div class="student-count <?php echo $isPopular ? 'high' : ''; ?>">
                                        <i class="bi bi-people me-1"></i>
                                        <?php echo $count; ?> student<?php echo $count === 1 ? '' : 's'; ?> placed
                                        <?php if ($isPopular): ?>
                                            <span class="badge bg-success-subtle text-success ms-1">Popular</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="partner-actions">
                                        <a href="<?php echo $mapsUrl; ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-geo-alt me-1"></i>Location
                                        </a>
                                        <?php if ($websiteUrl): ?>
                                            <a href="<?php echo htmlspecialchars($websiteUrl); ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success">
                                                <i class="bi bi-globe me-1"></i>Website
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <!-- No Results -->
            <div class="card card-glass no-results" id="noResults" style="display: none;">
                <div class="card-body text-center py-4">
                    <i class="bi bi-search text-muted" style="font-size: 2rem; opacity: 0.5;"></i>
                    <p class="text-muted mt-2 mb-0">No partners match your search</p>
                </div>
            </div>
        <?php endif; ?>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Year filter
document.getElementById('yearFilter')?.addEventListener('change', function() {
    const selectedYear = this.value;
    document.querySelectorAll('.year-section').forEach(section => {
        if (selectedYear === 'all' || section.dataset.year === selectedYear) {
            section.classList.remove('hidden');
        } else {
            section.classList.add('hidden');
        }
    });
    applySearch();
});

// Search filter
document.getElementById('searchPartner')?.addEventListener('input', applySearch);

function applySearch() {
    const query = document.getElementById('searchPartner')?.value.toLowerCase().trim() || '';
    let visibleCount = 0;
    
    document.querySelectorAll('.partner-card').forEach(card => {
        const name = card.dataset.name || '';
        const section = card.closest('.year-section');
        const sectionVisible = !section.classList.contains('hidden');
        
        if (sectionVisible && (!query || name.includes(query))) {
            card.style.display = '';
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });
    
    const noResults = document.getElementById('noResults');
    if (noResults) {
        noResults.style.display = visibleCount === 0 ? '' : 'none';
    }
}
</script>
</body>
</html>
