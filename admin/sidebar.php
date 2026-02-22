<?php
// Get the current page name to highlight the active link
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
    <h2>Admin Portal</h2>
    <nav>
        <a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
            <i class="fas fa-th-large"></i> Dashboard
        </a>
        <a href="manage_users.php" class="<?= $current_page == 'manage_users.php' ? 'active' : '' ?>">
            <i class="fas fa-users"></i> Manage Users
        </a>
        <a href="categories.php" class="<?= $current_page == 'categories.php' ? 'active' : '' ?>">
            <i class="fas fa-list"></i> Categories
        </a>
        <a href="reports.php" class="<?= $current_page == 'reports.php' ? 'active' : '' ?>">
            <i class="fas fa-exclamation-triangle"></i> Reports
        </a>
        <a href="../logout.php" class="logout-link">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </nav>
</aside>