<?php
session_start();
require_once 'auth/check_auth.php';
require_once '../admin/PHP/DBconfig.php';

if (!isset($_SESSION['student_id'])) {
    header('Location: login.php');
    exit;
}

$student_id = $_SESSION['student_id'];

// Get student details
$stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
$stmt->bind_param('i', $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch attendance logs for current month
$currentMonthStart = date('Y-m-01');
$currentMonthEnd   = date('Y-m-t');
$logsByDay = [];

$logStmt = $conn->prepare("SELECT log_date, time_in, time_out
                           FROM attendance_logs
                           WHERE student_id = ?
                             AND log_date BETWEEN ? AND ?
                           ORDER BY log_date");
if ($logStmt) {
    $logStmt->bind_param('iss', $student_id, $currentMonthStart, $currentMonthEnd);
    $logStmt->execute();
    $resLogs = $logStmt->get_result();
    while ($row = $resLogs->fetch_assoc()) {
        $day = (int)date('j', strtotime($row['log_date']));
        $timeIn  = $row['time_in'];
        $timeOut = $row['time_out'];
        $hours   = '';
        if ($timeIn && $timeOut) {
            $inTs  = strtotime($timeIn);
            $outTs = strtotime($timeOut);
            if ($outTs > $inTs) {
                $diffHours = ($outTs - $inTs) / 3600;
                $hours = number_format($diffHours, 2);
            }
        }
        $logsByDay[$day] = [
            'arrival'   => $timeIn ? date('h:i A', strtotime($timeIn)) : '',
            'departure' => $timeOut ? date('h:i A', strtotime($timeOut)) : '',
            'hours'     => $hours,
        ];
    }
    $logStmt->close();
}

function h($v) { return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Daily Time Record - <?php echo date('F Y'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        body { font-size: 12px; }
        .dtr-header { text-align:center; margin-bottom: 10px; }
        .dtr-header h3 { margin: 0; font-size: 16px; }
        .dtr-sub { font-size: 11px; }
        .info-line { margin-bottom: 4px; }
        .signature-line { margin-top: 30px; }
        .signature-line span { display:inline-block; border-top:1px solid #000; padding-top:2px; min-width:180px; text-align:center; }
        @media print {
            .no-print { display:none !important; }
        }
    </style>
</head>
<body onload="window.print()">
<div class="container mt-3">
    <div class="no-print mb-3 text-end">
        <button class="btn btn-sm btn-secondary" onclick="window.close()">Close</button>
    </div>

    <div class="dtr-header">
        <div class="dtr-sub">Civil Service Form No. 48</div>
        <h3>DAILY TIME RECORD</h3>
        <div class="dtr-sub">Student No. <?php echo h($student['student_id']); ?></div>
    </div>

    <div class="row mb-3">
        <div class="col-6 info-line">Name: <strong><?php echo h($student['name']); ?></strong></div>
        <div class="col-6 info-line text-end">For the month of <strong><?php echo date('F Y'); ?></strong></div>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-sm align-middle">
            <thead class="table-light">
                <tr class="text-center">
                    <th style="width:40px;">Day</th>
                    <th>Arrival</th>
                    <th>Departure</th>
                    <th style="width:70px;">Hours</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $daysInMonth = (int)date('t');
                $totalHours = 0.0;
                for ($d = 1; $d <= $daysInMonth; $d++):
                    $log = $logsByDay[$d] ?? ['arrival' => '', 'departure' => '', 'hours' => ''];
                    $hVal = is_numeric($log['hours']) ? (float)$log['hours'] : 0.0;
                    $totalHours += $hVal;
                ?>
                    <tr class="text-center">
                        <td><?php echo $d; ?></td>
                        <td><?php echo h($log['arrival']); ?></td>
                        <td><?php echo h($log['departure']); ?></td>
                        <td><?php echo $log['hours'] !== '' ? h($log['hours']) : ''; ?></td>
                    </tr>
                <?php endfor; ?>
                <tr class="text-center fw-bold">
                    <td colspan="3">Total</td>
                    <td><?php echo number_format($totalHours, 2); ?></td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="row mt-4">
        <div class="col-6 signature-line">
            <span>Verified as to the prescribed office hours</span>
        </div>
        <div class="col-6 signature-line text-end">
            <span>In Charge</span>
        </div>
    </div>
</div>
</body>
</html>
