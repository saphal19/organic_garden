<?php
session_start();
include '../includes/db_connect.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'store') { header("Location: ../login.php"); exit(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Registered Farmers | Organic Garden</title>
    <link rel="stylesheet" href="store_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="header-top">
            <h2><i class="fas fa-users"></i> Community Farmers</h2>
        </div>

        <div class="stats-grid">
            <?php
            $query = "SELECT * FROM farmers WHERE status='active' AND is_verified=1";
            $res = mysqli_query($conn, $query);
            while($farmer = mysqli_fetch_assoc($res)):
            ?>
            <div class="stat-card" style="flex-direction: column; align-items: flex-start; padding: 25px;">
                <div style="display:flex; align-items:center; gap:15px; margin-bottom:15px;">
                    <i class="fas fa-user-circle" style="font-size:2.5rem;"></i>
                    <div>
                        <h3 style="margin:0;"><?php echo htmlspecialchars($farmer['full_name']); ?></h3>
                        <small>Joined: <?php echo date('M Y', strtotime($farmer['created_at'])); ?></small>
                    </div>
                </div>
                <p><i class="fas fa-phone"></i> <?php echo $farmer['phone']; ?></p>
                <p><i class="fas fa-envelope"></i> <?php echo $farmer['email']; ?></p>
                <div style="margin-top:15px; display:flex; gap:10px; width:100%;">
                    <a href="report_farmer.php?target=<?php echo $farmer['id']; ?>" class="btn-cancel" style="margin:0; flex:1; border:1px solid #ddd; padding:8px; border-radius:5px;">Report</a>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</body>
</html>