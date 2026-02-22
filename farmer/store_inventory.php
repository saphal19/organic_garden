<?php
session_start();
include '../includes/db_connect.php';

// Access Control
if (($_SESSION['role'] ?? '') !== 'farmer') 
    exit(header("Location: ../login.php"));

$farmer_id = $_SESSION['user_id'];

// 1. Get the Store ID from URL (Default to 0 or handle error if missing)
$selected_store_id = isset($_GET['store_id']) ? (int)$_GET['store_id'] : 0;

// 2. Fetch all stores for the "Switch Store" dropdown
$all_stores = mysqli_query($conn, "SELECT id, full_name FROM stores ORDER BY full_name ASC");

// 3. Fetch specific store details for the heading
$store_query = mysqli_query($conn, "SELECT full_name FROM stores WHERE id = '$selected_store_id'");
$store_data = mysqli_fetch_assoc($store_query);
$store_display_name = $store_data ? $store_data['full_name'] : "Unknown Store";

// 4. Fetch only products belonging to this specific store
$product_query = "SELECT p.*, cat.category_name 
                  FROM products p 
                  LEFT JOIN categories cat ON p.category_id = cat.id 
                  WHERE p.store_id = '$selected_store_id' AND p.stock_quantity > 0";
$products = mysqli_query($conn, $product_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($store_display_name) ?> | Inventory</title>
    <link rel="stylesheet" href="farmer_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root { --primary: #2d6a4f; --accent: #1b4332; }
        .store-header { 
            background: white; padding: 25px; border-radius: 15px; 
            margin-bottom: 25px; display: flex; justify-content: space-between; 
            align-items: center; box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        .switcher-box { background: #f8fdfa; padding: 10px 20px; border-radius: 10px; border: 1px solid #dcf2e7; }
        .switcher-box select { padding: 8px; border-radius: 5px; border: 1px solid #ccc; outline: none; }
        .p-card { background: white; border-radius: 12px; padding: 15px; border: 1px solid #eee; text-align: center; }
        .stock-badge { background: #e8f5e9; color: #2d6a4f; padding: 4px 8px; border-radius: 5px; font-weight: bold; font-size: 0.8rem; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="main-content" style="padding: 20px;">
            
            <div class="store-header">
                <div>
                    <h1 style="color: var(--primary); margin: 0;">
                        <i class="fas fa-store"></i> <?= htmlspecialchars($store_display_name) ?>
                    </h1>
                    <p style="color: #666; margin: 5px 0 0;">Browsing items available at this location.</p>
                </div>

                <div class="switcher-box">
                    <label style="font-weight: bold; color: #444; margin-right: 10px;">Switch Store:</label>
                    <select onchange="window.location.href='store_inventory.php?store_id=' + this.value">
                        <option value="">-- Choose a Store --</option>
                        <?php mysqli_data_seek($all_stores, 0); ?>
                        <?php while($s = mysqli_fetch_assoc($all_stores)): ?>
                            <option value="<?= $s['id'] ?>" <?= $selected_store_id == $s['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($s['full_name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>

            <div id="productGrid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 20px;">
                <?php if(mysqli_num_rows($products) > 0): ?>
                    <?php while($p = mysqli_fetch_assoc($products)): ?>
                        <div class="p-card">
                            <img src="../assets/uploads/<?= $p['image_url'] ?>" 
                                 style="width: 100%; height: 160px; object-fit: cover; border-radius: 8px;" 
                                 onerror="this.src='../assets/img/default-product.png'">
                            
                            <div style="padding: 15px 0;">
                                <span class="stock-badge">In Stock: <?= $p['stock_quantity'] ?> kg</span>
                                <h3 style="margin: 10px 0 5px;"><?= htmlspecialchars($p['product_name']) ?></h3>
                                <p style="font-size: 0.85rem; color: #777;">Category: <?= $p['category_name'] ?></p>
                                <div style="font-size: 1.2rem; font-weight: bold; color: var(--primary); margin-top: 10px;">
                                    Rs. <?= number_format($p['price'], 2) ?>
                                </div>
                            </div>

                            <a href="buy_products.php?search=<?= urlencode($p['product_name']) ?>" 
                               style="display: block; width: 100%; padding: 10px; background: var(--primary); color: white; text-decoration: none; border-radius: 8px; font-weight: bold;">
                               View in Marketplace
                            </a>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="grid-column: 1/-1; text-align: center; padding: 50px; background: #f9f9f9; border-radius: 15px;">
                        <i class="fas fa-box-open" style="font-size: 3rem; color: #ccc;"></i>
                        <p style="margin-top: 15px; color: #888;">No products found for this store.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>