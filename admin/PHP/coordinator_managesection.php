<?php
session_start();

if (!isset($_SESSION['username'])) {
    header('Location: login.php?error=' . urlencode("Please log in to access the section management."));
    exit;
}

// Only allow coordinators to access this page
if ($_SESSION['role'] !== 'coordinator') {
    header('Location: login.php?error=' . urlencode("Unauthorized access. Coordinator role required."));
    exit;
}

// Database configuration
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

// Handle Excel import
$import_success = false;
$import_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['excel_file'])) {
    require_once __DIR__ . '/vendor/autoload.php'; // Require PhpSpreadsheet
    
    $file = $_FILES['excel_file']['tmp_name'];
    
    try {
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
        $worksheet = $spreadsheet->getActiveSheet();
        $rows = $worksheet->toArray();
        
        // Remove header row
        array_shift($rows);
        
        // Start transaction
        $conn->begin_transaction();
        
        // Create or reuse section (prevent duplicate records, but allow import into an existing empty section)
        $section_name = $_POST['section_name'] ?? 'New Section';
        $program_id = $_POST['program_id'] ?? null;

        // Check for existing section with same name in this program & department
        $check_section = $conn->prepare("SELECT id FROM sections WHERE name = ? AND department_id = ? AND program_id = ? LIMIT 1");
        $check_section->bind_param("sii", $section_name, $department_id, $program_id);
        $check_section->execute();
        $existing = $check_section->get_result();
        $check_section->close();

        $section_id = null;

        if ($existing && $existing->num_rows > 0) {
            // Section exists – check if it already has students
            $row = $existing->fetch_assoc();
            $existing_section_id = (int)$row['id'];

            $check_students = $conn->prepare("SELECT COUNT(*) AS cnt FROM students WHERE section_id = ?");
            $check_students->bind_param("i", $existing_section_id);
            $check_students->execute();
            $res_students = $check_students->get_result();
            $student_cnt = 0;
            if ($res_students && $srow = $res_students->fetch_assoc()) {
                $student_cnt = (int)$srow['cnt'];
            }
            $check_students->close();

            if ($student_cnt > 0) {
                // Section already has students – abort import to avoid duplication
                $conn->rollback();
                $import_success = false;
                $import_message = "Section '$section_name' already exists for the selected program and has students. Please use a different section name.";
            } else {
                // Reuse existing empty section
                $section_id = $existing_section_id;
            }
        } else {
            // Create new section
            $stmt = $conn->prepare("INSERT INTO sections (name, department_id, program_id) VALUES (?, ?, ?)");
            $stmt->bind_param("sii", $section_name, $department_id, $program_id);
            $stmt->execute();
            $section_id = $conn->insert_id;
            $stmt->close();
        }

        // Only proceed with student import if we have a valid section_id
        if ($section_id !== null) {
        
            // Prepare student insert statement
            // Auto-assign department_id (from coordinator) and program_id (selected in form)
            $stmt = $conn->prepare("INSERT INTO students (student_id, name, email, section_id, gender, hours_completed, total_hours, department_id, program_id) VALUES (?, ?, ?, ?, ?, 0, 400, ?, ?)");
        
            $imported_count = 0;
            $skipped_count = 0;
            foreach ($rows as $row) {
                if (count($row) >= 3) {
                    $student_id = trim($row[0] ?? '');
                    $email = trim($row[1] ?? '');
                    $name = trim($row[2] ?? '');
                
                    // Skip empty rows
                    if (empty($student_id) || empty($name)) {
                        continue;
                    }
                
                    // Default to Male if not specified
                    $gender = 'Male';
                
                    // Check if student_id already exists
                    $check_stmt = $conn->prepare("SELECT id FROM students WHERE student_id = ?");
                    $check_stmt->bind_param("s", $student_id);
                    $check_stmt->execute();
                    if ($check_stmt->get_result()->num_rows > 0) {
                        $skipped_count++;
                        $check_stmt->close();
                        continue;
                    }
                    $check_stmt->close();
                
                    // Insert student (link to section, department, and program)
                    $stmt->bind_param("sssissi", $student_id, $name, $email, $section_id, $gender, $department_id, $program_id);
                    $stmt->execute();
                    $imported_count++;
                }
            }
        
            $stmt->close();
            $conn->commit();
        
            $import_success = true;
            $import_message = "Successfully imported $imported_count students into section '$section_name'";
            if ($skipped_count > 0) {
                $import_message .= " ($skipped_count duplicate student IDs skipped)";
            }
        }
    } catch (Exception $e) {
        $conn->rollback();
        $import_success = false;
        $import_message = "Error importing file: " . $e->getMessage();
    }
}

// Get programs in the coordinator's department
$programs = [];
$stmt = $conn->prepare("SELECT id, name FROM programs WHERE department_id = ?");
$stmt->bind_param("i", $department_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $programs[] = $row;
}
$stmt->close();

// Get existing sections with adviser info
$sections = [];
$stmt = $conn->prepare("
    SELECT s.id, s.name, s.program_id, p.name AS program_name,
           COUNT(st.id) AS student_count,
           sa.adviser_id, a.name AS adviser_name
    FROM sections s
    LEFT JOIN programs p ON s.program_id = p.id
    LEFT JOIN students st ON s.id = st.section_id
    LEFT JOIN section_adviser sa ON s.id = sa.section_id
    LEFT JOIN advisers a ON sa.adviser_id = a.id
    WHERE s.department_id = ?
    GROUP BY s.id
    ORDER BY s.name
");
$stmt->bind_param("i", $department_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $sections[] = $row;
}
$stmt->close();

// Get advisers for this department for assignment dropdown
$advisers = [];
$stmt = $conn->prepare("SELECT id, name FROM advisers WHERE department_id = ? ORDER BY name");
$stmt->bind_param("i", $department_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $advisers[] = $row;
}
$stmt->close();

function sanitize($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo sanitize($department_name); ?> Section Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/dash.css">
    <style>
        .section-card {
            border-left: 4px solid var(--brand-green, #10b981);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .section-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.12);
        }
        .import-area {
            border: 2px dashed rgba(16, 185, 129, 0.4);
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            border-radius: 12px;
            background: rgba(16, 185, 129, 0.03);
            transition: all 0.3s ease;
        }
        .import-area:hover {
            border-color: var(--brand-green, #10b981);
            background: rgba(16, 185, 129, 0.08);
        }
        .import-area i { color: var(--brand-green, #10b981); }
    </style>
</head>
<body>
<header class="header">
    <a href="coordinator_panel.php" class="header-logo-link">
        <img src="../image/PLSP.png" alt="Logo" class="header-logo">
    </a>
    <div class="search-bar">
        <i class="bi bi-search"></i>
        <input type="text" id="headerSearch" placeholder="Search sections..." onkeyup="filterSections(this.value)">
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
            <li><a href="coordinator_documents.php"><i class="bi bi-folder"></i> Documents</a></li>
            <li><a href="coordinator_managesection.php" class="active"><i class="bi bi-people"></i> Manage Section</a></li>
            <li><a href="coordinator_partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
            <li><a href="coordinator_company_approvals.php"><i class="bi bi-building-check"></i> Company Approvals</a></li>
            <li><a href="coordinator_evaluation.php"><i class="bi bi-star"></i> Evaluation</a></li>
            <li><a href="register_adviser.php"><i class="bi bi-person-plus"></i> Register Adviser</a></li>
            <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
        </ul>
    </nav>

    <main class="dashboard-content">
        <header class="section-header">
            <div>
                <h1>Section Management</h1>
                <p>Import master lists and manage sections and advisers within <?php echo sanitize($department_name); ?>.</p>
            </div>
        </header>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo sanitize($_SESSION['success']); unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?php echo sanitize($_SESSION['error']); unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <?php if (!empty($import_message)): ?>
            <div class="alert alert-<?php echo $import_success ? 'success' : 'danger'; ?>">
                <?php echo sanitize($import_message); ?>
            </div>
        <?php endif; ?>
        
        <!-- Add New Section Form -->
        <div class="card card-glass mb-4">
            <div class="card-header">
                <h3><i class="bi bi-plus-circle me-2"></i>Add New Section</h3>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> <strong>Department:</strong> 
                    <strong><?php echo sanitize($department_name); ?></strong> | 
                    Students will be assigned to the section and program you select below.
                </div>
                <form method="post" enctype="multipart/form-data">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="section_name" class="form-label">Section Name</label>
                            <input type="text" class="form-control" id="section_name" name="section_name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="program_id" class="form-label">Program</label>
                            <select class="form-select" id="program_id" name="program_id" required>
                                <option value="">Select Program</option>
                                <?php foreach ($programs as $program): ?>
                                    <option value="<?php echo $program['id']; ?>"><?php echo sanitize($program['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label mb-0">Import Student Master List (Excel)</label>
                            <div>
                                <a href="download_sample_format.php" class="btn btn-sm btn-success me-2" target="_blank">
                                    <i class="bi bi-file-earmark-excel"></i> Download Excel Template
                                </a>
                                <a href="download_sample_csv.php" class="btn btn-sm btn-outline-success" target="_blank" title="Alternative CSV format">
                                    <i class="bi bi-filetype-csv"></i> CSV
                                </a>
                            </div>
                        </div>
                        <div class="import-area" id="importArea">
                            <i class="bi bi-file-earmark-excel" style="font-size: 3rem;"></i>
                            <p class="mt-2">Click to select or drag & drop Excel file</p>
                            <p class="text-muted small">Format: Student_id | Email | Student_name</p>
                            <p class="text-muted small"><strong>Need help?</strong> Download the sample format above</p>
                            <input type="file" id="excel_file" name="excel_file" accept=".xlsx,.xls,.csv" class="d-none" required>
                        </div>
                        <div id="fileName" class="text-muted small"></div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Create Section & Import Students
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Existing Sections -->
        <div class="card card-glass">
            <div class="card-header">
                <h3><i class="bi bi-collection me-2"></i>Existing Sections</h3>
            </div>
            <div class="card-body">
                <?php if (empty($sections)): ?>
                    <div class="alert alert-info">No sections found in your department.</div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($sections as $section): ?>
                            <div class="col-md-4">
                                <div class="card section-card h-100">
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo sanitize($section['name']); ?></h5>
                                        <p class="card-text mb-2">
                                            <strong>Program:</strong> <?php echo sanitize($section['program_name'] ?? 'N/A'); ?><br>
                                            <strong>Students:</strong> <?php echo $section['student_count']; ?><br>
                                            <strong>Adviser:</strong>
                                            <?php if (!empty($section['adviser_name'])): ?>
                                                <?php echo sanitize($section['adviser_name']); ?>
                                            <?php else: ?>
                                                <span class="text-danger">Not assigned</span>
                                            <?php endif; ?>
                                        </p>

                                        <form action="assign_section_adviser.php" method="POST" class="mb-2">
                                            <input type="hidden" name="program_id" value="<?php echo (int)$section['program_id']; ?>">
                                            <input type="hidden" name="section_id" value="<?php echo (int)$section['id']; ?>">
                                            <div class="mb-2">
                                                <label class="form-label mb-1"><strong>Assign Adviser</strong></label>
                                                <select name="adviser_id" class="form-select form-select-sm">
                                                    <option value="">-- Select adviser --</option>
                                                    <?php foreach ($advisers as $adv): ?>
                                                        <option value="<?php echo (int)$adv['id']; ?>" <?php echo (!empty($section['adviser_id']) && (int)$section['adviser_id'] === (int)$adv['id']) ? 'selected' : ''; ?>>
                                                            <?php echo sanitize($adv['name']); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <button type="submit" class="btn btn-sm btn-primary">Save Adviser</button>
                                        </form>

                                        <div class="d-grid">
                                            <a href="coordinator_monitor.php?program=<?php echo (int)$section['program_id']; ?>&section=<?php echo (int)$section['id']; ?>" class="btn btn-outline-primary btn-sm">
                                                <i class="bi bi-eye"></i> View Section
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<script>
    // Handle file selection display
    document.getElementById('importArea').addEventListener('click', function() {
        document.getElementById('excel_file').click();
    });
    
    document.getElementById('excel_file').addEventListener('change', function(e) {
        const fileName = e.target.files[0]?.name || 'No file selected';
        document.getElementById('fileName').textContent = `Selected file: ${fileName}`;
    });
    
    // Handle drag and drop
    const importArea = document.getElementById('importArea');
    
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        importArea.addEventListener(eventName, preventDefaults, false);
    });
    
    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }
    
    ['dragenter', 'dragover'].forEach(eventName => {
        importArea.addEventListener(eventName, highlight, false);
    });
    
    ['dragleave', 'drop'].forEach(eventName => {
        importArea.addEventListener(eventName, unhighlight, false);
    });
    
    function highlight() {
        importArea.classList.add('bg-light');
    }
    
    function unhighlight() {
        importArea.classList.remove('bg-light');
    }
    
    importArea.addEventListener('drop', handleDrop, false);
    
    function handleDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        document.getElementById('excel_file').files = files;
        document.getElementById('fileName').textContent = `Selected file: ${files[0].name}`;
    }
    
    // Search functionality for sections
    document.getElementById('search-sections').addEventListener('input', function() {
        filterSections(this.value);
    });
    
    function filterSections(query) {
        query = query.toLowerCase().trim();
        const cards = document.querySelectorAll('.section-card');
        
        cards.forEach(card => {
            const text = card.textContent.toLowerCase();
            if (query === '' || text.includes(query)) {
                card.closest('.col-md-4').style.display = '';
            } else {
                card.closest('.col-md-4').style.display = 'none';
            }
        });
    }
</script>
</body>
</html>