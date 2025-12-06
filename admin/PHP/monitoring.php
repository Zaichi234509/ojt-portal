<?php
session_start();

// Allow admins, regular users, and advisers to view monitoring
if (!isset($_SESSION['username']) || !in_array($_SESSION['role'], ['admin', 'user', 'adviser'])) {
    header('Location: login.php');
    exit;
}

$dbHost = 'localhost';
$dbName = 'ojt';
$dbUser = 'root';
$dbPass = '';

$conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

// Initialize breadcrumbs
$breadcrumbs = ['Monitoring' => 'monitoring.php'];

// Function to escape output
function escape($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// Get parameters from URL
$deptId = isset($_GET['dept']) ? intval($_GET['dept']) : null;
$programId = isset($_GET['program']) ? intval($_GET['program']) : null;
$sectionId = isset($_GET['section']) ? intval($_GET['section']) : null;

// --- Level 1: Show all departments ---
if (!$deptId && !$programId && !$sectionId) {
    $res = $conn->query("SELECT id, name FROM departments ORDER BY name");
    $departments = [];
    while ($row = $res->fetch_assoc()) {
        $departments[] = $row;
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <title>Monitoring - Departments</title>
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
                    <li><a href="documents.php"><i class="bi bi-folder"></i> Documents</a></li> 
                    <li><a href="monitoring.php" class="active"><i class="bi bi-clipboard-data"></i> Monitoring</a></li> 
                    <li><a href="partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
                    <li><a href="manage.php"><i class="bi bi-diagram-3"></i> Departments</a></li>
                    <li><a href="register.php"><i class="bi bi-person-plus"></i> Register Coordinator</a></li>
                    <li><a href="admin_inbox.php"><i class="bi bi-envelope-paper"></i> Sent Announcements</a></li>
                    <li><a href="admin_reports.php"><i class="bi bi-bar-chart"></i> Reports</a></li>
                    <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li> 
                <?php elseif ($_SESSION['role'] === 'user'): ?>
                    <li><a href="user_panel.php"><i class="bi bi-person"></i> Dashboard</a></li>
                    <li><a href="documents.php"><i class="bi bi-folder"></i> Documents</a></li> 
                    <li><a href="monitoring.php" class="active"><i class="bi bi-clipboard-data"></i> Monitoring</a></li> 
                    <li><a href="partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
                    <li><a href="manage.php"><i class="bi bi-diagram-3"></i> Departments</a></li>
                    <li><a href="user_inbox.php"><i class="bi bi-inbox"></i> Inbox</a></li>
                    <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li> 
                <?php endif; ?>
            </ul> 
        </nav>

        <main class="dashboard-content">
            <header class="section-header mb-4">
                <div>
                    <h1>Departments</h1>
                    <p>Select a department to view student progress.</p>
                </div>
            </header>

            <div class="folder-grid">
                <?php foreach ($departments as $dept): 
                    // Count programs in department
                    $countStmt = $conn->prepare("SELECT COUNT(*) FROM programs WHERE department_id = ?");
                    $countStmt->bind_param('i', $dept['id']);
                    $countStmt->execute();
                    $countStmt->bind_result($programCount);
                    $countStmt->fetch();
                    $countStmt->close();
                ?>
                    <a class="folder" href="monitoring.php?dept=<?php echo $dept['id']; ?>">
                        <i class="bi bi-building"></i>
                        <span><?php echo escape($dept['name']); ?></span>
                        <span class="count"><?php echo $programCount; ?> program(s)</span>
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
if ($deptId && !$programId && !$sectionId) {
    // Get department name
    $stmt = $conn->prepare("SELECT name FROM departments WHERE id = ?");
    $stmt->bind_param('i', $deptId);
    $stmt->execute();
    $stmt->bind_result($deptName);
    if (!$stmt->fetch()) {
        $stmt->close();
        $conn->close();
        header('Location: monitoring.php');
        exit;
    }
    $stmt->close();

    $breadcrumbs[$deptName] = "monitoring.php?dept=$deptId";

    // Get programs in this department
    $stmt = $conn->prepare("SELECT id, name FROM programs WHERE department_id = ? ORDER BY name");
    $stmt->bind_param('i', $deptId);
    $stmt->execute();
    $res = $stmt->get_result();
    $programs = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <title>Monitoring - Programs in <?php echo escape($deptName); ?></title>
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
                    <li><a href="documents.php"><i class="bi bi-folder"></i> Documents</a></li> 
                    <li><a href="monitoring.php" class="active"><i class="bi bi-clipboard-data"></i> Monitoring</a></li> 
                    <li><a href="partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
                    <li><a href="manage.php"><i class="bi bi-diagram-3"></i> Departments</a></li>
                    <li><a href="register.php"><i class="bi bi-person-plus"></i> Register Coordinator</a></li>
                    <li><a href="admin_inbox.php"><i class="bi bi-envelope-paper"></i> Sent Announcements</a></li>
                    <li><a href="admin_reports.php"><i class="bi bi-bar-chart"></i> Reports</a></li>
                    <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li> 
                <?php elseif ($_SESSION['role'] === 'user'): ?>
                    <li><a href="user_panel.php"><i class="bi bi-person"></i> Dashboard</a></li>
                    <li><a href="documents.php"><i class="bi bi-folder"></i> Documents</a></li> 
                    <li><a href="monitoring.php" class="active"><i class="bi bi-clipboard-data"></i> Monitoring</a></li> 
                    <li><a href="partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
                    <li><a href="manage.php"><i class="bi bi-diagram-3"></i> Departments</a></li>
                    <li><a href="user_inbox.php"><i class="bi bi-inbox"></i> Inbox</a></li>
                    <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li> 
                <?php endif; ?>
            </ul> 
        </nav>

        <main class="dashboard-content">
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <?php 
                    $lastKey = array_key_last($breadcrumbs);
                    foreach($breadcrumbs as $name => $link): 
                    ?>
                        <?php if ($name === $lastKey): ?>
                            <li class="breadcrumb-item active" aria-current="page"><?php echo escape($name); ?></li>
                        <?php else: ?>
                            <li class="breadcrumb-item"><a href="<?php echo $link; ?>"><?php echo escape($name); ?></a></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ol>
            </nav>

            <header class="section-header mb-4">
                <div>
                    <h1>Programs in <?php echo escape($deptName); ?></h1>
                    <p>Select a program to view its sections.</p>
                </div>
            </header>

            <div class="folder-grid">
                <?php foreach ($programs as $prog): 
                    // Count sections in program
                    $countStmt = $conn->prepare("SELECT COUNT(*) FROM sections WHERE program_id = ?");
                    $countStmt->bind_param('i', $prog['id']);
                    $countStmt->execute();
                    $countStmt->bind_result($sectionCount);
                    $countStmt->fetch();
                    $countStmt->close();
                ?>
                    <a class="folder" href="monitoring.php?dept=<?php echo $deptId; ?>&program=<?php echo $prog['id']; ?>">
                        <i class="bi bi-collection"></i>
                        <span><?php echo escape($prog['name']); ?></span>
                        <span class="count"><?php echo $sectionCount; ?> section(s)</span>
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
if ($deptId && $programId && !$sectionId) {
    // Get department name
    $stmt = $conn->prepare("SELECT name FROM departments WHERE id = ?");
    $stmt->bind_param('i', $deptId);
    $stmt->execute();
    $stmt->bind_result($deptName);
    if (!$stmt->fetch()) {
        $stmt->close();
        $conn->close();
        header('Location: monitoring.php');
        exit;
    }
    $stmt->close();

    // Get program name
    $stmt = $conn->prepare("SELECT name FROM programs WHERE id = ? AND department_id = ?");
    $stmt->bind_param('ii', $programId, $deptId);
    $stmt->execute();
    $stmt->bind_result($programName);
    if (!$stmt->fetch()) {
        $stmt->close();
        $conn->close();
        header('Location: monitoring.php?dept=' . $deptId);
        exit;
    }
    $stmt->close();

    $breadcrumbs[$deptName] = "monitoring.php?dept=$deptId";
    $breadcrumbs[$programName] = "monitoring.php?dept=$deptId&program=$programId";

    // Get sections in this program
    $stmt = $conn->prepare("SELECT id, name FROM sections WHERE program_id = ? ORDER BY name");
    $stmt->bind_param('i', $programId);
    $stmt->execute();
    $res = $stmt->get_result();
    $sections = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <title>Monitoring - Sections in <?php echo escape($programName); ?></title>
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
                    <li><a href="documents.php"><i class="bi bi-folder"></i> Documents</a></li> 
                    <li><a href="monitoring.php" class="active"><i class="bi bi-clipboard-data"></i> Monitoring</a></li> 
                    <li><a href="partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
                    <li><a href="manage.php"><i class="bi bi-diagram-3"></i> Departments</a></li>
                    <li><a href="register.php"><i class="bi bi-person-plus"></i> Register Coordinator</a></li>
                    <li><a href="admin_inbox.php"><i class="bi bi-envelope-paper"></i> Sent Announcements</a></li>
                    <li><a href="admin_reports.php"><i class="bi bi-bar-chart"></i> Reports</a></li>
                    <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li> 
                <?php elseif ($_SESSION['role'] === 'user'): ?>
                    <li><a href="user_panel.php"><i class="bi bi-person"></i> Dashboard</a></li>
                    <li><a href="documents.php"><i class="bi bi-folder"></i> Documents</a></li> 
                    <li><a href="monitoring.php" class="active"><i class="bi bi-clipboard-data"></i> Monitoring</a></li> 
                    <li><a href="partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
                    <li><a href="manage.php"><i class="bi bi-diagram-3"></i> Departments</a></li>
                    <li><a href="user_inbox.php"><i class="bi bi-inbox"></i> Inbox</a></li>
                    <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li> 
                <?php endif; ?>
            </ul>  
        </nav>

        <main class="dashboard-content">
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <?php 
                    $lastKey = array_key_last($breadcrumbs);
                    foreach($breadcrumbs as $name => $link): 
                    ?>
                        <?php if ($name === $lastKey): ?>
                            <li class="breadcrumb-item active" aria-current="page"><?php echo escape($name); ?></li>
                        <?php else: ?>
                            <li class="breadcrumb-item"><a href="<?php echo $link; ?>"><?php echo escape($name); ?></a></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ol>
            </nav>

            <header class="section-header mb-4">
                <div>
                    <h1>Sections in <?php echo escape($programName); ?></h1>
                    <p>Select a section to view student progress.</p>
                </div>
            </header>

            <div class="folder-grid">
                <?php foreach ($sections as $section): 
                    // Count students in section
                    $countStmt = $conn->prepare("SELECT COUNT(*) FROM students WHERE section_id = ?");
                    $countStmt->bind_param('i', $section['id']);
                    $countStmt->execute();
                    $countStmt->bind_result($studentCount);
                    $countStmt->fetch();
                    $countStmt->close();
                ?>
                    <a class="folder" href="monitoring.php?dept=<?php echo $deptId; ?>&program=<?php echo $programId; ?>&section=<?php echo $section['id']; ?>">
                        <i class="bi bi-people-fill"></i>
                        <span><?php echo escape($section['name']); ?></span>
                        <span class="count"><?php echo $studentCount; ?> student(s)</span>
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

// --- Level 4: Show students in a section ---
if ($deptId && $programId && $sectionId) {
    // Get department name
    $stmt = $conn->prepare("SELECT name FROM departments WHERE id = ?");
    $stmt->bind_param('i', $deptId);
    $stmt->execute();
    $stmt->bind_result($deptName);
    if (!$stmt->fetch()) {
        $stmt->close();
        $conn->close();
        header('Location: monitoring.php');
        exit;
    }
    $stmt->close();

    // Get program name
    $stmt = $conn->prepare("SELECT name FROM programs WHERE id = ? AND department_id = ?");
    $stmt->bind_param('ii', $programId, $deptId);
    $stmt->execute();
    $stmt->bind_result($programName);
    if (!$stmt->fetch()) {
        $stmt->close();
        $conn->close();
        header('Location: monitoring.php?dept=' . $deptId);
        exit;
    }
    $stmt->close();

    // Get section name
    $stmt = $conn->prepare("SELECT name FROM sections WHERE id = ? AND program_id = ?");
    $stmt->bind_param('ii', $sectionId, $programId);
    $stmt->execute();
    $stmt->bind_result($sectionName);
    if (!$stmt->fetch()) {
        $stmt->close();
        $conn->close();
        header('Location: monitoring.php?dept=' . $deptId . '&program=' . $programId);
        exit;
    }
    $stmt->close();

    $breadcrumbs[$deptName] = "monitoring.php?dept=$deptId";
    $breadcrumbs[$programName] = "monitoring.php?dept=$deptId&program=$programId";
    $breadcrumbs[$sectionName] = "monitoring.php?dept=$deptId&program=$programId&section=$sectionId";

    // Get adviser assigned to this section
    $stmt = $conn->prepare("SELECT advisers.name FROM advisers 
                           JOIN section_adviser ON advisers.id = section_adviser.adviser_id 
                           WHERE section_adviser.section_id = ?");
    $stmt->bind_param('i', $sectionId);
    $stmt->execute();
    $res = $stmt->get_result();
    $adviserRow = $res->fetch_assoc();
    $adviserName = $adviserRow ? $adviserRow['name'] : 'No adviser assigned';
    $stmt->close();

    // Get students in this section
    $stmt = $conn->prepare("SELECT id, student_id, name, hours_completed, total_hours 
                           FROM students 
                           WHERE section_id = ? 
                           ORDER BY name");
    $stmt->bind_param('i', $sectionId);
    $stmt->execute();
    $res = $stmt->get_result();
    $students = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <title>Monitoring - <?php echo escape($sectionName); ?></title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" />
        <link rel="stylesheet" href="../css/dash.css" />
        <style>
            .progress { height: 20px; }
            .progress-bar { background-color: #28a745; }
            .progress-cell { min-width: 150px; }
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
                    <li><a href="documents.php"><i class="bi bi-folder"></i> Documents</a></li> 
                    <li><a href="monitoring.php" class="active"><i class="bi bi-clipboard-data"></i> Monitoring</a></li> 
                    <li><a href="partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
                    <li><a href="manage.php"><i class="bi bi-diagram-3"></i> Departments</a></li>
                    <li><a href="register.php"><i class="bi bi-person-plus"></i> Register Coordinator</a></li>
                    <li><a href="admin_inbox.php"><i class="bi bi-envelope-paper"></i> Sent Announcements</a></li>
                    <li><a href="admin_reports.php"><i class="bi bi-bar-chart"></i> Reports</a></li>
                    <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li> 
                <?php elseif ($_SESSION['role'] === 'user'): ?>
                    <li><a href="user_panel.php"><i class="bi bi-person"></i> Dashboard</a></li>
                    <li><a href="documents.php"><i class="bi bi-folder"></i> Documents</a></li> 
                    <li><a href="monitoring.php" class="active"><i class="bi bi-clipboard-data"></i> Monitoring</a></li> 
                    <li><a href="partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
                    <li><a href="manage.php"><i class="bi bi-diagram-3"></i> Departments</a></li>
                    <li><a href="user_inbox.php"><i class="bi bi-inbox"></i> Inbox</a></li>
                    <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li> 
                <?php endif; ?>
            </ul>  
        </nav>

        <main class="dashboard-content">
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <?php 
                    $lastKey = array_key_last($breadcrumbs);
                    foreach($breadcrumbs as $name => $link): 
                    ?>
                        <?php if ($name === $lastKey): ?>
                            <li class="breadcrumb-item active" aria-current="page"><?php echo escape($name); ?></li>
                        <?php else: ?>
                            <li class="breadcrumb-item"><a href="<?php echo $link; ?>"><?php echo escape($name); ?></a></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ol>
            </nav>

            <header class="section-header mb-4">
                <div>
                <h1><?php echo escape($sectionName); ?></h1>
                <p><strong>Department:</strong> <?php echo escape($deptName); ?></p>
                <p><strong>Program:</strong> <?php echo escape($programName); ?></p>
                <p><strong>Adviser:</strong> <?php echo escape($adviserName); ?></p>
            </div>
            </header>

            <h2 class="mb-3">Students</h2>
            <?php if (empty($students)): ?>
                <div class="alert alert-info">No students found in this section.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Student ID</th>
                                <th>Name</th>
                                <th>Hours Completed</th>
                                <th>Progress</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): 
                                $progress = ($student['total_hours'] > 0) ? 
                                    round(($student['hours_completed'] / $student['total_hours']) * 100) : 0;
                            ?>
                                <tr>
                                    <td><?php echo escape($student['student_id']); ?></td>
                                    <td><?php echo escape($student['name']); ?></td>
                                    <td><?php echo $student['hours_completed']; ?> / <?php echo $student['total_hours']; ?></td>
                                    <td class="progress-cell">
                                        <div class="progress">
                                            <div class="progress-bar" role="progressbar" 
                                                 style="width: <?php echo $progress; ?>%" 
                                                 aria-valuenow="<?php echo $progress; ?>" 
                                                 aria-valuemin="0" 
                                                 aria-valuemax="100">
                                                <?php echo $progress; ?>%
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </main>
    </div>
    </body>
    </html>
    <?php
    $conn->close();
    exit;
}

// Fallback: redirect to monitoring.php root
header('Location: monitoring.php');
exit;
?>