<?php
session_start();
include '../includes/db_connect.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'farmer') {
    exit(header("Location: ../login.php"));
}

// detect column name automatically
$col_check = mysqli_query($conn, "SHOW COLUMNS FROM stores");
$cols = [];
while($c = mysqli_fetch_assoc($col_check)) 
    { 
        $cols[] = $c['Field']; 
    }

$name_col = in_array('full_name', $cols) ? 'full_name' : (in_array('name', $cols) ? 'name' : 'id');
$owner_col = in_array('owner_name', $cols) ? 'owner_name' : (in_array('contact_person', $cols) ? 'contact_person' : $name_col);
$email_col = in_array('email', $cols) ? 'email' : "'No Email'";

// 3. FINAL QUERY
$query = "SELECT id, $name_col AS store_display_name, $owner_col AS owner_display, $email_col AS email_display, phone FROM stores ORDER BY $name_col ASC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Stores | Organic Garden</title>
    <link rel="stylesheet" href="farmer_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        .store-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; margin-top: 20px; }
        .store-card { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.08); border-top: 4px solid #2d6a4f; }
        .store-title { color: #1b4332; margin-bottom: 10px; font-size: 1.2rem; }
        .store-meta { font-size: 0.9rem; color: #666; margin-bottom: 5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .store-meta i { color: #2d6a4f; width: 20px; }
        .btn-visit { display: block; background: #2d6a4f; color: white; text-align: center; padding: 10px; border-radius: 6px; text-decoration: none; margin-top: 15px; transition: 0.3s; }
        .btn-visit:hover { background: #1b4332; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        <main class="main-content" style="padding: 30px;">
            <div style="margin-bottom: 25px;">
                <h1 style="color: #2d6a4f;"><i class="fas fa-store"></i> Available Stores</h1>
                <p>Select a shop to purchase seeds and equipment.</p>
            </div>

            <div class="store-grid">
                <?php while($row = mysqli_fetch_assoc($result)): ?>
                    <div class="store-card">
                        <i class="fas fa-shop" style="font-size: 1.5rem; color: #2d6a4f;"></i>
                        <h3 class="store-title"><?= htmlspecialchars($row['store_display_name']) ?></h3>
                        
                        <div class="store-meta"><i class="fas fa-user"></i> <?= htmlspecialchars($row['owner_display']) ?></div>
                        
                        <div class="store-meta">
                            <i class="fas fa-envelope"></i> <?= htmlspecialchars($row['email_display']) ?>
                        </div>
                        
                        <div class="store-meta"><i class="fas fa-phone"></i> <?= htmlspecialchars($row['phone']) ?></div>

                        <a href="store_inventory.php?store_id=<?= $row['id'] ?>&name=<?= urlencode($row['store_display_name']) ?>" class="btn-visit">
                            Enter Store
                        </a>
                    </div>
                <?php endwhile; ?>
            </div>
        </main>
    </div>
</body>
</html>