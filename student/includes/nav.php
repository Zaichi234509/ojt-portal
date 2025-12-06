
<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="bottom-nav">
    <a href="dashboard.php" class="nav-item <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
        <span class="nav-icon">🏠</span>
        <span class="nav-label">Home</span>
    </a>
    <a href="documents.php" class="nav-item <?php echo $current_page === 'documents.php' ? 'active' : ''; ?>">
        <span class="nav-icon">📄</span>
        <span class="nav-label">Documents</span>
    </a>
    <a href="monitoring.php" class="nav-item <?php echo $current_page === 'monitoring.php' ? 'active' : ''; ?>">
        <span class="nav-icon">📊</span>
        <span class="nav-label">Activity</span>
    </a>
    <a href="announcements.php" class="nav-item <?php echo $current_page === 'announcements.php' ? 'active' : ''; ?>">
        <span class="nav-icon">📢</span>
        <span class="nav-label">Alerts</span>
    </a>
    <a href="profile.php" class="nav-item <?php echo $current_page === 'profile.php' ? 'active' : ''; ?>">
        <span class="nav-icon">👤</span>
        <span class="nav-label">Profile</span>
    </a>
</nav>
