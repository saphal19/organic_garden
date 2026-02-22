<?php
session_start();
include '../includes/db_connect.php';

if (($_SESSION['role'] ?? '') !== 'admin') exit(header("Location: ../login.php"));

// Fetch Summary Statistics
$farmer_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM farmers"))['total'];
$store_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM stores"))['total'];
$product_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM products"))['total'];

// Fetch Recent Data
$recent_reports = mysqli_query($conn, "SELECT * FROM reports ORDER BY created_at DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard | Organic Garden</title>
    <link rel="stylesheet" href="admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body>
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <header style="margin-bottom: 30px;">
                <h1 style="margin:0;">Welcome, <?= htmlspecialchars($_SESSION['name']) ?></h1>
                <p style="color: #64748b;">Here is what's happening on your platform today.</p>
            </header>

            <div class="stat-grid">
                <div class="stat-card" style="border-bottom-color: #3b82f6;">
                    <h3>Total Farmers</h3>
                    <p><?= $farmer_count ?></p>
                </div>
                <div class="stat-card" style="border-bottom-color: #10b981;">
                    <h3>Total Stores</h3>
                    <p><?= $store_count ?></p>
                </div>
                <div class="stat-card" style="border-bottom-color: #f59e0b;">
                    <h3>Products Listed</h3>
                    <p><?= $product_count ?></p>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px; margin-top: 30px;">
                <section style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
                    <h3 style="border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; margin-bottom: 15px;">
                        <i class="fas fa-flag" style="color: #ef4444;"></i> Recent Reports
                    </h3>
                    <?php if(mysqli_num_rows($recent_reports) > 0): ?>
                        <?php while($report = mysqli_fetch_assoc($recent_reports)): ?>
                            <div style="padding: 10px; border-bottom: 1px solid #f1f5f9; font-size: 0.85rem;">
                                <strong><?= ucfirst($report['reporter_role']) ?></strong> reported User #<?= $report['target_id'] ?>
                                <p style="color: #64748b; margin: 4px 0;"><?= htmlspecialchars($report['reason']) ?></p>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div style="text-align: center; padding: 20px;">
                            <i class="fas fa-shield-alt fa-2x" style="color: #cbd5e1; margin-bottom: 10px;"></i>
                            <p style="color: #94a3b8; margin:0;">No recent reports found.</p>
                        </div>
                    <?php endif; ?>
                </section>

                <section style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
                    <h3 style="border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; margin-bottom: 15px;">
                        <i class="fas fa-bolt" style="color: #10b981;"></i> Quick Actions
                    </h3>
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <a href="manage_users.php" class="btn-action" style="background: #f1f5f9; color: #334155; text-align: center;">
                            <i class="fas fa-users-cog"></i> Review New Users
                        </a>
                        <a href="categories.php" class="btn-action" style="background: #f1f5f9; color: #334155; text-align: center;">
                            <i class="fas fa-tags"></i> Update Product Categories
                        </a>
                        <a href="reports.php" class="btn-action" style="background: #f1f5f9; color: #334155; text-align: center;">
                            <i class="fas fa-clipboard-list"></i> View All Reports
                        </a>
                    </div>
                </section>
            </div>
        </main>
    </div>
</body>
</html>