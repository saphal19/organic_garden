<?php
session_start();
include '../includes/db_connect.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'farmer') {
    header("Location: ../login.php");
    exit();
}

$farmer_id = $_SESSION['user_id'];

// Fetch Purchase History
$history = mysqli_query($conn, "SELECT p.*, s.full_name as store_name 
                                FROM purchases p 
                                JOIN stores s ON p.store_id = s.id 
                                WHERE p.farmer_id = '$farmer_id' 
                                ORDER BY p.purchase_date DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Purchase History | Organic Garden</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="farmer_style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="header-card">
                <div class="header-text">
                    <h1><i class="fas fa-receipt"></i> My Purchases</h1>
                    <p>View all seeds, tools, and supplies you have bought from stores.</p>
                </div>
            </div>

            <div class="data-card table-section" style="margin-top: 20px;">
                <h3 class="card-title">Transaction Records</h3>
                
                <table class="pro-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Item Name</th>
                            <th>Store</th>
                            <th>Quantity</th>
                            <th>Total Spent</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($history) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($history)): ?>
                            <tr>
                                <td><span class="date-badge"><?php echo date('M d, Y', strtotime($row['purchase_date'])); ?></span></td>
                                <td><strong><?php echo $row['item_name']; ?></strong></td>
                                <td><?php echo $row['store_name']; ?></td>
                                <td><?php echo $row['quantity']; ?> KG/Units</td>
                                <td><span style="color: #e74c3c; font-weight: bold;">- Rs. <?php echo number_format($row['total_price'], 2); ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" style="text-align:center; padding: 40px; color: #999;">You haven't purchased anything yet. Visit the Marketplace to shop!</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>