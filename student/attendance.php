<?php
session_start();
require_once 'auth/check_auth.php';
require_once '../admin/PHP/DBconfig.php';

$student_id = $_SESSION['student_id'];

// Get student details with hours and company location
$stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch attendance logs for current month for DTR-style table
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
            'arrival'    => $timeIn ? date('h:i A', strtotime($timeIn)) : '',
            'departure'  => $timeOut ? date('h:i A', strtotime($timeOut)) : '',
            'hours'      => $hours,
        ];
    }
    $logStmt->close();
}

// Get unread announcements count
$ann_query = "SELECT COUNT(*) as unread FROM announcement_recipients ar
              JOIN announcements a ON ar.announcement_id = a.id
              WHERE ar.recipient_id = ? AND ar.is_read = 0";
$ann_stmt = $conn->prepare($ann_query);
$ann_stmt->bind_param("i", $student_id);
$ann_stmt->execute();
$unread_count = $ann_stmt->get_result()->fetch_assoc()['unread'];
$ann_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - Student Portal</title>
    <link rel="stylesheet" href="../admin/css/dash.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" />
    <style>
        .modal-backdrop-custom {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.45);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 1050;
        }
        .modal-backdrop-custom.show {
            display: flex;
        }
        .modal-dialog-custom {
            background: #ffffff;
            border-radius: 10px;
            max-width: 420px;
            width: 100%;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }
        .modal-header-custom {
            padding: 12px 16px;
            background: #dc3545; /* match Time Out (danger) button color */
            color: #fff;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .modal-body-custom {
            padding: 16px;
            font-size: 0.95rem;
        }
        .modal-footer-custom {
            padding: 10px 16px;
            text-align: right;
            background: #f8f9fa;
        }
        .modal-close-btn {
            background: transparent;
            border: none;
            color: #fff;
            font-size: 1.25rem;
            line-height: 1;
            cursor: pointer;
        }
    </style>
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
        crossorigin=""
    />
    <script
        src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
        crossorigin=""
    ></script>
</head>
<body>

<header class="header">
    <a href="dashboard.php" class="header-logo-link">
        <img src="../admin/image/PLSP.png" alt="Logo" class="header-logo">
    </a>
    <div class="search-bar">
        <i class="bi bi-search"></i>
        <input type="text" placeholder="Search...">
    </div>
    <div class="header-icons">
        <a href="announcements.php" title="Announcements" class="position-relative">
            <i class="bi bi-bell"></i>
            <?php if ($unread_count > 0): ?>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;">
                    <?php echo $unread_count; ?>
                </span>
            <?php endif; ?>
        </a>
        <a href="profile.php" title="Profile"><i class="bi bi-person-circle"></i></a>
    </div>
</header>

<div class="main-container">
    <nav class="sidebar">
        <ul>
            <li><a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li><a href="documents.php"><i class="bi bi-folder2-open"></i> Documents</a></li>
            <li><a href="announcements.php"><i class="bi bi-megaphone"></i> Announcements</a></li>
            <li><a href="attendance.php" class="active"><i class="bi bi-calendar-check"></i> Attendance</a></li>
            <li><a href="company.php"><i class="bi bi-building"></i> Company</a></li>
            <li><a href="partnerships.php"><i class="bi bi-people"></i> Partnerships</a></li>
            <li><a href="evaluation.php"><i class="bi bi-star"></i> Evaluation</a></li>
            <li><a href="profile.php"><i class="bi bi-person-circle"></i> Profile</a></li>
            <li><a href="auth/logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
        </ul>
    </nav>

    <main class="dashboard-content">
        <header class="section-header mb-4">
            <div>
                <h1><i class="bi bi-calendar-check me-2"></i>Attendance</h1>
                <p><?php echo htmlspecialchars($student['student_id']); ?> | <?php echo htmlspecialchars($_SESSION['section_name'] ?? 'N/A'); ?></p>
            </div>
        </header>

        <?php
        // Calculate stats from $logsByDay
        $totalHoursMonth = 0;
        $daysPresent = 0;
        $daysPassed = min((int)date('j'), (int)date('t'));
        foreach ($logsByDay as $day => $log) {
            if (!empty($log['hours'])) {
                $totalHoursMonth += (float)$log['hours'];
                $daysPresent++;
            }
        }
        $daysNoLog = $daysPassed - $daysPresent;
        ?>
        
        <!-- Stats Cards -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-lg-3">
                <div class="card card-glass h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-success bg-opacity-10 p-3">
                            <i class="bi bi-clock-history text-success fs-4"></i>
                        </div>
                        <div>
                            <div class="fs-4 fw-bold text-success"><?php echo number_format($totalHoursMonth, 1); ?></div>
                            <div class="small text-muted">Hours This Month</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card card-glass h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-primary bg-opacity-10 p-3">
                            <i class="bi bi-calendar-check text-primary fs-4"></i>
                        </div>
                        <div>
                            <div class="fs-4 fw-bold text-primary"><?php echo $daysPresent; ?></div>
                            <div class="small text-muted">Days Present</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card card-glass h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-warning bg-opacity-10 p-3">
                            <i class="bi bi-calendar-x text-warning fs-4"></i>
                        </div>
                        <div>
                            <div class="fs-4 fw-bold text-warning"><?php echo max(0, $daysNoLog); ?></div>
                            <div class="small text-muted">Days No Log</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card card-glass h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-info bg-opacity-10 p-3">
                            <i class="bi bi-hourglass-split text-info fs-4"></i>
                        </div>
                        <div>
                            <div class="fs-4 fw-bold text-info"><?php echo number_format($student['hours_completed'], 1); ?></div>
                            <div class="small text-muted">Total OJT Hours</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Time In/Out Card -->
        <div class="card card-glass mb-4">
            <div class="card-header">
                <h3 class="mb-0"><i class="bi bi-geo-alt me-2"></i>Time In / Time Out</h3>
            </div>
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <div class="d-flex gap-3 mb-3 mb-md-0">
                            <button id="btnTimeIn" class="btn btn-success btn-lg flex-fill">
                                <i class="bi bi-box-arrow-in-right me-2"></i>Time In
                            </button>
                            <button id="btnTimeOut" class="btn btn-danger btn-lg flex-fill">
                                <i class="bi bi-box-arrow-left me-2"></i>Time Out
                            </button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="bg-light rounded p-3">
                            <div class="d-flex align-items-start gap-2">
                                <i class="bi bi-info-circle text-primary mt-1"></i>
                                <div>
                                    <strong class="d-block mb-1">Geofencing Enabled</strong>
                                    <small class="text-muted">You must be within 100 meters of your company location to record attendance.</small>
                                    <div id="attendanceStatus" class="small mt-2 fw-medium"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Map Card -->
        <div class="card card-glass mb-4">
            <div class="card-header">
                <h3 class="mb-0"><i class="bi bi-map me-2"></i>OJT Location Map</h3>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-lg-8">
                        <div id="ojtMap" style="width: 100%; height: 350px; border-radius: 12px; overflow: hidden; border: 1px solid #e2e8f0;"></div>
                    </div>
                    <div class="col-lg-4">
                        <div class="bg-light rounded-3 p-3 h-100">
                            <h5 class="mb-3"><i class="bi bi-building me-2"></i>Company Details</h5>
                            <div class="mb-2">
                                <small class="text-muted d-block">Company Name</small>
                                <strong><?php echo htmlspecialchars($student['company'] ?? 'Not set'); ?></strong>
                            </div>
                            <div class="mb-2" id="mapDistanceInfo">
                                <small class="text-muted d-block">Distance</small>
                                <strong>—</strong>
                            </div>
                            <hr class="my-3">
                            <div class="d-flex align-items-start gap-2">
                                <i class="bi bi-geo-alt text-success"></i>
                                <small class="text-muted">Your location appears when you Time In/Out</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Daily Time Record -->
        <div class="card card-glass">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h3 class="mb-0"><i class="bi bi-table me-2"></i>Daily Time Record</h3>
                    <small class="text-muted"><?php echo date('F Y'); ?></small>
                </div>
                <a href="attendance_dtr_print.php" target="_blank" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-printer me-1"></i>Print DTR
                </a>
            </div>
            <div class="card-body">
                <style>
                    .dtr-table th { position: sticky; top: 0; background: #f8fafc; z-index: 1; }
                    .dtr-table .day-present { background: rgba(16, 185, 129, 0.08); }
                    .dtr-table .day-no-log { background: rgba(245, 158, 11, 0.05); }
                    .dtr-table .hours-cell { font-weight: 600; color: #10b981; }
                </style>
                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                    <table class="table table-bordered align-middle small mb-0 dtr-table">
                        <thead>
                            <tr class="text-center">
                                <th style="width:60px;">Day</th>
                                <th><i class="bi bi-box-arrow-in-right me-1"></i>Time In</th>
                                <th><i class="bi bi-box-arrow-left me-1"></i>Time Out</th>
                                <th style="width:90px;"><i class="bi bi-clock me-1"></i>Hours</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $daysInMonth = (int)date('t');
                            for ($d = 1; $d <= $daysInMonth; $d++):
                                $log = $logsByDay[$d] ?? ['arrival' => '', 'departure' => '', 'hours' => ''];
                                $hasLog = !empty($log['arrival']) || !empty($log['departure']);
                                $rowClass = $hasLog ? 'day-present' : ($d <= (int)date('j') ? 'day-no-log' : '');
                            ?>
                                <tr class="text-center <?php echo $rowClass; ?>" data-day="<?php echo $d; ?>">
                                    <td class="fw-medium"><?php echo $d; ?></td>
                                    <td><?php echo $log['arrival'] ?: '<span class="text-muted">—</span>'; ?></td>
                                    <td><?php echo $log['departure'] ?: '<span class="text-muted">—</span>'; ?></td>
                                    <td class="<?php echo !empty($log['hours']) ? 'hours-cell' : ''; ?>">
                                        <?php echo $log['hours'] ?: '<span class="text-muted">—</span>'; ?>
                                    </td>
                                </tr>
                            <?php endfor; ?>
                        </tbody>
                    </table>
                </div>
                <!-- Legend -->
                <div class="d-flex gap-4 mt-3 small text-muted">
                    <div><span class="d-inline-block rounded me-1" style="width:12px;height:12px;background:rgba(16,185,129,0.3);"></span> Present</div>
                    <div><span class="d-inline-block rounded me-1" style="width:12px;height:12px;background:rgba(245,158,11,0.2);"></span> No Log</div>
                    <div><span class="d-inline-block rounded me-1" style="width:12px;height:12px;background:#f8fafc;border:1px solid #e2e8f0;"></span> Upcoming</div>
                </div>
            </div>
        </div>
    </main>

</div>

<!-- Attendance Alert Modal -->
<div id="attendanceAlertModal" class="modal-backdrop-custom" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal-dialog-custom">
        <div class="modal-header-custom">
            <span><i class="bi bi-exclamation-triangle-fill me-1"></i>Attendance Notice</span>
            <button type="button" class="modal-close-btn" id="attendanceAlertClose">&times;</button>
        </div>
        <div class="modal-body-custom" id="attendanceAlertMessage"></div>
        <div class="modal-footer-custom">
            <button type="button" class="btn btn-danger btn-sm" id="attendanceAlertOk">OK</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const btnIn = document.getElementById('btnTimeIn');
    const btnOut = document.getElementById('btnTimeOut');
    const statusEl = document.getElementById('attendanceStatus');
    const mapContainer = document.getElementById('ojtMap');
    const distanceInfoEl = document.getElementById('mapDistanceInfo');

    const companyLat = <?php echo $student['company_lat'] !== null ? $student['company_lat'] : 'null'; ?>;
    const companyLng = <?php echo $student['company_lng'] !== null ? $student['company_lng'] : 'null'; ?>;

    let map = null;
    let companyMarker = null;
    let studentMarker = null;

    const alertModal = document.getElementById('attendanceAlertModal');
    const alertMsgEl = document.getElementById('attendanceAlertMessage');
    const alertCloseBtn = document.getElementById('attendanceAlertClose');
    const alertOkBtn = document.getElementById('attendanceAlertOk');

    function setStatus(message, isError = false) {
        if (!statusEl) return;
        statusEl.textContent = message;
        statusEl.classList.remove('text-danger', 'text-success');
        statusEl.classList.add(isError ? 'text-danger' : 'text-success');
    }

    function showAlertModal(message) {
        if (alertMsgEl) {
            alertMsgEl.textContent = message;
        }
        if (alertModal) {
            alertModal.classList.add('show');
            alertModal.setAttribute('aria-hidden', 'false');
        }
    }

    function hideAlertModal() {
        if (alertModal) {
            alertModal.classList.remove('show');
            alertModal.setAttribute('aria-hidden', 'true');
        }
    }

    if (alertCloseBtn) {
        alertCloseBtn.addEventListener('click', hideAlertModal);
    }
    if (alertOkBtn) {
        alertOkBtn.addEventListener('click', hideAlertModal);
    }

    function updateDTRRow(log) {
        if (!log || typeof log.day === 'undefined') return;
        const row = document.querySelector('tr[data-day="' + log.day + '"]');
        if (!row) return;
        const cells = row.querySelectorAll('td');
        if (cells.length < 4) return;
        cells[1].textContent = log.arrival || '';
        cells[2].textContent = log.departure || '';
        cells[3].textContent = log.hours || '';
    }

    function sendAttendance(action, lat, lng) {
        const formData = new FormData();
        formData.append('action', action);
        formData.append('lat', lat);
        formData.append('lng', lng);

        fetch('attendance_geo.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            const msg = data.message || 'Request completed.';
            setStatus(msg, !data.success);

            if (!data.success) {
                // Show errors (e.g., "You have already timed in today.") in the alert modal
                showAlertModal(msg);
                return;
            }

            if (data.log) {
                updateDTRRow(data.log);
            }
        })
        .catch(() => {
            const errMsg = 'An error occurred while recording attendance.';
            setStatus(errMsg, true);
            showAlertModal(errMsg);
        });
    }

    function distanceMetersJS(lat1, lon1, lat2, lon2) {
        const R = 6371000; // meters
        const toRad = (v) => (v * Math.PI) / 180;
        const dLat = toRad(lat2 - lat1);
        const dLon = toRad(lon2 - lon1);
        const a =
            Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
            Math.sin(dLon / 2) * Math.sin(dLon / 2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        return R * c;
    }

    function updateDistanceInfo(lat, lng) {
        if (!distanceInfoEl) return;
        if (companyLat === null || companyLng === null) {
            distanceInfoEl.textContent = 'Distance: Company location not set.';
            return;
        }
        const d = distanceMetersJS(companyLat, companyLng, lat, lng);
        distanceInfoEl.textContent = 'Distance: ' + d.toFixed(1) + ' m';
    }

    function initMap() {
        if (!mapContainer || map || companyLat === null || companyLng === null) {
            return;
        }

        map = L.map('ojtMap').setView([companyLat, companyLng], 17);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        companyMarker = L.marker([companyLat, companyLng]).addTo(map);
        companyMarker.bindPopup('OJT Company Location').openPopup();
    }

    function updateStudentMarker(lat, lng) {
        if (!map) return;

        if (!studentMarker) {
            studentMarker = L.marker([lat, lng], { color: 'blue' }).addTo(map);
            studentMarker.bindPopup('Your Position');
        } else {
            studentMarker.setLatLng([lat, lng]);
        }

        const points = [];
        if (companyMarker) points.push(companyMarker.getLatLng());
        if (studentMarker) points.push(studentMarker.getLatLng());
        if (points.length > 0) {
            const group = L.latLngBounds(points);
            map.fitBounds(group, { padding: [30, 30] });
        }

        updateDistanceInfo(lat, lng);
    }

    function handleAction(action) {
        if (!navigator.geolocation) {
            const msg = 'Your browser does not support location detection. Please use a device or browser with GPS/location services enabled to record attendance.';
            setStatus(msg, true);
            showAlertModal(msg);
            return;
        }

        if (companyLat === null || companyLng === null) {
            const msg = 'Your OJT company location is not set yet. Please save your company and location on the Company page before using attendance.';
            setStatus(msg, true);
            showAlertModal(msg);
            return;
        }

        setStatus('Getting your current location...');

        navigator.geolocation.getCurrentPosition(
            function (position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;

                // Enforce 100m geofence
                const distance = distanceMetersJS(companyLat, companyLng, lat, lng);
                if (distance > 100) {
                    const msg = 'You are outside the allowed range for attendance.\n\nDistance to registered company: ' + distance.toFixed(1) + ' m.\nRequired: within 100 m of your company location.';
                    setStatus(msg, true);
                    showAlertModal(msg);
                    if (distanceInfoEl) {
                        distanceInfoEl.textContent = 'Distance: ' + distance.toFixed(1) + ' m (out of range)';
                    }
                    if (map) {
                        updateStudentMarker(lat, lng);
                    }
                    return;
                }

                sendAttendance(action, lat, lng);
                if (map) {
                    updateStudentMarker(lat, lng);
                }
            },
            function (error) {
                let msg = 'Unable to retrieve your location.';
                if (error.code === error.PERMISSION_DENIED) {
                    msg = 'Location permission was denied. Please enable location services to use attendance.';
                }
                setStatus(msg, true);
            },
            {
                enableHighAccuracy: true,
                timeout: 15000,
                maximumAge: 0
            }
        );
    }

    initMap();

    if (btnIn) {
        btnIn.addEventListener('click', function () {
            handleAction('time_in');
        });
    }

    if (btnOut) {
        btnOut.addEventListener('click', function () {
            handleAction('time_out');
        });
    }
});
</script>

</body>
</html>
