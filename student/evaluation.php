<?php
session_start();
require_once 'auth/check_auth.php';
require_once '../admin/PHP/DBconfig.php';

if (!isset($_SESSION['student_id'])) {
    header('Location: login.php');
    exit;
}

$student_id = $_SESSION['student_id'];

// Fetch student record (includes company info)
$stmt = $conn->prepare('SELECT * FROM students WHERE id = ?');
$stmt->bind_param('i', $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

$companyName = isset($student['company']) ? trim($student['company']) : '';

// Get unread announcements count for header badge
$ann_query = "SELECT COUNT(*) as unread FROM announcement_recipients ar
              JOIN announcements a ON ar.announcement_id = a.id
              WHERE ar.recipient_id = ? AND ar.is_read = 0";
$ann_stmt = $conn->prepare($ann_query);
$ann_stmt->bind_param('i', $student_id);
$ann_stmt->execute();
$unread_count = $ann_stmt->get_result()->fetch_assoc()['unread'];
$ann_stmt->close();

$successMsg = '';
$errorMsg = '';

// Check if this student already has an Evaluation document recorded
$hasEvaluationDoc = false;
$docCheckSql = "SELECT id FROM student_documents WHERE student_id = ? AND document_type = 'Evaluation' LIMIT 1";
$docStmt = $conn->prepare($docCheckSql);
if ($docStmt) {
    $docStmt->bind_param('i', $student_id);
    $docStmt->execute();
    $docRes = $docStmt->get_result();
    if ($docRes && $docRes->num_rows > 0) {
        $hasEvaluationDoc = true;
    }
    $docStmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($hasEvaluationDoc) {
        $errorMsg = 'You have already submitted a company evaluation.';
    } else {
    if ($companyName === '') {
        $errorMsg = 'You do not have a registered company to evaluate.';
    } else {
        $overall    = isset($_POST['rating_overall']) ? (int)$_POST['rating_overall'] : 0;
        $comm       = isset($_POST['rating_communication']) && $_POST['rating_communication'] !== '' ? (int)$_POST['rating_communication'] : null;
        $training   = isset($_POST['rating_training_quality']) && $_POST['rating_training_quality'] !== '' ? (int)$_POST['rating_training_quality'] : null;
        $work_env   = isset($_POST['rating_work_environment']) && $_POST['rating_work_environment'] !== '' ? (int)$_POST['rating_work_environment'] : null;
        $strengths  = trim($_POST['strengths'] ?? '');
        $weaknesses = trim($_POST['weaknesses'] ?? '');
        $recs       = trim($_POST['recommendations'] ?? '');

        // Determine company_id by matching student's company name to partners table (if possible)
        $company_id = 0;
        if ($companyName !== '') {
            $lookup = $conn->prepare('SELECT id FROM partners WHERE name = ? LIMIT 1');
            if ($lookup) {
                $lookup->bind_param('s', $companyName);
                $lookup->execute();
                $res = $lookup->get_result();
                if ($res && ($row = $res->fetch_assoc())) {
                    $company_id = (int)$row['id'];
                }
                $lookup->close();
            }
        }

        if ($overall >= 1 && $overall <= 5) {
            // Determine department_id from student record
            $department_id  = isset($student['department_id']) ? (int)$student['department_id'] : 0;

            // Try to find the coordinator for this department
            $coordinator_id = 0;
            if ($department_id > 0) {
                $coordStmt = $conn->prepare('SELECT id FROM users WHERE department_id = ? AND role = "coordinator" LIMIT 1');
                if ($coordStmt) {
                    $coordStmt->bind_param('i', $department_id);
                    $coordStmt->execute();
                    $coordRes = $coordStmt->get_result();
                    if ($coordRes && ($cRow = $coordRes->fetch_assoc())) {
                        $coordinator_id = (int)$cRow['id'];
                    }
                    $coordStmt->close();
                }
            }

            // Insert into company_evaluations using actual table schema
            $sql = "INSERT INTO company_evaluations
                    (company_id, coordinator_id, department_id,
                     rating_overall, rating_communication,
                     rating_training_quality, rating_work_environment,
                     strengths, weaknesses, recommendations)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            if ($stmt === false) {
                $errorMsg = 'Error preparing statement.';
            } else {
                $stmt->bind_param(
                    'iiiiiiisss',
                    $company_id,
                    $coordinator_id,
                    $department_id,
                    $overall,
                    $comm,
                    $training,
                    $work_env,
                    $strengths,
                    $weaknesses,
                    $recs
                );
                if ($stmt->execute()) {
                    $successMsg = 'Your evaluation has been submitted.';

                    // Record this as a document so it appears in the Documents pages
                    // Evaluation is automatically marked as Approved; no coordinator action needed
                    $docInsertSql = "INSERT INTO student_documents
                                        (student_id, document_type, status, file_path, date_submitted)
                                     VALUES
                                        (?, 'Evaluation', 'Approved', NULL, NOW())
                                     ON DUPLICATE KEY UPDATE
                                        status = VALUES(status),
                                        date_submitted = VALUES(date_submitted)";
                    $docInsertStmt = $conn->prepare($docInsertSql);
                    if ($docInsertStmt) {
                        $docInsertStmt->bind_param('i', $student_id);
                        $docInsertStmt->execute();
                        $docInsertStmt->close();
                    }
                    $hasEvaluationDoc = true;
                } else {
                    $errorMsg = 'Error saving evaluation.';
                }
                $stmt->close();
            }
        } else {
            $errorMsg = 'Please provide an overall rating between 1 and 5.';
        }
    }
    }
}

function sanitize($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company Evaluation - Student Portal</title>
    <link rel="stylesheet" href="../admin/css/dash.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" />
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
            <li><a href="company.php"><i class="bi bi-building"></i> Company</a></li>
            <li><a href="partnerships.php"><i class="bi bi-people"></i> Partnerships</a></li>
            <li><a href="evaluation.php" class="active"><i class="bi bi-star"></i> Evaluation</a></li>
            <li><a href="profile.php"><i class="bi bi-person-circle"></i> Profile</a></li>
            <li><a href="auth/logout.php"><i class="bi bi-box-arrow-right"></i> Log Out</a></li>
        </ul>
    </nav>

    <main class="dashboard-content">
        <style>
            .star-rating { display: flex; gap: 0.25rem; }
            .star-rating .star {
                font-size: 1.75rem;
                color: #e2e8f0;
                cursor: pointer;
                transition: all 0.15s;
            }
            .star-rating .star:hover,
            .star-rating .star.hovered { color: #fbbf24; transform: scale(1.1); }
            .star-rating .star.active { color: #f59e0b; }
            .rating-group { margin-bottom: 1.5rem; }
            .rating-label { font-weight: 600; color: #1e293b; margin-bottom: 0.5rem; display: block; }
            .rating-sublabel { font-size: 0.8rem; color: #64748b; }
            .char-count { font-size: 0.75rem; color: #94a3b8; text-align: right; }
        </style>
        
        <header class="section-header mb-4">
            <div>
                <h1><i class="bi bi-star me-2"></i>Company Evaluation</h1>
                <p><?php echo sanitize($student['student_id']); ?> | <?php echo sanitize($_SESSION['section_name'] ?? 'N/A'); ?></p>
            </div>
        </header>

        <?php if (!empty($successMsg)): ?>
            <div class="alert alert-success d-flex align-items-center">
                <i class="bi bi-check-circle-fill me-2"></i><?php echo sanitize($successMsg); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errorMsg)): ?>
            <div class="alert alert-danger d-flex align-items-center">
                <i class="bi bi-exclamation-circle-fill me-2"></i><?php echo sanitize($errorMsg); ?>
            </div>
        <?php endif; ?>

        <?php if ($companyName === ''): ?>
            <!-- No Company State -->
            <div class="card card-glass">
                <div class="card-body text-center py-5">
                    <i class="bi bi-building text-warning" style="font-size: 4rem; opacity: 0.5;"></i>
                    <h4 class="mt-3">No Company Registered</h4>
                    <p class="text-muted mb-4">Please register your company first before submitting an evaluation.</p>
                    <a href="company.php" class="btn btn-success">
                        <i class="bi bi-plus-circle me-1"></i>Register Company
                    </a>
                </div>
            </div>
        <?php elseif ($hasEvaluationDoc): ?>
            <!-- Already Submitted State -->
            <div class="card card-glass">
                <div class="card-body text-center py-5">
                    <i class="bi bi-check-circle-fill text-success" style="font-size: 4rem;"></i>
                    <h4 class="mt-3">Evaluation Submitted</h4>
                    <p class="text-muted mb-3">You have already submitted your evaluation for <strong><?php echo sanitize($companyName); ?></strong>.</p>
                    <p class="small text-muted">Contact your coordinator if you need to review or update your responses.</p>
                </div>
            </div>
        <?php else: ?>
            <!-- Evaluation Form -->
            <form method="post">
                <!-- Company Info Banner -->
                <div class="card card-glass mb-4" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white;">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-white bg-opacity-25 p-3">
                            <i class="bi bi-building fs-3"></i>
                        </div>
                        <div>
                            <div class="small opacity-75">Evaluating Company</div>
                            <h4 class="mb-0"><?php echo sanitize($companyName); ?></h4>
                        </div>
                    </div>
                </div>

                <!-- Star Ratings Card -->
                <div class="card card-glass mb-4">
                    <div class="card-header">
                        <h3 class="mb-0"><i class="bi bi-star-fill me-2 text-warning"></i>Ratings</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 col-lg-3">
                                <div class="rating-group">
                                    <label class="rating-label">Overall Rating <span class="text-danger">*</span></label>
                                    <div class="star-rating" data-target="rating_overall">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="bi bi-star-fill star" data-value="<?php echo $i; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <input type="hidden" name="rating_overall" id="rating_overall" required>
                                    <div class="rating-sublabel mt-1">Required</div>
                                </div>
                            </div>
                            <div class="col-md-6 col-lg-3">
                                <div class="rating-group">
                                    <label class="rating-label">Communication</label>
                                    <div class="star-rating" data-target="rating_communication">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="bi bi-star-fill star" data-value="<?php echo $i; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <input type="hidden" name="rating_communication" id="rating_communication">
                                    <div class="rating-sublabel mt-1">How well did they communicate?</div>
                                </div>
                            </div>
                            <div class="col-md-6 col-lg-3">
                                <div class="rating-group">
                                    <label class="rating-label">Training Quality</label>
                                    <div class="star-rating" data-target="rating_training_quality">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="bi bi-star-fill star" data-value="<?php echo $i; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <input type="hidden" name="rating_training_quality" id="rating_training_quality">
                                    <div class="rating-sublabel mt-1">Quality of OJT training</div>
                                </div>
                            </div>
                            <div class="col-md-6 col-lg-3">
                                <div class="rating-group">
                                    <label class="rating-label">Work Environment</label>
                                    <div class="star-rating" data-target="rating_work_environment">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="bi bi-star-fill star" data-value="<?php echo $i; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <input type="hidden" name="rating_work_environment" id="rating_work_environment">
                                    <div class="rating-sublabel mt-1">Workplace atmosphere</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Feedback Card -->
                <div class="card card-glass mb-4">
                    <div class="card-header">
                        <h3 class="mb-0"><i class="bi bi-chat-square-text me-2"></i>Detailed Feedback</h3>
                    </div>
                    <div class="card-body">
                        <div class="mb-4">
                            <label class="form-label fw-semibold">
                                <i class="bi bi-hand-thumbs-up text-success me-1"></i>Strengths
                            </label>
                            <textarea name="strengths" id="strengths" class="form-control" rows="3" 
                                      placeholder="What did the company do well? What positive experiences did you have?" 
                                      maxlength="1000" oninput="updateCharCount(this, 'strengthsCount')"></textarea>
                            <div class="char-count"><span id="strengthsCount">0</span>/1000</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">
                                <i class="bi bi-hand-thumbs-down text-warning me-1"></i>Areas for Improvement
                            </label>
                            <textarea name="weaknesses" id="weaknesses" class="form-control" rows="3" 
                                      placeholder="What could the company improve? Any challenges you faced?" 
                                      maxlength="1000" oninput="updateCharCount(this, 'weaknessesCount')"></textarea>
                            <div class="char-count"><span id="weaknessesCount">0</span>/1000</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                <i class="bi bi-lightbulb text-info me-1"></i>Recommendations
                            </label>
                            <textarea name="recommendations" id="recommendations" class="form-control" rows="3" 
                                      placeholder="Would you recommend this company? Any suggestions for future interns or the company?" 
                                      maxlength="1000" oninput="updateCharCount(this, 'recommendationsCount')"></textarea>
                            <div class="char-count"><span id="recommendationsCount">0</span>/1000</div>
                        </div>
                    </div>
                </div>

                <!-- Submit -->
                <div class="d-flex justify-content-end gap-2">
                    <a href="dashboard.php" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-success btn-lg">
                        <i class="bi bi-send me-2"></i>Submit Evaluation
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Star Rating Logic
document.querySelectorAll('.star-rating').forEach(ratingGroup => {
    const targetId = ratingGroup.dataset.target;
    const hiddenInput = document.getElementById(targetId);
    const stars = ratingGroup.querySelectorAll('.star');
    
    stars.forEach(star => {
        star.addEventListener('click', () => {
            const value = parseInt(star.dataset.value);
            hiddenInput.value = value;
            updateStars(ratingGroup, value);
        });
        
        star.addEventListener('mouseenter', () => {
            const value = parseInt(star.dataset.value);
            highlightStars(ratingGroup, value);
        });
    });
    
    ratingGroup.addEventListener('mouseleave', () => {
        const currentValue = parseInt(hiddenInput.value) || 0;
        updateStars(ratingGroup, currentValue);
    });
});

function updateStars(group, value) {
    group.querySelectorAll('.star').forEach(star => {
        const starValue = parseInt(star.dataset.value);
        star.classList.toggle('active', starValue <= value);
        star.classList.remove('hovered');
    });
}

function highlightStars(group, value) {
    group.querySelectorAll('.star').forEach(star => {
        const starValue = parseInt(star.dataset.value);
        star.classList.toggle('hovered', starValue <= value);
    });
}

// Character Counter
function updateCharCount(textarea, counterId) {
    document.getElementById(counterId).textContent = textarea.value.length;
}
</script>
</body>
</html>
