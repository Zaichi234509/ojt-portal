<?php
session_start();
require_once 'auth/check_auth.php';
require_once '../admin/PHP/DBconfig.php';

if (!isset($_SESSION['student_id'])) {
    header('Location: login.php');
    exit;
}

$student_id = $_SESSION['student_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company = isset($_POST['company']) ? trim($_POST['company']) : '';
    $address = isset($_POST['company_address']) ? trim($_POST['company_address']) : '';
    $duty_position = isset($_POST['duty_position']) ? trim($_POST['duty_position']) : '';
    $lat = isset($_POST['company_lat']) ? trim($_POST['company_lat']) : '';
    $lng = isset($_POST['company_lng']) ? trim($_POST['company_lng']) : '';

    if ($company !== '' && $address !== '' && $duty_position !== '' && $lat !== '' && $lng !== '') {
        $latF = floatval($lat);
        $lngF = floatval($lng);

        $stmt = $conn->prepare("UPDATE students
                                SET company = ?,
                                    company_address = ?,
                                    duty_position = ?,
                                    company_lat = ?,
                                    company_lng = ?,
                                    company_status = CASE
                                        WHEN company_status = 'Approved' THEN company_status
                                        ELSE 'Pending'
                                    END
                                WHERE id = ?
                                  AND (company_status IS NULL OR company_status <> 'Approved')");
        $stmt->bind_param('sssddi', $company, $address, $duty_position, $latF, $lngF, $student_id);
        $stmt->execute();
        $stmt->close();
    }
}

header('Location: dashboard.php');
exit;
