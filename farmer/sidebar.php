<?php $current_page = basename($_SERVER['PHP_SELF']); ?>
<aside class="sidebar">
    <div class="sidebar-header">
        <i class="fas fa-seedling"></i>
        <h2>Organic Garden</h2>
        <small>Farmer Portal</small>
    </div>
    
    <ul class="sidebar-menu">
        <li class="<?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
            <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        </li>

        <li class="<?= ($current_page == 'view_stores.php') ? 'active' : ''; ?>">
            <a href="view_stores.php"><i class="fas fa-store"></i> Browse Stores</a>
        </li>

        <li class="<?= ($current_page == 'production.php') ? 'active' : ''; ?>">
            <a href="production.php"><i class="fas fa-leaf"></i> Production Records</a>
        </li>

        <li class="<?= ($current_page == 'buy_products.php') ? 'active' : ''; ?>">
            <a href="buy_products.php"><i class="fas fa-shopping-cart"></i> My Orders</a>
        </li>

        <li class="<?= ($current_page == 'sell_requests.php') ? 'active' : ''; ?>">
            <a href="sell_requests.php"><i class="fas fa-handshake"></i> Sell Harvest</a>
        </li>
        
        <li class="<?= ($current_page == 'wallet.php') ? 'active' : ''; ?>">
            <a href="wallet.php"><i class="fas fa-wallet"></i> My Wallet</a>
        </li>

        <li class="<?= ($current_page == 'report_store.php') ? 'active' : ''; ?>">
            <a href="report_store.php"><i class="fas fa-exclamation-triangle"></i> Report Store</a>
        </li>

        <li class="<?= ($current_page == 'account.php') ? 'active' : ''; ?>">
            <a href="account.php"><i class="fas fa-user-cog"></i> Account Settings</a>
        </li>

        <li style="margin-top: 50px;">
            <a href="../logout.php" style="color: #ffb7b7;"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </li>
    </ul>
</aside>