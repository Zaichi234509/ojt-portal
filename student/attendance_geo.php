<?php
session_start();
require_once 'auth/check_auth.php';
require_once '../admin/PHP/DBconfig.php';

header('Content-Type: application/json');

if (!isset($_SESSION['student_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$student_id = $_SESSION['student_id'];

$action = isset($_POST['action']) ? $_POST['action'] : null;
$currLat = isset($_POST['lat']) ? floatval($_POST['lat']) : null;
$currLng = isset($_POST['lng']) ? floatval($_POST['lng']) : null;

if (!$action || $currLat === null || $currLng === null) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

// Fetch company coordinates for the student
$stmt = $conn->prepare("SELECT company_lat, company_lng FROM students WHERE id = ?");
$stmt->bind_param('i', $student_id);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();
$stmt->close();

if (!$student || $student['company_lat'] === null || $student['company_lng'] === null) {
    echo json_encode(['success' => false, 'message' => 'Company location not set. Please contact your coordinator.']);
    exit;
}

$companyLat = floatval($student['company_lat']);
$companyLng = floatval($student['company_lng']);

// Haversine formula
function distanceMeters($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371000; // meters
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon / 2) * sin($dLon / 2);

    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

    return $earthRadius * $c;
}

$distance = distanceMeters($companyLat, $companyLng, $currLat, $currLng);
$allowedRadius = 100; // meters

if ($distance > $allowedRadius) {
    echo json_encode([
        'success' => false,
        'message' => 'You are outside the allowed company area (distance: ' . round($distance, 1) . ' m).'
    ]);
    exit;
}

// Inside allowed radius: record attendance
$today = date('Y-m-d');

// Ensure attendance_logs table exists as described
// id, student_id, log_date, time_in, time_out, status, created_at, updated_at

// Check existing log for today
$check = $conn->prepare("SELECT id, time_in, time_out FROM attendance_logs WHERE student_id = ? AND log_date = ? LIMIT 1");
$check->bind_param('is', $student_id, $today);
$check->execute();
$log = $check->get_result()->fetch_assoc();
$check->close();

if ($action === 'time_in') {
    if ($log && $log['time_in'] !== null) {
        echo json_encode(['success' => false, 'message' => 'You have already timed in today.']);
        exit;
    }

    if ($log) {
        $update = $conn->prepare("UPDATE attendance_logs SET time_in = NOW(), updated_at = NOW() WHERE id = ?");
        $update->bind_param('i', $log['id']);
        $update->execute();
        $update->close();
        $logId = $log['id'];
    } else {
        $insert = $conn->prepare("INSERT INTO attendance_logs (student_id, log_date, time_in, status) VALUES (?, ?, NOW(), 'present')");
        $insert->bind_param('is', $student_id, $today);
        $insert->execute();
        $logId = $insert->insert_id;
        $insert->close();
    }

    // Fetch updated log row
    $check2 = $conn->prepare("SELECT log_date, time_in, time_out FROM attendance_logs WHERE id = ? LIMIT 1");
    $check2->bind_param('i', $logId);
    $check2->execute();
    $row = $check2->get_result()->fetch_assoc();
    $check2->close();

    $hoursStr = '';
    if ($row && $row['time_in'] && $row['time_out']) {
        $ti = strtotime($row['time_in']);
        $to = strtotime($row['time_out']);
        if ($to > $ti) {
            $hoursStr = number_format(($to - $ti) / 3600, 2);
        }
    }

    $respLog = [
        'day'       => (int)date('j', strtotime($row['log_date'])),
        'arrival'   => $row['time_in'] ? date('h:i A', strtotime($row['time_in'])) : '',
        'departure' => $row['time_out'] ? date('h:i A', strtotime($row['time_out'])) : '',
        'hours'     => $hoursStr,
    ];

    echo json_encode(['success' => true, 'message' => 'Time in recorded successfully.', 'log' => $respLog]);
    exit;
}

if ($action === 'time_out') {
    if (!$log || $log['time_in'] === null) {
        echo json_encode(['success' => false, 'message' => 'You have not timed in yet today.']);
        exit;
    }

    if ($log['time_out'] !== null) {
        echo json_encode(['success' => false, 'message' => 'You have already timed out today.']);
        exit;
    }

    $update = $conn->prepare("UPDATE attendance_logs SET time_out = NOW(), updated_at = NOW() WHERE id = ?");
    $update->bind_param('i', $log['id']);
    $update->execute();
    $update->close();

    // Re-fetch log to get final time_in and time_out
    $check2 = $conn->prepare("SELECT log_date, time_in, time_out FROM attendance_logs WHERE id = ? LIMIT 1");
    $check2->bind_param('i', $log['id']);
    $check2->execute();
    $finalLog = $check2->get_result()->fetch_assoc();
    $check2->close();

    $hoursWorked = 0.0;
    if ($finalLog && $finalLog['time_in'] && $finalLog['time_out']) {
        $timeInTs = strtotime($finalLog['time_in']);
        $timeOutTs = strtotime($finalLog['time_out']);

        if ($timeOutTs > $timeInTs) {
            $secondsWorked = $timeOutTs - $timeInTs;
            $hoursWorked = $secondsWorked / 3600; // decimal hours

            // Update student's completed hours
            $updHours = $conn->prepare("UPDATE students SET hours_completed = hours_completed + ? WHERE id = ?");
            $updHours->bind_param('di', $hoursWorked, $student_id);
            $updHours->execute();
            $updHours->close();
        }
    }

    $hoursStr = '';
    if ($finalLog && $finalLog['time_in'] && $finalLog['time_out']) {
        $hoursStr = number_format($hoursWorked, 2);
    }

    $respLog = [
        'day'       => $finalLog ? (int)date('j', strtotime($finalLog['log_date'])) : (int)date('j'),
        'arrival'   => $finalLog && $finalLog['time_in'] ? date('h:i A', strtotime($finalLog['time_in'])) : '',
        'departure' => $finalLog && $finalLog['time_out'] ? date('h:i A', strtotime($finalLog['time_out'])) : '',
        'hours'     => $hoursStr,
    ];

    echo json_encode(['success' => true, 'message' => 'Time out recorded successfully.', 'log' => $respLog]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
exit;
