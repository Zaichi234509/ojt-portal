<?php
session_start();
require_once 'auth/check_auth.php';
require_once '../admin/PHP/DBconfig.php';

if (!isset($_SESSION['student_id'])) {
    header('Location: login.php');
    exit;
}

$student_id = $_SESSION['student_id'];

// Get student details (for company info and section)
$stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Derive a display address: use student's company_address if set,
// otherwise try to copy from partners.location_area where name matches student's company
$displayCompanyAddress = isset($student['company_address']) ? trim($student['company_address']) : '';
if ($displayCompanyAddress === '' && !empty($student['company'])) {
    $partnerLookup = $conn->prepare('SELECT location_area FROM partners WHERE name = ? LIMIT 1');
    if ($partnerLookup) {
        $partnerLookup->bind_param('s', $student['company']);
        $partnerLookup->execute();
        $partnerRes = $partnerLookup->get_result();
        if ($partnerRes && ($prow = $partnerRes->fetch_assoc())) {
            $displayCompanyAddress = $prow['location_area'];
        }
        $partnerLookup->close();
    }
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
    <title>Company Registration - Student Portal</title>
    <link rel="stylesheet" href="../admin/css/dash.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" />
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
            <li><a href="attendance.php"><i class="bi bi-calendar-check"></i> Attendance</a></li>
            <li><a href="company.php" class="active"><i class="bi bi-building"></i> Company</a></li>
            <li><a href="partnerships.php"><i class="bi bi-people"></i> Partnerships</a></li>
            <li><a href="evaluation.php"><i class="bi bi-star"></i> Evaluation</a></li>
            <li><a href="profile.php"><i class="bi bi-person-circle"></i> Profile</a></li>
            <li><a href="auth/logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
        </ul>
    </nav>

    <main class="dashboard-content">
        <header class="section-header mb-4">
            <div>
                <h1><i class="bi bi-building me-2"></i>Company Registration</h1>
                <p><?php echo htmlspecialchars($student['student_id']); ?> | <?php echo htmlspecialchars($_SESSION['section_name'] ?? 'N/A'); ?></p>
            </div>
        </header>
                <?php if (!empty($student['company'])): ?>
                    <p class="student-info">
                        <?php
                            $status = isset($student['company_status']) ? $student['company_status'] : '';
                            $isApproved = ($status === 'Approved');
                            if ($status === 'Approved') {
                                echo 'Company status: Approved by coordinator';
                            } elseif ($status === 'Pending') {
                                echo 'Company status: Pending coordinator approval';
                            } elseif ($status === 'Rejected') {
                                echo 'Company status: Rejected by coordinator';
                            } else {
                                echo 'Company status: Not reviewed yet';
                            }
                        ?>
                    </p>
                    <?php if (!empty($isApproved)): ?>
                        <p class="small text-muted">Your company has been approved and can no longer be edited. Please contact your coordinator if any change is needed.</p>
                    <?php endif; ?>
                <?php endif; ?>

            <div class="card card-glass mt-4">
                <div class="card-header">
                    <h2>Company Details & Location</h2>
                </div>
                <div class="card-body">
                    <form method="post" action="save_company_location.php">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="companyName" class="form-label">Company Name</label>
                                    <input type="text" name="company" id="companyName" class="form-control" value="<?php echo isset($student['company']) ? htmlspecialchars($student['company']) : ''; ?>" required <?php if (!empty($isApproved)) echo 'disabled'; ?>>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Company Address <span style="color:red;">*</span></label>
                                    <textarea name="company_address" id="companyAddress" class="form-control" rows="2" placeholder="Enter full company address" required <?php if (!empty($isApproved)) echo 'disabled'; ?>><?php echo $displayCompanyAddress !== '' ? htmlspecialchars($displayCompanyAddress) : ''; ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Company Position / Duty <span style="color:red;">*</span></label>
                                    <?php $currentDuty = isset($student['duty_position']) ? $student['duty_position'] : ''; ?>
                                    <select name="duty_position" id="duty_position" class="form-control" required <?php if (!empty($isApproved)) echo 'disabled'; ?>>
                                        <option value="" disabled <?php echo $currentDuty === '' ? 'selected' : ''; ?>>-- Select Position / Field --</option>
                                        <option value="Accounting and Business Management Field" <?php echo $currentDuty === 'Accounting and Business Management Field' ? 'selected' : ''; ?>>Accounting and Business Management Field</option>
                                        <option value="Teaching and Education Field" <?php echo $currentDuty === 'Teaching and Education Field' ? 'selected' : ''; ?>>Teaching and Education Field</option>
                                        <option value="IT, Web Development, Graphic and Media Field" <?php echo $currentDuty === 'IT, Web Development, Graphic and Media Field' ? 'selected' : ''; ?>>IT, Web Development, Graphic and Media Field</option>
                                        <option value="Tourism and Hospitality Management" <?php echo $currentDuty === 'Tourism and Hospitality Management' ? 'selected' : ''; ?>>Tourism and Hospitality Management</option>
                                        <option value="Health and Allied Services" <?php echo $currentDuty === 'Health and Allied Services' ? 'selected' : ''; ?>>Health and Allied Services</option>
                                        <option value="Food and Beverage and Culinary Arts" <?php echo $currentDuty === 'Food and Beverage and Culinary Arts' ? 'selected' : ''; ?>>Food and Beverage and Culinary Arts</option>
                                        <option value="Others" <?php echo $currentDuty === 'Others' ? 'selected' : ''; ?>>Others</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Latitude</label>
                                    <input type="text" name="company_lat" id="companyLat" class="form-control" value="<?php echo (isset($student['company_lat']) && $student['company_lat'] !== null) ? htmlspecialchars($student['company_lat']) : ''; ?>" readonly <?php if (!empty($isApproved)) echo 'disabled'; ?>>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Longitude</label>
                                    <input type="text" name="company_lng" id="companyLng" class="form-control" value="<?php echo (isset($student['company_lng']) && $student['company_lng'] !== null) ? htmlspecialchars($student['company_lng']) : ''; ?>" readonly <?php if (!empty($isApproved)) echo 'disabled'; ?>>
                                </div>
                                <button type="submit" class="btn btn-primary" <?php if (!empty($isApproved)) echo 'disabled'; ?>>Save Company</button>
                            </div>
                            <div class="col-md-6">
                                <p class="small text-muted mb-2">Search for your company or click on the map to set your location.</p>
                                <div class="input-group mb-2">
                                    <input type="text" id="companySearch" class="form-control" placeholder="Search company name...">
                                    <button class="btn btn-outline-secondary" type="button" id="btnCompanySearch">Search</button>
                                </div>
                                <small class="text-muted d-block mb-2">Search powered by OpenStreetMap.</small>
                                <div id="companyMap" style="width: 100%; height: 300px; border-radius: 8px; overflow: hidden;"></div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var mapContainer = document.getElementById('companyMap');
    if (!mapContainer || typeof L === 'undefined') {
        return;
    }

    var latInput = document.getElementById('companyLat');
    var lngInput = document.getElementById('companyLng');
    var searchInput = document.getElementById('companySearch');
    var searchBtn = document.getElementById('btnCompanySearch');

    var existingLat = <?php echo (isset($student['company_lat']) && $student['company_lat'] !== null) ? $student['company_lat'] : 'null'; ?>;
    var existingLng = <?php echo (isset($student['company_lng']) && $student['company_lng'] !== null) ? $student['company_lng'] : 'null'; ?>;

    var defaultLat = existingLat !== null ? existingLat : 14.5995; // fallback: Manila
    var defaultLng = existingLng !== null ? existingLng : 120.9842;

    var map = L.map('companyMap').setView([defaultLat, defaultLng], 15);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    var marker = null;

    if (existingLat !== null && existingLng !== null) {
        // Initialize marker/inputs when there is an existing saved location
        setMarkerAndInputs(existingLat, existingLng);
    }

    function setMarkerAndInputs(lat, lng) {
        if (marker) {
            marker.setLatLng([lat, lng]);
        } else {
            marker = L.marker([lat, lng]).addTo(map);
        }
        if (latInput) latInput.value = lat;
        if (lngInput) lngInput.value = lng;
    }

    map.on('click', function (e) {
        var lat = e.latlng.lat.toFixed(7);
        var lng = e.latlng.lng.toFixed(7);
        setMarkerAndInputs(lat, lng);
    });

    function searchCompanyOnMap(query) {
        if (!query) {
            return;
        }

        var url = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(query);

        fetch(url, {
            headers: {
                'Accept': 'application/json'
            }
        })
        .then(function (response) { return response.json(); })
        .then(function (data) {
            if (!data || !data.length) {
                alert('No results found for that company name.');
                return;
            }

            var result = data[0];
            var lat = parseFloat(result.lat);
            var lng = parseFloat(result.lon);

            map.setView([lat, lng], 17);
            setMarkerAndInputs(lat.toFixed(7), lng.toFixed(7));
        })
        .catch(function () {
            alert('There was a problem searching for that location.');
        });
    }

    if (searchBtn && searchInput) {
        searchBtn.addEventListener('click', function () {
            searchCompanyOnMap(searchInput.value.trim());
        });

        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                searchCompanyOnMap(searchInput.value.trim());
            }
        });
    }
});
</script>

</body>
</html>
