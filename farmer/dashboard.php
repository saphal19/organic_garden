<?php
session_start();
include '../includes/db_connect.php';

// role check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'farmer') {
    header("Location: ../login.php");
    exit();
}

$farmer_id = $_SESSION['user_id'];

// if admin block the user, handle it
$status_check = mysqli_query($conn, "SELECT status FROM farmers WHERE id = '$farmer_id'");
$status_data = mysqli_fetch_assoc($status_check);

if ($status_data && $status_data['status'] === 'blocked') {
    session_destroy();
    echo "<script>alert('Your account has been blocked by the Administrator.'); window.location='../login.php';</script>";
    exit();
}

$farmer_name = $_SESSION['user_name'] ?? 'Farmer';

// 1. Fetch Wallet Balance
$wallet_query = mysqli_query($conn, "SELECT wallet_balance FROM farmers WHERE id = '$farmer_id'");
$wallet_row = mysqli_fetch_assoc($wallet_query);
$wallet_balance = number_format($wallet_row['wallet_balance'] ?? 0, 2);

// 2. Total production calculation
$prod_query = mysqli_query($conn, "SELECT SUM(total_produced) as total FROM production_records WHERE farmer_id = '$farmer_id'");
$prod_data = mysqli_fetch_assoc($prod_query);
$total_prod = number_format($prod_data['total'] ?? 0, 2);

// 3. Surplus calculation (Subtracting accepted/pending requests from raw surplus)
$sold_query = mysqli_query($conn, "SELECT SUM(CAST(quantity AS DECIMAL(10,2))) as total_locked FROM sell_requests WHERE farmer_id = '$farmer_id' AND (status = 'Accepted' OR status = 'Pending')");
$sold_data = mysqli_fetch_assoc($sold_query);
$total_locked = $sold_data['total_locked'] ?? 0;

$raw_surplus_query = mysqli_query($conn, "SELECT SUM(surplus_quantity) as total FROM production_records WHERE farmer_id = '$farmer_id'");
$raw_data = mysqli_fetch_assoc($raw_surplus_query);
$actual_surplus = ($raw_data['total'] ?? 0) - $total_locked;
$surplus = number_format(max(0, $actual_surplus), 2);

// 4. Crop breakdown logic
$breakdown_query = mysqli_query($conn, "
    SELECT 
        p.vegetable_name, 
        SUM(p.total_produced) as veg_total, 
        (SUM(p.surplus_quantity) - COALESCE(s.locked_qty, 0)) as veg_surplus
    FROM production_records p
    LEFT JOIN (
        SELECT vegetable_name, SUM(CAST(quantity AS DECIMAL(10,2))) as locked_qty 
        FROM sell_requests 
        WHERE farmer_id = '$farmer_id' AND (status = 'Accepted' OR status = 'Pending')
        GROUP BY vegetable_name
    ) s ON p.vegetable_name = s.vegetable_name
    WHERE p.farmer_id = '$farmer_id'
    GROUP BY p.vegetable_name
    HAVING veg_surplus > 0.01
    ORDER BY veg_surplus DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Farmer Dashboard | Organic Garden</title>
    <link rel="stylesheet" href="farmer_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        .notification-section { margin-bottom: 25px; }
        .alert-info { 
            background: #e3f2fd; 
            color: #0d47a1; 
            padding: 15px; 
            border-radius: 8px; 
            margin-bottom: 10px; 
            border-left: 5px solid #2196f3;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .crop-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 15px;
        }
        .crop-card {
            background: #fff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border: 1px solid #eee;
            transition: 0.3s;
        }
        .crop-card:hover { transform: translateY(-5px); }
        .crop-card h4 { color: #2d6a4f; margin-bottom: 12px; font-size: 1.2rem; display: flex; align-items: center; gap: 8px; text-transform: capitalize; }
        .flex-row { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 0.95rem; }
        .text-surplus { 
            color: #2d6a4f; 
            font-weight: bold; 
            padding-top: 10px; 
            margin-top: 10px;
            border-top: 1px dashed #ddd; 
        }
        .empty-state {
            text-align: center;
            padding: 40px;
            background: #fff;
            border-radius: 12px;
            color: #888;
            border: 1px solid #eee;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-icon.wallet { background: #fff3cd; color: #856404; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="main-content">
            <div class="header-card" style="border-left: 8px solid #2d6a4f;">
                <h1 style="color: #2d6a4f;">Welcome, <?php echo htmlspecialchars($farmer_name); ?>!</h1>
                <p style="color: #666;">Here is an overview of your organic production and inventory.</p>
            </div>

            <div class="notification-section">
                <?php
                $notifs = mysqli_query($conn, "SELECT * FROM notifications WHERE user_id = '$farmer_id' AND user_role = 'farmer' ORDER BY id DESC LIMIT 2");
                if(mysqli_num_rows($notifs) > 0) {
                    while($n = mysqli_fetch_assoc($notifs)): ?>
                        <div class="alert-info">
                            <i class="fas fa-bell"></i> 
                            <div>
                                <?php echo htmlspecialchars($n['message']); ?>
                                <small style="display:block; opacity: 0.7; font-size: 0.7rem; margin-top:4px;"><?php echo $n['created_at']; ?></small>
                            </div>
                        </div>
                    <?php endwhile; 
                } ?>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                    <div class="stat-info">
                        <h3>TOTAL HARVEST</h3>
                        <p><?php echo $total_prod; ?> KG</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon wallet"><i class="fas fa-wallet"></i></div>
                    <div class="stat-info">
                        <h3>WALLET BALANCE</h3>
                        <p>Rs. <?php echo $wallet_balance; ?></p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon surplus"><i class="fas fa-boxes"></i></div>
                    <div class="stat-info">
                        <h3>IN STOCK (AVAILABLE)</h3>
                        <p><?php echo $surplus; ?> KG</p>
                    </div>
                </div>
            </div>

            <div class="data-card">
                <h3><i class="fas fa-leaf"></i> Current Inventory Breakdown</h3>
                <p style="font-size: 0.85rem; color: #6c757d; margin-bottom: 20px;">Displaying surplus crops available for sale to stores.</p>
                
                <?php if(mysqli_num_rows($breakdown_query) > 0): ?>
                    <div class="crop-grid">
                        <?php while($crop = mysqli_fetch_assoc($breakdown_query)): ?>
                            <div class="crop-card">
                                <h4><i class="fas fa-seedling"></i> <?php echo htmlspecialchars($crop['vegetable_name']); ?></h4>
                                <div class="flex-row">
                                    <span>Total Produced:</span> 
                                    <strong><?php echo number_format($crop['veg_total'], 2); ?> KG</strong>
                                </div>
                                <div class="flex-row text-surplus">
                                    <span>Ready to Sell:</span> 
                                    <span><?php echo number_format($crop['veg_surplus'], 2); ?> KG</span>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-info-circle fa-2x" style="margin-bottom: 10px; color: #ccc;"></i>
                        <p>No surplus stock currently recorded.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>