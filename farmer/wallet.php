<?php
session_start();
include '../includes/db_connect.php';

if (($_SESSION['role'] ?? '') !== 'farmer') exit(header("Location: ../login.php"));

$farmer_id = $_SESSION['user_id'];

// --- HANDLE ESEWA DEPOSIT RESPONSE ---
if (isset($_GET['data'])) {
    $decoded_data = base64_decode($_GET['data']);
    $response = json_decode($decoded_data, true);
    
    if ($response && $response['status'] === 'COMPLETE') {
        $amount = $response['total_amount'];
        $trans_uuid = $response['transaction_uuid'];
        
        mysqli_begin_transaction($conn);
        try {
            // 1. Update Balance
            mysqli_query($conn, "UPDATE farmers SET wallet_balance = wallet_balance + $amount WHERE id = '$farmer_id'");
            
            // 2. Record Transaction
            $desc = "Deposit via eSewa (Ref: $trans_uuid)";
            mysqli_query($conn, "INSERT INTO wallet_transactions (farmer_id, amount, transaction_type, description) 
                                 VALUES ('$farmer_id', '$amount', 'deposit', '$desc')");
            
            mysqli_commit($conn);
            header("Location: wallet.php?status=success");
            exit();
        } catch (Exception $e) {
            mysqli_rollback($conn);
        }
    }
}

// Fetch current balance
$user_query = mysqli_query($conn, "SELECT wallet_balance FROM farmers WHERE id = '$farmer_id'");
$user_data = mysqli_fetch_assoc($user_query);
$balance = $user_data['wallet_balance'] ?? 0;

// Fetch Transaction History
$history_query = mysqli_query($conn, "SELECT * FROM wallet_transactions WHERE farmer_id = '$farmer_id' ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Wallet | Organic Garden</title>
    <link rel="stylesheet" href="farmer_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/crypto-js/3.1.9-1/crypto-js.min.js"></script>
    <style>
        .wallet-card { background: linear-gradient(135deg, #2d6a4f, #1b4332); color: white; padding: 40px; border-radius: 20px; text-align: center; box-shadow: 0 10px 20px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .balance-amount { font-size: 3.5rem; font-weight: bold; margin: 10px 0; }
        
        .deposit-section { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 30px; max-width: 500px; margin-left: auto; margin-right: auto; text-align: center; }
        
        .history-table { width: 100%; border-collapse: collapse; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .history-table th { background: #f8fdfa; padding: 15px; text-align: left; color: #2d6a4f; border-bottom: 2px solid #eee; }
        .history-table td { padding: 15px; border-bottom: 1px solid #eee; font-size: 0.95rem; }
        
        .type-badge { padding: 5px 10px; border-radius: 5px; font-size: 0.75rem; font-weight: bold; text-transform: uppercase; }
        .type-deposit { background: #dcfce7; color: #166534; }
        .type-spent { background: #fee2e2; color: #991b1b; }
        .type-refund { background: #e0f2fe; color: #075985; }
        
        .amt-plus { color: #166534; font-weight: bold; }
        .amt-minus { color: #991b1b; font-weight: bold; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="main-content" style="padding: 20px;">
            <div class="wallet-card">
                <i class="fas fa-university fa-3x"></i>
                <p style="margin-top:15px; opacity: 0.9; font-size: 1.1rem;">Current Wallet Balance</p>
                <div class="balance-amount">Rs. <?= number_format($balance, 2) ?></div>
            </div>

            <div class="deposit-section">
                <h3 style="color:#2d6a4f;"><i class="fas fa-plus-circle"></i> Load Funds</h3>
                <p style="color:#666; margin-bottom: 20px;">Top up your account using eSewa securely.</p>
                <input type="number" id="deposit_amount" placeholder="Enter Amount (Rs.)" min="10" style="width: 80%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; margin-bottom: 15px;">
                <button onclick="initiateEsewa()" style="width: 85%; background: #60bb46; color: white; border: none; padding: 15px; border-radius: 10px; font-weight: bold; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 10px; margin: 0 auto;">
                    <img src="https://esewa.com.np/common/images/esewa_logo.png" height="20"> Load with eSewa
                </button>
            </div>

            <h2 style="color: #2d6a4f; margin-bottom: 20px;"><i class="fas fa-history"></i> Transaction History</h2>
            <table class="history-table">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Type</th>
                        <th>Description</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($history_query) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($history_query)): ?>
                            <tr>
                                <td>
                                    <span style="font-weight: 500;"><?= date('M d, Y', strtotime($row['created_at'])) ?></span><br>
                                    <small style="color: #888;"><?= date('h:i A', strtotime($row['created_at'])) ?></small>
                                </td>
                                <td>
                                    <span class="type-badge type-<?= $row['transaction_type'] ?>">
                                        <?= $row['transaction_type'] ?>
                                    </span>
                                </td>
                                <td style="color: #555;"><?= htmlspecialchars($row['description']) ?></td>
                                <td class="<?= $row['transaction_type'] == 'spent' ? 'amt-minus' : 'amt-plus' ?>">
                                    <?= $row['transaction_type'] == 'spent' ? '-' : '+' ?> Rs. <?= number_format($row['amount'], 2) ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 30px; color: #999;">No transactions recorded yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </main>
    </div>

    <form action="https://rc-epay.esewa.com.np/api/epay/main/v2/form" method="POST" id="esewa_form" style="display:none;">
        <input type="text" id="es_amount" name="amount">
        <input type="text" name="tax_amount" value="0">
        <input type="text" id="es_total" name="total_amount">
        <input type="text" id="es_uuid" name="transaction_uuid">
        <input type="text" name="product_code" value="EPAYTEST">
        <input type="text" name="product_service_charge" value="0">
        <input type="text" name="product_delivery_charge" value="0">
        <input type="text" name="success_url" value="http://localhost/organic_garden/farmer/wallet.php">
        <input type="text" name="failure_url" value="http://localhost/organic_garden/farmer/wallet.php">
        <input type="text" name="signed_field_names" value="total_amount,transaction_uuid,product_code">
        <input type="text" id="es_sig" name="signature">
    </form>

    <script>
        function initiateEsewa() {
            let amount = document.getElementById('deposit_amount').value;
            if(amount < 10) { alert("Minimum deposit is Rs. 10"); return; }
            let total = parseFloat(amount).toFixed(1);
            let uuid = "WLT-" + Date.now();
            let msg = `total_amount=${total},transaction_uuid=${uuid},product_code=EPAYTEST`;
            let hash = CryptoJS.HmacSHA256(msg, "8gBm/:&EnhH.1/q");
            document.getElementById("es_amount").value = total;
            document.getElementById("es_total").value = total;
            document.getElementById("es_uuid").value = uuid;
            document.getElementById("es_sig").value = CryptoJS.enc.Base64.stringify(hash);
            document.getElementById("esewa_form").submit();
        }
    </script>
</body>
</html>