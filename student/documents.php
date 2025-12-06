<?php
session_start();
require_once 'auth/check_auth.php';
require_once '../admin/PHP/DBconfig.php';

$student_id = $_SESSION['student_id'];

// Get all required documents
$required_docs = [
    'Registration' => 'Registration Form',
    'Monitoring' => 'Monitoring Sheet',
    'Recommendation' => 'Recommendation Letter',
    'Acceptance' => 'Acceptance Letter',
    'Training Plan' => 'Training Plan',
    'Viewer' => 'Document Viewer',
    'MCA' => 'MCA Form',
    'Evaluation' => 'Company Evaluation'
];

// Get student's submitted documents
$query = "SELECT * FROM student_documents WHERE student_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

$submitted_docs = [];
while ($row = $result->fetch_assoc()) {
    $submitted_docs[$row['document_type']] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documents - Student Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../admin/css/dash.css">
    <style>
        /* Filter Tabs */
        .filter-tabs {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-bottom: 1rem;
        }
        .filter-tab {
            padding: 0.4rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            border: 1px solid #e2e8f0;
            background: white;
            color: #64748b;
            cursor: pointer;
            transition: all 0.2s;
        }
        .filter-tab:hover {
            border-color: #10b981;
            color: #10b981;
        }
        .filter-tab.active {
            background: #10b981;
            border-color: #10b981;
            color: white;
        }
        .filter-tab .count {
            background: rgba(0,0,0,0.1);
            padding: 0.1rem 0.4rem;
            border-radius: 10px;
            font-size: 0.7rem;
            margin-left: 0.35rem;
        }
        .filter-tab.active .count {
            background: rgba(255,255,255,0.25);
        }
        
        /* Document Grid */
        .doc-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 1rem;
        }
        .doc-card {
            background: rgba(255,255,255,0.95);
            border-radius: 12px;
            padding: 1.25rem;
            border: 1px solid rgba(16, 185, 129, 0.1);
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
            transition: all 0.2s;
            display: flex;
            flex-direction: column;
        }
        .doc-card:hover {
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.1);
            border-color: rgba(16, 185, 129, 0.3);
        }
        .doc-card.hidden { display: none; }
        .doc-card .doc-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 0.75rem;
        }
        .doc-card .doc-title {
            font-weight: 600;
            color: #1e293b;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .doc-card .doc-title i { color: #10b981; }
        
        /* Status Pills with Icons */
        .status-pill {
            padding: 0.3rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
        .status-pill.approved { background: rgba(16, 185, 129, 0.1); color: #059669; }
        .status-pill.pending { background: rgba(245, 158, 11, 0.1); color: #d97706; }
        .status-pill.missing { background: rgba(239, 68, 68, 0.1); color: #dc2626; }
        .status-pill.rejected { background: rgba(239, 68, 68, 0.15); color: #dc2626; }
        
        /* Document Meta & Body */
        .doc-body { flex: 1; }
        .doc-meta { 
            font-size: 0.85rem; 
            color: #64748b; 
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }
        .doc-remarks {
            background: #f8fafc;
            border-left: 3px solid #e2e8f0;
            padding: 0.5rem 0.75rem;
            font-size: 0.8rem;
            color: #64748b;
            margin: 0.5rem 0;
            border-radius: 0 6px 6px 0;
        }
        .doc-remarks.rejected-remarks {
            border-left-color: #ef4444;
            background: rgba(239, 68, 68, 0.05);
        }
        .doc-helper {
            background: rgba(16, 185, 129, 0.05);
            border: 1px dashed rgba(16, 185, 129, 0.3);
            padding: 0.75rem;
            border-radius: 8px;
            font-size: 0.8rem;
            color: #64748b;
            margin-top: 0.5rem;
        }
        .doc-helper a {
            color: #10b981;
            font-weight: 500;
        }
        .doc-actions { 
            display: flex; 
            gap: 0.5rem; 
            flex-wrap: wrap;
            margin-top: auto;
            padding-top: 0.75rem;
        }
        
        /* Upload Zone */
        .upload-zone {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.05) 0%, rgba(16, 185, 129, 0.02) 100%);
            border: 2px dashed rgba(16, 185, 129, 0.3);
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.2s;
        }
        .upload-zone:hover {
            border-color: #10b981;
            background: rgba(16, 185, 129, 0.08);
        }
        .upload-zone input[type="file"] { display: none; }
        .upload-zone label {
            cursor: pointer;
            color: #10b981;
            font-weight: 500;
        }
        .upload-zone i { font-size: 2rem; color: #10b981; margin-bottom: 0.5rem; }
        
        /* Empty Filter State */
        .no-results {
            text-align: center;
            padding: 3rem;
            color: #94a3b8;
            display: none;
        }
        .no-results.show { display: block; }
        .no-results i { font-size: 3rem; margin-bottom: 1rem; opacity: 0.5; }
    </style>
</head>
<body>

<header class="header">
    <a href="dashboard.php" class="header-logo-link">
        <img src="../admin/image/PLSP.png" alt="Logo" class="header-logo">
    </a>
    <div class="search-bar">
        <i class="bi bi-search"></i>
        <input type="text" placeholder="Search documents..." id="searchDocs" onkeyup="filterDocs(this.value)">
    </div>
    <div class="header-icons">
        <a href="announcements.php" title="Announcements"><i class="bi bi-bell"></i></a>
        <a href="profile.php" title="Profile"><i class="bi bi-person-circle"></i></a>
    </div>
</header>

<div class="main-container">
    <nav class="sidebar">
        <ul>
            <li><a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li><a href="documents.php" class="active"><i class="bi bi-folder2-open"></i> Documents</a></li>
            <li><a href="announcements.php"><i class="bi bi-megaphone"></i> Announcements</a></li>
            <li><a href="attendance.php"><i class="bi bi-calendar-check"></i> Attendance</a></li>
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
                <h1><i class="bi bi-folder2-open me-2"></i>My Documents</h1>
                <p>Submit and track your OJT requirements</p>
            </div>
            <span class="badge badge-primary">PDF only • Max 20MB</span>
        </header>

        <?php 
        // Capture flash messages for toast notifications
        $flashSuccess = isset($_SESSION['success']) ? $_SESSION['success'] : null;
        $flashError = isset($_SESSION['error']) ? $_SESSION['error'] : null;
        if ($flashSuccess) unset($_SESSION['success']);
        if ($flashError) unset($_SESSION['error']);
        ?>

        <!-- Bulk Upload Card -->
        <div class="card card-glass mb-4" id="bulkUpload">
            <div class="card-header">
                <h3 class="mb-0"><i class="bi bi-cloud-arrow-up me-2"></i>Bulk Upload</h3>
            </div>
            <div class="card-body">
                <form id="bulkUploadForm" action="actions/upload_documents_bulk.php" method="POST" enctype="multipart/form-data" data-confirm="upload">
                    <div class="upload-zone mb-3">
                        <i class="bi bi-file-earmark-arrow-up d-block"></i>
                        <input type="file" name="documents[]" id="bulk_documents" accept=".pdf" multiple required>
                        <label for="bulk_documents">Click to select PDF files or drag & drop</label>
                        <p class="text-muted small mt-2 mb-0">
                            Files are auto-matched by name: <strong>registration</strong>, <strong>monitoring</strong>, 
                            <strong>recommendation</strong>, <strong>acceptance</strong>, <strong>training</strong>, <strong>viewer</strong>, <strong>mca</strong>
                        </p>
                    </div>
                    <button type="submit" id="bulkUploadButton" class="btn btn-success">
                        <i class="bi bi-upload me-1"></i>Submit all Files
                    </button>
                    <div id="uploadReviewContainer" class="mt-3" style="display: none;"></div>
                    <div id="uploadProgressContainer" class="mt-3" style="display: none;"></div>
                </form>
            </div>
        </div>

        <!-- Documents Grid -->
        <?php
        // Count documents by status for filter tabs
        $statusCounts = ['all' => 0, 'approved' => 0, 'pending' => 0, 'missing' => 0, 'rejected' => 0];
        foreach ($required_docs as $type => $name) {
            $doc = isset($submitted_docs[$type]) ? $submitted_docs[$type] : null;
            $status = $doc ? strtolower($doc['status']) : 'missing';
            $statusCounts['all']++;
            if (isset($statusCounts[$status])) $statusCounts[$status]++;
        }
        ?>
        <div class="card card-glass">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h3 class="mb-0"><i class="bi bi-files me-2"></i>Required Documents</h3>
                <span class="badge bg-secondary"><?php echo count($required_docs); ?> documents</span>
            </div>
            <div class="card-body">
                <!-- Filter Tabs -->
                <div class="filter-tabs" id="filterTabs">
                    <button class="filter-tab active" data-filter="all">
                        All<span class="count"><?php echo $statusCounts['all']; ?></span>
                    </button>
                    <button class="filter-tab" data-filter="approved">
                        <i class="bi bi-check-circle"></i> Approved<span class="count"><?php echo $statusCounts['approved']; ?></span>
                    </button>
                    <button class="filter-tab" data-filter="pending">
                        <i class="bi bi-hourglass-split"></i> Pending<span class="count"><?php echo $statusCounts['pending']; ?></span>
                    </button>
                    <button class="filter-tab" data-filter="missing">
                        <i class="bi bi-exclamation-circle"></i> Missing<span class="count"><?php echo $statusCounts['missing']; ?></span>
                    </button>
                    <button class="filter-tab" data-filter="rejected">
                        <i class="bi bi-x-circle"></i> Rejected<span class="count"><?php echo $statusCounts['rejected']; ?></span>
                    </button>
                </div>

                <div class="doc-grid" id="docGrid">
                    <?php foreach ($required_docs as $type => $name): ?>
                        <?php 
                        $doc = isset($submitted_docs[$type]) ? $submitted_docs[$type] : null;
                        $status = $doc ? $doc['status'] : 'Missing';
                        $statusClass = strtolower($status);
                        $statusIcon = match($statusClass) {
                            'approved' => 'bi-check-circle-fill',
                            'pending' => 'bi-hourglass-split',
                            'rejected' => 'bi-exclamation-triangle-fill',
                            default => 'bi-exclamation-circle-fill'
                        };
                        ?>
                        <div class="doc-card" data-name="<?php echo strtolower($name); ?>" data-status="<?php echo $statusClass; ?>">
                            <div class="doc-header">
                                <div class="doc-title">
                                    <i class="bi bi-file-earmark-pdf"></i>
                                    <?php echo $name; ?>
                                </div>
                                <span class="status-pill <?php echo $statusClass; ?>">
                                    <i class="bi <?php echo $statusIcon; ?>"></i>
                                    <?php echo $status; ?>
                                </span>
                            </div>
                            <div class="doc-body">
                                <?php if ($doc): ?>
                                    <div class="doc-meta">
                                        <i class="bi bi-calendar3"></i>
                                        Submitted: <?php echo date('M d, Y', strtotime($doc['date_submitted'])); ?>
                                    </div>
                                    <?php if ($doc['remarks']): ?>
                                        <div class="doc-remarks <?php echo $statusClass === 'rejected' ? 'rejected-remarks' : ''; ?>">
                                            <i class="bi bi-chat-left-text me-1"></i>
                                            <?php echo htmlspecialchars($doc['remarks']); ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="doc-actions">
                                        <?php if ($doc['file_path']): ?>
                                            <a href="view_document.php?id=<?php echo (int)$doc['id']; ?>" 
                                               target="_blank" class="btn btn-sm btn-outline-success">
                                                <i class="bi bi-eye me-1"></i>View
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($status === 'Rejected'): ?>
                                            <form action="actions/delete_document.php" method="POST" class="d-inline" 
                                                  onsubmit="return confirm('Remove this document to upload a new one?');">
                                                <input type="hidden" name="document_id" value="<?php echo (int)$doc['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    <i class="bi bi-trash me-1"></i>Remove
                                                </button>
                                            </form>
                                            <a href="#bulkUpload" class="btn btn-sm btn-outline-secondary">
                                                <i class="bi bi-arrow-up-circle me-1"></i>Re-upload
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="doc-helper">
                                        <i class="bi bi-lightbulb me-1"></i>
                                        Upload this document using the <a href="#bulkUpload">Bulk Upload</a> section above. 
                                        Name your file with "<strong><?php echo strtolower($type); ?></strong>" for auto-matching.
                                    </div>
                                <?php endif; ?>
                                <div class="mt-2 upload-progress-wrapper" data-doc-type="<?php echo htmlspecialchars($type); ?>" style="display: none;">
                                    <div class="progress">
                                        <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%;">0%</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- No Results Message -->
                <div class="no-results" id="noResults">
                    <i class="bi bi-folder-x d-block"></i>
                    <p>No documents match your filter</p>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- Bulk Upload Review Modal -->
<div class="modal fade" id="uploadReviewModal" tabindex="-1" aria-labelledby="uploadReviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success border-0">
                <h5 class="modal-title text-white fw-semibold" id="uploadReviewModalLabel">Review Files Before Upload</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2" style="font-size: 14px;">Please confirm the files and their detected requirements:</p>
                <div id="uploadReviewBody"></div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-success" id="confirmUploadButton">Confirm &amp; Upload</button>
            </div>
        </div>
    </div>
</div>

<!-- Toast Container (must be before scripts) -->
<div class="toast-container" id="toastContainer"></div>
<style>
    .toast-container {
        position: fixed;
        bottom: 1.5rem;
        right: 1.5rem;
        z-index: 1100;
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }
    .toast-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 1rem 1.25rem;
        border-radius: 12px;
        background: white;
        box-shadow: 0 10px 40px rgba(0,0,0,0.15);
        min-width: 300px;
        max-width: 400px;
        animation: slideInRight 0.3s ease;
    }
    .toast-item.toast-success { border-left: 4px solid #10b981; }
    .toast-item.toast-error { border-left: 4px solid #ef4444; }
    .toast-item.toast-info { border-left: 4px solid #3b82f6; }
    .toast-item .toast-icon { font-size: 1.25rem; }
    .toast-item.toast-success .toast-icon { color: #10b981; }
    .toast-item.toast-error .toast-icon { color: #ef4444; }
    .toast-item.toast-info .toast-icon { color: #3b82f6; }
    .toast-item .toast-message { flex: 1; font-size: 0.9rem; color: #1e293b; }
    .toast-item .toast-close {
        background: none; border: none; color: #94a3b8; cursor: pointer; font-size: 1.25rem;
    }
    @keyframes slideInRight {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    .toast-item.hiding { animation: slideOutRight 0.3s ease forwards; }
    @keyframes slideOutRight {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
    @media (max-width: 768px) {
        .toast-container { left: 1rem; right: 1rem; bottom: 1rem; }
        .toast-item { min-width: auto; max-width: none; }
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
let currentFilter = 'all';
let currentSearch = '';

// Filter by status tabs
document.querySelectorAll('.filter-tab').forEach(tab => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        currentFilter = tab.dataset.filter;
        applyFilters();
    });
});

// Search filter
document.getElementById('searchDocs').addEventListener('input', function() {
    currentSearch = this.value.toLowerCase().trim();
    applyFilters();
});

function applyFilters() {
    let visibleCount = 0;
    document.querySelectorAll('.doc-card').forEach(card => {
        const name = card.dataset.name;
        const status = card.dataset.status;
        
        const matchesSearch = !currentSearch || name.includes(currentSearch);
        const matchesFilter = currentFilter === 'all' || status === currentFilter;
        
        if (matchesSearch && matchesFilter) {
            card.classList.remove('hidden');
            card.style.display = '';
            visibleCount++;
        } else {
            card.classList.add('hidden');
            card.style.display = 'none';
        }
    });
    
    // Show/hide no results message
    document.getElementById('noResults').classList.toggle('show', visibleCount === 0);
}

// Legacy function for header search
function filterDocs(query) {
    currentSearch = query.toLowerCase().trim();
    applyFilters();
}

// Toast System
function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    const icons = {
        success: 'bi-check-circle-fill',
        error: 'bi-exclamation-circle-fill',
        info: 'bi-info-circle-fill'
    };
    
    const toast = document.createElement('div');
    toast.className = `toast-item toast-${type}`;
    toast.innerHTML = `
        <i class="bi ${icons[type]} toast-icon"></i>
        <span class="toast-message">${message}</span>
        <button class="toast-close" aria-label="Close">&times;</button>
    `;
    
    container.appendChild(toast);
    
    toast.querySelector('.toast-close').addEventListener('click', () => {
        toast.classList.add('hiding');
        setTimeout(() => toast.remove(), 300);
    });
    
    setTimeout(() => {
        if (toast.parentNode) {
            toast.classList.add('hiding');
            setTimeout(() => toast.remove(), 300);
        }
    }, 5000);
}

// Show flash messages as toasts
<?php if ($flashSuccess): ?>
    showToast(<?php echo json_encode($flashSuccess); ?>, 'success');
<?php endif; ?>
<?php if ($flashError): ?>
    showToast(<?php echo json_encode($flashError); ?>, 'error');
<?php endif; ?>

// Bulk upload review + per-document progress (adapted from Codes/student/documents.php)
document.addEventListener('DOMContentLoaded', function () {
    var bulkForm = document.getElementById('bulkUploadForm');
    var bulkButton = document.getElementById('bulkUploadButton');
    var fileInput = document.getElementById('bulk_documents');
    var reviewContainer = document.getElementById('uploadReviewContainer');
    var progressContainer = document.getElementById('uploadProgressContainer');

    // Map of filename keywords to document types (must match PHP mapping in upload_documents_bulk.php)
    var typeMap = {
        // Registration
        'registration': 'Registration',
        'reg': 'Registration',
        // Monitoring
        'monitor': 'Monitoring',
        'mon': 'Monitoring',
        // Recommendation
        'recommend': 'Recommendation',
        'rec': 'Recommendation',
        // Acceptance
        'acceptance': 'Acceptance',
        'acc': 'Acceptance',
        // Training Plan
        'training': 'Training Plan',
        'train': 'Training Plan',
        'tp': 'Training Plan',
        'plan': 'Training Plan',
        // Viewer / Document Viewer
        'viewer': 'Viewer',
        'view': 'Viewer',
        // MCA form
        'mca': 'MCA',
        'mcaf': 'MCA'
    };

    // Map document types to their progress bar elements in each card
    var docProgressMap = {};
    var progressWrappers = document.querySelectorAll('.upload-progress-wrapper');
    Array.prototype.forEach.call(progressWrappers, function (wrapper) {
        var docType = wrapper.getAttribute('data-doc-type');
        if (!docType) return;
        var bar = wrapper.querySelector('.progress-bar');
        if (bar) {
            docProgressMap[docType] = {
                wrapper: wrapper,
                bar: bar
            };
        }
    });

    // Bulk Upload Review Modal (inline lightweight modal for this page)
    var reviewModalEl = document.getElementById('uploadReviewModal');
    var reviewModalBody = document.getElementById('uploadReviewBody');
    var confirmUploadButton = document.getElementById('confirmUploadButton');

    if (fileInput && reviewModalEl && reviewModalBody && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        fileInput.addEventListener('change', function () {
            reviewModalBody.innerHTML = '';

            var files = fileInput.files;
            if (!files || files.length === 0) {
                return;
            }

            var list = document.createElement('div');
            list.className = 'file-review-list';

            Array.prototype.forEach.call(files, function (file, index) {
                var item = document.createElement('div');
                item.style.fontSize = '13px';
                item.className = 'mb-1';

                var lowerName = file.name.toLowerCase();
                var detectedType = null;

                for (var keyword in typeMap) {
                    if (Object.prototype.hasOwnProperty.call(typeMap, keyword)) {
                        if (lowerName.indexOf(keyword) !== -1) {
                            detectedType = typeMap[keyword];
                            break;
                        }
                    }
                }

                var label = (index + 1) + '. ' + file.name + ' - ';
                if (detectedType) {
                    label += '[Will upload as: ' + detectedType + ']';
                } else {
                    label += '[Cannot detect requirement - please rename file]';
                }

                item.textContent = label;
                list.appendChild(item);
            });
            reviewModalBody.appendChild(list);

            var reviewModal = new bootstrap.Modal(reviewModalEl);
            reviewModal.show();
        });
    }

    if (bulkForm && bulkButton && fileInput) {
        bulkForm.addEventListener('submit', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation(); // prevent other listeners (confirmation handler) from re-intercepting

            if (!bulkForm.checkValidity()) {
                bulkForm.reportValidity();
                return;
            }

            var files = fileInput.files;
            if (!files || files.length === 0) {
                return;
            }

            bulkButton.disabled = true;

            // Upload files sequentially so each one updates the matching document card's progress bar
            var uploadFileAtIndex = function (index) {
                if (index >= files.length) {
                    setTimeout(function () {
                        window.location.reload();
                    }, 800);
                    return;
                }

                var file = files[index];
                var lowerName = file.name.toLowerCase();
                var documentType = null;

                for (var keyword in typeMap) {
                    if (Object.prototype.hasOwnProperty.call(typeMap, keyword)) {
                        if (lowerName.indexOf(keyword) !== -1) {
                            documentType = typeMap[keyword];
                            break;
                        }
                    }
                }

                var progressEntry = documentType && docProgressMap[documentType] ? docProgressMap[documentType] : null;
                if (progressEntry) {
                    progressEntry.wrapper.style.display = 'block';
                    progressEntry.bar.style.width = '0%';
                    progressEntry.bar.textContent = '0%';
                }

                var xhr = new XMLHttpRequest();
                xhr.open('POST', bulkForm.action, true);

                xhr.upload.addEventListener('progress', function (event) {
                    if (event.lengthComputable && progressEntry) {
                        var percent = Math.round((event.loaded / event.total) * 100);
                        progressEntry.bar.style.width = percent + '%';
                        progressEntry.bar.textContent = percent + '%';
                    }
                });

                xhr.onreadystatechange = function () {
                    if (xhr.readyState === 4) {
                        if (progressEntry) {
                            progressEntry.bar.style.width = '100%';
                            progressEntry.bar.textContent = '100%';
                        }
                        uploadFileAtIndex(index + 1);
                    }
                };

                var formData = new FormData();
                formData.append('documents[]', file, file.name);
                xhr.send(formData);
            };

            uploadFileAtIndex(0);
        });
    }

    // Allow starting the upload directly from the review modal
    if (confirmUploadButton && bulkForm && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        confirmUploadButton.addEventListener('click', function () {
            var instance = bootstrap.Modal.getInstance(reviewModalEl) || new bootstrap.Modal(reviewModalEl);
            instance.hide();
            bulkForm.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        });
    }
});
</script>

<style>
    /* Upload Confirmation Modal */
    .upload-confirm-modal {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.5);
        z-index: 1200;
        align-items: center;
        justify-content: center;
        padding: 1rem;
    }
    .upload-confirm-modal.show { display: flex; }
    .upload-confirm-dialog {
        background: white;
        border-radius: 16px;
        max-width: 420px;
        width: 100%;
        box-shadow: 0 20px 60px rgba(0,0,0,0.2);
        animation: modalSlideIn 0.2s ease;
    }
    @keyframes modalSlideIn {
        from { opacity: 0; transform: scale(0.95) translateY(-10px); }
        to { opacity: 1; transform: scale(1) translateY(0); }
    }
    .upload-confirm-header {
        padding: 1.25rem 1.5rem;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    .upload-confirm-header .modal-icon {
        width: 44px; height: 44px;
        background: rgba(59, 130, 246, 0.1);
        color: #3b82f6;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
    }
    .upload-confirm-header h4 { margin: 0; font-size: 1.1rem; color: #1e293b; }
    .upload-confirm-body {
        padding: 1.5rem;
    }
    .upload-confirm-body .file-list {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 0.75rem 1rem;
        margin-bottom: 1rem;
        max-height: 150px;
        overflow-y: auto;
    }
    .upload-confirm-body .file-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.9rem;
        color: #334155;
        padding: 0.25rem 0;
    }
    .upload-confirm-body .file-item i { color: #ef4444; }
    .upload-confirm-body .warning-text {
        font-size: 0.85rem;
        color: #64748b;
        display: flex;
        align-items: flex-start;
        gap: 0.5rem;
    }
    .upload-confirm-body .warning-text i { color: #f59e0b; margin-top: 0.15rem; }
    .upload-confirm-footer {
        padding: 1rem 1.5rem;
        border-top: 1px solid #e2e8f0;
        display: flex;
        justify-content: flex-end;
        gap: 0.75rem;
    }
</style>

<!-- Upload Confirmation Modal -->
<div class="upload-confirm-modal" id="uploadConfirmModal" role="dialog" aria-modal="true" aria-labelledby="uploadConfirmTitle">
    <div class="upload-confirm-dialog">
        <div class="upload-confirm-header">
            <div class="modal-icon"><i class="bi bi-cloud-arrow-up"></i></div>
            <h4 id="uploadConfirmTitle">Confirm Upload</h4>
        </div>
        <div class="upload-confirm-body">
            <p class="mb-2"><strong>You are about to upload:</strong></p>
            <div class="file-list" id="uploadFileList">
                <!-- File names inserted here -->
            </div>
            <div class="warning-text">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <span>Please make sure these are the correct documents and in PDF format before proceeding.</span>
            </div>
        </div>
        <div class="upload-confirm-footer">
            <button type="button" class="btn btn-outline-secondary" id="uploadCancelBtn">Cancel</button>
            <button type="button" class="btn btn-success" id="uploadConfirmBtn">
                <i class="bi bi-check-lg me-1"></i>Yes, Upload
            </button>
        </div>
    </div>
</div>

<script>
// Upload Confirmation Logic
let currentUploadForm = null;
const uploadModal = document.getElementById('uploadConfirmModal');
const uploadFileList = document.getElementById('uploadFileList');
const uploadCancelBtn = document.getElementById('uploadCancelBtn');
const uploadConfirmBtn = document.getElementById('uploadConfirmBtn');

// Intercept all upload forms
document.querySelectorAll('form[data-confirm="upload"]').forEach(form => {
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Find file input(s)
        const fileInputs = form.querySelectorAll('input[type="file"]');
        let hasFiles = false;
        let fileListHTML = '';
        
        fileInputs.forEach(input => {
            if (input.files && input.files.length > 0) {
                hasFiles = true;
                for (let i = 0; i < input.files.length; i++) {
                    const file = input.files[i];
                    const isPdf = file.name.toLowerCase().endsWith('.pdf');
                    fileListHTML += `<div class="file-item">
                        <i class="bi bi-file-earmark-pdf"></i>
                        <span>${file.name}</span>
                        ${!isPdf ? '<span class="badge bg-warning text-dark ms-auto">Not PDF</span>' : ''}
                    </div>`;
                }
            }
        });
        
        if (!hasFiles) {
            // Let browser handle validation
            form.reportValidity();
            return;
        }
        
        // Store form reference and show modal
        currentUploadForm = form;
        uploadFileList.innerHTML = fileListHTML;
        uploadModal.classList.add('show');
        uploadConfirmBtn.focus();
    });
});

// Cancel button
uploadCancelBtn?.addEventListener('click', () => {
    uploadModal.classList.remove('show');
    currentUploadForm = null;
});

// Confirm button
uploadConfirmBtn?.addEventListener('click', () => {
    if (currentUploadForm) {
        uploadModal.classList.remove('show');
        // Submit form programmatically (bypass the listener)
        currentUploadForm.removeAttribute('data-confirm');
        currentUploadForm.submit();
    }
});

// Close on backdrop click
uploadModal?.addEventListener('click', (e) => {
    if (e.target === uploadModal) {
        uploadModal.classList.remove('show');
        currentUploadForm = null;
    }
});

// Close on Escape key
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && uploadModal?.classList.contains('show')) {
        uploadModal.classList.remove('show');
        currentUploadForm = null;
    }
});
</script>
</body>
</html>
