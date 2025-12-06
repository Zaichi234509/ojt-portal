<header class="main-header">
    <div class="header-content">
        <div class="header-left">
            <img src="../admin/image/PLSP.png" alt="Logo" class="header-logo" style="height: 40px; margin-right: 12px;" />
            <h1 class="header-title">OJT Student Portal</h1>
        </div>
        <?php if (isset($_SESSION['student_name'])): ?>
            <div class="user-badge" title="<?php echo htmlspecialchars($_SESSION['student_name']); ?>">
                <?php echo strtoupper(substr($_SESSION['student_name'], 0, 1)); ?>
            </div>
        <?php endif; ?>
    </div>
</header>
