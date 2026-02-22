<?php
session_start();
include '../includes/db_connect.php';

// 1. Security Check
if (($_SESSION['role'] ?? '') !== 'store') exit(header("Location: ../login.php"));
$store_id = $_SESSION['user_id'];
$msg = "";

// 2. Processing the Update
if (isset($_POST['update_status'])) {
    $pid = mysqli_real_escape_string($conn, $_POST['purchase_id']);
    $new_status = mysqli_real_escape_string($conn, $_POST['status']);
    
    // Fetch order details including total price and store's current balance
    $check_query = "SELECT p.*, pi.quantity, pi.product_id, prod.product_name, cat.category_name, s.wallet_balance as store_bal
                    FROM purchases p 
                    JOIN purchase_items pi ON p.id = pi.purchase_id 
                    JOIN products prod ON pi.product_id = prod.id
                    JOIN categories cat ON prod.category_id = cat.id
                    JOIN stores s ON p.store_id = s.id
                    WHERE p.id='$pid' AND p.store_id='$store_id'";
    
    $check = mysqli_query($conn, $check_query);
    $order = mysqli_fetch_assoc($check);

    if ($order) {
        $amount = $order['total_price'];
        $f_id = $order['farmer_id'];
        $product_id = $order['product_id']; 
        $qty = $order['quantity'];
        $item_name = $order['product_name'];
        $cat_name = $order['category_name']; 
        $old_status = $order['status'];
        $store_wallet = $order['store_bal'];

        if ($old_status !== 'Cancelled' && $old_status !== 'Delivered') {
            
            // Logic: Distinguish if this was a Wallet Payment
            $is_wallet_payment = (empty($order['transaction_id']) && $old_status === 'Paid');

            // NEW: Ensure store has enough balance to refund if cancelling a wallet order
            if ($new_status === 'Cancelled' && $is_wallet_payment && $store_wallet < $amount) {
                $msg = ["danger", "Insufficient Balance: You need Rs. " . number_format($amount - $store_wallet, 2) . " more in your store wallet to refund this order."];
            } else {
                mysqli_begin_transaction($conn);
                try {
                    // Update the status
                    mysqli_query($conn, "UPDATE purchases SET status='$new_status' WHERE id='$pid'");

                    if ($new_status === 'Cancelled') {
                        // A. Restore Stock
                        mysqli_query($conn, "UPDATE products SET stock_quantity = stock_quantity + $qty WHERE id = '$product_id'");
                        
                        // B. Wallet Refund Logic (Money from Store to Farmer)
                        if ($is_wallet_payment) {
                            // 1. Deduct from Store
                            mysqli_query($conn, "UPDATE stores SET wallet_balance = wallet_balance - $amount WHERE id = '$store_id'");
                            mysqli_query($conn, "INSERT INTO wallet_transactions (store_id, amount, transaction_type, description) 
                                                 VALUES ('$store_id', '$amount', 'spent', 'Refund for Cancelled Order #$pid')");

                            // 2. Add to Farmer
                            mysqli_query($conn, "UPDATE farmers SET wallet_balance = wallet_balance + $amount WHERE id = '$f_id'");
                            mysqli_query($conn, "INSERT INTO wallet_transactions (farmer_id, amount, transaction_type, description) 
                                                 VALUES ('$f_id', '$amount', 'deposit', 'Refund for Cancelled Order #$pid')");
                            
                            $msg = ["success", "Order #$pid Cancelled. Rs. " . number_format($amount, 2) . " refunded to farmer from your wallet."];
                        } else {
                            $msg = ["success", "Order #$pid Cancelled. Stock restored."];
                        }
                    } elseif ($new_status === 'Delivered') {
                        $msg = ["success", "Order #$pid marked as Delivered."];
                    } else {
                        $msg = ["success", "Order #$pid status updated to $new_status."];
                    }

                    // C. Notification
                    $notif = "Your order for $item_name is now $new_status.";
                    if ($new_status === 'Cancelled' && $is_wallet_payment) {
                        $notif .= " Amount has been refunded to your wallet.";
                    }
                    mysqli_query($conn, "INSERT INTO notifications (user_id, user_role, message) VALUES ('$f_id', 'farmer', '$notif')");

                    mysqli_commit($conn);
                } catch (Exception $e) {
                    mysqli_rollback($conn);
                    $msg = ["danger", "Transaction Error: " . $e->getMessage()];
                }
            }
        }
    }
}

// 3. Fetching Data for the table
$fetch_query = "SELECT p.*, f.full_name as farmer_name, f.email as farmer_email, f.phone as farmer_phone, 
                        pi.quantity, prod.product_name, cat.category_name 
                FROM purchases p 
                JOIN farmers f ON p.farmer_id = f.id 
                JOIN purchase_items pi ON p.id = pi.purchase_id
                JOIN products prod ON pi.product_id = prod.id
                JOIN categories cat ON prod.category_id = cat.id
                WHERE p.store_id = '$store_id' 
                ORDER BY p.id DESC";

$orders = mysqli_query($conn, $fetch_query);

// Get current balance for display
$bal_res = mysqli_query($conn, "SELECT wallet_balance FROM stores WHERE id = '$store_id'");
$current_balance = mysqli_fetch_assoc($bal_res)['wallet_balance'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Orders | Organic Garden</title>
    <link rel="stylesheet" href="store_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root { --primary: #2d6a4f; --accent: #1b4332; }
        .status-badge { padding: 4px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: bold; }
        .Pending { background: #fff3cd; color: #856404; }
        .Processing { background: #cfe2ff; color: #084298; }
        .Shipped { background: #e0cffc; color: #6610f2; }
        .Delivered { background: #d1e7dd; color: #0f5132; }
        .Cancelled { background: #fee2e2; color: #991b1b; }
        .Paid { background: #d1e7dd; color: #0f5132; }
        
        .pay-paid { color: #2d6a4f; font-weight: bold; font-size: 0.8rem; }
        .pay-pending { color: #d97706; font-weight: bold; font-size: 0.8rem; }

        .order-table { width: 100%; border-collapse: collapse; margin-top: 20px; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.05); font-size: 0.9rem; }
        .order-table th, .order-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; }
        .contact-info { font-size: 0.75rem; color: #666; display: block; margin-top: 3px; }
        .cat-tag { font-size: 0.7rem; background: #eee; padding: 2px 6px; border-radius: 4px; color: #555; text-transform: uppercase; font-weight: bold; }
        .btn-update { background: var(--primary); color: white; border: none; padding: 5px 10px; border-radius: 4px; cursor: pointer; font-size: 0.8rem; }
        .trans-id { display: block; font-size: 0.65rem; color: #999; font-family: monospace; }
        .refund-note { display: block; font-size: 0.65rem; color: #2d6a4f; font-weight: bold; margin-top: 3px; }
        
        .balance-card { background: var(--primary); color: white; padding: 10px 20px; border-radius: 8px; float: right; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        <main class="main-content" style="padding: 25px; margin-left: 260px;">
            
            <div style="background: white; padding: 20px; border-radius: 10px; border-left: 5px solid var(--primary); margin-bottom: 20px; overflow: hidden;">
                <div class="balance-card">
                    <small>Your Wallet Balance</small>
                    <div style="font-size: 1.2rem; font-weight: bold;">Rs. <?= number_format($current_balance, 2) ?></div>
                </div>
                <h2 style="margin:0;"><i class="fas fa-shopping-basket"></i> Store Sales & Orders</h2>
                <p style="color:#666;">Manage product orders and refunds.</p>
            </div>

            <?php if($msg): ?>
                <div style="padding: 15px; background: <?= $msg[0]=='success'?'#d1e7dd':'#f8d7da' ?>; color: <?= $msg[0]=='success'?'#0f5132':'#842029' ?>; border-radius: 8px; margin-bottom: 20px; border: 1px solid currentColor;">
                    <i class="fas fa-info-circle"></i> <?= $msg[1] ?>
                </div>
            <?php endif; ?>

            <table class="order-table">
                <thead>
                    <tr style="background: #f8f9fa;">
                        <th>ID</th>
                        <th>Farmer Details</th>
                        <th>Product & Qty</th>
                        <th>Payment Method</th> 
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($orders) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($orders)): 
                            $is_paid_online = !empty($row['transaction_id']); 
                            
                            if ($is_paid_online) {
                                $method_label = "eSewa";
                            } elseif (($row['status'] == 'Paid' || $row['status'] == 'Delivered' || $row['status'] == 'Cancelled') && !$is_paid_online) {
                                $method_label = "Wallet";
                            } else {
                                $method_label = "COD";
                            }
                        ?>
                        <tr>
                            <td>#<?= $row['id'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($row['farmer_name']) ?></strong>
                                <span class="contact-info"><i class="fas fa-phone"></i> <?= htmlspecialchars($row['farmer_phone']) ?></span>
                            </td>
                            <td>
                                <span class="cat-tag"><?= htmlspecialchars($row['category_name']) ?></span>
                                <div style="margin-top:5px;"><strong><?= htmlspecialchars($row['product_name']) ?></strong></div>
                                <div style="font-size:0.8rem;">Qty: <?= $row['quantity'] ?></div>
                            </td>
                            <td>
                                <div style="font-size: 0.85rem; font-weight: bold;">
                                    <?php if($is_paid_online || $row['status'] == 'Paid' || $row['status'] == 'Delivered'): ?>
                                        <span class="pay-paid"><i class="fas fa-check-circle"></i> Paid</span>
                                        <?php if($is_paid_online): ?>
                                            <span class="trans-id">TXN: <?= $row['transaction_id'] ?></span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="pay-pending"><i class="fas fa-clock"></i> Pending</span>
                                    <?php endif; ?>
                                </div>
                                <div style="font-size: 0.75rem; color: #666;">Method: <?= $method_label ?></div>
                            </td>
                            <td style="font-weight:bold; color:var(--primary);">Rs. <?= number_format($row['total_price'], 2) ?></td>
                            <td>
                                <span class="status-badge <?= $row['status'] ?>"><?= $row['status'] ?></span>
                                <?php if($row['status'] == 'Cancelled' && $method_label == 'Wallet'): ?>
                                    <span class="refund-note"><i class="fas fa-undo"></i> Refunded</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($row['status'] != 'Cancelled' && $row['status'] != 'Delivered'): ?>
                                    <form method="POST" style="display:flex; gap:5px;">
                                        <input type="hidden" name="purchase_id" value="<?= $row['id'] ?>">
                                        <select name="status" style="padding:4px; border-radius:4px; border:1px solid #ddd; font-size: 0.85rem;">
                                            <option value="Pending" <?= $row['status']=='Pending'?'selected':'' ?>>Pending</option>
                                            <option value="Processing" <?= $row['status']=='Processing'?'selected':'' ?>>Processing</option>
                                            <option value="Shipped" <?= $row['status']=='Shipped'?'selected':'' ?>>Shipped</option>
                                            <option value="Delivered">Delivered</option>
                                            <option value="Cancelled">Cancelled</option>
                                        </select>
                                        <button type="submit" name="update_status" class="btn-update">Update</button>
                                    </form>
                                <?php else: ?>
                                    <span style="color:#999; font-size:0.8rem;"><i class="fas fa-lock"></i> Finalized</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7" style="text-align:center; padding:30px; color:#999;">No orders found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </main>
    </div>
</body>
</html>