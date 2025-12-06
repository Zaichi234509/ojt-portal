<?php
session_start();

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'coordinator' || !isset($_SESSION['user_id'])) {
    header('Location: login.php');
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

$coordinator_id = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $program_id = isset($_POST['program_id']) ? (int)$_POST['program_id'] : 0;
    $section_id = isset($_POST['section_id']) ? (int)$_POST['section_id'] : 0;
    $adviser_id = isset($_POST['adviser_id']) && $_POST['adviser_id'] !== '' ? (int)$_POST['adviser_id'] : null;

    if ($program_id <= 0 || $section_id <= 0) {
        $_SESSION['error'] = 'Invalid section or program.';
        $back = $_SERVER['HTTP_REFERER'] ?? 'coordinator_monitor.php';
        header('Location: ' . $back);
        exit;
    }

    // Get coordinator department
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
        $_SESSION['error'] = 'No department assigned to this coordinator.';
        $back = $_SERVER['HTTP_REFERER'] ?? 'coordinator_monitor.php';
        header('Location: ' . $back);
        exit;
    }

    // Verify section belongs to this department and program
    $stmt = $conn->prepare('SELECT COUNT(*) AS cnt FROM sections s JOIN programs p ON s.program_id = p.id WHERE s.id = ? AND s.program_id = ? AND p.department_id = ?');
    $stmt->bind_param('iii', $section_id, $program_id, $department_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $valid = ($res && ($row = $res->fetch_assoc()) && (int)$row['cnt'] > 0);
    $stmt->close();

    if (!$valid) {
        $_SESSION['error'] = 'You are not allowed to modify this section.';
        $back = $_SERVER['HTTP_REFERER'] ?? 'coordinator_monitor.php';
        header('Location: ' . $back);
        exit;
    }

    // Always remove any existing adviser mapping for this section first
    $stmt = $conn->prepare('DELETE FROM section_adviser WHERE section_id = ?');
    $stmt->bind_param('i', $section_id);
    $stmt->execute();
    $stmt->close();

    if ($adviser_id === null) {
        // Only unassign (no new adviser)
        $_SESSION['success'] = 'Adviser unassigned from section.';
    } else {
        // Verify adviser belongs to this department
        $stmt = $conn->prepare('SELECT COUNT(*) AS cnt FROM advisers WHERE id = ? AND department_id = ?');
        $stmt->bind_param('ii', $adviser_id, $department_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $ok = ($res && ($row = $res->fetch_assoc()) && (int)$row['cnt'] > 0);
        $stmt->close();

        if (!$ok) {
            $_SESSION['error'] = 'Invalid adviser for your department.';
            $back = $_SERVER['HTTP_REFERER'] ?? ('coordinator_monitor.php?program=' . $program_id . '&section=' . $section_id);
            header('Location: ' . $back);
            exit;
        }

        // Insert new adviser mapping for this section
        $stmt = $conn->prepare('INSERT INTO section_adviser (section_id, adviser_id) VALUES (?, ?)');
        $stmt->bind_param('ii', $section_id, $adviser_id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['success'] = 'Adviser assigned to section successfully.';
    }

    $back = $_SERVER['HTTP_REFERER'] ?? ('coordinator_monitor.php?program=' . $program_id . '&section=' . $section_id);
    header('Location: ' . $back);
    exit;
}

header('Location: coordinator_monitor.php');
exit;
