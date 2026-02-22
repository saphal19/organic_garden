<?php
session_start();
include '../includes/db_connect.php';

if (($_SESSION['role'] ?? '') !== 'admin') exit(header("Location: ../login.php"));
$msg = "";

// category add ra delete garne 
if (isset($_POST['add_cat'])) {
    $name = mysqli_real_escape_string($conn, $_POST['category_name']);
    if (!empty($name)) {
        mysqli_query($conn, "INSERT IGNORE INTO categories (category_name) VALUES ('$name')");
        $msg = ["success", "Category added."];
    }
}

if (isset($_GET['delete'])) {
    $id = mysqli_real_escape_string($conn, $_GET['delete']);
    $check = mysqli_query($conn, "SELECT id FROM products WHERE category_id = '$id'");
    if (mysqli_num_rows($check) > 0) {
        $msg = ["danger", "Cannot delete! Category is in use."];
    } else {
        mysqli_query($conn, "DELETE FROM categories WHERE id = '$id'");
        $msg = ["success", "Category deleted."];
    }
}

$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY category_name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Categories | Admin</title>
    <link rel="stylesheet" href="admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body>
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
                <h2><i class="fas fa-tags"></i> Product Categories</h2>
                
                <?php if($msg): ?>
                    <div style="padding:10px; margin:15px 0; border-radius:5px; background:<?= $msg[0]=='success'?'#d1e7dd':'#f8d7da' ?>; color:<?= $msg[0]=='success'?'#0f5132':'#842029' ?>;">
                        <?= $msg[1] ?>
                    </div>
                <?php endif; ?>

                <form method="POST" style="display:flex; gap:10px; margin-bottom: 20px;">
                    <input type="text" name="category_name" placeholder="Enter new category..." required style="flex:1; padding:10px; border-radius:8px; border:1px solid #ddd;">
                    <button type="submit" name="add_cat" class="btn-action" style="background: var(--admin-accent);">Add</button>
                </form>

                <table class="admin-table">
                    <thead><tr><th>ID</th><th>Name</th><th style="text-align:right;">Action</th></tr></thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($categories)): ?>
                        <tr>
                            <td>#<?= $row['id'] ?></td>
                            <td><strong><?= htmlspecialchars($row['category_name']) ?></strong></td>
                            <td style="text-align:right;">
                                <a href="?delete=<?= $row['id'] ?>" class="btn-action" style="background: var(--danger);" onclick="return confirm('Delete?')">Delete</a>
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