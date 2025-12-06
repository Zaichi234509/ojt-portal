<?php
session_start();

if (!isset($_SESSION['username'])) {
    header('Location: login.php?error=' . urlencode("Please log in to access the documents."));
    exit;
}

// Only allow coordinators to access this page
if ($_SESSION['role'] !== 'coordinator') {
    header('Location: login.php?error=' . urlencode("Unauthorized access. Coordinator role required."));
    exit;
}

// Database configuration
$host = 'localhost';
$dbname = 'ojt';
$dbuser = 'root';
$dbpass = '';

// Function to get status class
function getStatusClass($status) {
    if (strpos($status, 'Approved') !== false) return 'status-approved';
    if (strpos($status, 'Pending') !== false) return 'status-pending';
    if (strpos($status, 'Rejected') !== false) return 'status-rejected';
    return 'status-not-submitted';
}

// Function to display status
function displayStatus($status) {
    return $status ? $status : 'Not Submitted';
}

try {
    $conn = new mysqli($host, $dbuser, $dbpass, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Database connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");

    // Get coordinator's department
    $coordinator_id = $_SESSION['user_id'] ?? null;
    $department_id = null;
    $department_name = '';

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
    }

    if (!$department_id) {
        die("Error: No department assigned to this coordinator.");
    }

    // Get parameters from URL
    $program_id = isset($_GET['program']) ? intval($_GET['program']) : null;
    $section_id = isset($_GET['section']) ? intval($_GET['section']) : null;

    // Initialize breadcrumbs
    $breadcrumbs = ['Documents' => 'coordinator_documents.php'];

    // --- Level 1: Show all programs in coordinator's department ---
    if (!$program_id && !$section_id) {
        try {
            $breadcrumbs[$department_name] = "coordinator_documents.php";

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
            header('Location: coordinator_documents.php');
            exit;
        }
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8" />
            <meta name="viewport" content="width=device-width, initial-scale=1" />
            <title>Documents - <?php echo htmlspecialchars($department_name); ?></title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" />
            <link rel="stylesheet" href="../css/dash.css" />
        </head>
        <body>
        <header class="header">
            <a href="coordinator_panel.php" class="header-logo-link">
                <img src="../image/PLSP.png" alt="Logo" class="header-logo" />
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
                    <li><a href="coordinator_monitor.php"><i class="bi bi-clipboard-data"></i> Monitor</a></li>
                    <li><a href="coordinator_documents.php" class="active"><i class="bi bi-folder"></i> Documents</a></li>
                    <li><a href="coordinator_managesection.php"><i class="bi bi-people"></i> Manage Section</a></li>
                    <li><a href="coordinator_partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
                    <li><a href="coordinator_company_approvals.php"><i class="bi bi-building-check"></i> Company Approvals</a></li>
                    <li><a href="coordinator_evaluation.php"><i class="bi bi-star"></i> Evaluation</a></li>
                    <li><a href="register_adviser.php"><i class="bi bi-person-plus"></i> Register Adviser</a></li>
                    <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
                </ul>
            </nav>

            <main class="dashboard-content">
                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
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
                        <p>Select a program to view and manage student documents.</p>
                    </div>
                </header>

                <div class="folder-grid">
                    <?php foreach ($programs as $program): ?>
                        <a href="coordinator_documents.php?program=<?php echo $program['id']; ?>" class="folder">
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

            $breadcrumbs[$department_name] = "coordinator_documents.php";
            $breadcrumbs[$program_name] = "coordinator_documents.php?program=$program_id";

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
            header("Location: coordinator_documents.php");
            exit;
        }
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8" />
            <meta name="viewport" content="width=device-width, initial-scale=1" />
            <title>Documents - <?php echo htmlspecialchars($program_name); ?></title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" />
            <link rel="stylesheet" href="../css/dash.css" />
        </head>
        <body>
        <header class="header">
            <a href="coordinator_panel.php" class="header-logo-link">
                <img src="../image/PLSP.png" alt="Logo" class="header-logo" />
            </a>
            <div class="search-bar">
                <i class="bi bi-search"></i>
                <input type="text" id="headerSearch" placeholder="Search sections..." onkeyup="filterContent(this.value)">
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
                    <li><a href="coordinator_monitor.php"><i class="bi bi-clipboard-data"></i> Monitor</a></li>
                    <li><a href="coordinator_documents.php" class="active"><i class="bi bi-folder"></i> Documents</a></li>
                    <li><a href="coordinator_managesection.php"><i class="bi bi-people"></i> Manage Section</a></li>
                    <li><a href="coordinator_partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
                    <li><a href="coordinator_company_approvals.php"><i class="bi bi-building-check"></i> Company Approvals</a></li>
                    <li><a href="coordinator_evaluation.php"><i class="bi bi-star"></i> Evaluation</a></li>
                    <li><a href="register_adviser.php"><i class="bi bi-person-plus"></i> Register Adviser</a></li>
                    <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
                </ul>
            </nav>

            <main class="dashboard-content">
                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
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
                        <p>Select a section to view and manage student documents.</p>
                    </div>
                </header>

                <div class="folder-grid">
                    <?php foreach ($sections as $section): ?>
                        <a href="coordinator_documents.php?program=<?php echo $program_id; ?>&section=<?php echo $section['id']; ?>" class="folder">
                            <i class="bi bi-people-fill"></i>
                            <span><?php echo htmlspecialchars($section['name']); ?></span>
                            <span class="count"><?php echo $section['student_count']; ?> student(s)</span>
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

    // --- Level 3: Show students in a section with document status ---
    if ($program_id && $section_id) {
        try {
            // Get program and section info
            $sql = "SELECT p.name AS program_name, s.name AS section_name 
                    FROM programs p 
                    JOIN sections s ON p.id = s.program_id 
                    WHERE p.id = ? AND s.id = ? AND p.department_id = ?";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('iii', $program_id, $section_id, $department_id);
            $stmt->execute();
            $stmt->bind_result($program_name, $section_name);
            if (!$stmt->fetch()) {
                throw new Exception("Section not found in your department");
            }
            $stmt->close();

            $breadcrumbs[$department_name] = "coordinator_documents.php";
            $breadcrumbs[$program_name] = "coordinator_documents.php?program=$program_id";
            $breadcrumbs[$section_name] = "coordinator_documents.php?program=$program_id&section=$section_id";

            // Define required document types (matching student portal)
            $required_docs = [
                'Registration' => 'Registration Form',
                'Monitoring' => 'Monitoring Sheet',
                'Recommendation' => 'Recommendation Letter',
                'Acceptance' => 'Acceptance Letter',
                'Training Plan' => 'Training Plan',
                'Viewer' => 'Document Viewer',
                'MCA' => 'MCA Form',
                'Evaluation' => 'Company Evaluation'
            ];

            // Get students in this section with ALL information
            $sql = "SELECT 
                s.id, 
                s.student_id, 
                s.password_hash,
                s.is_registered,
                s.password_reset_token,
                s.token_expiry,
                s.name, 
                s.email, 
                s.section_id,
                s.department_id,
                s.program_id,
                s.gender, 
                s.company,
                s.hours_completed, 
                s.total_hours,
                s.created_at
            FROM students s 
            WHERE s.section_id = ? 
            ORDER BY s.name";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('i', $section_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $students = [];
            while ($row = $result->fetch_assoc()) {
                $student_db_id = $row['id'];
                
                // Get all documents for this student with complete information
                $doc_sql = "SELECT 
                    id,
                    document_type, 
                    status, 
                    file_path, 
                    date_submitted, 
                    remarks,
                    created_at,
                    updated_at
                FROM student_documents 
                WHERE student_id = ?
                ORDER BY document_type";
                $doc_stmt = $conn->prepare($doc_sql);
                $doc_stmt->bind_param('i', $student_db_id);
                $doc_stmt->execute();
                $doc_result = $doc_stmt->get_result();
                
                $documents = [];
                while ($doc = $doc_result->fetch_assoc()) {
                    $documents[$doc['document_type']] = $doc;
                }
                $doc_stmt->close();
                
                $row['documents'] = $documents;
                $students[] = $row;
            }
            $stmt->close();

        } catch (Exception $e) {
            $error_message = $e->getMessage();
            $conn->close();
            header("Location: coordinator_documents.php?program=$program_id");
            exit;
        }
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8" />
            <meta name="viewport" content="width=device-width, initial-scale=1" />
            <title>Documents - <?php echo htmlspecialchars($section_name); ?></title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" />
            <link rel="stylesheet" href="../css/dash.css" />
        </head>
        <body>
        <header class="header">
            <a href="coordinator_panel.php" class="header-logo-link">
                <img src="../image/PLSP.png" alt="Logo" class="header-logo" />
            </a>
            <div class="search-bar">
                <i class="bi bi-search"></i>
                <input type="text" id="headerSearch" placeholder="Search students..." onkeyup="filterDocuments(this.value)">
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
                    <li><a href="coordinator_monitor.php"><i class="bi bi-clipboard-data"></i> Monitor</a></li>
                    <li><a href="coordinator_documents.php" class="active"><i class="bi bi-folder"></i> Documents</a></li>
                    <li><a href="coordinator_managesection.php"><i class="bi bi-people"></i> Manage Section</a></li>
                    <li><a href="coordinator_partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
                    <li><a href="coordinator_company_approvals.php"><i class="bi bi-building-check"></i> Company Approvals</a></li>
                    <li><a href="coordinator_evaluation.php"><i class="bi bi-star"></i> Evaluation</a></li>
                    <li><a href="register_adviser.php"><i class="bi bi-person-plus"></i> Register Adviser</a></li>
                    <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
                </ul>
            </nav>

            <main class="dashboard-content">
                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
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
                    <div>
                        <h1><?php echo htmlspecialchars($section_name); ?> – Student Documents</h1>
                        <p class="mb-1"><i class="bi bi-book me-2"></i><strong>Program:</strong> <?php echo htmlspecialchars($program_name); ?></p>
                        <p class="mb-0"><i class="bi bi-building me-2"></i><strong>Department:</strong> <?php echo htmlspecialchars($department_name); ?></p>
                    </div>
                </header>

                <div class="card card-glass mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="mb-0"><i class="bi bi-file-earmark-text me-2"></i>Document Status</h3>
                        <span class="badge badge-primary"><?php echo count($students); ?> student(s)</span>
                    </div>
                    <div class="card-body table-wrapper table-responsive">
                        <?php if (empty($students)): ?>
                            <div class="text-center text-muted py-4">
                                <i class="bi bi-folder-x mb-2" style="font-size: 2rem;"></i>
                                <p class="mb-0">No students found in this section.</p>
                            </div>
                        <?php else: ?>
                            <table class="table table-striped table-bordered table-modern table-compact align-middle">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Student ID</th>
                                        <th>Name</th>
                                        <?php foreach ($required_docs as $doc_name): ?>
                                            <th><?php echo htmlspecialchars($doc_name); ?></th>
                                        <?php endforeach; ?>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($students as $index => $student): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                        <td><?php echo htmlspecialchars($student['name']); ?></td>
                                        <?php foreach ($required_docs as $doc_type => $doc_name): ?>
                                            <?php 
                                            $doc = isset($student['documents'][$doc_type]) ? $student['documents'][$doc_type] : null;
                                            $status = $doc ? $doc['status'] : 'Missing';
                                            
                                            // Determine badge class and icon
                                            $badgeClass = 'badge ';
                                            $iconClass = '';
                                            if ($status === 'Approved') {
                                                $badgeClass .= 'badge-success';
                                                $iconClass = 'bi-check-circle';
                                            } elseif ($status === 'Pending') {
                                                $badgeClass .= 'badge-warning text-dark';
                                                $iconClass = 'bi-hourglass-split';
                                            } elseif ($status === 'Rejected') {
                                                $badgeClass .= 'badge-danger';
                                                $iconClass = 'bi-x-circle';
                                            } else {
                                                $badgeClass .= 'badge-secondary';
                                                $iconClass = 'bi-exclamation-circle';
                                                $status = 'Missing';
                                            }
                                            ?>
                                            <td title="<?php echo $doc ? 'Submitted: ' . date('M d, Y', strtotime($doc['date_submitted'])) : 'Not submitted'; ?>">
                                                <?php if ($doc && $doc['file_path']): ?>
                                                    <a href="../../uploads/student_documents/<?php echo htmlspecialchars($doc['file_path']); ?>" 
                                                       target="_blank" 
                                                       class="<?php echo $badgeClass; ?> text-decoration-none"
                                                       title="View file">
                                                        <i class="<?php echo $iconClass; ?> me-1"></i><?php echo htmlspecialchars($status); ?>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="<?php echo $badgeClass; ?>">
                                                        <i class="<?php echo $iconClass; ?> me-1"></i><?php echo htmlspecialchars($status); ?>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>
                                        <td>
                                            <a href="view_student_documents.php?student_id=<?php echo $student['id']; ?>&section_id=<?php echo $section_id; ?>&program_id=<?php echo $program_id; ?>" 
                                               class="btn btn-sm btn-primary" 
                                               title="View & Manage Documents">
                                                <i class="bi bi-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
            </main>
        </div>
        <script>
        function filterDocuments(query) {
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

// Fallback: redirect to documents root
$conn->close();
header('Location: coordinator_documents.php');
exit;
?>