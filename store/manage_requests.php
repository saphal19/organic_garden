<?php
session_start();
include '../includes/db_connect.php';

// Ensure only store owners can access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'store') {
    header("Location: ../login.php");
    exit();
}

$store_id = $_SESSION['user_id'];
$msg = "";

// --- HANDLE STATUS UPDATES & NOTIFICATIONS ---
if (isset($_GET['action']) && isset($_GET['id'])) {
    $request_id = mysqli_real_escape_string($conn, $_GET['id']);
    $action = $_GET['action']; // accept, reject, process, ship, deliver

    // Fetch details for notification
    $info_res = mysqli_query($conn, "SELECT sr.*, p.category FROM sell_requests sr 
                                     LEFT JOIN production_records p ON sr.vegetable_name = p.vegetable_name 
                                     WHERE sr.id = '$request_id' LIMIT 1");
    $req_data = mysqli_fetch_assoc($info_res);
    
    if ($req_data) {
        $farmer_id = $req_data['farmer_id'];
        $item = $req_data['vegetable_name'];
        $cat = $req_data['category'] ?? 'Produce';
        $amount = $req_data['price_expected'];
        $new_status = "";
        $notif_msg = "";

        if ($action == 'accept') {
            // Check Store Balance before accepting
            $store_bal_res = mysqli_query($conn, "SELECT wallet_balance FROM stores WHERE id = '$store_id'");
            $store_bal = mysqli_fetch_assoc($store_bal_res)['wallet_balance'];

            if ($store_bal >= $amount) {
                mysqli_begin_transaction($conn);
                try {
                    mysqli_query($conn, "UPDATE stores SET wallet_balance = wallet_balance - $amount WHERE id = '$store_id'");
                    mysqli_query($conn, "UPDATE farmers SET wallet_balance = wallet_balance + $amount WHERE id = '$farmer_id'");
                    mysqli_query($conn, "UPDATE sell_requests SET status = 'Accepted' WHERE id = '$request_id'");
                    
                    $notif_msg = "Your request for $item ($cat) was accepted! Rs. $amount added to wallet.";
                    mysqli_query($conn, "INSERT INTO notifications (user_id, user_role, message) VALUES ('$farmer_id', 'farmer', '$notif_msg')");
                    
                    mysqli_commit($conn);
                    $msg = "<div class='alert-success' style='color:green; padding:10px;'>Request Accepted and Farmer Paid!</div>";
                } catch (Exception $e) { mysqli_rollback($conn); $msg = "Error processing transaction."; }
            } else {
                $msg = "<div class='alert-danger' style='color:red; padding:10px;'>Insufficient wallet balance to accept this request!</div>";
            }
        } 
        elseif ($action == 'process') {
            mysqli_query($conn, "UPDATE sell_requests SET status = 'Processing' WHERE id = '$request_id'");
            $notif_msg = "Your order for $item ($cat) is now being processed.";
            $msg = "<div class='alert-success' style='color:orange; padding:10px;'>Order set to Processing.</div>";
        }
        elseif ($action == 'ship') {
            mysqli_query($conn, "UPDATE sell_requests SET status = 'Shipped' WHERE id = '$request_id'");
            $notif_msg = "Great news! Your $item ($cat) has been shipped.";
            $msg = "<div class='alert-success' style='color:blue; padding:10px;'>Order set to Shipped.</div>";
        }
        elseif ($action == 'deliver') {
            mysqli_query($conn, "UPDATE sell_requests SET status = 'Delivered' WHERE id = '$request_id'");
            $notif_msg = "Your $item ($cat) has been successfully delivered.";
            $msg = "<div class='alert-success' style='color:green; padding:10px;'>Order marked as Delivered.</div>";
        }
        elseif ($action == 'reject') {
            mysqli_query($conn, "UPDATE sell_requests SET status = 'Rejected' WHERE id = '$request_id'");
            $notif_msg = "Your request for $item ($cat) was rejected.";
            $msg = "<div class='alert-danger' style='color:red; padding:10px;'>Request Rejected.</div>";
        }

        // Insert Notification if message was set
        if ($notif_msg != "") {
            mysqli_query($conn, "INSERT INTO notifications (user_id, user_role, message) VALUES ('$farmer_id', 'farmer', '$notif_msg')");
        }
    }
}

// Fetch all active requests (Pending, Accepted, Processing, Shipped)
$requests = mysqli_query($conn, "SELECT r.*, f.full_name as farmer_name 
                                 FROM sell_requests r 
                                 JOIN farmers f ON r.farmer_id = f.id 
                                 WHERE r.store_id = '$store_id' AND r.status != 'Rejected' AND r.status != 'Delivered'
                                 ORDER BY r.created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Manage Harvest Requests</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="../farmer/farmer_style.css">
    <style>
        .status-pill { padding: 4px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-accepted { background: #d4edda; color: #155724; }
        .status-processing { background: #cfe2ff; color: #084298; }
        .status-shipped { background: #e0cffc; color: #6610f2; }
        .btn-sm { padding: 5px 10px; font-size: 0.8rem; text-decoration: none; border-radius: 4px; color: white; margin-right: 5px; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <main class="main-content" style="margin-left: 0; width: 100%; padding: 40px;">
            <div class="header-card">
                <h1><i class="fas fa-shipping-fast"></i> Order Fullfillment</h1>
                <p>Manage the lifecycle of your purchases from farmers.</p>
            </div>

            <?php echo $msg; ?>

            <div class="data-card table-section">
                <table class="pro-table">
                    <thead>
                        <tr>
                            <th>Farmer</th>
                            <th>Item</th>
                            <th>Quantity</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($requests)): ?>
                        <tr>
                            <td><strong><?php echo $row['farmer_name']; ?></strong></td>
                            <td><?php echo $row['vegetable_name']; ?></td>
                            <td><?php echo $row['quantity']; ?> KG</td>
                            <td>
                                <span class="status-pill status-<?php echo strtolower($row['status']); ?>">
                                    <?php echo $row['status']; ?>
                                </span>
                            </td>
                            <td>
                                <?php if($row['status'] == 'Pending'): ?>
                                    <a href="?action=accept&id=<?php echo $row['id']; ?>" class="btn-sm" style="background:#27ae60;">Accept & Pay</a>
                                    <a href="?action=reject&id=<?php echo $row['id']; ?>" class="btn-sm" style="background:#e74c3c;">Reject</a>
                                
                                <?php elseif($row['status'] == 'Accepted'): ?>
                                    <a href="?action=process&id=<?php echo $row['id']; ?>" class="btn-sm" style="background:#0d6efd;">Start Processing</a>
                                
                                <?php elseif($row['status'] == 'Processing'): ?>
                                    <a href="?action=ship&id=<?php echo $row['id']; ?>" class="btn-sm" style="background:#6610f2;">Ship Order</a>
                                
                                <?php elseif($row['status'] == 'Shipped'): ?>
                                    <a href="?action=deliver&id=<?php echo $row['id']; ?>" class="btn-sm" style="background:#198754;">Mark Delivered</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>