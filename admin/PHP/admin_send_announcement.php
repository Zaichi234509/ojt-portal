<?php
session_start();

// Database connection with error handling
$conn = new mysqli('localhost', 'root', '', 'ojt');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if user is logged in as admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin' || !isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get all departments
$departments = $conn->query("SELECT id, name FROM departments WHERE deleted_at IS NULL");
if (!$departments) {
    die("Error fetching departments: " . $conn->error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize inputs
    $title = $conn->real_escape_string($_POST['title']);
    $message = $conn->real_escape_string($_POST['message']);
    // department can be 0 for "All Departments"
    $department_id = isset($_POST['department']) ? (int)$_POST['department'] : 0;
    $sender_id = (int)$_SESSION['user_id'];

    // Handle optional file attachment (PDF only)
    $attachment_path = null;
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../uploads/announcements/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $originalName = basename($_FILES['attachment']['name']);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        // allow only PDF files
        if ($extension !== 'pdf') {
            $_SESSION['error'] = 'Only PDF files are allowed as attachments.';
            header('Location: admin_send_announcement.php');
            exit;
        }

        $safeName = preg_replace('/[^A-Za-z0-9_\.-]/', '_', pathinfo($originalName, PATHINFO_FILENAME));
        $newFileName = $safeName . '_' . time() . ($extension ? '.' . $extension : '');
        $targetPath = $uploadDir . $newFileName;

        if (move_uploaded_file($_FILES['attachment']['tmp_name'], $targetPath)) {
            // Store relative path for later download
            $attachment_path = 'uploads/announcements/' . $newFileName;
        }
    }

    // Insert announcement
    $stmt = $conn->prepare("INSERT INTO announcements (title, message, sender_id, attachment) VALUES (?, ?, ?, ?)");
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param('ssis', $title, $message, $sender_id, $attachment_path);
    if (!$stmt->execute()) {
        die("Execute failed: " . $stmt->error);
    }
    
    $announcement_id = $stmt->insert_id;

    // Get COORDINATOR users
    if ($department_id > 0) {
        // Only coordinators in the selected department
        $res = $conn->prepare("SELECT id FROM users WHERE department_id = ? AND role = 'coordinator'");
        if (!$res) {
            die("Prepare failed: " . $conn->error);
        }
        $res->bind_param('i', $department_id);
    } else {
        // All coordinators across all departments
        $res = $conn->prepare("SELECT id FROM users WHERE role = 'coordinator'");
        if (!$res) {
            die("Prepare failed: " . $conn->error);
        }
    }

    if (!$res->execute()) {
        die("Execute failed: " . $res->error);
    }
    $result = $res->get_result();

    // Insert recipients
    while ($row = $result->fetch_assoc()) {
        $stmt2 = $conn->prepare("INSERT INTO announcement_recipients (announcement_id, recipient_id) VALUES (?, ?)");
        if (!$stmt2) {
            die("Prepare failed: " . $conn->error);
        }
        
        $stmt2->bind_param('ii', $announcement_id, $row['id']);
        if (!$stmt2->execute()) {
            die("Execute failed: " . $stmt2->error);
        }
    }

    header('Location: admin_inbox.php');
    exit;
}
?>

<!-- Rest of your HTML remains the same -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Announcement</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
        }
        .header {
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px 30px;
            box-shadow: 0px 2px 5px rgba(0, 0, 0, 0.1);
        }
        .header-logo {
            height: 80px;
        }
        .search-bar input {
            width: 300px;
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        .header-icons a {
            font-size: 24px;
            color: #333;
            margin-left: 15px;
            text-decoration: none;
        }
        .header-icons a:hover {
            color: #28a745;
        }
        .main-container {
            display: flex;
            min-height: calc(100vh - 110px);
        }
        .sidebar {
            width: 250px;
            background: #0da80d;
            color: white;
            padding: 20px;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.2);
            border-radius: 15px;
            margin: 15px;
        }
        .sidebar ul {
            list-style: none;
            padding: 0;
        }
        .sidebar ul li {
            padding: 20px;
            text-align: center;
            font-size: 18px;
        }
        .sidebar ul li a {
            text-decoration: none;
            color: white;
            display: block;
            font-weight: bold;
        }
        .sidebar ul li:hover {
            background: #2c3e50;
            border-radius: 10px;
            cursor: pointer;
        }
        .content {
            flex-grow: 1;
            padding: 30px;
        }
    </style>
</head>
<body>

<!-- Header -->
<header class="header">
    <img src="../image/PLSP.png" alt="Logo" class="header-logo">
    <div class="search-bar">
        <input type="text" placeholder="Search...">
    </div>
    <div class="header-icons">
        <a href="#"><i class="bi bi-bell"></i></a>
        <a href="#"><i class="bi bi-person-circle"></i></a>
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
        <li><a href="partnership.php" class="active"><i class="bi bi-handshake"></i> Partnership</a></li>
        <li><a href="admin_inbox.php"><i class="bi bi-envelope-paper"></i> Sent Announcements</a></li>
        <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
      <?php elseif ($_SESSION['role'] === 'user'): ?>
        <li><a href="user_panel.php"><i class="bi bi-person"></i> Dashboard</a></li>
        <li><a href="documents.php"><i class="bi bi-folder"></i> Documents</a></li>
        <li><a href="monitoring.php"><i class="bi bi-clipboard-data"></i> Monitoring</a></li>
        <li><a href="partnership.php" class="active"><i class="bi bi-handshake"></i> Partnership</a></li>
        <li><a href="user_inbox.php"><i class="bi bi-inbox"></i> Inbox</a></li>
        <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
      <?php endif; ?>
    </ul>
  </nav>

    <!-- Content -->
    <div class="content">
        <h2>Send New Announcement</h2>
        <?php if (!empty($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['error']); ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        <form method="post" class="mt-4" enctype="multipart/form-data">
            <div class="mb-3">
                <label for="title" class="form-label">Title:</label>
                <input type="text" name="title" id="title" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="department" class="form-label">Select Department:</label>
                <select name="department" id="department" class="form-select" required>
                    <option value="" disabled selected>Select a department</option>
                    <option value="0">All Departments</option>
                    <?php while ($dept = $departments->fetch_assoc()): ?>
                        <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="mb-3">
                <label for="message" class="form-label">Message:</label>
                <textarea name="message" id="message" rows="6" class="form-control" required></textarea>
            </div>
            <div class="mb-3">
                <label for="attachment" class="form-label">Attachment (optional):</label>
                <input type="file" name="attachment" id="attachment" class="form-control" accept=".pdf,application/pdf">
            </div>

            <button type="submit" class="btn btn-success">Send Announcement</button>
            <a href="admin_inbox.php" class="btn btn-secondary">Back to Inbox</a>
        </form>
    </div>
</div>

</body>
</html>