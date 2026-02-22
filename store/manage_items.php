<?php
session_start();
include '../includes/db_connect.php';

// 1. Access Control
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'store') {
    header("Location: ../login.php");
    exit();
}

$store_id = $_SESSION['user_id'];

// 2. SAFETY CHECK: Verify the Store ID exists in the 'stores' table
$checkStore = mysqli_query($conn, "SELECT id FROM stores WHERE id = '$store_id'");
if (mysqli_num_rows($checkStore) == 0) {
    die("<div style='color:#721c24; background:#f8d7da; padding:20px; border:1px solid #f5c6cb; margin:50px; border-radius:10px; font-family:sans-serif;'>
            <h3><i class='fas fa-exclamation-triangle'></i> Configuration Error</h3>
            <p>Your User ID (<strong>$store_id</strong>) does not exist in the <strong>stores</strong> table.</p>
            <p>Please ensure you have completed your store profile or contact the administrator.</p>
            <a href='../logout.php' style='color:#721c24; font-weight:bold;'>Logout and try again</a>
         </div>");
}

// 3. Handling Upload Logic
if (isset($_POST['upload_item'])) {
    $p_name = mysqli_real_escape_string($conn, $_POST['p_name']);
    $price  = (float)$_POST['price'];
    $stock  = (float)$_POST['stock']; // Changed to float to support decimal KG
    $cat    = (int)$_POST['category']; 
    $season = mysqli_real_escape_string($conn, $_POST['season']);

    // Image Handling
    $image_raw_name = $_FILES['p_image']['name'];
    $extension = strtolower(pathinfo($image_raw_name, PATHINFO_EXTENSION));
    $new_image_name = time() . "_" . $store_id . "." . $extension;
    $target_dir = "../assets/uploads/";
    
    if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }

    if (move_uploaded_file($_FILES['p_image']['tmp_name'], $target_dir . $new_image_name)) {
        $sql = "INSERT INTO products (store_id, category_id, product_name, price, stock_quantity, season, image_url) 
                VALUES ('$store_id', '$cat', '$p_name', '$price', '$stock', '$season', '$new_image_name')";
        
        if (mysqli_query($conn, $sql)) {
            echo "<script>alert('Product Listed Successfully!'); window.location='manage_items.php';</script>";
        } else {
            $error_msg = mysqli_error($conn);
            echo "<script>alert('Database Error: " . addslashes($error_msg) . "');</script>";
        }
    } else {
        echo "<script>alert('Failed to move uploaded file. Check folder permissions.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Inventory | Organic Garden</title>
    <link rel="stylesheet" href="store_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root { --primary-green: #2d6a4f; --danger: #d90429; }
        .main-content { padding: 30px; margin-left: 260px; }
        .form-card, .table-card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .input-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .full-width { grid-column: span 2; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #444; }
        .form-group input, .form-group select { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 0.95rem; }
        .btn-submit { background: var(--primary-green); color: white; padding: 15px; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; width: 100%; transition: 0.3s; }
        .btn-submit:hover { background: #1b4332; }
        .file-upload-wrapper { border: 2px dashed #ccc; padding: 20px; text-align: center; border-radius: 10px; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; background: white; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; color: var(--primary-green); }
        .row-img { width: 50px; height: 50px; object-fit: cover; border-radius: 5px; border: 1px solid #ddd; }
        .stock-badge { background: #e8f5e9; color: #2d6a4f; padding: 5px 10px; border-radius: 5px; font-weight: bold; font-size: 0.85rem; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="form-card">
            <h3 style="color: var(--primary-green); margin-bottom: 20px;"><i class="fas fa-plus-circle"></i> Add New Product</h3>
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="input-grid">
                    <div class="form-group full-width">
                        <label>Product Name</label>
                        <input type="text" name="p_name" placeholder="e.g. Organic Hybrid Tomato Seeds" required>
                    </div>

                    <div class="form-group">
                        <label>Category</label>
                        <select name="category" required>
                            <?php
                            $cats = mysqli_query($conn, "SELECT * FROM categories");
                            while($c = mysqli_fetch_assoc($cats)) {
                                echo "<option value='".$c['id']."'>".$c['category_name']."</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Season</label>
                        <select name="season">
                            <option value="All">All Season</option>
                            <option value="Summer">Summer</option>
                            <option value="Winter">Winter</option>
                            <option value="Monsoon">Monsoon</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Price (NPR)</label>
                        <input type="number" step="0.01" name="price" placeholder="0.00" required>
                    </div>

                    <div class="form-group">
                        <label>Stock Quantity (unit/kg)</label>
                        <input type="number" step="0.01" name="stock" placeholder="Enter quantity" required>
                    </div>

                    <div class="form-group full-width">
                        <label>Product Image</label>
                        <div class="file-upload-wrapper" onclick="document.getElementById('p_image').click()">
                            <input type="file" name="p_image" id="p_image" accept="image/*" required onchange="previewFile()" style="display:none;">
                            <i class="fas fa-cloud-upload-alt" id="upload-icon" style="font-size: 2rem; color: var(--primary-green); margin-bottom: 10px;"></i>
                            <p id="upload-text">Click to upload product image</p>
                            <img id="image-preview" src="" style="display:none; width: 120px; margin: 0 auto; border-radius: 8px;">
                        </div>
                    </div>

                    <div class="full-width">
                        <button type="submit" name="upload_item" class="btn-submit">List Product in Store</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="table-card" style="margin-top: 30px;">
            <h3 style="color: var(--primary-green); margin-bottom: 10px;"><i class="fas fa-boxes"></i> Your Current Inventory</h3>
            <p style="font-size: 0.85rem; color: #666; margin-bottom: 20px;">* Products with 0 stock are automatically hidden from the public view.</p>
            <table>
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock (unit/kg)</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="inventoryBody">
                    <?php
                    // SQL CHANGE: Added "AND p.stock_quantity > 0" to exclude out-of-stock items
                    $query = "SELECT p.*, c.category_name FROM products p 
                              LEFT JOIN categories c ON p.category_id = c.id 
                              WHERE p.store_id = '$store_id' 
                              AND p.stock_quantity > 0 
                              ORDER BY p.id DESC";
                    $result = mysqli_query($conn, $query);

                    if (mysqli_num_rows($result) > 0) {
                        while($row = mysqli_fetch_assoc($result)) {
                            $img = "../assets/uploads/" . $row['image_url'];
                            ?>
                            <tr>
                                <td><img src="<?= $img ?>" class="row-img" onerror="this.src='../assets/img/default.png'"></td>
                                <td><strong><?= htmlspecialchars($row['product_name']) ?></strong></td>
                                <td><?= htmlspecialchars($row['category_name'] ?? 'Uncategorized') ?></td>
                                <td>Rs. <?= number_format($row['price'], 2) ?></td>
                                <td><span class="stock-badge"><?= $row['stock_quantity'] ?></span></td>
                                <td>
                                    <a href="edit_item.php?id=<?= $row['id'] ?>" style="color:var(--primary-green); margin-right:15px;" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="delete_item.php?id=<?= $row['id'] ?>" style="color:var(--danger);" onclick="return confirm('Delete this product permanently?')" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php
                        }
                    } else {
                        echo "<tr><td colspan='6' style='text-align:center; padding: 40px; color: #999;'>No active products in stock.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    function previewFile() {
        const preview = document.getElementById('image-preview');
        const file = document.getElementById('p_image').files[0];
        const icon = document.getElementById('upload-icon');
        const text = document.getElementById('upload-text');
        const reader = new FileReader();

        reader.onloadend = function () {
            preview.src = reader.result;
            preview.style.display = "block";
            icon.style.display = "none";
            text.style.display = "none";
        }
        if (file) { reader.readAsDataURL(file); } 
    }
    </script>
</body>
</html>