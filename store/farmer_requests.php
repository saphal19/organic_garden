<?php
session_start();
include '../includes/db_connect.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'store') exit(header("Location: ../login.php"));
$store_id = $_SESSION['user_id'];
$msg = "";

/**
 * HELPER FUNCTION: SEND NOTIFICATION
 */
function send_notification($conn, $user_id, $message) {
    $msg_esc = mysqli_real_escape_string($conn, $message);
    mysqli_query($conn, "INSERT INTO notifications (user_id, user_role, message) VALUES ('$user_id', 'farmer', '$msg_esc')");
}

/**
 * HANDLE ESEWA SUCCESS REDIRECT (External Payment)
 */
if (isset($_GET['data'])) {
    $decoded_data = base64_decode($_GET['data']);
    $response = json_decode($decoded_data, true);
    
    if ($response && $response['status'] === 'COMPLETE') {
        if (isset($_SESSION['pending_acceptance'])) {
            $data = $_SESSION['pending_acceptance'];
            $req_id = $data['id'];
            $p_date = $data['p_date'];
            
            mysqli_query($conn, "UPDATE sell_requests SET status = 'Accepted', pickup_date = '$p_date', payment_method = 'eSewa' WHERE id = '$req_id'");
            
            $res = mysqli_query($conn, "SELECT farmer_id, vegetable_name FROM sell_requests WHERE id = '$req_id'");
            $row = mysqli_fetch_assoc($res);
            send_notification($conn, $row['farmer_id'], "Request for " . $row['vegetable_name'] . " accepted! Paid via eSewa. Pickup: $p_date");
            
            $msg = ["success", "Payment successful! Request accepted."];
            unset($_SESSION['pending_acceptance']);
        }
    } else {
        $msg = ["danger", "eSewa Payment failed."];
    }
}

/**
 * HANDLE ACTIONS (COD, WALLET, or REJECT)
 */
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    $id = mysqli_real_escape_string($conn, $_POST['id']);
    $action = $_POST['action'];

    $info_res = mysqli_query($conn, "SELECT farmer_id, vegetable_name, price_expected FROM sell_requests WHERE id = '$id'");
    $info = mysqli_fetch_assoc($info_res);
    
    if ($info) {
        $farmer_id = $info['farmer_id'];
        $veg_name = $info['vegetable_name'];
        $amount = $info['price_expected'];

        if ($action == 'Accepted') {
            $method = $_POST['payment_method'];
            $p_date = $_POST['pickup_date'];
            
            if ($method == 'COD') {
                mysqli_query($conn, "UPDATE sell_requests SET status = 'Accepted', pickup_date = '$p_date', payment_method = 'COD' WHERE id = '$id'");
                send_notification($conn, $farmer_id, "Request for $veg_name accepted! Method: COD. Scheduled Pickup: $p_date");
                $msg = ["success", "Request accepted for COD pickup."];
            } 
            elseif ($method == 'Wallet') {
                // Check if Store has enough balance
                $store_q = mysqli_query($conn, "SELECT wallet_balance FROM stores WHERE id = '$store_id'");
                $store_data = mysqli_fetch_assoc($store_q);
                $current_balance = $store_data['wallet_balance'];

                if ($current_balance >= $amount) {
                    mysqli_begin_transaction($conn);
                    try {
                        // 1. Deduct from Store Wallet
                        mysqli_query($conn, "UPDATE stores SET wallet_balance = wallet_balance - $amount WHERE id = '$store_id'");
                        mysqli_query($conn, "INSERT INTO wallet_transactions (store_id, amount, transaction_type, description) 
                                             VALUES ('$store_id', '$amount', 'spent', 'Payment for $veg_name (Req #$id)')");

                        // 2. Add to Farmer Wallet (This was the missing/failing part)
                        mysqli_query($conn, "UPDATE farmers SET wallet_balance = wallet_balance + $amount WHERE id = '$farmer_id'");
                        mysqli_query($conn, "INSERT INTO wallet_transactions (farmer_id, amount, transaction_type, description) 
                                             VALUES ('$farmer_id', '$amount', 'deposit', 'Payment received for $veg_name (Req #$id)')");

                        // 3. Update Request Status
                        mysqli_query($conn, "UPDATE sell_requests SET status = 'Accepted', pickup_date = '$p_date', payment_method = 'Store Wallet' WHERE id = '$id'");

                        mysqli_commit($conn);
                        send_notification($conn, $farmer_id, "Request for $veg_name accepted! Rs. $amount added to your wallet. Pickup: $p_date");
                        $msg = ["success", "Paid via Wallet successfully! Farmer balance updated."];
                    } catch (Exception $e) {
                        mysqli_rollback($conn);
                        $msg = ["danger", "Transaction failed. Please try again."];
                    }
                } else {
                    $msg = ["danger", "Insufficient Wallet Balance! Current: Rs. ".number_format($current_balance, 2)];
                }
            } else {
                // Prep for eSewa (Logic intact)
                $_SESSION['pending_acceptance'] = ['id' => $id, 'p_date' => $p_date];
            }
        } else {
            // Handle Rejection (Logic intact)
            $reason = mysqli_real_escape_string($conn, $_POST['reject_reason']);
            mysqli_query($conn, "UPDATE sell_requests SET status = 'Rejected', reject_reason = '$reason' WHERE id = '$id'");
            send_notification($conn, $farmer_id, "Your request for $veg_name was rejected. Reason: $reason");
            $msg = ["success", "Request rejected successfully."];
        }
    }
}

// Fetch balance for the header
$bal_q = mysqli_query($conn, "SELECT wallet_balance FROM stores WHERE id = '$store_id'");
$store_wallet = mysqli_fetch_assoc($bal_q)['wallet_balance'] ?? 0;

$pending = mysqli_query($conn, "SELECT r.*, f.full_name FROM sell_requests r JOIN farmers f ON r.farmer_id = f.id WHERE r.store_id = '$store_id' AND r.status = 'Pending' ORDER BY r.id DESC");
$history = mysqli_query($conn, "SELECT r.*, f.full_name FROM sell_requests r JOIN farmers f ON r.farmer_id = f.id WHERE r.store_id = '$store_id' AND r.status != 'Pending' ORDER BY r.id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Requests | Organic Garden</title>
    <link rel="stylesheet" href="store_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/crypto-js/3.1.9-1/crypto-js.min.js"></script>
    <style>
        :root { --primary: #2d6a4f; --dark: #1b4332; --light: #f8f9fa; --shadow: 0 4px 12px rgba(0,0,0,0.1); }
        body { font-family: 'Segoe UI', sans-serif; background: var(--light); margin: 0; }
        .main-content { margin-left: 260px; padding: 30px; }
        .header-flex { display: flex; justify-content: space-between; align-items: center; background: white; padding: 20px; border-radius: 12px; border-left: 6px solid var(--primary); margin-bottom: 25px; box-shadow: var(--shadow); }
        .wallet-mini-card { background: var(--primary); color: white; padding: 10px 20px; border-radius: 8px; text-align: right; }
        .req-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px; }
        .card { background: white; padding: 20px; border-radius: 12px; box-shadow: var(--shadow); border-top: 4px solid transparent; transition: 0.3s; }
        .card:hover { border-top-color: var(--primary); transform: translateY(-3px); }
        .price-tag { background: #e8f5e9; padding: 10px; border-radius: 8px; margin: 10px 0; font-weight: bold; color: var(--primary); display: flex; justify-content: space-between; }
        input, select, textarea { width: 100%; padding: 12px; margin: 5px 0 15px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; }
        .btn { width: 48%; padding: 12px; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; color: white; transition: 0.3s; }
        .btn-accept { background: var(--primary); }
        .btn-reject { background: #e74c3c; }
        .btn-back { background: #666; width: 100%; margin-bottom: 10px; }
        .table-container { background: white; padding: 20px; border-radius: 12px; margin-top: 30px; box-shadow: var(--shadow); overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f1f8f5; padding: 12px; text-align: left; color: #444; border-bottom: 2px solid #ddd; }
        td { padding: 15px 12px; border-bottom: 1px solid #eee; }
        .status-badge { padding: 5px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; }
        .status-Accepted { background: #dcfce7; color: #166534; }
        .status-Rejected { background: #fee2e2; color: #991b1b; }
        .reject-section { display: none; background: #fff5f5; padding: 15px; border-radius: 8px; border: 1px solid #feb2b2; margin-bottom: 15px; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="header-flex">
            <div>
                <h1 style="margin:0;"><i class="fas fa-truck-loading"></i> Farmer Requests</h1>
                <p style="margin:5px 0 0; color:#666;">Review harvest sell requests from your assigned farmers.</p>
            </div>
            <div class="wallet-mini-card">
                <small>Store Balance</small>
                <div style="font-size: 1.4rem; font-weight: bold;">Rs. <?= number_format($store_wallet, 2) ?></div>
            </div>
        </div>

        <?php if($msg): ?>
            <div style="padding:15px; background:<?= $msg[0]=='success'?'#d4edda':'#f8d7da' ?>; color:<?= $msg[0]=='success'?'#155724':'#721c24' ?>; border-radius:8px; margin-bottom:20px; border: 1px solid currentColor;">
                <i class="fas <?= $msg[0]=='success'?'fa-check-circle':'fa-exclamation-circle' ?>"></i> <?= $msg[1] ?>
            </div>
        <?php endif; ?>

        <div class="req-grid">
            <?php while($row = mysqli_fetch_assoc($pending)): ?>
            <div class="card" id="card-<?= $row['id'] ?>" data-id="<?= $row['id'] ?>" data-amount="<?= $row['price_expected'] ?>">
                <div style="display:flex; justify-content:space-between; align-items:start;">
                    <h3 style="margin:0; color: #333;"><?= htmlspecialchars($row['vegetable_name']) ?></h3>
                    <span style="background:var(--primary); color:white; padding:4px 10px; border-radius:20px; font-size:0.85rem; font-weight:bold;"><?= $row['quantity'] ?> KG</span>
                </div>
                <p style="color: #666; margin: 10px 0;">Farmer: <strong><?= htmlspecialchars($row['full_name']) ?></strong></p>
                
                <div class="price-tag">
                    <span>Total Payment:</span>
                    <span>Rs. <?= number_format($row['price_expected'], 2) ?></span>
                </div>
                
                <form method="POST" id="form-<?= $row['id'] ?>">
                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                    
                    <div class="accept-fields">
                        <label><i class="far fa-calendar-alt"></i> Set Pickup Date</label>
                        <input type="date" name="pickup_date" class="p-date" min="<?= date('Y-m-d') ?>" required>
                        
                        <label><i class="fas fa-wallet"></i> Choose Payment</label>
                        <select name="payment_method" class="p-method">
                            <option value="COD">Cash on Delivery (COD)</option>
                            <option value="Wallet">Pay via Store Wallet (Rs. <?= number_format($store_wallet, 2) ?>)</option>
                            <option value="eSewa">eSewa Mobile Wallet</option>
                        </select>
                    </div>

                    <div class="reject-section">
                        <label style="color:#c53030; font-weight:bold;"><i class="fas fa-comment-slash"></i> Reason for Rejection</label>
                        <textarea name="reject_reason" placeholder="Explain why..." rows="2"></textarea>
                        <button type="button" class="btn btn-back" onclick="toggleReject(<?= $row['id'] ?>, false)">← Back</button>
                    </div>

                    <div style="display:flex; justify-content: space-between; gap: 10px;">
                        <button type="submit" name="action" value="Accepted" class="btn btn-accept action-btn" onclick="return handleAccept(this, event)">Accept</button>
                        <button type="button" class="btn btn-reject action-btn" onclick="toggleReject(<?= $row['id'] ?>, true)">Reject</button>
                        <button type="submit" name="action" value="Rejected" class="btn btn-reject final-reject" style="display:none; width:100%;">Confirm Rejection</button>
                    </div>
                </form>
            </div>
            <?php endwhile; ?>
        </div>

        <div class="table-container">
            <h3 style="margin-top:0; color: var(--primary);"><i class="fas fa-history"></i> Request History</h3>
            <table>
                <thead>
                    <tr>
                        <th>Farmer</th>
                        <th>Vegetable</th>
                        <th>Price</th>
                        <th>Details</th>
                        <th>Method</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($h = mysqli_fetch_assoc($history)): ?>
                    <tr>
                        <td><?= htmlspecialchars($h['full_name']) ?></td>
                        <td><strong><?= htmlspecialchars($h['vegetable_name']) ?></strong><br><small><?= $h['quantity'] ?> KG</small></td>
                        <td style="font-weight:bold;">Rs. <?= number_format($h['price_expected'], 2) ?></td>
                        <td>
                            <?php if($h['status'] == 'Accepted'): ?>
                                <small style="color:#2d6a4f;">Pickup: <?= date('M d', strtotime($h['pickup_date'])) ?></small>
                            <?php else: ?>
                                <small style="color:#e74c3c;"><?= $h['reject_reason'] ?></small>
                            <?php endif; ?>
                        </td>
                        <td><span style="font-size:0.8rem; background:#eee; padding:3px 7px; border-radius:4px;"><?= $h['payment_method'] ?></span></td>
                        <td><span class="status-badge status-<?= $h['status'] ?>"><?= $h['status'] ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <form action="https://rc-epay.esewa.com.np/api/epay/main/v2/form" method="POST" id="esewa_form" style="display:none;">
        <input type="text" id="es_amount" name="amount">
        <input type="text" name="tax_amount" value="0">
        <input type="text" id="es_total" name="total_amount">
        <input type="text" id="es_uuid" name="transaction_uuid">
        <input type="text" name="product_code" value="EPAYTEST">
        <input type="text" name="product_service_charge" value="0">
        <input type="text" name="product_delivery_charge" value="0">
        <input type="text" name="success_url" value="http://localhost/organic_garden/store/farmer_requests.php">
        <input type="text" name="failure_url" value="http://localhost/organic_garden/store/farmer_requests.php">
        <input type="text" name="signed_field_names" value="total_amount,transaction_uuid,product_code">
        <input type="text" id="es_sig" name="signature">
    </form>

    <script>
        function toggleReject(id, isRejecting) {
            const card = document.getElementById('card-' + id);
            card.querySelector('.accept-fields').style.display = isRejecting ? 'none' : 'block';
            card.querySelector('.reject-section').style.display = isRejecting ? 'block' : 'none';
            card.querySelectorAll('.action-btn').forEach(b => b.style.display = isRejecting ? 'none' : 'block');
            card.querySelector('.final-reject').style.display = isRejecting ? 'block' : 'none';
            card.querySelector('.p-date').required = !isRejecting;
        }

        async function handleAccept(btn, e) {
            const card = btn.closest('.card');
            const form = btn.closest('form');
            const method = card.querySelector('.p-method').value;
            const dateInput = card.querySelector('.p-date');

            if (!dateInput.value) {
                alert("Please select a pickup date.");
                e.preventDefault();
                return false;
            }

            if (method === 'eSewa') {
                e.preventDefault(); 
                const amount = card.getAttribute('data-amount');
                const uuid = "REQ-" + card.getAttribute('data-id') + "-" + Date.now();
                const msg = `total_amount=${amount},transaction_uuid=${uuid},product_code=EPAYTEST`;
                const hash = CryptoJS.HmacSHA256(msg, "8gBm/:&EnhH.1/q");
                
                document.getElementById('es_amount').value = amount;
                document.getElementById('es_total').value = amount;
                document.getElementById('es_uuid').value = uuid;
                document.getElementById('es_sig').value = CryptoJS.enc.Base64.stringify(hash);

                // Save session info via background post before redirecting
                const formData = new FormData(form);
                formData.append('action', 'Accepted');
                await fetch(window.location.href, { method: 'POST', body: formData });

                document.getElementById('esewa_form').submit();
            }
        }
    </script>
</body>
</html>