<?php
session_start();
include '../includes/db_connect.php';
if ($_SESSION['role'] !== 'farmer') exit(header("Location: ../login.php"));

$uid = $_SESSION['user_id'];
$msg = "";

if (isset($_POST['send_report'])) {
    $target = $_POST['store_id'];
    $reason = mysqli_real_escape_string($conn, $_POST['reason']);
    
    $sql = "INSERT INTO reports (reporter_id, target_id, reporter_role, reason) 
            VALUES ('$uid', '$target', 'farmer', '$reason')";
    
    $msg = mysqli_query($conn, $sql) ? ["success", "Report filed. Admin will investigate."] : ["danger", "Error submitting report."];
}

$stores = mysqli_query($conn, "SELECT id, full_name FROM stores ORDER BY full_name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Report Store</title>
    <link rel="stylesheet" href="farmer_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        <main class="main-content">
            <div class="data-card" style="max-width:600px; margin: 40px auto;">
                <h3 style="color:#e74c3c;"><i class="fas fa-flag"></i> Submit a Complaint</h3>
                <?php if($msg): ?>
                    <div style="padding:10px; margin-bottom:15px; color:white; background: <?= $msg[0]=='success'?'#27ae60':'#e74c3c' ?>;">
                        <?= $msg[1] ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label>Select Store</label>
                        <select name="store_id" required style="width:100%; padding:10px;">
                            <option value="">-- Choose Store --</option>
                            <?php while($s = mysqli_fetch_assoc($stores)): ?>
                                <option value="<?= $s['id'] ?>"><?= $s['full_name'] ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Reason for Report</label>
                        <textarea name="reason" rows="5" placeholder="Explain the issue in detail..." required style="width:100%; padding:10px;"></textarea>
                    </div>
                    <button type="submit" name="send_report" class="btn-delete" style="width:100%; border:none; padding:12px; cursor:pointer; background:#c0392b; color:white;">Submit Report</button>
                </form>
            </div>
        </main>
    </div>
</body>
</html>