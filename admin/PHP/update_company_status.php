<?php
session_start();

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'coordinator' || !isset($_SESSION['user_id'])) {
    header('Location: login.php?error=' . urlencode('Please log in as coordinator to perform this action.'));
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

$coordinator_id = (int)($_SESSION['user_id'] ?? 0);
$department_id = null;

$stmt = $conn->prepare('SELECT department_id FROM users WHERE id = ?');
$stmt->bind_param('i', $coordinator_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res && $row = $res->fetch_assoc()) {
    $department_id = (int)$row['department_id'];
}
$stmt->close();

if (!$department_id) {
    $conn->close();
    die('Error: No department assigned to this coordinator.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = isset($_POST['student_id']) ? (int)$_POST['student_id'] : 0;
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($student_id > 0 && in_array($action, ['approve', 'reject'], true)) {
        $status = $action === 'approve' ? 'Approved' : 'Rejected';

        $sql = "UPDATE students s
                JOIN sections sec ON s.section_id = sec.id
                SET s.company_status = ?
                WHERE s.id = ? AND sec.department_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('sii', $status, $student_id, $department_id);
        $stmt->execute();
        $stmt->close();

        // If approved, also add the company to the partners table as year-based history
        if ($status === 'Approved') {
            // Get student's approved company and year
            $company_stmt = $conn->prepare("SELECT company, created_at FROM students WHERE id = ? AND company IS NOT NULL");
            if ($company_stmt) {
                $company_stmt->bind_param('i', $student_id);
                $company_stmt->execute();
                $company_result = $company_stmt->get_result();
                if ($company_row = $company_result->fetch_assoc()) {
                    $company_name = trim($company_row['company']);
                    if ($company_name !== '') {
                        $year_stmt = $conn->prepare("SELECT YEAR(?) AS y");
                        $created_at = $company_row['created_at'];
                        $year = (int)date('Y');
                        if ($year_stmt) {
                            $year_stmt->bind_param('s', $created_at);
                            $year_stmt->execute();
                            $year_res = $year_stmt->get_result();
                            if ($year_row = $year_res->fetch_assoc()) {
                                $year = (int)$year_row['y'];
                            }
                            $year_stmt->close();
                        }

                        // Check if this company already exists in partners for this year
                        $check_stmt = $conn->prepare("SELECT id FROM partners WHERE name = ? AND year = ? LIMIT 1");
                        if ($check_stmt) {
                            $check_stmt->bind_param('si', $company_name, $year);
                            $check_stmt->execute();
                            $check_res = $check_stmt->get_result();
                            $exists = $check_res && $check_res->num_rows > 0;
                            $check_stmt->close();

                            if (!$exists) {
                                // Insert minimal record into partners table using provided schema
                                $insert_stmt = $conn->prepare("INSERT INTO partners (name, year, logo, logo_url, website_url, female_count, male_count) VALUES (?, ?, NULL, NULL, NULL, 0, 0)");
                                if ($insert_stmt) {
                                    $insert_stmt->bind_param('si', $company_name, $year);
                                    $insert_stmt->execute();
                                    $insert_stmt->close();
                                }
                            }
                        }
                    }
                }
                $company_stmt->close();
            }
        }
    }
}

$conn->close();
header('Location: coordinator_company_approvals.php');
exit;
