<?php
session_start();
include '../includes/db_connect.php';

// 1. Role Authorization
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'store') {
    header("Location: ../login.php");
    exit();
}

$store_id = $_SESSION['user_id'];

// 2. BLOCK HANDLE (Real-time check)
$status_check = mysqli_query($conn, "SELECT status FROM stores WHERE id = '$store_id'");
$status_data = mysqli_fetch_assoc($status_check);

if ($status_data && $status_data['status'] === 'blocked') {
    session_destroy(); 
    echo "<script>alert('Your account has been blocked by the Administrator.'); window.location='../login.php';</script>";
    exit();
}

// 3. NAME FIX (Matched to your login_process.php session key)
$store_name = $_SESSION['name'] ?? 'Store Owner';

// --- Dashboard Data Fetching ---
$request_res = mysqli_query($conn, "SELECT COUNT(*) as pending_req FROM sell_requests WHERE store_id = '$store_id' AND status = 'Pending'");
$pending_requests = mysqli_fetch_assoc($request_res)['pending_req'] ?? 0;

$order_res = mysqli_query($conn, "SELECT COUNT(*) as pending_orders FROM purchases WHERE store_id = '$store_id' AND status = 'Pending'");
$pending_orders = mysqli_fetch_assoc($order_res)['pending_orders'] ?? 0;

$total_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM products WHERE store_id = '$store_id'");
$total_products = mysqli_fetch_assoc($total_res)['total'] ?? 0;

$low_res = mysqli_query($conn, "SELECT COUNT(*) as low FROM products WHERE store_id = '$store_id' AND stock_quantity < 5 AND stock_quantity > 0");
$low_count = mysqli_fetch_assoc($low_res)['low'] ?? 0;

$oos_res = mysqli_query($conn, "SELECT COUNT(*) as oos FROM products WHERE store_id = '$store_id' AND stock_quantity <= 0");
$oos_count = mysqli_fetch_assoc($oos_res)['oos'] ?? 0;

$latest_items = mysqli_query($conn, "SELECT * FROM products WHERE store_id = '$store_id' ORDER BY id DESC LIMIT 5");

$notifs = mysqli_query($conn, "SELECT * FROM notifications WHERE user_id = '$store_id' AND user_role = 'store' ORDER BY id DESC LIMIT 3");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Store Dashboard | Organic Garden</title>
    <link rel="stylesheet" href="store_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        .notif-banner { background: #fff; border-radius: 10px; padding: 15px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-left: 5px solid #2d6a4f; }
        .notif-item { display: flex; align-items: center; gap: 12px; padding: 10px 0; border-bottom: 1px solid #f0f0f0; }
        .notif-item:last-child { border-bottom: none; }
        .notif-icon { color: #2d6a4f; font-size: 1.1rem; }
        .notif-text { font-size: 0.9rem; color: #444; flex-grow: 1; }
        .notif-time { font-size: 0.75rem; color: #999; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="header-top">
            <h2>Welcome back, <?php echo htmlspecialchars($store_name); ?>!</h2>
            <div class="date"><i class="far fa-calendar-alt"></i> <?php echo date('F j, Y'); ?></div>
        </div>

        <div class="notif-banner">
            <h4 style="margin-bottom: 10px; color: #2d6a4f;"><i class="fas fa-bell"></i> Recent Activity</h4>
            <?php if(mysqli_num_rows($notifs) > 0): ?>
                <?php while($n = mysqli_fetch_assoc($notifs)): ?>
                    <div class="notif-item">
                        <i class="fas fa-circle-info notif-icon"></i>
                        <div class="notif-text"><?php echo htmlspecialchars($n['message']); ?></div>
                        <div class="notif-time"><?php echo date('H:i', strtotime($n['created_at'])); ?></div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="font-size: 0.85rem; color: #888;">No recent notifications.</p>
            <?php endif; ?>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 25px;">
            <?php if($pending_requests > 0): ?>
            <div class="stat-card" style="margin-bottom: 0; border-left: 6px solid #2d6a4f; background: #f0fdf4;">
                <div style="display: flex; align-items: center; justify-content: space-between; width: 100%;">
                    <div style="display: flex; align-items: center;">
                        <i class="fas fa-hand-holding-hand" style="color: #2d6a4f; background: #dcfce7; padding: 10px; border-radius: 50%;"></i>
                        <div style="margin-left: 15px;">
                            <strong style="color: #166534; display: block;">Harvest Requests</strong>
                            <span style="font-size: 0.85rem; color: #333;"><strong><?php echo $pending_requests; ?></strong> waiting.</span>
                        </div>
                    </div>
                    <a href="farmer_requests.php" style="background: #2d6a4f; color: white; padding: 6px 12px; border-radius: 5px; text-decoration: none; font-size: 0.8rem;">Review</a>
                </div>
            </div>
            <?php endif; ?>

            <?php if($pending_orders > 0): ?>
            <div class="stat-card" style="margin-bottom: 0; border-left: 6px solid #3498db; background: #ebf5fb;">
                <div style="display: flex; align-items: center; justify-content: space-between; width: 100%;">
                    <div style="display: flex; align-items: center;">
                        <i class="fas fa-shopping-cart" style="color: #3498db; background: #d6eaf8; padding: 10px; border-radius: 50%;"></i>
                        <div style="margin-left: 15px;">
                            <strong style="color: #21618c; display: block;">New Orders</strong>
                            <span style="font-size: 0.85rem; color: #333;"><strong><?php echo $pending_orders; ?></strong> items.</span>
                        </div>
                    </div>
                    <a href="orders.php" style="background: #3498db; color: white; padding: 6px 12px; border-radius: 5px; text-decoration: none; font-size: 0.8rem;">View</a>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <?php if($low_count > 0 || $oos_count > 0): ?>
        <div class="stat-card" style="margin-bottom: 25px; border-left: 6px solid #e74c3c; background: #fff5f5;">
            <div style="display: flex; align-items: center; justify-content: space-between; width: 100%;">
                <div style="display: flex; align-items: center;">
                    <i class="fas fa-exclamation-triangle" style="color: #e74c3c; background: #fdeaea; padding: 10px; border-radius: 50%;"></i>
                    <div style="margin-left: 15px;">
                        <strong style="color: #c53030; display: block;">Inventory Alert</strong>
                        <span style="font-size: 0.9rem; color: #333;">
                            <?php echo ($oos_count > 0) ? "$oos_count Out of Stock! " : ""; ?>
                            <?php echo ($low_count > 0) ? "$low_count running low." : ""; ?>
                        </span>
                    </div>
                </div>
                <a href="manage_items.php" style="color: #c53030; font-weight: bold; text-decoration: none; border: 1px solid #e74c3c; padding: 5px 10px; border-radius: 4px; font-size: 0.85rem;">Manage</a>
            </div>
        </div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-seedling"></i>
                <div><h3>Products</h3><p><?php echo $total_products; ?> Listed</p></div>
            </div>
            <div class="stat-card" style="border-left-color: #3498db;">
                <i class="fas fa-truck" style="color: #3498db; background: #ebf5fb;"></i>
                <div><h3>Orders</h3><p><?php echo $pending_orders; ?> Pending</p></div>
            </div>
            <div class="stat-card" style="border-left-color: #f39c12;">
                <i class="fas fa-exclamation-circle" style="color: #f39c12; background: #fef5e7;"></i>
                <div><h3>Low Stock</h3><p><?php echo $low_count; ?> Items</p></div>
            </div>
            <div class="stat-card" style="border-left-color: #e74c3c;">
                <i class="fas fa-times-circle" style="color: #e74c3c; background: #fdeaea;"></i>
                <div><h3>Out of Stock</h3><p><?php echo $oos_count; ?> Items</p></div>
            </div>
        </div>
    </div>
</body>
</html>