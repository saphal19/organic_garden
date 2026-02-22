<?php
$current_page = basename($_SERVER['PHP_SELF']);
$s_id = $_SESSION['user_id'];

// Counts for notification badges
$order_count_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM purchases WHERE store_id = '$s_id' AND status = 'Pending'");
$new_orders = mysqli_fetch_assoc($order_count_res)['total'];

$req_count_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM sell_requests WHERE store_id = '$s_id' AND status = 'Pending'");
$new_requests = mysqli_fetch_assoc($req_count_res)['total'];
?>

<aside class="sidebar">
    <div class="sidebar-header">
        <i class="fas fa-seedling"></i>
        <h2>Organic Garden</h2>
        <small>Store Panel</small>
    </div>
    
    <ul class="sidebar-menu">
        <li class="<?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
            <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        </li>

        <li class="<?php echo ($current_page == 'manage_items.php') ? 'active' : ''; ?>">
            <a href="manage_items.php"><i class="fas fa-leaf"></i> Manage Items</a>
        </li>

        <li class="<?php echo ($current_page == 'orders.php') ? 'active' : ''; ?>">
            <a href="orders.php">
                <i class="fas fa-shopping-cart"></i> Orders
                <?php if($new_orders > 0): ?>
                    <span class="nav-badge"><?php echo $new_orders; ?></span>
                <?php endif; ?>
            </a>
        </li>

        <li class="<?php echo ($current_page == 'farmer_requests.php') ? 'active' : ''; ?>">
            <a href="farmer_requests.php">
                <i class="fas fa-handshake"></i> Farmer Requests
                <?php if($new_requests > 0): ?>
                    <span class="nav-badge" style="background: #3498db;"><?php echo $new_requests; ?></span>
                <?php endif; ?>
            </a>
        </li>

        <li class="<?php echo ($current_page == 'wallet.php') ? 'active' : ''; ?>">
            <a href="wallet.php"><i class="fas fa-wallet"></i> Wallet</a>
        </li>

        <!-- <li class="<?php echo ($current_page == 'all_farmers.php') ? 'active' : ''; ?>">
            <a href="all_farmers.php"><i class="fas fa-users"></i> View Farmers</a>
        </li> -->

        <li class="<?php echo ($current_page == 'account.php') ? 'active' : ''; ?>">
            <a href="account.php"><i class="fas fa-user-cog"></i> Account Settings</a>
        </li>

        <li class="<?php echo ($current_page == 'report_farmer.php') ? 'active' : ''; ?>">
            <a href="report_farmer.php"><i class="fas fa-flag"></i> Report Farmer</a>
        </li>

        <li class="logout-link" style="margin-top: 50px;">
            <a href="../logout.php" style="color: #ffb7b7;"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </li>
    </ul>
</aside>