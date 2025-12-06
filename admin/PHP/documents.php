<?php
session_start();
if (!isset($_SESSION['username']) || !in_array($_SESSION['role'], ['admin', 'user'])) {
    header('Location: login.php');
    exit;
}

// Database configuration
$host = 'localhost';
$dbname = 'ojt';
$dbuser = 'root';
$dbpass = '';

// Create connection with error handling
try {
    $conn = new mysqli($host, $dbuser, $dbpass, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Database connection failed: " . $conn->connect_error);
    }
    
    // Set charset to ensure proper encoding
    $conn->set_charset("utf8mb4");

} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

// Function to escape output
function sanitize($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// Get parameters from URL
$dept_id = isset($_GET['department']) ? intval($_GET['department']) : null;
$program_id = isset($_GET['program']) ? intval($_GET['program']) : null;
$section_id = isset($_GET['section']) ? intval($_GET['section']) : null;

// Initialize breadcrumbs
$breadcrumbs = ['Documents' => 'documents.php'];

// --- Level 1: Show all departments ---
if (!$dept_id && !$program_id && !$section_id) {
    try {
        // Get all departments with program counts
        $sql = "SELECT d.id, d.name, COUNT(p.id) as program_count 
                FROM departments d 
                LEFT JOIN programs p ON d.id = p.department_id 
                GROUP BY d.id 
                ORDER BY d.name";
        
        $result = $conn->query($sql);
        if (!$result) {
            throw new Exception("Error fetching departments: " . $conn->error);
        }
        
        $departments = [];
        while ($row = $result->fetch_assoc()) {
            $departments[] = $row;
        }
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
        $departments = [];
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Documents - Departments</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" />
        <link rel="stylesheet" href="../css/dash.css" />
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
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <li><a href="admin_panel.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li> 
                    <li><a href="documents.php" class="active"><i class="bi bi-folder"></i> Documents</a></li> 
                    <li><a href="monitoring.php"><i class="bi bi-clipboard-data"></i> Monitoring</a></li> 
                    <li><a href="partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
                    <li><a href="manage.php"><i class="bi bi-diagram-3"></i> Departments</a></li>
                    <li><a href="register.php"><i class="bi bi-person-plus"></i> Register Coordinator</a></li>
                    <li><a href="admin_inbox.php"><i class="bi bi-envelope-paper"></i> Sent Announcements</a></li>  
                    <li><a href="admin_reports.php"><i class="bi bi-bar-chart"></i> Reports</a></li>
                    <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li> 
                <?php elseif ($_SESSION['role'] === 'user'): ?>
                    <li><a href="user_panel.php"><i class="bi bi-person"></i> Dashboard</a></li>
                    <li><a href="documents.php" class="active"><i class="bi bi-folder"></i> Documents</a></li> 
                    <li><a href="monitoring.php"><i class="bi bi-clipboard-data"></i> Monitoring</a></li> 
                    <li><a href="partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
                    <li><a href="manage.php"><i class="bi bi-diagram-3"></i> Departments</a></li>
                    <li><a href="user_inbox.php"><i class="bi bi-inbox"></i> Inbox</a></li>
                    <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li> 
                <?php endif; ?>
            </ul>
        </nav>

        <main class="dashboard-content">
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger"><?php echo sanitize($error_message); ?></div>
            <?php endif; ?>

            <header class="section-header mb-4">
                <div>
                    <h1>Departments</h1>
                    <p>Browse all departments and their programs.</p>
                </div>
            </header>

            <div class="folder-grid">
                <?php foreach($departments as $dept): ?>
                    <a href="documents.php?department=<?php echo $dept['id']; ?>" class="folder">
                        <i class="bi bi-building"></i>
                        <span><?php echo sanitize($dept['name']); ?></span>
                        <span class="count"><?php echo $dept['program_count']; ?> program(s)</span>
                    </a>
                <?php endforeach; ?>
                <?php if(empty($departments)): ?>
                    <div class="alert alert-info w-100">No departments found.</div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    </body>
    </html>
    <?php
    $conn->close();
    exit;
}

// --- Level 2: Show programs in a department ---
if ($dept_id && !$program_id && !$section_id) {
    try {
        // Get department name
        $stmt = $conn->prepare("SELECT name FROM departments WHERE id = ?");
        $stmt->bind_param('i', $dept_id);
        $stmt->execute();
        $stmt->bind_result($dept_name);
        if (!$stmt->fetch()) {
            throw new Exception("Department not found");
        }
        $stmt->close();

        $breadcrumbs[$dept_name] = "documents.php?department=$dept_id";

        // Get programs with section counts
        $sql = "SELECT p.id, p.name, COUNT(s.id) as section_count 
                FROM programs p 
                LEFT JOIN sections s ON p.id = s.program_id 
                WHERE p.department_id = ? 
                GROUP BY p.id 
                ORDER BY p.name";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $dept_id);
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
        header('Location: documents.php');
        exit;
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Documents - <?php echo sanitize($dept_name); ?></title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" />
        <link rel="stylesheet" href="../css/dash.css" />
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
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <li><a href="admin_panel.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li> 
                    <li><a href="documents.php" class="active"><i class="bi bi-folder"></i> Documents</a></li> 
                    <li><a href="monitoring.php"><i class="bi bi-clipboard-data"></i> Monitoring</a></li> 
                    <li><a href="partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
                    <li><a href="manage.php"><i class="bi bi-diagram-3"></i> Departments</a></li>
                    <li><a href="register.php"><i class="bi bi-person-plus"></i> Register Coordinator</a></li>
                    <li><a href="admin_inbox.php"><i class="bi bi-envelope-paper"></i> Sent Announcements</a></li>  
                    <li><a href="admin_reports.php"><i class="bi bi-bar-chart"></i> Reports</a></li>
                    <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li> 
                <?php elseif ($_SESSION['role'] === 'user'): ?>
                    <li><a href="user_panel.php"><i class="bi bi-person"></i> Dashboard</a></li>
                    <li><a href="documents.php" class="active"><i class="bi bi-folder"></i> Documents</a></li> 
                    <li><a href="monitoring.php"><i class="bi bi-clipboard-data"></i> Monitoring</a></li> 
                    <li><a href="partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
                    <li><a href="manage.php"><i class="bi bi-diagram-3"></i> Departments</a></li>
                    <li><a href="user_inbox.php"><i class="bi bi-inbox"></i> Inbox</a></li>
                    <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li> 
                <?php endif; ?>
            </ul>
        </nav>

        <main class="dashboard-content">
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger"><?php echo sanitize($error_message); ?></div>
            <?php endif; ?>

            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <?php foreach($breadcrumbs as $name => $link): ?>
                        <?php if ($link === end($breadcrumbs)) : ?>
                            <li class="breadcrumb-item active" aria-current="page"><?php echo sanitize($name); ?></li>
                        <?php else: ?>
                            <li class="breadcrumb-item"><a href="<?php echo $link; ?>"><?php echo sanitize($name); ?></a></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ol>
            </nav>

            <header class="section-header mb-4">
                <div>
                    <h1>Programs in <?php echo sanitize($dept_name); ?></h1>
                    <p>Select a program to view its sections.</p>
                </div>
            </header>

            <div class="folder-grid">
                <?php foreach ($programs as $program): ?>
                    <a href="documents.php?department=<?php echo $dept_id; ?>&program=<?php echo $program['id']; ?>" class="folder">
                        <i class="bi bi-book"></i>
                        <span><?php echo sanitize($program['name']); ?></span>
                        <span class="count"><?php echo $program['section_count']; ?> section(s)</span>
                    </a>
                <?php endforeach; ?>
                <?php if(empty($programs)): ?>
                    <div class="alert alert-info w-100">No programs found in this department.</div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    </body>
    </html>
    <?php
    $conn->close();
    exit;
}

// --- Level 3: Show sections in a program ---
if ($dept_id && $program_id && !$section_id) {
    try {
        // Get department and program info
        $sql = "SELECT d.name AS dept_name, p.name AS program_name 
                FROM departments d 
                JOIN programs p ON d.id = p.department_id 
                WHERE d.id = ? AND p.id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ii', $dept_id, $program_id);
        $stmt->execute();
        $stmt->bind_result($dept_name, $program_name);
        if (!$stmt->fetch()) {
            throw new Exception("Program not found");
        }
        $stmt->close();

        $breadcrumbs[$dept_name] = "documents.php?department=$dept_id";
        $breadcrumbs[$program_name] = "documents.php?department=$dept_id&program=$program_id";

        // Get sections with student counts
        $sql = "SELECT s.id, s.name, COUNT(st.id) as student_count 
                FROM sections s 
                LEFT JOIN students st ON s.id = st.section_id 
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
        header("Location: documents.php?department=$dept_id");
        exit;
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Documents - <?php echo sanitize($program_name); ?></title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" />
        <link rel="stylesheet" href="../css/dash.css" />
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
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <li><a href="admin_panel.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li> 
                    <li><a href="documents.php" class="active"><i class="bi bi-folder"></i> Documents</a></li> 
                    <li><a href="monitoring.php"><i class="bi bi-clipboard-data"></i> Monitoring</a></li> 
                    <li><a href="partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
                    <li><a href="manage.php"><i class="bi bi-diagram-3"></i> Departments</a></li>
                    <li><a href="register.php"><i class="bi bi-person-plus"></i> Register Coordinator</a></li>
                    <li><a href="admin_inbox.php"><i class="bi bi-envelope-paper"></i> Sent Announcements</a></li>  
                    <li><a href="admin_reports.php"><i class="bi bi-bar-chart"></i> Reports</a></li>
                    <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li> 
                <?php elseif ($_SESSION['role'] === 'user'): ?>
                    <li><a href="user_panel.php"><i class="bi bi-person"></i> Dashboard</a></li>
                    <li><a href="user_inbox.php"><i class="bi bi-inbox"></i> Inbox</a></li>
                    <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li> 
                <?php endif; ?>
            </ul> 
        </nav>

        <main class="dashboard-content">
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger"><?php echo sanitize($error_message); ?></div>
            <?php endif; ?>

            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <?php foreach ($breadcrumbs as $name => $link): ?>
                        <?php if ($link === end($breadcrumbs)) : ?>
                            <li class="breadcrumb-item active" aria-current="page"><?php echo sanitize($name); ?></li>
                        <?php else: ?>
                            <li class="breadcrumb-item"><a href="<?php echo $link; ?>"><?php echo sanitize($name); ?></a></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ol>
            </nav>

            <header class="section-header mb-4">
                <div>
                    <h1>Sections in <?php echo sanitize($program_name); ?></h1>
                    <p>Choose a section to view student document statuses.</p>
                </div>
            </header>

            <div class="folder-grid">
                <?php foreach ($sections as $section): ?>
                    <a href="documents.php?department=<?php echo $dept_id; ?>&program=<?php echo $program_id; ?>&section=<?php echo $section['id']; ?>" class="folder">
                        <i class="bi bi-people-fill"></i>
                        <span><?php echo sanitize($section['name']); ?></span>
                        <span class="count"><?php echo $section['student_count']; ?> student(s)</span>
                    </a>
                <?php endforeach; ?>
                <?php if(empty($sections)): ?>
                    <div class="alert alert-info w-100">No sections found in this program.</div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    </body>
    </html>
    <?php
    $conn->close();
    exit;
}

// --- Level 4: Show students in a section with document status ---
if ($dept_id && $program_id && $section_id) {
    // Status helper for document cells
    function getStatusClass($status) {
        if (strpos($status, 'Approved') !== false) return 'status-approved';
        if (strpos($status, 'Pending') !== false) return 'status-pending';
        if (strpos($status, 'Rejected') !== false) return 'status-rejected';
        return 'status-not-submitted';
    }

    try {
        // Get department, program, and section info
        $sql = "SELECT d.name AS dept_name, p.name AS program_name, s.name AS section_name 
                FROM departments d 
                JOIN programs p ON d.id = p.department_id 
                JOIN sections s ON p.id = s.program_id 
                WHERE d.id = ? AND p.id = ? AND s.id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('iii', $dept_id, $program_id, $section_id);
        $stmt->execute();
        $stmt->bind_result($dept_name, $program_name, $section_name);
        if (!$stmt->fetch()) {
            throw new Exception("Section not found");
        }
        $stmt->close();

        $breadcrumbs[$dept_name] = "documents.php?department=$dept_id";
        $breadcrumbs[$program_name] = "documents.php?department=$dept_id&program=$program_id";
        $breadcrumbs[$section_name] = "documents.php?department=$dept_id&program=$program_id&section=$section_id";

        // Get students with document status
        $sql = "SELECT 
                st.id, 
                st.student_id,
                st.name AS student_name,
                COALESCE(doc.certificate_of_completion, 'Not Submitted') AS certificate_status,
                COALESCE(doc.daily_time_record, 'Not Submitted') AS dtr_status,
                COALESCE(doc.performance_evaluation, 'Not Submitted') AS performance_status,
                COALESCE(doc.narrative_report, 'Not Submitted') AS narrative_status,
                COALESCE(doc.printed_journal, 'Not Submitted') AS journal_status,
                COALESCE(doc.company_profile, 'Not Submitted') AS company_status,
                COALESCE(doc.ojt_evaluation_form, 'Not Submitted') AS evaluation_status
                FROM students st
                LEFT JOIN documents doc ON st.id = doc.student_id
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

    } catch (Exception $e) {
        $error_message = $e->getMessage();
        $conn->close();
        header("Location: documents.php?department=$dept_id&program=$program_id");
        exit;
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Documents - <?php echo sanitize($section_name); ?></title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" />
        <link rel="stylesheet" href="../css/dash.css" />
        <style>
            .status-pill {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                padding: 0.2rem 0.7rem;
                border-radius: 999px;
                font-size: 0.75rem;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.03em;
                min-width: 110px;
            }
            .status-approved { background: rgba(16, 185, 129, 0.16); color: #047857; }
            .status-pending { background: rgba(245, 158, 11, 0.18); color: #b45309; }
            .status-rejected { background: rgba(239, 68, 68, 0.18); color: #b91c1c; }
            .status-not-submitted { background: rgba(148, 163, 184, 0.22); color: #475569; }
        </style>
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
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <li><a href="admin_panel.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li> 
                    <li><a href="documents.php" class="active"><i class="bi bi-folder"></i> Documents</a></li> 
                    <li><a href="monitoring.php"><i class="bi bi-clipboard-data"></i> Monitoring</a></li> 
                    <li><a href="partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
                    <li><a href="manage.php"><i class="bi bi-diagram-3"></i> Departments</a></li>
                    <li><a href="register.php"><i class="bi bi-person-plus"></i> Register Coordinator</a></li>
                    <li><a href="admin_inbox.php"><i class="bi bi-envelope-paper"></i> Sent Announcements</a></li>
                    <li><a href="admin_reports.php"><i class="bi bi-bar-chart"></i> Reports</a></li>
                    <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li> 
                <?php elseif ($_SESSION['role'] === 'user'): ?>
                    <li><a href="user_panel.php"><i class="bi bi-person"></i> Dashboard</a></li>
                    <li><a href="user_inbox.php"><i class="bi bi-inbox"></i> Inbox</a></li>
                    <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li> 
                <?php endif; ?>
            </ul> 
        </nav>

        <main class="dashboard-content">
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger"><?php echo sanitize($error_message); ?></div>
            <?php endif; ?>

            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <?php foreach ($breadcrumbs as $name => $link): ?>
                        <?php if ($link === end($breadcrumbs)): ?>
                            <li class="breadcrumb-item active" aria-current="page"><?php echo sanitize($name); ?></li>
                        <?php else: ?>
                            <li class="breadcrumb-item"><a href="<?php echo $link; ?>"><?php echo sanitize($name); ?></a></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-start mb-4">
                <div>
                    <h1><?php echo sanitize($section_name); ?></h1>
                    <p class="mb-1"><strong>Program:</strong> <?php echo sanitize($program_name); ?></p>
                    <p><strong>Department:</strong> <?php echo sanitize($dept_name); ?></p>
                </div>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <a href="export_documents.php?department=<?php echo $dept_id; ?>&program=<?php echo $program_id; ?>&section=<?php echo $section_id; ?>" class="btn btn-success">
                        <i class="bi bi-download"></i> Export to Excel
                    </a>
                <?php endif; ?>
            </div>

            <div class="table-responsive">
                <table class="table table-striped table-bordered table-modern table-compact documents-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Certificate</th>
                            <th>DTR</th>
                            <th>Performance</th>
                            <th>Narrative</th>
                            <th>Journal</th>
                            <th>Company</th>
                            <th>Evaluation</th>
                            <?php if ($_SESSION['role'] === 'admin'): ?>
                                <th>Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $index => $student): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo sanitize($student['student_id']); ?></td>
                                <td><?php echo sanitize($student['student_name']); ?></td>
                                <td><span class="status-pill <?php echo getStatusClass($student['certificate_status']); ?>"><?php echo sanitize($student['certificate_status']); ?></span></td>
                                <td><span class="status-pill <?php echo getStatusClass($student['dtr_status']); ?>"><?php echo sanitize($student['dtr_status']); ?></span></td>
                                <td><span class="status-pill <?php echo getStatusClass($student['performance_status']); ?>"><?php echo sanitize($student['performance_status']); ?></span></td>
                                <td><span class="status-pill <?php echo getStatusClass($student['narrative_status']); ?>"><?php echo sanitize($student['narrative_status']); ?></span></td>
                                <td><span class="status-pill <?php echo getStatusClass($student['journal_status']); ?>"><?php echo sanitize($student['journal_status']); ?></span></td>
                                <td><span class="status-pill <?php echo getStatusClass($student['company_status']); ?>"><?php echo sanitize($student['company_status']); ?></span></td>
                                <td><span class="status-pill <?php echo getStatusClass($student['evaluation_status']); ?>"><?php echo sanitize($student['evaluation_status']); ?></span></td>
                                <?php if ($_SESSION['role'] === 'admin'): ?>
                                    <td>
                                        <a href="view_documents.php?student_id=<?php echo $student['id']; ?>" class="btn btn-sm btn-view-doc" title="View Documents">
                                            <i class="bi bi-file-earmark-text"></i> View
                                        </a>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($students)): ?>
                            <tr>
                                <td colspan="<?php echo ($_SESSION['role'] === 'admin') ? '11' : '10'; ?>" class="text-center">
                                    No students found in this section.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    </body>
    </html>
    <?php
    $conn->close();
    exit;
}

// Fallback: redirect to documents.php root
$conn->close();
header('Location: documents.php');
exit;