<?php
session_start();
include '../includes/db_connect.php';

if (($_SESSION['role'] ?? '') !== 'farmer') exit(header("Location: ../login.php"));

$farmer_id = $_SESSION['user_id'];
$farmer_name = $_SESSION['user_name'] ?? 'Farmer';
$msg = "";

// --- HANDLE CANCELLATION ---
if (isset($_POST['cancel_order'])) {
    $order_id = mysqli_real_escape_string($conn, $_POST['order_id']);
    
    $check_query = "SELECT p.*, pi.quantity, pi.product_id, prod.product_name 
                    FROM purchases p 
                    JOIN purchase_items pi ON p.id = pi.purchase_id 
                    JOIN products prod ON pi.product_id = prod.id
                    WHERE p.id='$order_id' AND p.farmer_id='$farmer_id' AND p.status IN ('Pending', 'Paid')";
    
    $check = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check) > 0) {
        $order_data = mysqli_fetch_assoc($check);
        $item_name = $order_data['product_name'];
        $product_id = $order_data['product_id'];
        $store_id = $order_data['store_id'];
        $refund_amount = $order_data['total_price'];
        $qty = $order_data['quantity'];
        $current_status = $order_data['status'];

        mysqli_begin_transaction($conn);
        try {
            // Update status to Cancelled
            mysqli_query($conn, "UPDATE purchases SET status='Cancelled' WHERE id='$order_id'");
            
            // IF order was 'Paid' (Wallet), refund the money
            if ($current_status === 'Paid') {
                mysqli_query($conn, "UPDATE farmers SET wallet_balance = wallet_balance + $refund_amount WHERE id='$farmer_id'");
                $refund_note = " Funds refunded to wallet.";
            } else {
                $refund_note = "";
            }
            
            mysqli_query($conn, "UPDATE products SET stock_quantity = stock_quantity + $qty WHERE id='$product_id'");

            $notif_msg = "Order #$order_id ($item_name) has been cancelled by $farmer_name.$refund_note";
            mysqli_query($conn, "INSERT INTO notifications (user_id, user_role, message) VALUES ('$store_id', 'store', '$notif_msg')");

            mysqli_commit($conn);
            $msg = ["success", "Order #$order_id cancelled successfully.$refund_note"];
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $msg = ["danger", "Cancellation failed: " . $e->getMessage()];
        }
    }
}

// Fetch orders
$query = "SELECT p.*, s.full_name as store_name, pi.quantity, pi.price_at_purchase, prod.product_name 
          FROM purchases p 
          JOIN stores s ON p.store_id = s.id 
          LEFT JOIN purchase_items pi ON p.id = pi.purchase_id
          LEFT JOIN products prod ON pi.product_id = prod.id
          WHERE p.farmer_id = '$farmer_id' 
          ORDER BY p.id DESC";

$orders = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Orders | Organic Garden</title>
    <link rel="stylesheet" href="farmer_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        .order-table { width: 100%; border-collapse: collapse; background: white; border-radius: 12px; overflow: hidden; }
        .order-table th { background: #f8fdfa; color: #2d6a4f; padding: 15px; text-align: left; border-bottom: 2px solid #eee; font-size: 0.9rem; }
        .order-table td { padding: 15px; border-bottom: 1px solid #eee; vertical-align: middle; font-size: 0.9rem; }
        
        .status-badge { padding: 6px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: bold; display: inline-block; text-transform: capitalize; }
        .status-paid { background: #dcfce7; color: #166534; } 
        .status-pending { background: #fef9c3; color: #854d0e; } 
        .status-cancelled { background: #fee2e2; color: #991b1b; } 
        .status-shipped { background: #e0f2fe; color: #075985; }
        .status-delivered { background: #dcfce7; color: #166534; }

        .pay-method { font-size: 0.8rem; color: #666; display: flex; align-items: center; gap: 5px; font-weight: 500; }
        .btn-cancel { background: #ef4444; color: white; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer; font-size: 0.75rem; transition: 0.2s; }
        .btn-cancel:hover { background: #dc2626; }
        .locked-tag { color: #aaa; font-size: 0.75rem; font-style: italic; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="main-content" style="padding: 20px;">
            <div class="header-card" style="display: flex; justify-content: space-between; align-items: center; background: white; padding: 25px; border-radius: 15px; margin-bottom: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                <div>
                    <h1 style="color: #2d6a4f; margin: 0;"><i class="fas fa-shopping-bag"></i> My Orders</h1>
                    <p style="color: #666; margin-top: 5px;">View history and track current deliveries.</p>
                </div>
                <a href="buy_products.php" style="background: #2d6a4f; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: bold; font-size: 0.9rem;">+ New Purchase</a>
            </div>

            <?php if($msg): ?>
                <div style="padding:15px; margin-bottom: 20px; border-radius:8px; background:<?= $msg[0]=='success'?'#d4edda':'#f8d7da' ?>; color:<?= $msg[0]=='success'?'#155724':'#721c24' ?>; border: 1px solid <?= $msg[0]=='success'?'#c3e6cb':'#f5c6cb' ?>;">
                    <i class="fas <?= $msg[0]=='success'?'fa-check-circle':'fa-exclamation-circle' ?>"></i> <?= $msg[1] ?>
                </div>
            <?php endif; ?>

            <div style="background: white; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); overflow-x: auto;">
                <table class="order-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Order Details</th>
                            <th>Store</th>
                            <th>Price Info</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th style="text-align: center;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($orders) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($orders)): 
                                $status = $row['status'] ?? 'Pending';
                                $status_lower = strtolower($status);
                                $has_txn = !empty($row['transaction_id']);
                                
                                // UPDATED LOGIC FOR PAYMENT METHOD
                                if ($has_txn) {
                                    $method_icon = '<i class="fas fa-wallet" style="color:#60bb46;"></i>';
                                    $method_text = "eSewa";
                                } elseif ($status === 'Paid' || $status === 'Delivered' || ($status === 'Cancelled' && $row['total_price'] > 0 && !$has_txn)) {
                                    // If it was Paid/Delivered without Txn ID, it was Wallet.
                                    // If it's Cancelled but was originally Wallet, it stays Wallet (indicated by $row['status'] history logic)
                                    $method_icon = '<i class="fas fa-coins" style="color:#f59e0b;"></i>';
                                    $method_text = "Wallet";
                                } else {
                                    $method_icon = '<i class="fas fa-truck" style="color:#6b7280;"></i>';
                                    $method_text = "COD";
                                }
                            ?>
                            <tr>
                                <td>
                                    <span style="font-weight: 500; color: #444;">
                                        <?= date('M d, Y', strtotime($row['created_at'])) ?>
                                    </span><br>
                                    <small style="color: #888;"><?= date('h:i A', strtotime($row['created_at'])) ?></small>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($row['product_name'] ?? 'Unknown Item') ?></strong><br>
                                    <small style="color:#888;">ID: #<?= $row['id'] ?></small>
                                </td>
                                <td>
                                    <span style="color: #444;"><i class="fas fa-store" style="font-size: 0.7rem; color: #2d6a4f;"></i> <?= htmlspecialchars($row['store_name']) ?></span>
                                </td>
                                <td>
                                    <span style="color: #666;">
                                        <?= number_format($row['quantity'], 1) ?> kg @ <?= number_format($row['price_at_purchase'], 0) ?>
                                    </span>
                                </td>
                                <td>
                                    <strong style="color: #2d6a4f;">Rs. <?= number_format($row['total_price'], 2) ?></strong>
                                </td>
                                <td>
                                    <div class="pay-method">
                                        <?= $method_icon ?> <?= $method_text ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge status-<?= $status_lower ?>">
                                        <?= $status ?>
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                    <?php if($status === 'Pending' || $status === 'Paid'): ?>
                                        <form method="POST" onsubmit="return confirm('Cancel this order?');">
                                            <input type="hidden" name="order_id" value="<?= $row['id'] ?>">
                                            <button type="submit" name="cancel_order" class="btn-cancel">
                                                Cancel
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="locked-tag">Fixed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 40px; color: #999;">
                                    No orders found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>