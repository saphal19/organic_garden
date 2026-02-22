<?php
session_start();
include '../includes/db_connect.php';

// Access Control: Only allow logged-in farmers
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'farmer') { 
    header("Location: ../login.php"); 
    exit(); 
}

$farmer_id = $_SESSION['user_id'];
$msg = "";

// Fetch current farmer details
$user_res = mysqli_query($conn, "SELECT * FROM farmers WHERE id = '$farmer_id'");
$user_data = mysqli_fetch_assoc($user_res);

// Check if user exists
if (!$user_data) {
    session_destroy();
    header("Location: ../login.php?error=session_invalid");
    exit();
}

// Password Update Logic
if (isset($_POST['update_password'])) {
    $old_pass = $_POST['old_pass'];
    $new_pass = $_POST['new_pass'];
    $conf_pass = $_POST['conf_pass'];

    // Verify current password against database
    if (password_verify($old_pass, $user_data['password'])) {
        if ($new_pass === $conf_pass) {
            if(strlen($new_pass) >= 6) { // Matching your register.php requirement
                $hashed_new = password_hash($new_pass, PASSWORD_DEFAULT);
                mysqli_query($conn, "UPDATE farmers SET password = '$hashed_new' WHERE id = '$farmer_id'");
                $msg = "<div style='padding:10px; background:#d4edda; color:#155724; border-radius:5px; margin-bottom:15px;'>Password updated successfully!</div>";
            } else {
                $msg = "<div style='padding:10px; background:#f8d7da; color:#721c24; border-radius:5px; margin-bottom:15px;'>New password must be at least 6 characters!</div>";
            }
        } else {
            $msg = "<div style='padding:10px; background:#f8d7da; color:#721c24; border-radius:5px; margin-bottom:15px;'>New passwords do not match!</div>";
        }
    } else {
        $msg = "<div style='padding:10px; background:#f8d7da; color:#721c24; border-radius:5px; margin-bottom:15px;'>Current password is incorrect!</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Account Settings | Farmer Portal</title>
    <link rel="stylesheet" href="farmer_style.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; color: #2d6a4f; font-weight: bold; }
        .form-group input { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box; }
        .btn-submit { background: #2d6a4f; color: white; border: none; padding: 12px 20px; border-radius: 5px; cursor: pointer; width: 100%; font-size: 1rem; }
        .btn-submit:hover { background: #1b4332; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="main-content" style="padding: 30px;">
            <div class="header-card" style="background: white; padding: 25px; border-radius: 15px; border-left: 8px solid #2d6a4f; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 25px;">
                <h1 style="color: #2d6a4f; margin: 0;">Account Settings</h1>
                <p style="color: #666; margin-top: 5px;">Manage your farmer profile and security settings.</p>
            </div>

            <div class="data-card" style="max-width: 500px; background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
                <h3 style="color: #2d6a4f; margin-bottom: 20px;"><i class="fas fa-user-shield"></i> Profile & Security</h3>
                
                <?php echo $msg; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label>Farmer Full Name</label>
                        <input type="text" value="<?php echo htmlspecialchars($user_data['full_name']); ?>" disabled style="background: #f9f9f9;">
                    </div>
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="text" value="<?php echo htmlspecialchars($user_data['phone']); ?>" disabled style="background: #f9f9f9;">
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="text" value="<?php echo htmlspecialchars($user_data['email']); ?>" disabled style="background: #f9f9f9;">
                    </div>
                    
                    <hr style="border: 0; border-top: 1px solid #eee; margin: 25px 0;">
                    
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="old_pass" required placeholder="Enter current password">
                    </div>
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_pass" required placeholder="Min. 6 characters">
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="conf_pass" required placeholder="Repeat new password">
                    </div>
                    <button type="submit" name="update_password" class="btn-submit">Update Security Details</button>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
