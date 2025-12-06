<?php
session_start();
require_once 'auth/check_auth.php';
require_once '../admin/PHP/DBconfig.php';

$student_id = $_SESSION['student_id'];

// Get all monitoring records
$query = "SELECT * FROM monitoring WHERE student_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$monitoring = $stmt->get_result();
$stmt->close();

// Get summary stats
$stats_query = "SELECT 
                COUNT(*) as total_activities,
                COUNT(CASE WHEN status = 'Approved' THEN 1 END) as approved,
                COUNT(CASE WHEN status = 'Pending' THEN 1 END) as pending,
                COUNT(CASE WHEN status = 'Rejected' THEN 1 END) as rejected
                FROM monitoring WHERE student_id = ?";
$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->bind_param("i", $student_id);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();
$stats_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Log - Student Portal</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Activity Log</h1>
            <p>Complete history of your OJT activities</p>
        </div>
        
        <!-- Summary Stats -->
        <div class="stats-grid" style="grid-template-columns: repeat(2, 1fr); margin-bottom: 20px;">
            <div class="stat-card">
                <div class="stat-icon" style="background: #E0E7FF;">📊</div>
                <div class="stat-content">
                    <h3><?php echo $stats['total_activities']; ?></h3>
                    <p>Total Activities</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: #D1FAE5;">✓</div>
                <div class="stat-content">
                    <h3><?php echo $stats['approved']; ?></h3>
                    <p>Approved</p>
                </div>
            </div>
        </div>
        
        <!-- Activity Timeline -->
        <div class="card">
            <div class="card-header">
                <h2>Activity Timeline</h2>
            </div>
            <div class="card-body">
                <?php if ($monitoring->num_rows > 0): ?>
                    <div class="timeline">
                        <?php while ($activity = $monitoring->fetch_assoc()): ?>
                            <div class="timeline-item">
                                <div class="timeline-marker">
                                    <span class="timeline-dot"></span>
                                </div>
                                <div class="timeline-content">
                                    <div class="timeline-header">
                                        <h4><?php echo htmlspecialchars($activity['activity']); ?></h4>
                                        <?php if ($activity['status']): ?>
                                            <span class="status-badge status-<?php echo strtolower($activity['status']); ?>">
                                                <?php echo htmlspecialchars($activity['status']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="timeline-meta">
                                        <?php if ($activity['document_type']): ?>
                                            <span class="meta-item">📄 <?php echo htmlspecialchars($activity['document_type']); ?></span>
                                        <?php endif; ?>
                                        <?php if ($activity['submission_date']): ?>
                                            <span class="meta-item">📅 <?php echo date('M d, Y', strtotime($activity['submission_date'])); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if ($activity['remarks']): ?>
                                        <div class="timeline-remarks">
                                            <strong>Remarks:</strong> <?php echo htmlspecialchars($activity['remarks']); ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="timeline-time">
                                        <?php echo date('M d, Y g:i A', strtotime($activity['created_at'])); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="no-data">
                        <p>No activities recorded yet</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include 'includes/nav.php'; ?>
    
    <style>
        .timeline {
            position: relative;
            padding: 20px 0;
        }
        
        .timeline-item {
            display: flex;
            margin-bottom: 24px;
            position: relative;
        }
        
        .timeline-marker {
            position: relative;
            margin-right: 20px;
            flex-shrink: 0;
        }
        
        .timeline-dot {
            width: 16px;
            height: 16px;
            background: var(--primary-color);
            border-radius: 50%;
            display: block;
            border: 3px solid var(--surface);
            box-shadow: 0 0 0 3px var(--primary-color);
        }
        
        .timeline-item:not(:last-child) .timeline-marker::after {
            content: '';
            position: absolute;
            left: 7px;
            top: 24px;
            width: 2px;
            height: calc(100% + 24px);
            background: var(--border-color);
        }
        
        .timeline-content {
            flex: 1;
            background: var(--background);
            padding: 16px;
            border-radius: 8px;
        }
        
        .timeline-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 8px;
        }
        
        .timeline-header h4 {
            font-size: 15px;
            font-weight: 600;
            margin: 0;
        }
        
        .timeline-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 8px;
            font-size: 13px;
            color: var(--text-secondary);
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        
        .timeline-remarks {
            background: var(--surface);
            padding: 10px;
            border-radius: 6px;
            font-size: 14px;
            margin-bottom: 8px;
            border-left: 3px solid var(--primary-color);
        }
        
        .timeline-time {
            font-size: 12px;
            color: var(--text-secondary);
        }
    </style>
</body>
</html>
