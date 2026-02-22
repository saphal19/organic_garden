<?php
session_start();
include '../includes/db_connect.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'farmer') {
    header("Location: ../login.php");
    exit();
}

$farmer_id = $_SESSION['user_id'];
$msg = "";

// Fetch Farmer Name for the notification
$farmer_res = mysqli_query($conn, "SELECT full_name FROM farmers WHERE id = '$farmer_id'");
$farmer_data = mysqli_fetch_assoc($farmer_res);
$farmer_name = $farmer_data['full_name'] ?? 'A Farmer';

// Handle cancel request
if (isset($_GET['cancel_id'])) {
    $c_id = mysqli_real_escape_string($conn, $_GET['cancel_id']);
    mysqli_query($conn, "DELETE FROM sell_requests WHERE id = '$c_id' AND farmer_id = '$farmer_id' AND status = 'Pending'");
    header("Location: sell_requests.php?msg=cancelled");
    exit();
}

// Handle submission
if (isset($_POST['send_request'])) {
    $store_id_input = mysqli_real_escape_string($conn, $_POST['store_id']);
    $veg_name = mysqli_real_escape_string($conn, $_POST['veg_name']);
    $qty = (float)$_POST['qty'];
    $price_per_kg = (float)$_POST['price_per_kg'];
    $total_price = $qty * $price_per_kg;

    if ($store_id_input === 'all') {
        $all_stores = mysqli_query($conn, "SELECT id FROM stores");
        while ($s_row = mysqli_fetch_assoc($all_stores)) {
            $sid = $s_row['id'];
            $query = "INSERT INTO sell_requests (farmer_id, store_id, vegetable_name, quantity, price_per_kg, price_expected, status) VALUES ('$farmer_id', '$sid', '$veg_name', '$qty', '$price_per_kg', '$total_price', 'Pending')";
            mysqli_query($conn, $query);
            
            $notif_msg = "New broadcast harvest: $qty KG of $veg_name from $farmer_name.";
            mysqli_query($conn, "INSERT INTO notifications (user_id, user_role, message) VALUES ('$sid', 'store', '$notif_msg')");
        }
    } else {
        $query = "INSERT INTO sell_requests (farmer_id, store_id, vegetable_name, quantity, price_per_kg, price_expected, status) VALUES ('$farmer_id', '$store_id_input', '$veg_name', '$qty', '$price_per_kg', '$total_price', 'Pending')";
        
        if(mysqli_query($conn, $query)) {
            $notif_msg = "New harvest request: $qty KG of $veg_name from $farmer_name.";
            mysqli_query($conn, "INSERT INTO notifications (user_id, user_role, message) VALUES ('$store_id_input', 'store', '$notif_msg')");
        }
    }
    
    header("Location: sell_requests.php?msg=applied");
    exit();
}

// Calculate inventory
$surplus_list = mysqli_query($conn, "
    SELECT vegetable_name, 
    (SUM(surplus_quantity) - (
        SELECT COALESCE(SUM(CAST(quantity AS DECIMAL(10,2))), 0) 
        FROM sell_requests 
        WHERE farmer_id = '$farmer_id' 
        AND vegetable_name = production_records.vegetable_name 
        AND status IN ('Pending', 'Accepted')
    )) as available_qty
    FROM production_records 
    WHERE farmer_id = '$farmer_id'
    GROUP BY vegetable_name
    HAVING available_qty > 0.01
");

$stores = mysqli_query($conn, "SELECT id, full_name FROM stores ORDER BY full_name ASC");

// UPDATED QUERY: Includes email and phone from the stores table
$history = mysqli_query($conn, "
    SELECT r.*, s.full_name as store_name, s.email as store_email, s.phone as store_phone 
    FROM sell_requests r 
    JOIN stores s ON r.store_id = s.id 
    WHERE r.farmer_id = '$farmer_id' 
    ORDER BY r.id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sell Surplus | Organic Garden</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="farmer_style.css">
    <style>
        .badge { padding: 5px 12px; border-radius: 50px; font-size: 0.8rem; font-weight: bold; text-transform: capitalize;}
        .pending { background: #fff3cd; color: #856404; }
        .accepted { background: #d4edda; color: #155724; }
        .rejected { background: #f8d7da; color: #721c24; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; background: white; border-radius: 8px; overflow: hidden; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; vertical-align: top; }
        th { background: #f8f9fa; color: #2d6a4f; font-weight: 600; }
        .input-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        select, input { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 0.95rem; box-sizing: border-box; }
        .reason-text { font-size: 0.8rem; color: #dc3545; display: block; margin-top: 4px; font-style: italic; }
        .pickup-info { font-size: 0.85rem; color: #2d6a4f; font-weight: bold; }
        .contact-info { font-size: 0.75rem; color: #666; margin-top: 4px; display: block; }
        .contact-info i { width: 14px; color: #2d6a4f; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="main-content">
            <div class="header-card" style="border-left: 8px solid #2d6a4f; margin-bottom: 25px; background:white; padding: 20px; border-radius: 10px;">
                <h1 style="color: #2d6a4f; margin:0;">Sell Surplus Harvest</h1>
                <p style="color: #666;">Requests will be reviewed by the store. Once accepted, check the pickup date.</p>
            </div>
            
            <?php if(isset($_GET['msg'])): ?>
                <div style="background:#d4edda; color:#155724; padding:15px; border-radius:8px; margin-bottom:20px; border-left: 5px solid #28a745;">
                    <i class="fas fa-check-circle"></i> 
                    <?php 
                        if($_GET['msg'] == 'applied') echo "Request sent successfully! Track the status below.";
                        if($_GET['msg'] == 'cancelled') echo "Request cancelled. Stock returned to inventory.";
                    ?>
                </div>
            <?php endif; ?>

            <div class="data-card" style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
                <h3 style="margin-bottom: 20px; color: #2d6a4f;"><i class="fas fa-paper-plane"></i> Send Sale Request</h3>
                <form method="POST">
                    <div class="input-row">
                        <div>
                            <label style="display:block; margin-bottom: 5px; font-size: 0.85rem; color: #666;">Choose Vegetable</label>
                            <select name="veg_name" id="veg_select" onchange="updateMax()" required>
                                <option value="" disabled selected>-- Choose Vegetable --</option>
                                <?php while($row = mysqli_fetch_assoc($surplus_list)): ?>
                                    <option value="<?= $row['vegetable_name'] ?>" data-qty="<?= $row['available_qty'] ?>">
                                        <?= htmlspecialchars($row['vegetable_name']) ?> (<?= number_format($row['available_qty'], 2) ?> KG Available)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div>
                            <label style="display:block; margin-bottom: 5px; font-size: 0.85rem; color: #666;">Select Target Store</label>
                            <select name="store_id" required>
                                <option value="" disabled selected>-- Select a Store --</option>
                                <option value="all" style="font-weight: bold; color: #2d6a4f; background: #eefdf5;">📢 BROADCAST TO ALL STORES</option>
                                <?php 
                                mysqli_data_seek($stores, 0); 
                                while($s = mysqli_fetch_assoc($stores)): ?>
                                    <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['full_name'] ?? 'Store') ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div>
                            <label style="display:block; margin-bottom: 5px; font-size: 0.85rem; color: #666;">Quantity (KG)</label>
                            <input type="number" name="qty" id="qty" step="0.01" min="0.01" placeholder="Enter Weight" oninput="calculate()" required>
                        </div>

                        <div>
                            <label style="display:block; margin-bottom: 5px; font-size: 0.85rem; color: #666;">Price Per KG (Rs.)</label>
                            <input type="number" name="price_per_kg" id="ppkg" step="0.01" min="1" placeholder="Enter Price" oninput="calculate()" required>
                        </div>
                    </div>

                    <div style="margin-top:25px; display:flex; justify-content:space-between; align-items:center; background: #f8f9fa; padding: 15px; border-radius: 8px;">
                        <div style="font-size: 1.1rem; color: #333;">
                            <strong>Estimated Earning: <span id="total_display" style="color: #2d6a4f;">Rs. 0.00</span></strong>
                        </div>
                        <button type="submit" name="send_request" style="background:#2d6a4f; color:white; border:none; padding:12px 30px; border-radius:8px; cursor:pointer; font-weight: bold; transition: 0.3s;">
                            <i class="fas fa-share-square"></i> Submit Request
                        </button>
                    </div>
                </form>
            </div>

            <div class="data-card" style="margin-top:30px; background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
                <h3 style="margin-bottom: 15px; color: #2d6a4f;"><i class="fas fa-history"></i> Request History</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Store Details</th>
                            <th>Item Details</th>
                            <th>Status</th>
                            <th>Pickup Date</th>
                            <th>Action / Info</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($history) > 0): ?>
                            <?php while($h = mysqli_fetch_assoc($history)): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($h['store_name']) ?></strong><br>
                                        <span class="contact-info"><i class="fas fa-phone-alt"></i> <?= htmlspecialchars($h['store_phone'] ?? 'N/A') ?></span>
                                        <span class="contact-info"><i class="fas fa-envelope"></i> <?= htmlspecialchars($h['store_email'] ?? 'N/A') ?></span>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($h['vegetable_name']) ?><br>
                                        <small style="color:#666;"><?= number_format($h['quantity'], 2) ?> KG @ Rs. <?= number_format($h['price_per_kg'], 2) ?></small>
                                    </td>
                                    <td>
                                        <span class="badge <?= strtolower($h['status']) ?>">
                                            <?= $h['status'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if($h['status'] == 'Accepted' && !empty($h['pickup_date'])): ?>
                                            <span class="pickup-info">
                                                <i class="far fa-calendar-check"></i> <?= date('M d, Y', strtotime($h['pickup_date'])) ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: #ccc;">--</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($h['status'] == 'Pending'): ?>
                                            <a href="?cancel_id=<?= $h['id'] ?>" style="color:#dc3545; text-decoration:none; font-weight: bold; font-size:0.85rem;" onclick="return confirm('Cancel this request?')">
                                                <i class="fas fa-times"></i> Cancel
                                            </a>
                                        <?php elseif($h['status'] == 'Rejected'): ?>
                                            <span class="reason-text">
                                                <strong>Reason:</strong> <?= htmlspecialchars($h['reject_reason'] ?: 'No reason provided') ?>
                                            </span>
                                        <?php elseif($h['status'] == 'Accepted'): ?>
                                            <span style="color: #2d6a4f; font-size: 0.85rem;"><i class="fas fa-check-double"></i> Approved</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" style="text-align:center; color:#999; padding: 30px;">No sale requests found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script>
        function updateMax() {
            var sel = document.getElementById('veg_select');
            var max = sel.options[sel.selectedIndex].getAttribute('data-qty');
            var qtyInput = document.getElementById('qty');
            qtyInput.max = max;
            if(parseFloat(qtyInput.value) > parseFloat(max)) {
                qtyInput.value = max;
            }
            calculate();
        }

        function calculate() {
            var q = document.getElementById('qty').value || 0;
            var p = document.getElementById('ppkg').value || 0;
            var total = (parseFloat(q) * parseFloat(p)).toFixed(2);
            document.getElementById('total_display').innerText = "Rs. " + total;
        }
    </script>
</body>
</html>