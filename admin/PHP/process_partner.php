<?php
session_start();

// Require coordinator access
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'coordinator') {
    header('Location: login.php?error=' . urlencode('Unauthorized access.'));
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $partner_name   = trim($_POST['partner_name'] ?? '');
    $year           = isset($_POST['year']) ? (int)$_POST['year'] : (int)date('Y');
    $website_url    = trim($_POST['website_url'] ?? '');
    $location_area  = trim($_POST['location_area'] ?? '');

    // Determine coordinator's department_id
    $department_id = null;
    if (isset($_SESSION['user_id'])) {
        $uid = (int)$_SESSION['user_id'];
        $stmt = $conn->prepare('SELECT department_id FROM users WHERE id = ?');
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $row = $res->fetch_assoc()) {
            $department_id = (int)$row['department_id'];
        }
        $stmt->close();
    }

    if ($partner_name === '') {
        header('Location: coordinator_partnership.php?error=' . urlencode('Partner name is required.'));
        exit;
    }

    $stmt = $conn->prepare('INSERT INTO partners (name, year, website_url, location_area, department_id) VALUES (?, ?, ?, ?, ?)');
    if (!$stmt) {
        header('Location: coordinator_partnership.php?error=' . urlencode('Failed to prepare statement.'));
        exit;
    }
    $stmt->bind_param('sissi', $partner_name, $year, $website_url, $location_area, $department_id);
    if ($stmt->execute()) {
        $stmt->close();
        header('Location: coordinator_partnership.php?success=' . urlencode('Partner added successfully.'));
        exit;
    } else {
        $stmt->close();
        header('Location: coordinator_partnership.php?error=' . urlencode('Failed to add partner.'));
        exit;
    }
}

header('Location: coordinator_partnership.php');
exit;
