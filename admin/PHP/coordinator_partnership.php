<?php
session_start();

if (!isset($_SESSION['username'])) {
    header('Location: login.php?error=' . urlencode("Please log in to access the dashboard."));
    exit;
}

if ($_SESSION['role'] !== 'coordinator') {
    header('Location: login.php?error=' . urlencode("Unauthorized access. Coordinator role required."));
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

// Get coordinator's department
$coordinator_id = $_SESSION['user_id'] ?? null;
$department_id = null;

if ($coordinator_id) {
    $stmt = $conn->prepare("SELECT department_id FROM users WHERE id = ?");
    $stmt->bind_param("i", $coordinator_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $department_id = $row['department_id'];
    }
    $stmt->close();
}

if (!$department_id) {
    die("Error: NO DEPARTMENT EXISTS FOR THIS COORDINATOR.");
}

// Get department name
$department_name = '';
$stmt = $conn->prepare("SELECT name FROM departments WHERE id = ?");
$stmt->bind_param("i", $department_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $department_name = $row['name'];
}
$stmt->close();

// Get partners for this department (if department_id stored), or all if null
$partners = [];
$stmt = $conn->prepare("SELECT id, name, year, website_url, location_area FROM partners WHERE department_id = ? OR department_id IS NULL");
$stmt->bind_param("i", $department_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $partners[] = $row;
    }
}
$stmt->close();

function sanitize($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo sanitize($department_name); ?> Partnership</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/dash.css">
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
    <a href="coordinator_panel.php" class="header-logo-link">
        <img src="../image/PLSP.png" alt="Logo" class="header-logo">
    </a>
    <div class="search-bar">
        <i class="bi bi-search"></i>
        <input type="text" id="headerSearch" placeholder="Search partners..." onkeyup="filterPartners(this.value)">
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
            <li><a href="coordinator_partnership.php" class="active"><i class="bi bi-building"></i> Partnership</a></li>
            <li><a href="coordinator_company_approvals.php"><i class="bi bi-building-check"></i> Company Approvals</a></li>
            <li><a href="coordinator_evaluation.php"><i class="bi bi-star"></i> Evaluation</a></li>
            <li><a href="register_adviser.php"><i class="bi bi-person-plus"></i> Register Adviser</a></li>
            <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
        </ul>
    </nav>

    <main class="dashboard-content">
        <header class="section-header">
            <div>
                <h1>Industry Partnerships</h1>
                <p>Manage partner companies and their locations for your department.</p>
            </div>
        </header>
        
        <div class="card card-glass mb-4">
            <div class="card-header">
                <h3><i class="bi bi-plus-circle me-2"></i>Add New Partner</h3>
            </div>
            <div class="card-body">
                <form action="process_partner.php" method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="partner_name" class="form-label">Partner Name</label>
                                <input type="text" class="form-control" id="partner_name" name="partner_name" required>
                            </div>
                            <div class="mb-3">
                                <label for="year" class="form-label">Year</label>
                                <input type="number" class="form-control" id="year" name="year" min="2000" max="2099" value="<?php echo date('Y'); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="website_url" class="form-label">Location URL (Google Maps)</label>
                                <input type="url" class="form-control" id="website_url" name="website_url" placeholder="This will be filled when you pick a location on the map or you can paste a Google Maps link.">
                            </div>
                            <div class="mb-3">
                                <label for="location_area" class="form-label">Location Area</label>
                                <input type="text" class="form-control" id="location_area" name="location_area" placeholder="e.g., San Pablo City, Quezon City, Batangas">
                                <small class="text-muted">This label will be used in the HTI Location chart on the dashboard.</small>
                            </div>
                            <input type="hidden" id="partner_lat" name="partner_lat">
                            <input type="hidden" id="partner_lng" name="partner_lng">
                            <button type="submit" class="btn btn-primary">Add Partner</button>
                        </div>
                        <div class="col-md-6">
                            <p class="small text-muted mb-2">Search or click on the map to pin the partner's location. The Google Maps link will be generated automatically.</p>
                            <div class="input-group mb-2">
                                <input type="text" id="partner_search" class="form-control" placeholder="Search company name...">
                                <button class="btn btn-outline-secondary" type="button" id="btnPartnerSearch">Search</button>
                            </div>
                            <small class="text-muted d-block mb-2">Search powered by OpenStreetMap.</small>
                            <div id="partnerMap" style="width: 100%; height: 280px; border-radius: 8px; overflow: hidden;"></div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="card card-glass">
            <div class="card-header">
                <h3><i class="bi bi-building me-2"></i>Current Partners</h3>
            </div>
            <div class="card-body">
                <div class="table-wrapper">
                    <table class="table table-striped table-bordered table-modern table-compact">
                        <thead>
                            <tr>
                                <th>Partner Name</th>
                                <th>Year</th>
                                <th>Location</th>
                                <th>Area</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($partners as $partner): ?>
                            <tr>
                                <td><?php echo sanitize($partner['name']); ?></td>
                                <td><?php echo $partner['year']; ?></td>
                                <td>
                                    <?php
                                        // Build a Google Maps search URL for this partner name
                                        $mapsQuery = urlencode($partner['name']);
                                        $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . $mapsQuery;
                                    ?>
                                    <a href="<?php echo $mapsUrl; ?>" target="_blank" rel="noopener">View Location</a>
                                </td>
                                <td><?php echo sanitize($partner['location_area'] ?? ''); ?></td>
                                <td>
                                    <a href="partner_details.php?id=<?php echo $partner['id']; ?>" class="btn btn-sm btn-primary">View</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var mapContainer = document.getElementById('partnerMap');
    if (!mapContainer || typeof L === 'undefined') {
        return;
    }

    var latInput = document.getElementById('partner_lat');
    var lngInput = document.getElementById('partner_lng');
    var urlInput = document.getElementById('website_url');
    var areaInput = document.getElementById('location_area');

    var searchInput = document.getElementById('partner_search');
    var searchBtn = document.getElementById('btnPartnerSearch');

    // Default view (e.g., Manila)
    var defaultLat = 14.5995;
    var defaultLng = 120.9842;

    var map = L.map('partnerMap').setView([defaultLat, defaultLng], 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    var marker = null;

    function setMarkerAndInputs(lat, lng, displayName) {
        if (marker) {
            marker.setLatLng([lat, lng]);
        } else {
            marker = L.marker([lat, lng]).addTo(map);
        }
        if (latInput) latInput.value = lat;
        if (lngInput) lngInput.value = lng;

        // Build a Google Maps URL for this coordinate and store in website_url
        if (urlInput) {
            var mapsUrl = 'https://www.google.com/maps/@' + lat + ',' + lng + ',17z';
            urlInput.value = mapsUrl;
        }

        // If we have a human-readable name from Nominatim, try to use it as Location Area
        if (areaInput && displayName) {
            // You can customize this: for now we take the first portion before the first comma
            var area = displayName.split(',')[0];
            areaInput.value = area.trim();
        }
    }

    map.on('click', function (e) {
        var lat = e.latlng.lat.toFixed(7);
        var lng = e.latlng.lng.toFixed(7);

        // Reverse geocode to get a descriptive name for Location Area
        var url = 'https://nominatim.openstreetmap.org/reverse?format=json&lat=' + lat + '&lon=' + lng;
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(function (response) { return response.json(); })
            .then(function (data) {
                var displayName = data && data.display_name ? data.display_name : '';
                setMarkerAndInputs(lat, lng, displayName);
            })
            .catch(function () {
                setMarkerAndInputs(lat, lng, '');
            });
    });

    function searchPartnerOnMap(query) {
        if (!query) {
            return;
        }

        var url = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(query);

        fetch(url, {
            headers: { 'Accept': 'application/json' }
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
            var displayName = result.display_name || '';

            map.setView([lat, lng], 17);
            setMarkerAndInputs(lat.toFixed(7), lng.toFixed(7), displayName);
        })
        .catch(function () {
            alert('There was a problem searching for that location.');
        });
    }

    if (searchBtn && searchInput) {
        searchBtn.addEventListener('click', function () {
            searchPartnerOnMap(searchInput.value.trim());
        });

        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                searchPartnerOnMap(searchInput.value.trim());
            }
        });
    }
});

// Search functionality for partners table
function filterPartners(query) {
    query = query.toLowerCase().trim();
    const rows = document.querySelectorAll('.table tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        if (query === '' || text.includes(query)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

document.getElementById('partner_filter').addEventListener('input', function () {
    filterPartners(this.value);
});
</script>
</body>
</html>