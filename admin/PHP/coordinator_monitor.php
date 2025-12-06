<?php
session_start();

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'coordinator') {
    header('Location: login.php');
    exit;
}

// Database configuration
$host = 'localhost';
$dbname = 'OJT';
$dbuser = 'root';
$dbpass = '';

try {
    $conn = new mysqli($host, $dbuser, $dbpass, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Database connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");

    // Get coordinator's department
    $coordinator_id = $_SESSION['user_id'];
    $department_id = null;
    $department_name = '';

    $stmt = $conn->prepare("SELECT department_id FROM users WHERE id = ?");
    $stmt->bind_param("i", $coordinator_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $department_id = $row['department_id'];
    }
    $stmt->close();

    if ($department_id) {
        $stmt = $conn->prepare("SELECT name FROM departments WHERE id = ?");
        $stmt->bind_param("i", $department_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $department_name = $row['name'];
        }
        $stmt->close();
    }

    if (!$department_id) {
        die("Error: No department assigned to this coordinator.");
    }

    // Get parameters from URL
    $program_id = isset($_GET['program']) ? intval($_GET['program']) : null;
    $section_id = isset($_GET['section']) ? intval($_GET['section']) : null;

    // Initialize breadcrumbs
    $breadcrumbs = ['Monitoring' => 'coordinator_monitor.php'];

    // --- Level 1: Show all programs in coordinator's department ---
    if (!$program_id && !$section_id) {
        try {
            $breadcrumbs[$department_name] = "coordinator_monitor.php";

            // Get programs with section counts
            $sql = "SELECT p.id, p.name, COUNT(s.id) as section_count 
                    FROM programs p 
                    LEFT JOIN sections s ON p.id = s.program_id 
                    WHERE p.department_id = ? 
                    GROUP BY p.id 
                    ORDER BY p.name";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('i', $department_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $programs = [];
            while ($row = $result->fetch_assoc()) {
                $programs[] = $row;
            }
            $stmt->close();

        } catch (Exception $e) {
            $error_message = $e->getMessage();
            $conn->close();
            header('Location: coordinator_monitor.php');
            exit;
        }
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?php echo htmlspecialchars($department_name); ?> Monitoring</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
            <link rel="stylesheet" href="../css/dash.css">
        </head>
        <body>
        <header class="header">
            <a href="coordinator_panel.php" class="header-logo-link">
                <img src="../image/PLSP.png" alt="Logo" class="header-logo">
            </a>
            <div class="search-bar">
                <i class="bi bi-search"></i>
                <input type="text" id="headerSearch" placeholder="Search programs..." onkeyup="filterContent(this.value)">
            </div>
            <div class="header-icons">
                <a href="#" title="Notifications"><i class="bi bi-bell"></i></a>
                <a href="profile.php" title="Profile"><i class="bi bi-person-circle"></i></a>
            </div>
        </header>

        <div class="main-container">
            <nav class="sidebar">
                <ul>
                    <li><a href="coordinator_panel.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                    <li><a href="coordinator_announcement.php"><i class="bi bi-megaphone"></i> Announcement</a></li>
                    <li><a href="coordinator_monitor.php" class="active"><i class="bi bi-clipboard-data"></i> Monitor</a></li>
                    <li><a href="coordinator_documents.php"><i class="bi bi-folder"></i> Documents</a></li>
                    <li><a href="coordinator_managesection.php"><i class="bi bi-people"></i> Manage Section</a></li>
                    <li><a href="coordinator_partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
                    <li><a href="coordinator_company_approvals.php"><i class="bi bi-building-check"></i> Company Approvals</a></li>
                    <li><a href="coordinator_evaluation.php"><i class="bi bi-star"></i> Evaluation</a></li>
                    <li><a href="register_adviser.php"><i class="bi bi-person-plus"></i> Register Adviser</a></li>
                    <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
                </ul>
            </nav>

            <main class="dashboard-content">
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
                <?php endif; ?>

                <nav aria-label="breadcrumb" class="mb-4">
                    <ol class="breadcrumb">
                        <?php foreach($breadcrumbs as $name => $link): ?>
                            <?php if ($link === end($breadcrumbs)) : ?>
                                <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($name); ?></li>
                            <?php else: ?>
                                <li class="breadcrumb-item"><a href="<?php echo $link; ?>"><?php echo htmlspecialchars($name); ?></a></li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ol>
                </nav>

                <header class="section-header">
                    <div>
                        <h1>Programs in <?php echo htmlspecialchars($department_name); ?></h1>
                        <p>Select a program to view sections and monitor student progress.</p>
                    </div>
                </header>

                <div class="folder-grid">
                    <?php foreach ($programs as $program): ?>
                        <a href="coordinator_monitor.php?program=<?php echo $program['id']; ?>" class="folder">
                            <i class="bi bi-book"></i>
                            <span><?php echo htmlspecialchars($program['name']); ?></span>
                            <span class="count"><?php echo $program['section_count']; ?> section(s)</span>
                        </a>
                    <?php endforeach; ?>
                    <?php if(empty($programs)): ?>
                        <div class="alert alert-info w-100">No programs found in this department.</div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
        <script>
            function filterContent(query) {
                query = query.toLowerCase().trim();
                const items = document.querySelectorAll('.folder');
                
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
        exit;
    }

    // --- Level 2: Show sections in a program ---
    if ($program_id && !$section_id) {
        try {
            // Get program info
            $sql = "SELECT p.name AS program_name 
                    FROM programs p 
                    WHERE p.id = ? AND p.department_id = ?";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('ii', $program_id, $department_id);
            $stmt->execute();
            $stmt->bind_result($program_name);
            if (!$stmt->fetch()) {
                throw new Exception("Program not found in your department");
            }
            $stmt->close();

            $breadcrumbs[$department_name] = "coordinator_monitor.php";
            $breadcrumbs[$program_name] = "coordinator_monitor.php?program=$program_id";

            // Get sections with student counts
            $sql = "SELECT s.id, s.name, 
                    COUNT(st.id) as student_count,
                    a.name as adviser_name
                    FROM sections s 
                    LEFT JOIN students st ON s.id = st.section_id 
                    LEFT JOIN section_adviser sa ON s.id = sa.section_id
                    LEFT JOIN advisers a ON sa.adviser_id = a.id
                    WHERE s.program_id = ? 
                    GROUP BY s.id 
                    ORDER BY s.name";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('i', $program_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $sections = [];
            while ($row = $result->fetch_assoc()) {
                $sections[] = $row;
            }
            $stmt->close();

        } catch (Exception $e) {
            $error_message = $e->getMessage();
            $conn->close();
            header("Location: coordinator_monitor.php");
            exit;
        }
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?php echo htmlspecialchars($department_name); ?> Department</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
            <link rel="stylesheet" href="../css/dash.css">
        </head>
        <body>
        <header class="header">
            <a href="coordinator_panel.php" class="header-logo-link">
                <img src="../image/PLSP.png" alt="Logo" class="header-logo">
            </a>
            <div class="search-bar">
                <i class="bi bi-search"></i>
                <input type="text" id="headerSearch" placeholder="Search sections..." onkeyup="filterContent(this.value)">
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
                    <li><a href="coordinator_monitor.php" class="active"><i class="bi bi-clipboard-data"></i> Monitor</a></li>
                    <li><a href="coordinator_documents.php"><i class="bi bi-folder"></i> Documents</a></li>
                    <li><a href="coordinator_managesection.php"><i class="bi bi-people"></i> Manage Section</a></li>
                    <li><a href="coordinator_partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
                    <li><a href="coordinator_company_approvals.php"><i class="bi bi-building-check"></i> Company Approvals</a></li>
                    <li><a href="coordinator_evaluation.php"><i class="bi bi-star"></i> Evaluation</a></li>
                    <li><a href="register_adviser.php"><i class="bi bi-person-plus"></i> Register Adviser</a></li>
                    <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
                </ul>
            </nav>

            <main class="dashboard-content">
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
                <?php endif; ?>

                <nav aria-label="breadcrumb" class="mb-4">
                    <ol class="breadcrumb">
                        <?php foreach($breadcrumbs as $name => $link): ?>
                            <?php if ($link === end($breadcrumbs)) : ?>
                                <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($name); ?></li>
                            <?php else: ?>
                                <li class="breadcrumb-item"><a href="<?php echo $link; ?>"><?php echo htmlspecialchars($name); ?></a></li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ol>
                </nav>

                <header class="section-header">
                    <div>
                        <h1>Sections in <?php echo htmlspecialchars($program_name); ?></h1>
                        <p>Select a section to monitor students and their OJT progress.</p>
                    </div>
                </header>

                <div class="folder-grid">
                    <?php foreach ($sections as $section): ?>
                        <a href="coordinator_viewsection.php?program=<?php echo $program_id; ?>&section=<?php echo $section['id']; ?>" class="folder">
                            <i class="bi bi-people-fill"></i>
                            <span><?php echo htmlspecialchars($section['name']); ?></span>
                            <span class="count"><?php echo $section['student_count']; ?> student(s)</span>
                            <?php if ($section['adviser_name']): ?>
                                <span class="adviser">Adviser: <?php echo htmlspecialchars($section['adviser_name']); ?></span>
                            <?php else: ?>
                                <span class="adviser text-danger">No adviser assigned</span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                    <?php if(empty($sections)): ?>
                        <div class="alert alert-info w-100">No sections found in this program.</div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
        <script>
            function filterContent(query) {
                query = query.toLowerCase().trim();
                const items = document.querySelectorAll('.folder');
                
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
        exit;
    }

    // --- Level 3: Show students in a section with pre-deployment requirements ---
    if ($program_id && $section_id) {
        try {
            // Get program and section info with adviser
            $sql = "SELECT p.name AS program_name, s.name AS section_name, a.name AS adviser_name, sa.adviser_id
                    FROM programs p 
                    JOIN sections s ON p.id = s.program_id 
                    LEFT JOIN section_adviser sa ON s.id = sa.section_id
                    LEFT JOIN advisers a ON sa.adviser_id = a.id
                    WHERE p.id = ? AND s.id = ? AND p.department_id = ?";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('iii', $program_id, $section_id, $department_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if (!$result->num_rows) {
                throw new Exception("Section not found in your department");
            }
            $section_info = $result->fetch_assoc();
            $stmt->close();

            // Get all advisers for this department for assignment dropdown
            $advisers = [];
            $sql = "SELECT id, name FROM advisers WHERE department_id = ? ORDER BY name";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('i', $department_id);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $advisers[] = $row;
            }
            $stmt->close();

            $breadcrumbs[$department_name] = "coordinator_monitor.php";
            $breadcrumbs[$section_info['program_name']] = "coordinator_monitor.php?program=$program_id";
            $breadcrumbs[$section_info['section_name']] = "coordinator_monitor.php?program=$program_id&section=$section_id";

            // Get students with pre-deployment requirements and OJT time
            $sql = "SELECT 
                    st.id, 
                    st.student_id,
                    st.name AS student_name,
                    st.gender,
                    st.hours_completed,
                    st.total_hours,
                    sd.registration_status,
                    sd.monitoring_status,
                    sd.recommendation_status,
                    sd.acceptance_status,
                    sd.training_plan_status,
                    sd.waiver_status,
                    sd.moa_status
                    FROM students st
                    LEFT JOIN student_documents sd ON st.id = sd.student_id
                    WHERE st.section_id = ?
                    ORDER BY st.name";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('i', $section_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $students = [];
            while ($row = $result->fetch_assoc()) {
                $students[] = $row;
            }
            $stmt->close();

            // --- Section-level analytics ---
            $secTotal = 0;
            $secMale = 0;
            $secFemale = 0;
            $secCompletedOJT = 0;
            $secAlmost = 0;   // 75-99%
            $secHalf = 0;     // 50-74%
            $secBehind = 0;   // <50%

            foreach ($students as $stRow) {
                $secTotal++;
                if (isset($stRow['gender'])) {
                    if ($stRow['gender'] === 'Male') $secMale++;
                    elseif ($stRow['gender'] === 'Female') $secFemale++;
                }

                $totalH = (float)($stRow['total_hours'] ?? 0);
                $doneH  = (float)($stRow['hours_completed'] ?? 0);
                if ($totalH > 0) {
                    $ratio = $doneH / $totalH;
                    if ($ratio >= 1.0) $secCompletedOJT++;
                    elseif ($ratio >= 0.75) $secAlmost++;
                    elseif ($ratio >= 0.5) $secHalf++;
                    else $secBehind++;
                }
            }

            // Document status counts within this section
            $secDocStatus = [
                'Approved' => 0,
                'Pending'  => 0,
                'Rejected' => 0,
            ];

            $sql = "SELECT sd.status, COUNT(*) AS cnt
                    FROM student_documents sd
                    JOIN students st ON sd.student_id = st.id
                    WHERE st.section_id = ?
                    GROUP BY sd.status";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('i', $section_id);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $st = $row['status'];
                $c  = (int)$row['cnt'];
                if (isset($secDocStatus[$st])) {
                    $secDocStatus[$st] = $c;
                }
            }
            $stmt->close();

        } catch (Exception $e) {
            $error_message = $e->getMessage();
            $conn->close();
            header("Location: coordinator_monitor.php?program=$program_id");
            exit;
        }
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?php echo htmlspecialchars($section_info['section_name']); ?> - Monitoring</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
            <link rel="stylesheet" href="../css/dash.css">
            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        </head>
        <body>
        <header class="header">
            <a href="coordinator_panel.php" class="header-logo-link">
                <img src="../image/PLSP.png" alt="Logo" class="header-logo">
            </a>
            <div class="search-bar">
                <i class="bi bi-search"></i>
                <input type="text" id="headerSearch" placeholder="Search students..." onkeyup="filterStudents(this.value)">
            </div>
            <div class="header-icons">
                <a href="#" title="Notifications"><i class="bi bi-bell"></i></a>
                <a href="profile.php" title="Profile"><i class="bi bi-person-circle"></i></a>
            </div>
        </header>

        <div class="main-container">
            <nav class="sidebar">
                <ul>
                    <li><a href="coordinator_panel.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                    <li><a href="coordinator_announcement.php"><i class="bi bi-megaphone"></i> Announcement</a></li>
                    <li><a href="coordinator_monitor.php" class="active"><i class="bi bi-clipboard-data"></i> Monitor</a></li>
                    <li><a href="coordinator_documents.php"><i class="bi bi-folder"></i> Documents</a></li>
                    <li><a href="coordinator_managesection.php"><i class="bi bi-people"></i> Manage Section</a></li>
                    <li><a href="coordinator_partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
                    <li><a href="coordinator_company_approvals.php"><i class="bi bi-building-check"></i> Company Approvals</a></li>
                    <li><a href="coordinator_evaluation.php"><i class="bi bi-star"></i> Evaluation</a></li>
                    <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
                </ul>
            </nav>

            <main class="dashboard-content">
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
                <?php endif; ?>

                <nav aria-label="breadcrumb" class="mb-4">
                    <ol class="breadcrumb">
                        <?php foreach ($breadcrumbs as $name => $link): ?>
                            <?php if ($link === end($breadcrumbs)) : ?>
                                <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($name); ?></li>
                            <?php else: ?>
                                <li class="breadcrumb-item"><a href="<?php echo $link; ?>"><?php echo htmlspecialchars($name); ?></a></li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ol>
                </nav>

                <header class="section-header mb-4">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                        <div>
                            <h1><?php echo htmlspecialchars($section_info['section_name']); ?> – Student Monitoring</h1>
                            <p class="mb-1"><i class="bi bi-book me-2"></i><strong>Program:</strong> <?php echo htmlspecialchars($section_info['program_name']); ?></p>
                            <p class="mb-1"><i class="bi bi-building me-2"></i><strong>Department:</strong> <?php echo htmlspecialchars($department_name); ?></p>
                            <p class="mb-0"><i class="bi bi-person-badge me-2"></i><strong>Adviser:</strong> 
                                <?php if ($section_info['adviser_name']): ?>
                                    <?php echo htmlspecialchars($section_info['adviser_name']); ?>
                                <?php else: ?>
                                    <span class="text-danger">Not assigned</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="d-flex flex-column align-items-end gap-2">
                            <a href="export_monitoring.php?program=<?php echo $program_id; ?>&section=<?php echo $section_id; ?>" 
                               class="btn btn-success btn-sm">
                                <i class="bi bi-download"></i> Export to Excel
                            </a>
                            <form action="assign_section_adviser.php" method="POST" class="d-flex gap-2 align-items-center">
                                <input type="hidden" name="program_id" value="<?php echo (int)$program_id; ?>">
                                <input type="hidden" name="section_id" value="<?php echo (int)$section_id; ?>">
                                <select name="adviser_id" id="adviser_id" class="form-select form-select-sm" style="min-width: 180px;">
                                    <option value="">Assign Adviser</option>
                                    <?php foreach ($advisers as $adv): ?>
                                        <option value="<?php echo (int)$adv['id']; ?>" <?php echo (!empty($section_info['adviser_id']) && (int)$section_info['adviser_id'] === (int)$adv['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($adv['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-sm btn-primary">Save</button>
                            </form>
                        </div>
                    </div>
                </header>

                <div class="stats-container mb-4">
                    <div class="stat-card">
                        <i class="bi bi-people text-primary" style="font-size: 2rem;"></i>
                        <h3>Total Students</h3>
                        <p class="stat-value"><?php echo (int)$secTotal; ?></p>
                    </div>
                    <div class="stat-card">
                        <i class="bi bi-gender-male text-info" style="font-size: 2rem;"></i>
                        <h3>Male</h3>
                        <p class="stat-value"><?php echo (int)$secMale; ?></p>
                    </div>
                    <div class="stat-card">
                        <i class="bi bi-gender-female" style="font-size: 2rem; color: #e83e8c;"></i>
                        <h3>Female</h3>
                        <p class="stat-value"><?php echo (int)$secFemale; ?></p>
                    </div>
                    <div class="stat-card">
                        <i class="bi bi-check-circle text-success" style="font-size: 2rem;"></i>
                        <h3>Completed OJT</h3>
                        <p class="stat-value"><?php echo (int)$secCompletedOJT; ?></p>
                    </div>
                    <div class="stat-card">
                        <i class="bi bi-hourglass-split text-warning" style="font-size: 2rem;"></i>
                        <h3>In Progress</h3>
                        <p class="stat-value"><?php echo (int)($secAlmost + $secHalf); ?></p>
                    </div>
                    <div class="stat-card">
                        <i class="bi bi-exclamation-triangle text-danger" style="font-size: 2rem;"></i>
                        <h3>Behind</h3>
                        <p class="stat-value"><?php echo (int)$secBehind; ?></p>
                    </div>
                </div>

                <div class="charts-container mb-4">
                    <div class="card card-glass">
                        <div class="card-header">
                            <h3 class="mb-0"><i class="bi bi-file-earmark-text me-2"></i>Document Status</h3>
                        </div>
                        <div class="card-body">
                            <canvas id="secDocChart"></canvas>
                        </div>
                    </div>
                    <div class="card card-glass">
                        <div class="card-header">
                            <h3 class="mb-0"><i class="bi bi-bar-chart me-2"></i>OJT Progress Distribution</h3>
                        </div>
                        <div class="card-body">
                            <canvas id="secOjtChart"></canvas>
                        </div>
                    </div>
                </div>

                <div class="table-wrapper">
                    <table class="table table-striped table-bordered table-modern table-compact align-middle">
                        <thead style="color: #ffffff !important;">
                            <tr>
                                <th style="color: #ffffff !important;">#</th>
                                <th style="color: #ffffff !important;">Student ID</th>
                                <th style="color: #ffffff !important;">Name</th>
                                <th style="color: #ffffff !important;">OJT Progress</th>
                                <?php 
                                $statusFields = [
                                    'registration_status' => 'bi-file-text',
                                    'monitoring_status' => 'bi-clipboard-data',
                                    'recommendation_status' => 'bi-envelope-check',
                                    'acceptance_status' => 'bi-check-square',
                                    'training_plan_status' => 'bi-calendar-check',
                                    'waiver_status' => 'bi-file-earmark-ruled',
                                    'moa_status' => 'bi-file-earmark-pdf'
                                ];
                                foreach ($statusFields as $field => $icon):
                                ?>
                                <th style="color: #ffffff !important;"><i class="<?php echo $icon; ?> me-2"></i><?php echo ucfirst($field); ?></th>
                                <?php endforeach; ?>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            // Helper for requirement status CSS class (defined once)
                            if (!function_exists('getReqStatusClass')) {
                                function getReqStatusClass($status) {
                                    if ($status === 'Approved') return 'complete';
                                    if ($status === 'Pending') return 'pending';
                                    return 'missing';
                                }
                            }
                            foreach ($students as $index => $student): 
                                // Calculate OJT progress
                                $progress = 0;
                                if (!empty($student['total_hours'])) {
                                    $progress = ($student['hours_completed'] / $student['total_hours']) * 100;
                                    $progress = min(100, max(0, $progress)); // Ensure between 0-100
                                }
                            ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                <td><?php echo htmlspecialchars($student['student_name']); ?></td>
                                <td>
                                    <div class="progress">
                                        <div class="progress-bar" role="progressbar" 
                                             style="width: <?php echo $progress; ?>%" 
                                             aria-valuenow="<?php echo $progress; ?>" 
                                             aria-valuemin="0" 
                                             aria-valuemax="100">
                                            <?php echo round($progress); ?>%
                                        </div>
                                    </div>
                                    <small><?php echo $student['hours_completed']; ?>/<?php echo $student['total_hours']; ?> hours</small>
                                </td>
                                <?php 
                                foreach ($statusFields as $field => $icon):
                                    $status = $student[$field] ?? null;
                                    $badgeClass = 'badge ';
                                    $iconClass = '';
                                    if ($status === 'Approved') {
                                        $badgeClass .= 'bg-success';
                                        $iconClass = 'bi-check-circle';
                                    } elseif ($status === 'Pending') {
                                        $badgeClass .= 'bg-warning text-dark';
                                        $iconClass = 'bi-hourglass-split';
                                    } else {
                                        $badgeClass .= 'bg-secondary';
                                        $iconClass = 'bi-x-circle';
                                        $status = 'Missing';
                                    }
                                ?>
                                <td>
                                    <span class="<?php echo $badgeClass; ?>">
                                        <i class="<?php echo $iconClass; ?> me-1"></i><?php echo htmlspecialchars($status); ?>
                                    </span>
                                </td>
                                <?php endforeach; ?>
                                <td>
                                    <a href="view_student_requirements.php?student_id=<?php echo $student['id']; ?>" 
                                       class="btn btn-sm btn-info" 
                                       title="View Requirements">
                                        <i class="bi bi-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($students)): ?>
                                <tr>
                                    <td colspan="12" class="text-center text-muted py-4">
                                        <i class="bi bi-people mb-2" style="font-size: 2rem;"></i>
                                        <p class="mb-0">No students found in this section.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </main>
        </div>

        <script>
            function filterStudents(query) {
                query = query.toLowerCase().trim();
                const rows = document.querySelectorAll('.table tbody tr');
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    if (query === '' || text.includes(query)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            }

            // Section charts
            const secDocCtx = document.getElementById('secDocChart').getContext('2d');
            const secDocLabels = <?php echo json_encode(array_keys($secDocStatus)); ?>;
            const secDocData   = <?php echo json_encode(array_values($secDocStatus)); ?>;

            new Chart(secDocCtx, {
                type: 'bar',
                data: {
                    labels: secDocLabels,
                    datasets: [{
                        label: 'Documents',
                        data: secDocData,
                        backgroundColor: ['#10b981', '#f59e0b', '#ef4444'],
                    }]
                },
                options: {
                    responsive: true,
                    scales: { y: { beginAtZero: true } },
                    plugins: { legend: { display: false } }
                }
            });

            const secOjtCtx = document.getElementById('secOjtChart').getContext('2d');
            const secOjtLabels = ['Completed', '75-99%', '50-74%', '<50%'];
            const secOjtData   = [
                <?php echo (int)$secCompletedOJT; ?>,
                <?php echo (int)$secAlmost; ?>,
                <?php echo (int)$secHalf; ?>,
                <?php echo (int)$secBehind; ?>
            ];

            new Chart(secOjtCtx, {
                type: 'bar',
                data: {
                    labels: secOjtLabels,
                    datasets: [{
                        label: 'Students',
                        data: secOjtData,
                    backgroundColor: ['#10b981', '#22c55e', '#84cc16', '#fbbf24'],
                    }]
                },
                options: {
                    responsive: true,
                    scales: { y: { beginAtZero: true } },
                    plugins: { legend: { display: false } }
                }
            });
        </script>
        </body>
        </html>
        <?php
        $conn->close();
        exit;
    }

} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}

// Fallback: redirect to monitoring root
$conn->close();
header('Location: coordinator_monitor.php');
exit;
?>