<?php
session_start();
require_once 'DBconfig.php';

if (!isset($_SESSION['username']) || !in_array($_SESSION['role'], ['coordinator', 'adviser'], true)) {
    header('Location: login.php');
    exit;
}

$student_db_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;
$section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;
$program_id = isset($_GET['program_id']) ? intval($_GET['program_id']) : 0;

if ($student_db_id == 0) {
    header('Location: coordinator_documents.php');
    exit;
}

// Handle document status update (coordinator only)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    if ($_SESSION['role'] !== 'coordinator') {
        header("Location: view_student_documents.php?student_id=$student_db_id&section_id=$section_id&program_id=$program_id");
        exit;
    }
    $doc_id = intval($_POST['document_id']);
    $new_status = $_POST['status'];
    $remarks = $_POST['remarks'] ?? '';

    // Fetch document_type for logging/monitoring
    $doc_type = null;
    $doc_stmt = $conn->prepare("SELECT document_type FROM student_documents WHERE id = ? AND student_id = ?");
    $doc_stmt->bind_param("ii", $doc_id, $student_db_id);
    $doc_stmt->execute();
    $doc_res = $doc_stmt->get_result();
    if ($doc_row = $doc_res->fetch_assoc()) {
        $doc_type = $doc_row['document_type'];
    }
    $doc_stmt->close();

    $update_query = "UPDATE student_documents SET status = ?, remarks = ?, updated_at = NOW() WHERE id = ?";
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bind_param("ssi", $new_status, $remarks, $doc_id);
    
    if ($update_stmt->execute()) {
        // Extra effect when rejected: log monitoring entry
        if ($new_status === 'Rejected' && $doc_type !== null) {
            $activity = 'Document ' . $doc_type . ' was rejected by coordinator';
            $mon_stmt = $conn->prepare("INSERT INTO monitoring (student_id, activity, document_type, status, submission_date) VALUES (?, ?, ?, 'Rejected', CURDATE())");
            if ($mon_stmt) {
                $mon_stmt->bind_param("iss", $student_db_id, $activity, $doc_type);
                $mon_stmt->execute();
                $mon_stmt->close();
            }
        }

        $_SESSION['success'] = "Document status updated successfully!";
    } else {
        $_SESSION['error'] = "Failed to update status.";
    }
    $update_stmt->close();
    
    header("Location: view_student_documents.php?student_id=$student_db_id&section_id=$section_id&program_id=$program_id");
    exit;
}

// Get complete student information
$student_query = "SELECT 
    s.*,
    sec.name as section_name,
    p.name as program_name,
    d.name as department_name
FROM students s
LEFT JOIN sections sec ON s.section_id = sec.id
LEFT JOIN programs p ON sec.program_id = p.id
LEFT JOIN departments d ON p.department_id = d.id
WHERE s.id = ?";

$stmt = $conn->prepare($student_query);
$stmt->bind_param("i", $student_db_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
    die("Student not found");
}

// Get all documents
$docs_query = "SELECT * FROM student_documents WHERE student_id = ? ORDER BY document_type";
$docs_stmt = $conn->prepare($docs_query);
$docs_stmt->bind_param("i", $student_db_id);
$docs_stmt->execute();
$docs_result = $docs_stmt->get_result();
$documents = [];
while ($doc = $docs_result->fetch_assoc()) {
    $documents[] = $doc;
}
$docs_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Documents - <?php echo htmlspecialchars($student['name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { background: #f8f9fc; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        .container { max-width: 1400px; margin-top: 2rem; }
        .card { border: none; border-radius: 10px; box-shadow: 0 0 15px rgba(0,0,0,0.05); margin-bottom: 1.5rem; }
        .card-header { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            color: white; 
            font-weight: 600; 
            border-radius: 10px 10px 0 0 !important;
            padding: 1rem 1.5rem;
        }
        .info-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem; }
        .info-item { padding: 1rem; background: #f8f9fc; border-radius: 8px; }
        .info-item label { font-weight: 600; color: #666; font-size: 0.85rem; margin-bottom: 0.25rem; display: block; }
        .info-item .value { font-size: 1rem; color: #333; }
        .status-badge { padding: 0.5rem 1rem; border-radius: 20px; font-weight: 600; display: inline-block; }
        .status-Approved { background: #d4edda; color: #155724; }
        .status-Pending { background: #fff3cd; color: #856404; }
        .status-Rejected { background: #f8d7da; color: #721c24; }
        .document-card { 
            border: 1px solid #e0e0e0; 
            border-radius: 8px; 
            padding: 1.5rem; 
            margin-bottom: 1rem; 
            background: white;
            transition: all 0.3s;
        }
        .document-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .btn-back { background: white; color: #667eea; border: 2px solid #667eea; }
        .btn-back:hover { background: #667eea; color: white; }
        .file-preview {
            max-width: 100%;
            height: 600px;
            border: 1px solid #ddd;
            border-radius: 8px;
            margin: 1rem 0;
        }
        .alert { border-radius: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="d-flex justify-content-between align-items-center">
            <h2><i class="bi bi-person-badge"></i> Student Document Management</h2>
            <?php if ($_SESSION['role'] === 'coordinator'): ?>
                <a href="coordinator_documents.php?program=<?php echo $program_id; ?>&section=<?php echo $section_id; ?>" class="btn btn-back">
                    <i class="bi bi-arrow-left"></i> Back to Section
                </a>
            <?php else: ?>
                <a href="adviser_panel.php" class="btn btn-back">
                    <i class="bi bi-arrow-left"></i> Back to Dashboard
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="container">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Student Information Card -->
        <div class="card">
            <div class="card-header">
                <i class="bi bi-person-circle"></i> Student Information
            </div>
            <div class="card-body">
                <div class="info-row">
                    <div class="info-item">
                        <label>Student ID</label>
                        <div class="value"><strong><?php echo htmlspecialchars($student['student_id']); ?></strong></div>
                    </div>
                    <div class="info-item">
                        <label>Full Name</label>
                        <div class="value"><?php echo htmlspecialchars($student['name']); ?></div>
                    </div>
                    <div class="info-item">
                        <label>Email Address</label>
                        <div class="value"><?php echo htmlspecialchars($student['email'] ?? 'Not provided'); ?></div>
                    </div>
                    <div class="info-item">
                        <label>Gender</label>
                        <div class="value"><?php echo htmlspecialchars($student['gender'] ?? 'Not specified'); ?></div>
                    </div>
                    <div class="info-item">
                        <label>Department</label>
                        <div class="value"><?php echo htmlspecialchars($student['department_name']); ?></div>
                    </div>
                    <div class="info-item">
                        <label>Program</label>
                        <div class="value"><?php echo htmlspecialchars($student['program_name']); ?></div>
                    </div>
                    <div class="info-item">
                        <label>Section</label>
                        <div class="value"><?php echo htmlspecialchars($student['section_name']); ?></div>
                    </div>
                    <div class="info-item">
                        <label>Company</label>
                        <div class="value"><?php echo htmlspecialchars($student['company'] ?? 'Not assigned'); ?></div>
                    </div>
                    <div class="info-item">
                        <label>OJT Hours</label>
                        <div class="value">
                            <?php echo $student['hours_completed']; ?> / <?php echo $student['total_hours']; ?> hours
                            <div class="progress mt-2" style="height: 20px;">
                                <?php $percentage = $student['total_hours'] > 0 ? round(($student['hours_completed'] / $student['total_hours']) * 100) : 0; ?>
                                <div class="progress-bar <?php echo $percentage >= 100 ? 'bg-success' : 'bg-primary'; ?>" 
                                     style="width: <?php echo min($percentage, 100); ?>%">
                                    <?php echo $percentage; ?>%
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="info-item">
                        <label>Enrollment Date</label>
                        <div class="value"><?php echo date('F d, Y', strtotime($student['created_at'])); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Documents Card -->
        <div class="card">
            <div class="card-header">
                <i class="bi bi-file-earmark-text"></i> Submitted Documents (<?php echo count($documents); ?>)
            </div>
            <div class="card-body">
                <?php if (count($documents) > 0): ?>
                    <?php foreach ($documents as $doc): ?>
                        <div class="document-card">
                            <div class="row align-items-center">
                                <div class="col-md-3">
                                    <h5><i class="bi bi-file-earmark-pdf text-danger"></i> <?php echo htmlspecialchars($doc['document_type']); ?></h5>
                                    <span class="status-badge status-<?php echo $doc['status']; ?>">
                                        <i class="bi bi-<?php echo $doc['status'] == 'Approved' ? 'check-circle' : ($doc['status'] == 'Rejected' ? 'x-circle' : 'clock'); ?>"></i>
                                        <?php echo $doc['status']; ?>
                                    </span>
                                </div>
                                <div class="col-md-3">
                                    <label><i class="bi bi-calendar"></i> Submitted:</label>
                                    <div><?php echo $doc['date_submitted'] ? date('M d, Y', strtotime($doc['date_submitted'])) : 'N/A'; ?></div>
                                    <label class="mt-2"><i class="bi bi-clock-history"></i> Last Updated:</label>
                                    <div><?php echo date('M d, Y H:i', strtotime($doc['updated_at'])); ?></div>
                                </div>
                                <div class="col-md-3">
                                    <label><i class="bi bi-paperclip"></i> File:</label>
                                    <?php if ($doc['file_path']): ?>
                                        <div>
                                            <a href="../../student/view_document.php?id=<?php echo (int)$doc['id']; ?>" 
                                               target="_blank" 
                                               class="btn btn-sm btn-primary">
                                                <i class="bi bi-eye"></i> View Document
                                            </a>
                                            <a href="../../uploads/student_documents/<?php echo htmlspecialchars($doc['file_path']); ?>" 
                                               download
                                               class="btn btn-sm btn-secondary">
                                                <i class="bi bi-download"></i> Download
                                            </a>
                                        </div>
                                        <small class="text-muted d-block mt-1"><?php echo htmlspecialchars($doc['file_path']); ?></small>
                                    <?php else: ?>
                                        <div class="text-muted">No file uploaded</div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-3">
                                    <?php if ($_SESSION['role'] === 'coordinator'): ?>
                                        <button class="btn btn-warning w-100" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#updateModal<?php echo $doc['id']; ?>">
                                            <i class="bi bi-pencil-square"></i> Update Status
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <?php if ($doc['remarks']): ?>
                                <div class="mt-3">
                                    <label><i class="bi bi-chat-left-text"></i> <strong>Coordinator Remarks:</strong></label>
                                    <div class="alert alert-info mb-0 mt-2">
                                        <?php echo nl2br(htmlspecialchars($doc['remarks'])); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($_SESSION['role'] === 'coordinator'): ?>
                        <!-- Update Status Modal (coordinator only) -->
                        <div class="modal fade" id="updateModal<?php echo $doc['id']; ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <form method="POST">
                                        <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                                            <h5 class="modal-title">
                                                <i class="bi bi-pencil-square"></i> Update Status - <?php echo htmlspecialchars($doc['document_type']); ?>
                                            </h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <input type="hidden" name="document_id" value="<?php echo $doc['id']; ?>">
                                            
                                            <?php if ($doc['file_path']): ?>
                                                <div class="mb-3">
                                                    <label class="form-label"><i class="bi bi-file-earmark-pdf"></i> Document Preview:</label>
                                                    <div class="text-center">
                                                        <a href="../../student/view_document.php?id=<?php echo (int)$doc['id']; ?>" 
                                                           target="_blank" 
                                                           class="btn btn-primary btn-lg">
                                                            <i class="bi bi-eye"></i> Open Document in New Tab
                                                        </a>
                                                    </div>
                                                    <iframe src="../../student/view_document.php?id=<?php echo (int)$doc['id']; ?>" 
                                                            class="file-preview"></iframe>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="mb-3">
                                                <label class="form-label"><i class="bi bi-flag"></i> Status *</label>
                                                <select name="status" class="form-select form-select-lg" required>
                                                    <option value="Pending" <?php echo $doc['status'] == 'Pending' ? 'selected' : ''; ?>>
                                                        🕐 Pending - Under Review
                                                    </option>
                                                    <option value="Approved" <?php echo $doc['status'] == 'Approved' ? 'selected' : ''; ?>>
                                                        ✅ Approved - Document Accepted
                                                    </option>
                                                    <option value="Rejected" <?php echo $doc['status'] == 'Rejected' ? 'selected' : ''; ?>>
                                                        ❌ Rejected - Needs Revision
                                                    </option>
                                                </select>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label"><i class="bi bi-chat-dots"></i> Remarks / Feedback (Optional)</label>
                                                <textarea name="remarks" class="form-control" rows="4" placeholder="Add feedback or reasons for approval/rejection..."><?php echo htmlspecialchars($doc['remarks'] ?? ''); ?></textarea>
                                                <small class="text-muted">Students can see these remarks to understand your decision.</small>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                <i class="bi bi-x"></i> Cancel
                                            </button>
                                            <button type="submit" name="update_status" class="btn btn-success">
                                                <i class="bi bi-check-circle"></i> Save Changes
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-inbox" style="font-size: 4rem; color: #ccc;"></i>
                        <p class="text-muted mt-3">No documents have been submitted yet.</p>
                        <p class="text-muted">This student needs to login to the student portal and upload their required documents.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>
