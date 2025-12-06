<?php
session_start();
require_once 'auth/check_auth.php';
require_once '../admin/PHP/DBconfig.php';

$student_id = $_SESSION['student_id'];

// Get student details with hours
$stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Calculate progress percentage
$progress = ($student['hours_completed'] / $student['total_hours']) * 100;

// Get document status counts
$doc_query = "SELECT status, COUNT(*) as count FROM student_documents WHERE student_id = ? GROUP BY status";
$doc_stmt = $conn->prepare($doc_query);
$doc_stmt->bind_param("i", $student_id);
$doc_stmt->execute();
$doc_result = $doc_stmt->get_result();

$doc_stats = ['Approved' => 0, 'Pending' => 0, 'Missing' => 0];
while ($row = $doc_result->fetch_assoc()) {
    $doc_stats[$row['status']] = $row['count'];
}
$doc_stmt->close();

// Get recent monitoring activities
$monitor_query = "SELECT * FROM monitoring WHERE student_id = ? ORDER BY created_at DESC LIMIT 5";
$monitor_stmt = $conn->prepare($monitor_query);
$monitor_stmt->bind_param("i", $student_id);
$monitor_stmt->execute();
$monitoring = $monitor_stmt->get_result();
$monitor_stmt->close();

// Get unread announcements count
$ann_query = "SELECT COUNT(*) as unread FROM announcement_recipients ar
              JOIN announcements a ON ar.announcement_id = a.id
              WHERE ar.recipient_id = ? AND ar.is_read = 0";
$ann_stmt = $conn->prepare($ann_query);
$ann_stmt->bind_param("i", $student_id);
$ann_stmt->execute();
$unread_count = $ann_stmt->get_result()->fetch_assoc()['unread'];
$ann_stmt->close();

// Get recent announcements
$ann_list_query = "SELECT a.id, a.title, a.message, a.created_at 
                   FROM announcement_recipients ar
                   JOIN announcements a ON ar.announcement_id = a.id
                   WHERE ar.recipient_id = ?
                   ORDER BY a.created_at DESC LIMIT 5";
$ann_list_stmt = $conn->prepare($ann_list_query);
$ann_list_stmt->bind_param("i", $student_id);
$ann_list_stmt->execute();
$recent_announcements = $ann_list_stmt->get_result();
$ann_list_stmt->close();

// Get company status
$companyStatus = isset($student['company_status']) ? $student['company_status'] : 'Not Set';
$companyName = isset($student['company']) && $student['company'] ? $student['company'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Student Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../admin/css/dash.css">
    <style>
        /* Student Portal Specific Styles */
        .welcome-banner {
            background: white;
            border-radius: 12px;
            padding: 1rem 1.25rem;
            margin-bottom: 1.25rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        .welcome-banner h1 {
            font-size: 1.25rem;
            font-weight: 600;
            margin: 0;
            color: #1e293b;
        }
        .welcome-banner h1 i { color: #10b981; }
        .welcome-banner p {
            margin: 0.15rem 0 0 0;
            color: #64748b;
            font-size: 0.875rem;
        }
        .welcome-banner .welcome-meta {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        .welcome-banner .meta-item {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            background: #f1f5f9;
            padding: 0.35rem 0.75rem;
            border-radius: 6px;
            font-size: 0.8rem;
            color: #475569;
        }
        .welcome-banner .meta-item i { color: #10b981; }
        
        /* Progress Card */
        .progress-card {
            background: rgba(255,255,255,0.95);
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.08);
            border: 1px solid rgba(16, 185, 129, 0.1);
        }
        .progress-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        .progress-header h3 {
            margin: 0;
            font-size: 1.1rem;
            font-weight: 600;
            color: #1e293b;
        }
        .progress-bar-wrapper {
            background: #e2e8f0;
            border-radius: 10px;
            height: 12px;
            overflow: hidden;
            margin-bottom: 0.75rem;
        }
        .progress-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, #10b981 0%, #34d399 100%);
            border-radius: 10px;
            transition: width 0.5s ease;
        }
        .progress-stats-row {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .progress-stat {
            text-align: center;
            flex: 1;
            min-width: 80px;
        }
        .progress-stat .value {
            font-size: 1.5rem;
            font-weight: 700;
            color: #10b981;
        }
        .progress-stat .label {
            font-size: 0.8rem;
            color: #64748b;
        }
        
        /* Stat Cards Grid */
        .stats-grid-student {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .stat-card-student {
            background: rgba(255,255,255,0.95);
            border-radius: 16px;
            padding: 1.25rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: 0 4px 15px rgba(15, 23, 42, 0.06);
            border: 1px solid rgba(16, 185, 129, 0.1);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .stat-card-student:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(15, 23, 42, 0.1);
        }
        .stat-card-student .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        .stat-card-student .stat-icon.green { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .stat-card-student .stat-icon.yellow { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        .stat-card-student .stat-icon.red { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
        .stat-card-student .stat-icon.blue { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .stat-card-student .stat-info h4 {
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0;
            color: #1e293b;
        }
        .stat-card-student .stat-info p {
            margin: 0;
            font-size: 0.85rem;
            color: #64748b;
        }
        
        /* Two Column Layout */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        @media (max-width: 992px) {
            .dashboard-grid { grid-template-columns: 1fr; }
        }
        
        /* Announcement List */
        .announcement-item {
            display: flex;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid #e2e8f0;
        }
        .announcement-item:last-child { border-bottom: none; }
        .announcement-item .ann-icon {
            width: 40px;
            height: 40px;
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .announcement-item .ann-content { flex: 1; }
        .announcement-item .ann-title {
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 0.25rem;
            font-size: 0.95rem;
        }
        .announcement-item .ann-snippet {
            font-size: 0.85rem;
            color: #64748b;
            margin-bottom: 0.25rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .announcement-item .ann-date {
            font-size: 0.75rem;
            color: #94a3b8;
        }
        
        /* Activity Timeline */
        .activity-timeline .timeline-item {
            display: flex;
            gap: 1rem;
            padding: 0.75rem 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .activity-timeline .timeline-item:last-child { border-bottom: none; }
        .activity-timeline .timeline-icon {
            width: 36px;
            height: 36px;
            background: #f1f5f9;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            color: #64748b;
            flex-shrink: 0;
        }
        .activity-timeline .timeline-content {
            flex: 1;
        }
        .activity-timeline .timeline-title {
            font-size: 0.9rem;
            color: #1e293b;
            margin-bottom: 0.15rem;
        }
        .activity-timeline .timeline-time {
            font-size: 0.75rem;
            color: #94a3b8;
        }
        
        /* Quick Actions */
        .quick-actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
        }
        .quick-action-card {
            background: rgba(255,255,255,0.95);
            border-radius: 12px;
            padding: 1.25rem;
            text-align: center;
            text-decoration: none;
            color: #1e293b;
            border: 1px solid #e2e8f0;
            transition: all 0.2s;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.75rem;
        }
        .quick-action-card:hover {
            border-color: #10b981;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.15);
            transform: translateY(-2px);
            color: #10b981;
        }
        .quick-action-card i {
            font-size: 2rem;
            color: #10b981;
        }
        .quick-action-card span {
            font-weight: 500;
            font-size: 0.9rem;
        }
        .quick-action-card .badge {
            background: #ef4444;
            color: white;
            padding: 0.2rem 0.5rem;
            border-radius: 10px;
            font-size: 0.7rem;
        }
        
        /* Company Status Badge */
        .company-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        .company-status-badge.approved { background: rgba(16, 185, 129, 0.1); color: #059669; }
        .company-status-badge.pending { background: rgba(245, 158, 11, 0.1); color: #d97706; }
        .company-status-badge.rejected { background: rgba(239, 68, 68, 0.1); color: #dc2626; }
        .company-status-badge.not-set { background: rgba(100, 116, 139, 0.1); color: #64748b; }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 2rem;
            color: #64748b;
        }
        .empty-state i {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            opacity: 0.5;
        }
        
        /* ========== PHASE 3 ENHANCEMENTS ========== */
        
        /* Toast Notifications */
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
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 0;
            font-size: 1.25rem;
            line-height: 1;
        }
        .toast-item .toast-close:hover { color: #64748b; }
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOutRight {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
        .toast-item.hiding { animation: slideOutRight 0.3s ease forwards; }
        
        /* Bell Dropdown */
        .bell-dropdown-wrapper { position: relative; }
        .bell-dropdown {
            position: absolute;
            top: calc(100% + 0.5rem);
            right: 0;
            width: 320px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            z-index: 1050;
            display: none;
            animation: fadeInDown 0.2s ease;
        }
        .bell-dropdown.show { display: block; }
        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .bell-dropdown-header {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #e2e8f0;
            font-weight: 600;
            color: #1e293b;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .bell-dropdown-body { max-height: 280px; overflow-y: auto; }
        .bell-dropdown-item {
            display: flex;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #f1f5f9;
            text-decoration: none;
            color: inherit;
            transition: background 0.15s;
        }
        .bell-dropdown-item:hover { background: #f8fafc; }
        .bell-dropdown-item:last-child { border-bottom: none; }
        .bell-dropdown-item .bell-icon {
            width: 32px; height: 32px;
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .bell-dropdown-item .bell-content { flex: 1; min-width: 0; }
        .bell-dropdown-item .bell-title {
            font-size: 0.85rem;
            font-weight: 500;
            color: #1e293b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .bell-dropdown-item .bell-time { font-size: 0.75rem; color: #94a3b8; }
        .bell-dropdown-footer {
            padding: 0.75rem 1rem;
            border-top: 1px solid #e2e8f0;
            text-align: center;
        }
        .bell-dropdown-footer a {
            color: #10b981;
            font-size: 0.85rem;
            font-weight: 500;
            text-decoration: none;
        }
        .bell-dropdown-footer a:hover { text-decoration: underline; }
        
        /* Reminders Card */
        .reminder-item {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            padding: 0.75rem 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .reminder-item:last-child { border-bottom: none; }
        .reminder-icon {
            width: 32px; height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 0.9rem;
        }
        .reminder-icon.urgent { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
        .reminder-icon.warning { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        .reminder-icon.info { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .reminder-icon.success { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .reminder-content { flex: 1; }
        .reminder-text { font-size: 0.9rem; color: #1e293b; }
        .reminder-sub { font-size: 0.75rem; color: #94a3b8; margin-top: 0.15rem; }
        
        /* Today Tag */
        .today-tag {
            display: inline-block;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            font-size: 0.65rem;
            font-weight: 600;
            padding: 0.15rem 0.5rem;
            border-radius: 10px;
            text-transform: uppercase;
            margin-left: 0.5rem;
        }
        
        /* Quick Links Strip */
        .quick-links-strip {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
            margin-bottom: 1.5rem;
        }
        .quick-link-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.6rem 1rem;
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 25px;
            font-size: 0.85rem;
            font-weight: 500;
            color: #475569;
            text-decoration: none;
            transition: all 0.2s;
        }
        .quick-link-btn:hover {
            border-color: #10b981;
            color: #10b981;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.15);
        }
        .quick-link-btn i { font-size: 1rem; }
        
        /* Responsive Tweaks */
        @media (max-width: 768px) {
            .welcome-banner { padding: 1.25rem; }
            .welcome-banner h1 { font-size: 1.35rem; }
            .progress-card { padding: 1rem; }
            .quick-links-strip { gap: 0.5rem; }
            .quick-link-btn { padding: 0.5rem 0.75rem; font-size: 0.8rem; }
            .toast-container { left: 1rem; right: 1rem; bottom: 1rem; }
            .toast-item { min-width: auto; max-width: none; }
            .bell-dropdown { width: 290px; right: -50px; }
        }
        
        /* Focus Styles for Accessibility */
        a:focus-visible, button:focus-visible {
            outline: 2px solid #10b981;
            outline-offset: 2px;
        }
        
        /* ========== OJT JOURNEY STEPPER ========== */
        .journey-card { margin-bottom: 1.5rem; }
        .journey-next-action {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            border: 1px solid rgba(16, 185, 129, 0.2);
            border-radius: 12px;
            padding: 1rem 1.25rem;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .journey-next-action .next-icon {
            width: 40px; height: 40px;
            background: #10b981;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        .journey-next-action .next-text { flex: 1; min-width: 200px; }
        .journey-next-action .next-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            color: #059669;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        .journey-next-action .next-message {
            font-size: 0.95rem;
            color: #1e293b;
            font-weight: 500;
        }
        .journey-next-action .next-cta .btn { white-space: nowrap; }
        
        .journey-stepper { display: flex; flex-direction: column; gap: 0; }
        .journey-step {
            display: flex;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid #f1f5f9;
            position: relative;
        }
        .journey-step:last-child { border-bottom: none; }
        .journey-step .step-indicator {
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 44px;
            flex-shrink: 0;
        }
        .journey-step .step-icon {
            width: 44px; height: 44px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            border: 2px solid #e2e8f0;
            background: white;
            color: #94a3b8;
            transition: all 0.2s;
        }
        .journey-step .step-line {
            width: 2px;
            flex: 1;
            background: #e2e8f0;
            margin-top: 0.5rem;
        }
        .journey-step:last-child .step-line { display: none; }
        
        /* Step statuses */
        .journey-step.completed .step-icon {
            background: #10b981;
            border-color: #10b981;
            color: white;
        }
        .journey-step.completed .step-line { background: #10b981; }
        .journey-step.current .step-icon {
            background: #3b82f6;
            border-color: #3b82f6;
            color: white;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.2);
        }
        .journey-step.attention .step-icon {
            background: #f59e0b;
            border-color: #f59e0b;
            color: white;
            box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.2);
        }
        .journey-step.upcoming .step-icon {
            background: #f8fafc;
            border-color: #e2e8f0;
            color: #cbd5e1;
        }
        
        .journey-step .step-content { flex: 1; min-width: 0; }
        .journey-step .step-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 0.75rem;
            margin-bottom: 0.25rem;
            flex-wrap: wrap;
        }
        .journey-step .step-title {
            font-weight: 600;
            color: #1e293b;
            font-size: 0.95rem;
        }
        .journey-step.upcoming .step-title { color: #94a3b8; }
        .journey-step .step-status {
            font-size: 0.7rem;
            font-weight: 600;
            padding: 0.2rem 0.6rem;
            border-radius: 12px;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .journey-step .step-status.completed { background: rgba(16,185,129,0.1); color: #059669; }
        .journey-step .step-status.current { background: rgba(59,130,246,0.1); color: #2563eb; }
        .journey-step .step-status.attention { background: rgba(245,158,11,0.1); color: #d97706; }
        .journey-step .step-status.upcoming { background: #f1f5f9; color: #94a3b8; }
        
        .journey-step .step-desc {
            font-size: 0.85rem;
            color: #64748b;
            margin-bottom: 0.5rem;
        }
        .journey-step.upcoming .step-desc { color: #cbd5e1; }
        .journey-step .step-subtitle {
            font-size: 0.8rem;
            color: #94a3b8;
            margin-bottom: 0.5rem;
        }
        .journey-step .step-cta { margin-top: 0.5rem; }
        .journey-step .step-cta .btn { font-size: 0.8rem; padding: 0.35rem 0.75rem; }
        
        @media (max-width: 576px) {
            .journey-next-action { flex-direction: column; align-items: flex-start; }
            .journey-next-action .next-cta { width: 100%; }
            .journey-next-action .next-cta .btn { width: 100%; }
            .journey-step { padding: 0.75rem 0; }
            .journey-step .step-indicator { width: 36px; }
            .journey-step .step-icon { width: 36px; height: 36px; font-size: 1rem; }
        }
    </style>
</head>
<body>

<?php
// Store announcements in array for bell dropdown
$ann_for_dropdown = [];
$recent_announcements->data_seek(0); // Reset pointer
while ($ann = $recent_announcements->fetch_assoc()) {
    $ann_for_dropdown[] = $ann;
}
$recent_announcements->data_seek(0); // Reset for later use
?>

<header class="header">
    <a href="dashboard.php" class="header-logo-link" aria-label="Go to Dashboard">
        <img src="../admin/image/PLSP.png" alt="PLSP Logo" class="header-logo">
    </a>
    <div class="search-bar">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="text" placeholder="Search..." aria-label="Search">
    </div>
    <div class="header-icons">
        <div class="bell-dropdown-wrapper">
            <button type="button" id="bellToggle" class="position-relative" aria-label="Notifications" aria-expanded="false" style="background:none;border:none;color:inherit;cursor:pointer;">
                <i class="bi bi-bell"></i>
                <?php if ($unread_count > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;">
                        <?php echo $unread_count; ?>
                    </span>
                <?php endif; ?>
            </button>
            <div class="bell-dropdown" id="bellDropdown" role="menu">
                <div class="bell-dropdown-header">
                    <span><i class="bi bi-bell me-1"></i>Notifications</span>
                    <?php if ($unread_count > 0): ?>
                        <span class="badge bg-danger"><?php echo $unread_count; ?> new</span>
                    <?php endif; ?>
                </div>
                <div class="bell-dropdown-body">
                    <?php if (count($ann_for_dropdown) > 0): ?>
                        <?php foreach (array_slice($ann_for_dropdown, 0, 5) as $ann): ?>
                            <a href="announcements.php" class="bell-dropdown-item" role="menuitem">
                                <div class="bell-icon"><i class="bi bi-megaphone"></i></div>
                                <div class="bell-content">
                                    <div class="bell-title"><?php echo htmlspecialchars($ann['title']); ?></div>
                                    <div class="bell-time"><?php echo date('M d, g:i A', strtotime($ann['created_at'])); ?></div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="p-3 text-center text-muted small">
                            <i class="bi bi-inbox d-block mb-1" style="font-size:1.5rem;opacity:0.5;"></i>
                            No notifications
                        </div>
                    <?php endif; ?>
                </div>
                <div class="bell-dropdown-footer">
                    <a href="announcements.php">View all announcements</a>
                </div>
            </div>
        </div>
        <a href="profile.php" title="Profile" aria-label="Go to Profile"><i class="bi bi-person-circle"></i></a>
    </div>
</header>

<div class="main-container">
    <nav class="sidebar">
        <ul>
            <li><a href="dashboard.php" class="active"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li><a href="documents.php"><i class="bi bi-folder2-open"></i> Documents</a></li>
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
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div>
                <h1><i class="bi bi-hand-wave me-2"></i>Welcome, <?php echo htmlspecialchars($student['name']); ?>!</h1>
                <p>Here's your OJT progress overview</p>
            </div>
            <div class="welcome-meta">
                <div class="meta-item">
                    <i class="bi bi-person-badge"></i>
                    <?php echo htmlspecialchars($student['student_id']); ?>
                </div>
                <div class="meta-item">
                    <i class="bi bi-mortarboard"></i>
                    <?php echo htmlspecialchars($_SESSION['section_name'] ?? 'N/A'); ?>
                </div>
            </div>
        </div>

        <!-- OJT Progress Card -->
        <div class="progress-card mb-4">
            <div class="progress-header">
                <h3><i class="bi bi-clock-history me-2"></i>OJT Hours Progress</h3>
                <span class="company-status-badge <?php echo strtolower(str_replace(' ', '-', $companyStatus)); ?>">
                    <i class="bi bi-building"></i>
                    <?php echo $companyName ? htmlspecialchars($companyName) . ' - ' . $companyStatus : 'No Company'; ?>
                </span>
            </div>
            <div class="progress-bar-wrapper">
                <div class="progress-bar-fill" style="width: <?php echo min($progress, 100); ?>%"></div>
            </div>
            <div class="progress-stats-row">
                <div class="progress-stat">
                    <div class="value"><?php echo number_format($student['hours_completed']); ?></div>
                    <div class="label">Hours Completed</div>
                </div>
                <div class="progress-stat">
                    <div class="value"><?php echo number_format($student['total_hours'] - $student['hours_completed']); ?></div>
                    <div class="label">Hours Remaining</div>
                </div>
                <div class="progress-stat">
                    <div class="value"><?php echo number_format($student['total_hours']); ?></div>
                    <div class="label">Total Required</div>
                </div>
                <div class="progress-stat">
                    <div class="value"><?php echo number_format($progress, 1); ?>%</div>
                    <div class="label">Completion</div>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid-student">
            <div class="stat-card-student">
                <div class="stat-icon green"><i class="bi bi-check-circle"></i></div>
                <div class="stat-info">
                    <h4><?php echo $doc_stats['Approved']; ?></h4>
                    <p>Documents Approved</p>
                </div>
            </div>
            <div class="stat-card-student">
                <div class="stat-icon yellow"><i class="bi bi-hourglass-split"></i></div>
                <div class="stat-info">
                    <h4><?php echo $doc_stats['Pending']; ?></h4>
                    <p>Pending Review</p>
                </div>
            </div>
            <div class="stat-card-student">
                <div class="stat-icon red"><i class="bi bi-exclamation-circle"></i></div>
                <div class="stat-info">
                    <h4><?php echo $doc_stats['Missing']; ?></h4>
                    <p>Missing Documents</p>
                </div>
            </div>
            <div class="stat-card-student">
                <div class="stat-icon blue"><i class="bi bi-bell"></i></div>
                <div class="stat-info">
                    <h4><?php echo $unread_count; ?></h4>
                    <p>Unread Announcements</p>
                </div>
            </div>
        </div>

        <!-- Quick Links Strip -->
        <div class="quick-links-strip">
            <a href="documents.php" class="quick-link-btn"><i class="bi bi-file-earmark-arrow-up"></i> Upload Docs</a>
            <a href="attendance.php" class="quick-link-btn"><i class="bi bi-calendar-check"></i> View DTR</a>
            <a href="company.php" class="quick-link-btn"><i class="bi bi-building"></i> Company</a>
            <a href="evaluation.php" class="quick-link-btn"><i class="bi bi-star"></i> Evaluation</a>
            <a href="partnerships.php" class="quick-link-btn"><i class="bi bi-people"></i> Partners</a>
        </div>

        <!-- OJT Journey Guide -->
        <?php
        // Calculate step statuses
        $hoursRemaining = $student['total_hours'] - $student['hours_completed'];
        
        // Step 1: Company Registration
        $step1_completed = !empty($companyName);
        $step1_status = $step1_completed ? 'completed' : 'current';
        
        // Step 2: Company Approval
        if (!$step1_completed) {
            $step2_status = 'upcoming';
        } elseif ($companyStatus === 'Approved') {
            $step2_status = 'completed';
        } elseif ($companyStatus === 'Rejected') {
            $step2_status = 'attention';
        } else {
            $step2_status = 'current';
        }
        
        // Step 3: Submit Documents
        $step3_completed = ($doc_stats['Missing'] == 0);
        if ($step2_status === 'upcoming' || ($step2_status !== 'completed' && $step2_status !== 'attention')) {
            $step3_status = ($step1_completed && $step2_status !== 'upcoming') ? 'current' : 'upcoming';
        } else {
            $step3_status = $step3_completed ? 'completed' : 'current';
        }
        
        // Step 4: Complete Hours
        $step4_completed = ($progress >= 100);
        $step4_status = $step4_completed ? 'completed' : 'current';
        
        // Step 5: Evaluation
        $step5_status = $step4_completed ? 'current' : 'upcoming';
        
        // Determine next action
        $nextAction = [];
        if (!$step1_completed) {
            $nextAction = ['message' => 'Register your OJT company', 'link' => 'company.php', 'btn' => 'Go to Company'];
        } elseif ($step2_status === 'attention') {
            $nextAction = ['message' => 'Talk to your coordinator about your company status', 'link' => 'company.php', 'btn' => 'View Details'];
        } elseif ($step2_status === 'current') {
            $nextAction = ['message' => 'Wait for your coordinator to approve your company', 'link' => null, 'btn' => null];
        } elseif (!$step3_completed) {
            $nextAction = ['message' => 'Upload your missing documents (' . $doc_stats['Missing'] . ' remaining)', 'link' => 'documents.php', 'btn' => 'Upload Docs'];
        } elseif (!$step4_completed) {
            $nextAction = ['message' => 'Continue logging your attendance (' . number_format($hoursRemaining) . ' hours remaining)', 'link' => 'attendance.php', 'btn' => 'View DTR'];
        } elseif ($step5_status === 'current') {
            $nextAction = ['message' => 'Submit your company evaluation', 'link' => 'evaluation.php', 'btn' => 'Go to Evaluation'];
        } else {
            $nextAction = ['message' => 'You\'ve completed all OJT steps. Await further instructions from your coordinator.', 'link' => null, 'btn' => null];
        }
        ?>
        <div class="card card-glass journey-card">
            <div class="card-header">
                <h3 class="mb-0"><i class="bi bi-signpost-split me-2"></i>OJT Journey</h3>
            </div>
            <div class="card-body">
                <!-- Next Recommended Action -->
                <div class="journey-next-action">
                    <div class="next-icon"><i class="bi bi-arrow-right-circle"></i></div>
                    <div class="next-text">
                        <div class="next-label">Next Recommended Action</div>
                        <div class="next-message"><?php echo htmlspecialchars($nextAction['message']); ?></div>
                    </div>
                    <?php if ($nextAction['link']): ?>
                        <div class="next-cta">
                            <a href="<?php echo $nextAction['link']; ?>" class="btn btn-success btn-sm">
                                <?php echo $nextAction['btn']; ?> <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Journey Steps -->
                <div class="journey-stepper">
                    <!-- Step 1: Register Company -->
                    <div class="journey-step <?php echo $step1_status; ?>">
                        <div class="step-indicator">
                            <div class="step-icon">
                                <?php echo $step1_status === 'completed' ? '<i class="bi bi-check-lg"></i>' : '<i class="bi bi-building"></i>'; ?>
                            </div>
                            <div class="step-line"></div>
                        </div>
                        <div class="step-content">
                            <div class="step-header">
                                <div class="step-title">Register your OJT company</div>
                                <span class="step-status <?php echo $step1_status; ?>">
                                    <?php echo $step1_status === 'completed' ? 'Completed' : 'Current'; ?>
                                </span>
                            </div>
                            <div class="step-desc">Add your company details and OJT position.</div>
                            <?php if ($step1_status === 'current'): ?>
                                <div class="step-subtitle">You haven't registered a company yet.</div>
                                <div class="step-cta">
                                    <a href="company.php" class="btn btn-outline-primary btn-sm">Go to Company</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Step 2: Company Approval -->
                    <div class="journey-step <?php echo $step2_status; ?>">
                        <div class="step-indicator">
                            <div class="step-icon">
                                <?php if ($step2_status === 'completed'): ?>
                                    <i class="bi bi-check-lg"></i>
                                <?php elseif ($step2_status === 'attention'): ?>
                                    <i class="bi bi-exclamation-lg"></i>
                                <?php else: ?>
                                    <i class="bi bi-clipboard-check"></i>
                                <?php endif; ?>
                            </div>
                            <div class="step-line"></div>
                        </div>
                        <div class="step-content">
                            <div class="step-header">
                                <div class="step-title">Company approval by coordinator</div>
                                <span class="step-status <?php echo $step2_status; ?>">
                                    <?php 
                                    if ($step2_status === 'completed') echo 'Approved';
                                    elseif ($step2_status === 'attention') echo 'Rejected';
                                    elseif ($step2_status === 'current') echo 'Pending';
                                    else echo 'Upcoming';
                                    ?>
                                </span>
                            </div>
                            <div class="step-desc">Your coordinator reviews and approves your company.</div>
                            <?php if ($step2_status === 'current'): ?>
                                <div class="step-subtitle">Waiting for coordinator review.</div>
                            <?php elseif ($step2_status === 'attention'): ?>
                                <div class="step-subtitle" style="color: #d97706;">Company was rejected. Please coordinate with your OJT coordinator.</div>
                                <div class="step-cta">
                                    <a href="company.php" class="btn btn-outline-warning btn-sm">View Company Details</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Step 3: Submit Documents -->
                    <div class="journey-step <?php echo $step3_status; ?>">
                        <div class="step-indicator">
                            <div class="step-icon">
                                <?php echo $step3_status === 'completed' ? '<i class="bi bi-check-lg"></i>' : '<i class="bi bi-folder2-open"></i>'; ?>
                            </div>
                            <div class="step-line"></div>
                        </div>
                        <div class="step-content">
                            <div class="step-header">
                                <div class="step-title">Submit required documents</div>
                                <span class="step-status <?php echo $step3_status; ?>">
                                    <?php 
                                    if ($step3_status === 'completed') echo 'Completed';
                                    elseif ($step3_status === 'current') echo 'In Progress';
                                    else echo 'Upcoming';
                                    ?>
                                </span>
                            </div>
                            <div class="step-desc">Upload all required OJT documents and track their status.</div>
                            <?php if ($step3_status === 'current' || $step3_status === 'completed'): ?>
                                <div class="step-subtitle">
                                    <?php
                                    $parts = [];
                                    if ($doc_stats['Missing'] > 0) $parts[] = $doc_stats['Missing'] . ' missing';
                                    if ($doc_stats['Pending'] > 0) $parts[] = $doc_stats['Pending'] . ' pending review';
                                    if ($doc_stats['Approved'] > 0) $parts[] = $doc_stats['Approved'] . ' approved';
                                    echo implode(', ', $parts) ?: 'All documents submitted';
                                    ?>
                                </div>
                                <?php if ($step3_status === 'current'): ?>
                                    <div class="step-cta">
                                        <a href="documents.php" class="btn btn-outline-primary btn-sm">Upload Documents</a>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Step 4: Complete Hours -->
                    <div class="journey-step <?php echo $step4_status; ?>">
                        <div class="step-indicator">
                            <div class="step-icon">
                                <?php echo $step4_status === 'completed' ? '<i class="bi bi-check-lg"></i>' : '<i class="bi bi-clock-history"></i>'; ?>
                            </div>
                            <div class="step-line"></div>
                        </div>
                        <div class="step-content">
                            <div class="step-header">
                                <div class="step-title">Complete your required OJT hours</div>
                                <span class="step-status <?php echo $step4_status; ?>">
                                    <?php echo $step4_status === 'completed' ? 'Completed' : 'In Progress'; ?>
                                </span>
                            </div>
                            <div class="step-desc">Log your daily time record until you reach the required hours.</div>
                            <div class="step-subtitle">
                                <?php echo $step4_status === 'completed' 
                                    ? 'All required hours completed!' 
                                    : number_format($hoursRemaining) . ' hours remaining'; ?>
                            </div>
                            <?php if ($step4_status === 'current'): ?>
                                <div class="step-cta">
                                    <a href="attendance.php" class="btn btn-outline-primary btn-sm">View Attendance / DTR</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Step 5: Evaluation -->
                    <div class="journey-step <?php echo $step5_status; ?>">
                        <div class="step-indicator">
                            <div class="step-icon">
                                <i class="bi bi-star<?php echo $step5_status === 'completed' ? '-fill' : ''; ?>"></i>
                            </div>
                        </div>
                        <div class="step-content">
                            <div class="step-header">
                                <div class="step-title">Submit your company evaluation</div>
                                <span class="step-status <?php echo $step5_status; ?>">
                                    <?php echo $step5_status === 'current' ? 'Available' : 'Upcoming'; ?>
                                </span>
                            </div>
                            <div class="step-desc">Share feedback about your OJT company after completing your hours.</div>
                            <div class="step-subtitle">
                                <?php echo $step5_status === 'current' 
                                    ? 'You can now submit your evaluation.' 
                                    : 'Available after you complete your OJT hours.'; ?>
                            </div>
                            <?php if ($step5_status === 'current'): ?>
                                <div class="step-cta">
                                    <a href="evaluation.php" class="btn btn-outline-primary btn-sm">Go to Evaluation</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Two Column Section -->
        <div class="dashboard-grid">
            <!-- Recent Announcements -->
            <div class="card card-glass">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="mb-0"><i class="bi bi-megaphone me-2"></i>Recent Announcements</h3>
                    <a href="announcements.php" class="btn btn-sm btn-outline-success">View All</a>
                </div>
                <div class="card-body">
                    <?php if (count($ann_for_dropdown) > 0): ?>
                        <?php foreach ($ann_for_dropdown as $ann): ?>
                            <?php $isToday = date('Y-m-d', strtotime($ann['created_at'])) === date('Y-m-d'); ?>
                            <div class="announcement-item">
                                <div class="ann-icon"><i class="bi bi-megaphone"></i></div>
                                <div class="ann-content">
                                    <div class="ann-title">
                                        <?php echo htmlspecialchars($ann['title']); ?>
                                        <?php if ($isToday): ?><span class="today-tag">Today</span><?php endif; ?>
                                    </div>
                                    <div class="ann-snippet"><?php echo htmlspecialchars(substr($ann['message'], 0, 100)); ?>...</div>
                                    <div class="ann-date"><?php echo date('M d, Y', strtotime($ann['created_at'])); ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <p>No announcements yet</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="card card-glass">
                <div class="card-header">
                    <h3 class="mb-0"><i class="bi bi-activity me-2"></i>Recent Activity</h3>
                </div>
                <div class="card-body">
                    <?php if ($monitoring->num_rows > 0): ?>
                        <div class="activity-timeline">
                            <?php while ($activity = $monitoring->fetch_assoc()): ?>
                                <?php $isToday = date('Y-m-d', strtotime($activity['created_at'])) === date('Y-m-d'); ?>
                                <div class="timeline-item">
                                    <div class="timeline-icon"><i class="bi bi-circle-fill"></i></div>
                                    <div class="timeline-content">
                                        <div class="timeline-title">
                                            <?php echo htmlspecialchars($activity['activity']); ?>
                                            <?php if ($isToday): ?><span class="today-tag">Today</span><?php endif; ?>
                                        </div>
                                        <?php if ($activity['remarks']): ?>
                                            <div class="text-muted small"><?php echo htmlspecialchars($activity['remarks']); ?></div>
                                        <?php endif; ?>
                                        <div class="timeline-time"><?php echo date('M d, Y g:i A', strtotime($activity['created_at'])); ?></div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="bi bi-clock-history"></i>
                            <p>No recent activity</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Reminders & Deadlines Card -->
        <div class="card card-glass mb-4">
            <div class="card-header">
                <h3 class="mb-0"><i class="bi bi-bell me-2"></i>Reminders & To-Do</h3>
            </div>
            <div class="card-body">
                <?php
                // Build reminders based on existing data
                $reminders = [];
                
                // Missing documents reminder
                if ($doc_stats['Missing'] > 0) {
                    $reminders[] = [
                        'icon' => 'bi-file-earmark-x',
                        'class' => 'urgent',
                        'text' => 'You have ' . $doc_stats['Missing'] . ' missing document(s)',
                        'sub' => 'Submit them via the Documents page'
                    ];
                }
                
                // Pending documents
                if ($doc_stats['Pending'] > 0) {
                    $reminders[] = [
                        'icon' => 'bi-hourglass-split',
                        'class' => 'warning',
                        'text' => $doc_stats['Pending'] . ' document(s) pending review',
                        'sub' => 'Waiting for coordinator approval'
                    ];
                }
                
                // Company not set
                if (!$companyName) {
                    $reminders[] = [
                        'icon' => 'bi-building',
                        'class' => 'warning',
                        'text' => 'Register your OJT company',
                        'sub' => 'Go to Company page to set up'
                    ];
                }
                
                // Hours remaining
                $hoursRemaining = $student['total_hours'] - $student['hours_completed'];
                if ($hoursRemaining > 0 && $progress < 100) {
                    $reminders[] = [
                        'icon' => 'bi-clock',
                        'class' => 'info',
                        'text' => number_format($hoursRemaining) . ' OJT hours remaining',
                        'sub' => 'Keep logging your attendance'
                    ];
                }
                
                // Unread announcements
                if ($unread_count > 0) {
                    $reminders[] = [
                        'icon' => 'bi-megaphone',
                        'class' => 'info',
                        'text' => $unread_count . ' unread announcement(s)',
                        'sub' => 'Check your announcements'
                    ];
                }
                
                // Progress milestone
                if ($progress >= 100) {
                    $reminders[] = [
                        'icon' => 'bi-trophy',
                        'class' => 'success',
                        'text' => 'Congratulations! OJT hours complete!',
                        'sub' => 'Make sure all documents are submitted'
                    ];
                }
                ?>
                
                <?php if (count($reminders) > 0): ?>
                    <?php foreach ($reminders as $reminder): ?>
                        <div class="reminder-item">
                            <div class="reminder-icon <?php echo $reminder['class']; ?>">
                                <i class="bi <?php echo $reminder['icon']; ?>"></i>
                            </div>
                            <div class="reminder-content">
                                <div class="reminder-text"><?php echo $reminder['text']; ?></div>
                                <div class="reminder-sub"><?php echo $reminder['sub']; ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-3 text-muted">
                        <i class="bi bi-check-circle text-success" style="font-size: 2rem;"></i>
                        <p class="mb-0 mt-2">You're all caught up!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card card-glass">
            <div class="card-header">
                <h3 class="mb-0"><i class="bi bi-lightning me-2"></i>Quick Actions</h3>
            </div>
            <div class="card-body">
                <div class="quick-actions-grid">
                    <a href="documents.php" class="quick-action-card">
                        <i class="bi bi-file-earmark-arrow-up"></i>
                        <span>Submit Documents</span>
                    </a>
                    <a href="attendance.php" class="quick-action-card">
                        <i class="bi bi-calendar-check"></i>
                        <span>Log Attendance</span>
                    </a>
                    <a href="announcements.php" class="quick-action-card">
                        <i class="bi bi-megaphone"></i>
                        <span>Announcements</span>
                        <?php if ($unread_count > 0): ?>
                            <span class="badge"><?php echo $unread_count; ?> new</span>
                        <?php endif; ?>
                    </a>
                    <a href="company.php" class="quick-action-card">
                        <i class="bi bi-building"></i>
                        <span>Company Info</span>
                    </a>
                    <a href="evaluation.php" class="quick-action-card">
                        <i class="bi bi-star"></i>
                        <span>Evaluation</span>
                    </a>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- Toast Container -->
<div class="toast-container" id="toastContainer"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Bell Dropdown Toggle
const bellToggle = document.getElementById('bellToggle');
const bellDropdown = document.getElementById('bellDropdown');

bellToggle?.addEventListener('click', (e) => {
    e.stopPropagation();
    bellDropdown.classList.toggle('show');
    bellToggle.setAttribute('aria-expanded', bellDropdown.classList.contains('show'));
});

// Close dropdown when clicking outside
document.addEventListener('click', (e) => {
    if (!bellDropdown?.contains(e.target) && !bellToggle?.contains(e.target)) {
        bellDropdown?.classList.remove('show');
        bellToggle?.setAttribute('aria-expanded', 'false');
    }
});

// Toast System
function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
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
    
    // Close button
    toast.querySelector('.toast-close').addEventListener('click', () => {
        toast.classList.add('hiding');
        setTimeout(() => toast.remove(), 300);
    });
    
    // Auto dismiss after 5 seconds
    setTimeout(() => {
        if (toast.parentNode) {
            toast.classList.add('hiding');
            setTimeout(() => toast.remove(), 300);
        }
    }, 5000);
}

// Expose globally for other scripts
window.showToast = showToast;
</script>
</body>
</html>
