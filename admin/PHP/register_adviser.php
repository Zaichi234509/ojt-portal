<?php
session_start();
// Allow only admins and coordinators to access adviser registration
if (!isset($_SESSION['username']) || !in_array($_SESSION['role'], ['admin', 'coordinator'], true)) {
    header('Location: login.php');
    exit;
}

// Database connection
$host = 'localhost';
$dbname = 'OJT';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

// Get coordinator's department (if coordinator)
$department_id = null;
$department_name = '';
if ($_SESSION['role'] === 'coordinator' && isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT department_id FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $department_id = $row['department_id'];
    }
    $stmt->close();

    if ($department_id) {
        $stmt = $conn->prepare("SELECT name FROM departments WHERE id = ?");
        $stmt->bind_param("i", $department_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $department_name = $row['name'];
        }
        $stmt->close();
    }
}

// Fetch existing advisers
$advisers = [];
$sql = "SELECT a.id, a.name, a.email, d.name as department_name, a.created_at 
        FROM advisers a 
        LEFT JOIN departments d ON a.department_id = d.id";
if ($department_id) {
    $sql .= " WHERE a.department_id = ?";
    $stmt = $conn->prepare($sql . " ORDER BY a.name");
    $stmt->bind_param("i", $department_id);
} else {
    $stmt = $conn->prepare($sql . " ORDER BY a.name");
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $advisers[] = $row;
}
$stmt->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Register Adviser</title>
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
            <input type="text" id="headerSearch" placeholder="Search advisers..." onkeyup="filterAdvisers(this.value)">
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
                <li><a href="coordinator_managesection.php"><i class="bi bi-people"></i> Manage Section</a></li>
                <li><a href="coordinator_partnership.php"><i class="bi bi-building"></i> Partnership</a></li>
                <li><a href="coordinator_company_approvals.php"><i class="bi bi-building-check"></i> Company Approvals</a></li>
                <li><a href="coordinator_evaluation.php"><i class="bi bi-star"></i> Evaluation</a></li>
                <li><a href="register_adviser.php" class="active"><i class="bi bi-person-plus"></i> Register Adviser</a></li>
                <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
            </ul>
        </nav>

        <main class="dashboard-content">
            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($_GET['error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <?php if (isset($_GET['msg'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($_GET['msg']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <header class="section-header mb-4">
                <div>
                    <h1>Register Advisers</h1>
                    <p>Manage adviser accounts for your department: create new advisers and update existing ones.</p>
                </div>
            </header>

            <!-- Registration Form Card -->
            <div class="card card-glass mb-4">
                <div class="card-header">
                    <h3 class="mb-0"><i class="bi bi-person-plus me-2"></i>Add New Adviser</h3>
                </div>
                <div class="card-body">
                    <form action="register_handler.php" method="post" autocomplete="off">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       placeholder="Enter adviser's full name" required autocomplete="name" />
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       placeholder="Enter adviser's email" required autocomplete="email" />
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" 
                                       placeholder="Create a password" required autocomplete="new-password" />
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="confirm_password" class="form-label">Confirm Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                       placeholder="Confirm password" required autocomplete="new-password" />
                            </div>
                        </div>
                        <!-- Hidden fields for adviser role -->
                        <input type="hidden" name="role" value="user" />
                        <input type="hidden" name="is_adviser" value="1" />
                        <?php if ($department_id): ?>
                            <input type="hidden" name="department_id" value="<?php echo $department_id; ?>" />
                        <?php endif; ?>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-person-plus me-2"></i>Register Adviser
                            </button>
                            <button type="reset" class="btn btn-outline-secondary">
                                <i class="bi bi-x-circle me-2"></i>Clear Form
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Advisers List Card -->
            <div class="card card-glass">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="mb-0"><i class="bi bi-people me-2"></i>Registered Advisers</h3>
                    <span class="badge badge-primary"><?php echo count($advisers); ?> adviser(s)</span>
                </div>
                <div class="card-body table-wrapper">
                    <?php if (empty($advisers)): ?>
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-person-x mb-2" style="font-size: 2rem;"></i>
                            <p class="mb-0">No advisers registered yet.</p>
                        </div>
                    <?php else: ?>
                        <table class="table table-striped table-bordered table-modern table-compact align-middle advisers-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Department</th>
                                    <th>Registered</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($advisers as $index => $adviser): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td><?php echo htmlspecialchars($adviser['name']); ?></td>
                                        <td><?php echo htmlspecialchars($adviser['email']); ?></td>
                                        <td>
                                            <?php if (!empty($adviser['department_name'])): ?>
                                                <span class="badge badge-primary"><?php echo htmlspecialchars($adviser['department_name']); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php echo !empty($adviser['created_at']) ? date('M d, Y', strtotime($adviser['created_at'])) : '—'; ?>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <a href="edit_adviser.php?id=<?php echo $adviser['id']; ?>" 
                                                   class="btn btn-sm btn-primary" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="delete_adviser.php?id=<?php echo $adviser['id']; ?>" 
                                                   class="btn btn-sm btn-danger" title="Delete"
                                                   onclick="return confirm('Are you sure you want to delete this adviser?');">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function filterAdvisers(query) {
            query = query.toLowerCase().trim();
            const rows = document.querySelectorAll('.advisers-table tbody tr');
            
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
<?php $conn->close(); ?>
