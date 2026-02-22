<?php
session_start();
include '../includes/db_connect.php';

if (($_SESSION['role'] ?? '') !== 'farmer') 
    exit(header("Location: ../login.php"));

$farmer_id = $_SESSION['user_id'];
$farmer_name = $_SESSION['user_name'] ?? 'Farmer'; 

$msg = $_SESSION['purchase_msg'] ?? null;
unset($_SESSION['purchase_msg']); 

/**
 * REUSABLE LOGIC FOR DATABASE UPDATES
 */
function finalizePurchase($conn, $p_id, $qty, $f_id, $f_name, $method, $trans_code = null) {
    $sql = "SELECT p.*, cat.category_name, s.full_name as store_name 
            FROM products p 
            JOIN stores s ON p.store_id = s.id
            LEFT JOIN categories cat ON p.category_id = cat.id 
            WHERE p.id = '$p_id'";
    $result = mysqli_query($conn, $sql);
    $data = mysqli_fetch_assoc($result);

    if (!$data) return ["danger", "Error: Product data not found."];
    if ($data['stock_quantity'] < $qty) return ["danger", "Error: Not enough stock available."];

    $total_cost = $qty * $data['price'];
    $store_id = $data['store_id'];
    
    mysqli_begin_transaction($conn);
    try {
        if ($method == 'wallet') {
            $user_res = mysqli_query($conn, "SELECT wallet_balance FROM farmers WHERE id = '$f_id' FOR UPDATE");
            $user = mysqli_fetch_assoc($user_res);
            
            if ($user['wallet_balance'] < $total_cost) {
                throw new Exception("Insufficient wallet balance.");
            }

            mysqli_query($conn, "UPDATE farmers SET wallet_balance = wallet_balance - $total_cost WHERE id = '$f_id'");
            mysqli_query($conn, "INSERT INTO wallet_transactions (farmer_id, amount, transaction_type, description) 
                                 VALUES ('$f_id', '$total_cost', 'spent', 'Purchased " . mysqli_real_escape_string($conn, $data['product_name']) . "')");

            mysqli_query($conn, "UPDATE stores SET wallet_balance = wallet_balance + $total_cost WHERE id = '$store_id'");
            mysqli_query($conn, "INSERT INTO wallet_transactions (store_id, amount, transaction_type, description) 
                                 VALUES ('$store_id', '$total_cost', 'deposit', 'Payment received from $f_name for " . mysqli_real_escape_string($conn, $data['product_name']) . "')");
        }

        mysqli_query($conn, "UPDATE products SET stock_quantity = stock_quantity - $qty WHERE id = $p_id");
        
        $status = ($method == 'esewa' || $method == 'wallet') ? 'Paid' : 'Pending';
        $t_id_sql = ($trans_code) ? "'" . mysqli_real_escape_string($conn, $trans_code) . "'" : "NULL";
        
        $purchase_sql = "INSERT INTO purchases (farmer_id, store_id, total_price, status, transaction_id) 
                         VALUES ('$f_id', '$store_id', '$total_cost', '$status', $t_id_sql)";
        mysqli_query($conn, $purchase_sql);
        $purchase_id = mysqli_insert_id($conn); 

        $price_at_purchase = $data['price'];
        mysqli_query($conn, "INSERT INTO purchase_items (purchase_id, product_id, quantity, price_at_purchase) 
                           VALUES ('$purchase_id', '$p_id', '$qty', '$price_at_purchase')");

        $p_name = $data['product_name'];
        $method_label = ($method == 'esewa') ? "(eSewa Online)" : (($method == 'wallet') ? "(Wallet)" : "(COD)");
        $notif_msg = "New Order $method_label: $f_name bought $qty kg of $p_name.";
        if($trans_code) $notif_msg .= " Trans ID: $trans_code";

        mysqli_query($conn, "INSERT INTO notifications (user_id, user_role, message) VALUES ('$store_id', 'store', '$notif_msg')");

        mysqli_commit($conn);
        return ["success", "Purchase successful via " . strtoupper($method) . "!"];
    } catch (Exception $e) {
        mysqli_rollback($conn);
        return ["danger", "Transaction failed: " . $e->getMessage()];
    }
}

if (isset($_GET['data'])) {
    $decoded_data = base64_decode($_GET['data']);
    $response = json_decode($decoded_data, true);
    if ($response && $response['status'] === 'COMPLETE') {
        if (isset($_SESSION['pending_order'])) {
            $order = $_SESSION['pending_order'];
            $t_code = $response['transaction_code'] ?? 'N/A';
            $_SESSION['purchase_msg'] = finalizePurchase($conn, $order['id'], $order['qty'], $farmer_id, $farmer_name, 'esewa', $t_code);
            unset($_SESSION['pending_order']);
            header("Location: buy_products.php");
            exit();
        }
    } else {
        $_SESSION['purchase_msg'] = ["danger", "eSewa Payment failed or cancelled."];
        header("Location: buy_products.php");
        exit();
    }
}

if (isset($_POST['buy_now'])) {
    $payment_method = $_POST['payment_method'] ?? 'cod'; 
    $product_id = (int)$_POST['product_id'];
    $buy_qty = (float)$_POST['buy_qty']; 

    if ($payment_method == 'cod' || $payment_method == 'wallet') {
        $_SESSION['purchase_msg'] = finalizePurchase($conn, $product_id, $buy_qty, $farmer_id, $farmer_name, $payment_method);
        header("Location: buy_products.php");
        exit();
    } else {
        $_SESSION['pending_order'] = ['id' => $product_id, 'qty' => $buy_qty];
        if(!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            exit();
        }
    }
}

$search = mysqli_real_escape_string($conn, $_GET['search'] ?? '');
$category = mysqli_real_escape_string($conn, $_GET['category'] ?? '');
$query = "SELECT p.*, s.full_name as store_name, cat.category_name 
          FROM products p 
          JOIN stores s ON p.store_id = s.id 
          LEFT JOIN categories cat ON p.category_id = cat.id 
          WHERE p.stock_quantity > 0";
if (!empty($search)) $query .= " AND p.product_name LIKE '%$search%'";
if (!empty($category)) $query .= " AND p.category_id = '$category'";
$products = mysqli_query($conn, $query);
$categories_list = mysqli_query($conn, "SELECT * FROM categories");

$wallet_check = mysqli_query($conn, "SELECT wallet_balance FROM farmers WHERE id = '$farmer_id'");
$farmer_wallet = mysqli_fetch_assoc($wallet_check)['wallet_balance'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Marketplace | Organic Garden</title>
    <link rel="stylesheet" href="farmer_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root { --primary: #2d6a4f; --accent: #1b4332; }
        .stock-badge { position: absolute; top: 10px; right: 10px; background: rgba(255,255,255,0.9); padding: 4px 8px; border-radius: 5px; font-size: 0.75rem; font-weight: bold; color: #2d6a4f; border: 1px solid #2d6a4f; z-index: 2; }
        .p-card { position: relative; transition: 0.3s; background: white; border-radius: 12px; overflow: hidden; border: 1px solid #eee; text-align: center; padding: 15px; display: flex; flex-direction: column; }
        .p-card:hover { transform: translateY(-5px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .season-tag { background: #f0fdf4; color: #166534; padding: 2px 8px; border-radius: 20px; font-size: 0.7rem; font-weight: bold; display: inline-block; margin-bottom: 5px; border: 1px solid #bbf7d0; }
        .store-link { color: #2d6a4f; text-decoration: none; font-weight: bold; font-size: 0.85rem; }
        .store-link:hover { text-decoration: underline; }
        .filter-section { background: white; padding: 20px; border-radius: 15px; margin-bottom: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .filter-form { display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end; }
        .filter-group { flex: 1; min-width: 150px; display: flex; flex-direction: column; gap: 5px; }
        .filter-group input, .filter-group select { padding: 10px; border: 1px solid #ddd; border-radius: 8px; }
        .btn-filter { background: #2d6a4f; color: white; border: none; padding: 0 25px; border-radius: 8px; cursor: pointer; height: 42px; font-weight: bold; }
        #paymentModal { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.7); z-index:10000; justify-content:center; align-items:center; }
        .modal-content { background:white; padding:30px; border-radius:15px; width:350px; text-align:center; }
        /* Amount Display Box */
        .order-summary-box { background: #f8f9fa; border: 1px dashed #2d6a4f; padding: 15px; border-radius: 10px; margin: 15px 0; }
    </style>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/crypto-js/3.1.9-1/crypto-js.min.js"></script>
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="main-content" style="padding: 20px;">
            <div class="header-card" style="display: flex; justify-content: space-between; align-items: center; background: white; padding: 20px; border-radius: 15px; margin-bottom: 20px;">
                <div>
                    <h1 style="color: #2d6a4f; margin:0;">Marketplace</h1>
                    <p style="color: #666; margin: 5px 0 0;">Find seeds, tools, and fertilizers.</p>
                </div>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <div style="background: #f0fdf4; padding: 8px 15px; border-radius: 10px; border: 1px solid #2d6a4f;">
                        <small style="color: #2d6a4f; display: block; font-size: 0.7rem; font-weight: bold;">Wallet Balance</small>
                        <strong style="color: #1b4332;">Rs. <?= number_format($farmer_wallet, 2) ?></strong>
                    </div>
                    <a href="my_orders.php" style="background: #2d6a4f; color: white; padding: 10px 20px; border-radius: 25px; text-decoration: none; font-weight: bold;"><i class="fas fa-shopping-bag"></i> My Orders</a>
                </div>
            </div>

            <?php if($msg): ?>
                <div style="padding:15px; margin-bottom: 20px; border-radius:8px; background:<?= $msg[0]=='success'?'#d4edda':'#f8d7da' ?>; color:<?= $msg[0]=='success'?'#155724':'#721c24' ?>;">
                    <i class="fas <?= $msg[0]=='success'?'fa-check-circle':'fa-exclamation-circle' ?>"></i> <?= $msg[1] ?>
                </div>
            <?php endif; ?>

            <div class="filter-section">
                <form class="filter-form" method="GET">
                    <div class="filter-group" style="flex: 2;">
                        <label style="font-size: 0.8rem; font-weight: bold; color: #666;">Search Products</label>
                        <input type="text" name="search" placeholder="Enter product name..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div class="filter-group">
                        <label style="font-size: 0.8rem; font-weight: bold; color: #666;">Category</label>
                        <select name="category">
                            <option value="">All Categories</option>
                            <?php mysqli_data_seek($categories_list, 0); while($cat = mysqli_fetch_assoc($categories_list)): ?>
                                <option value="<?= $cat['id'] ?>" <?= $category == $cat['id'] ? 'selected' : '' ?>><?= $cat['category_name'] ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn-filter">Apply Filters</button>
                    <a href="buy_products.php" style="padding: 11px 15px; color: #666; text-decoration: none; font-size: 0.9rem;">Reset</a>
                </form>
            </div>

            <div id="productGrid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 20px;">
                <?php if(mysqli_num_rows($products) > 0): ?>
                    <?php while($p = mysqli_fetch_assoc($products)): ?>
                        <div class="p-card">
                            <div class="stock-badge">Stock: <?= $p['stock_quantity'] ?> kg</div>
                            <img src="../assets/uploads/<?= $p['image_url'] ?>" style="width: 100%; height: 160px; object-fit: cover; border-radius: 8px;" onerror="this.src='../assets/img/default-product.png'">
                            
                            <div style="padding: 10px 0;">
                                <span class="season-tag"><?= $p['season'] ?> Season</span>
                                <h3 style="margin: 5px 0;"><?= htmlspecialchars($p['product_name']) ?></h3>
                                <p style="font-size: 0.8rem; color: #777; margin: 0;">Category: <strong><?= $p['category_name'] ?></strong></p>
                                
                                <p style="margin: 8px 0;">
                                    <i class="fas fa-store" style="font-size: 0.75rem; color: #888;"></i>
                                    <a href="store_inventory.php?store_id=<?= $p['store_id'] ?>&name=<?= urlencode($p['store_name']) ?>" class="store-link">
                                        <?= htmlspecialchars($p['store_name']) ?>
                                    </a>
                                </p>

                                <div class="price-val" data-price="<?= $p['price'] ?>" style="font-size: 1.2rem; font-weight: bold; color: #2d6a4f;">Rs. <?= number_format($p['price'], 2) ?></div>
                            </div>

                            <form class="purchase-form" method="POST" style="margin-top: auto;">
                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                <div style="display: flex; gap: 5px; align-items: center; justify-content: center; margin-bottom: 10px;">
                                    <input type="number" name="buy_qty" min="0.1" step="0.1" max="<?= $p['stock_quantity'] ?>" value="1" style="width: 70px; padding: 8px; border-radius: 5px; border: 1px solid #ddd;">
                                    <span style="font-weight: bold; color: #666; font-size: 0.9rem;">kg</span>
                                </div>
                                <button type="button" onclick="openPaymentModal(this)" style="width:100%; padding: 12px; background: #2d6a4f; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: bold;">Buy Now</button>
                            </form>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <div id="paymentModal">
        <div class="modal-content">
            <h3 style="margin-top:0; color:#2d6a4f;">Payment Details</h3>
            
            <div class="order-summary-box">
                <div style="display: flex; justify-content: space-between; font-size: 0.9rem; color: #666; margin-bottom: 5px;">
                    <span>Order Quantity:</span>
                    <span id="display_qty">0</span>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 1.1rem; font-weight: bold; color: #1b4332;">
                    <span>Total to Pay:</span>
                    <span>Rs. <span id="display_total">0.00</span></span>
                </div>
            </div>
            
            <p style="font-size: 0.8rem; color: #888; margin-bottom: 15px;">Please choose your payment method:</p>

            <button onclick="submitOrder('wallet')" style="width:100%; padding:14px; margin-top:10px; background:#2d6a4f; color:white; border:none; border-radius:8px; cursor:pointer; font-weight:bold;">
                <i class="fas fa-wallet"></i> Pay with Wallet (Rs. <?= number_format($farmer_wallet, 2) ?>)
            </button>

            <button onclick="submitAsEsewa()" style="width:100%; padding:14px; margin-top:10px; background:#60bb46; color:white; border:none; border-radius:8px; cursor:pointer; font-weight:bold;">
                <img src="https://esewa.com.np/common/images/esewa_logo.png" style="height:18px; vertical-align:middle;"> Pay with eSewa
            </button>

            <button onclick="submitOrder('cod')" style="width:100%; padding:14px; margin-top:10px; background:#f8f9fa; border:1px solid #ddd; border-radius:8px; cursor:pointer; font-weight:bold;">
                <i class="fas fa-truck"></i> Cash on Delivery
            </button>

            <button onclick="closeModal()" style="width:100%; margin-top:15px; background:none; border:none; color:#888; cursor:pointer;">Cancel</button>
        </div>
    </div>

    <form action="https://rc-epay.esewa.com.np/api/epay/main/v2/form" method="POST" id="esewa_submit_form" style="display:none;">
        <input type="text" id="es_amount" name="amount" value="" required>
        <input type="text" name="tax_amount" value ="0" required>
        <input type="text" id="es_total" name="total_amount" value="" required>
        <input type="text" id="es_uuid" name="transaction_uuid" value="" required>
        <input type="text" name="product_code" value ="EPAYTEST" required>
        <input type="text" name="product_service_charge" value="0" required>
        <input type="text" name="product_delivery_charge" value="0" required>
        <input type="text" name="success_url" value="http://localhost/organic_garden/farmer/buy_products.php" required>
        <input type="text" name="failure_url" value="http://localhost/organic_garden/farmer/buy_products.php" required>
        <input type="text" name="signed_field_names" value="total_amount,transaction_uuid,product_code" required>
        <input type="text" id="es_sig" name="signature" value="" required>
    </form>

    <script>
        let activeForm = null;

        function openPaymentModal(btn) {
            activeForm = btn.closest('form');
            let card = btn.closest('.p-card');
            
            // Calculate Total
            let price = parseFloat(card.querySelector('.price-val').getAttribute('data-price'));
            let qty = parseFloat(activeForm.querySelector('input[name="buy_qty"]').value);
            let total = (price * qty);

            // Update Modal UI
            document.getElementById('display_qty').innerText = qty + " kg";
            document.getElementById('display_total').innerText = total.toLocaleString(undefined, {minimumFractionDigits: 2});
            
            document.getElementById('paymentModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('paymentModal').style.display = 'none';
        }

        function submitOrder(method) {
            let mInput = document.createElement("input");
            mInput.type = "hidden"; mInput.name = "payment_method"; mInput.value = method;
            activeForm.appendChild(mInput);
            let sInput = document.createElement("input");
            sInput.type = "hidden"; sInput.name = "buy_now"; sInput.value = "1";
            activeForm.appendChild(sInput);
            activeForm.submit();
        }

        async function submitAsEsewa() {
            let card = activeForm.closest('.p-card');
            let price = parseFloat(card.querySelector('.price-val').getAttribute('data-price'));
            let qty = parseFloat(activeForm.querySelector('input[name="buy_qty"]').value);
            
            let total = (price * qty).toFixed(1); 
            let transaction_uuid = "OG-" + Date.now(); 
            let product_code = "EPAYTEST";
            let secret = "8gBm/:&EnhH.1/q";

            let message = `total_amount=${total},transaction_uuid=${transaction_uuid},product_code=${product_code}`;
            let hash = CryptoJS.HmacSHA256(message, secret);
            let hashInBase64 = CryptoJS.enc.Base64.stringify(hash);

            document.getElementById("es_amount").value = total;
            document.getElementById("es_total").value = total;
            document.getElementById("es_uuid").value = transaction_uuid;
            document.getElementById("es_sig").value = hashInBase64;

            let formData = new FormData(activeForm);
            formData.append('payment_method', 'esewa');
            formData.append('buy_now', '1');
            
            await fetch(window.location.href, { 
                method: 'POST', 
                body: formData,
                headers: {'X-Requested-With': 'XMLHttpRequest'} 
            });

            document.getElementById("esewa_submit_form").submit();
        }
    </script>
</body>
</html>