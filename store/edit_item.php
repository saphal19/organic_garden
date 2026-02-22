<?php
session_start();
include '../includes/db_connect.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'store') {
    header("Location: ../login.php");
    exit();
}

$id = $_GET['id'];
$store_id = $_SESSION['user_id'];

// Fetch current data
$res = mysqli_query($conn, "SELECT * FROM products WHERE id='$id' AND store_id='$store_id'");
$item = mysqli_fetch_assoc($res);

if (!$item) { die("Product not found."); }

// Update Logic
if (isset($_POST['update_item'])) {
    $p_name = mysqli_real_escape_string($conn, $_POST['p_name']);
    $price  = $_POST['price'];
    $stock  = $_POST['stock'];
    $cat    = $_POST['category'];
    $season = $_POST['season'];

    if (!empty($_FILES['p_image']['name'])) {
        // Delete old image file to save space
        if (!empty($item['image_url']) && file_exists("../assets/uploads/" . $item['image_url'])) {
            unlink("../assets/uploads/" . $item['image_url']);
        }

        $image_name = time() . "_" . $store_id . "_" . $_FILES['p_image']['name'];
        move_uploaded_file($_FILES['p_image']['tmp_name'], "../assets/uploads/" . $image_name);
        $img_update = ", image_url='$image_name'";
    } else {
        $img_update = "";
    }

    $update_sql = "UPDATE products SET 
                    product_name='$p_name', 
                    price='$price', 
                    stock_quantity='$stock', 
                    category_id='$cat', 
                    season='$season' 
                    $img_update 
                   WHERE id='$id' AND store_id='$store_id'";

    if (mysqli_query($conn, $update_sql)) {
        header("Location: manage_items.php?msg=updated");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Product | Organic Garden</title>
    <link rel="stylesheet" href="store_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="form-card">
            <h3><i class="fas fa-edit"></i> Edit Product: <?php echo htmlspecialchars($item['product_name']); ?></h3>
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="input-grid">
                    
                    <div class="form-group full-width">
                        <label>Product Name</label>
                        <input type="text" name="p_name" value="<?php echo htmlspecialchars($item['product_name']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Category</label>
                        <select name="category">
                            <option value="1" <?php if($item['category_id'] == 1) echo 'selected'; ?>>Seeds</option>
                            <option value="2" <?php if($item['category_id'] == 2) echo 'selected'; ?>>Tools</option>
                            <option value="3" <?php if($item['category_id'] == 3) echo 'selected'; ?>>Fertilizers</option>
                            <option value="4" <?php if($item['category_id'] == 4) echo 'selected'; ?>>Soil</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Season</label>
                        <select name="season">
                            <option value="All" <?php if($item['season'] == 'All') echo 'selected'; ?>>All Season</option>
                            <option value="Summer" <?php if($item['season'] == 'Summer') echo 'selected'; ?>>Summer</option>
                            <option value="Winter" <?php if($item['season'] == 'Winter') echo 'selected'; ?>>Winter</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Price (NPR)</label>
                        <input type="number" name="price" value="<?php echo $item['price']; ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Stock</label>
                        <input type="number" name="stock" value="<?php echo $item['stock_quantity']; ?>" required>
                    </div>

                    <div class="form-group full-width">
                        <label>Product Image</label>
                        <div class="file-upload-wrapper">
                            <input type="file" name="p_image" id="p_image" accept="image/*" onchange="previewFile()">
                            
                            <img id="image-preview" src="../assets/uploads/<?php echo $item['image_url']; ?>" style="display:block;">
                            
                            <p id="upload-text" style="display:none;">Click to change image</p>
                            <small style="display:block; margin-top:5px; color:#666;">Leave empty to keep current image</small>
                        </div>
                    </div>

                    <div class="full-width">
                        <button type="submit" name="update_item" class="btn-submit">Save Changes</button>
                        <a href="manage_items.php" class="btn-cancel">Cancel & Go Back</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
    function previewFile() {
        const preview = document.getElementById('image-preview');
        const file = document.getElementById('p_image').files[0];
        const reader = new FileReader();

        reader.onloadend = function () {
            preview.src = reader.result;
        }

        if (file) {
            reader.readAsDataURL(file);
        }
    }
    </script>
</body>
</html>