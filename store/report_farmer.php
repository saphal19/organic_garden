<?php
session_start();
include '../includes/db_connect.php';

// Security Check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'store') {
    header("Location: ../login.php");
    exit();
}

$store_id = $_SESSION['user_id'];
$pre_selected_farmer = isset($_GET['farmer_id']) ? $_GET['farmer_id'] : '';
$status_msg = "";

if (isset($_POST['submit_report'])) {
    $target_id = mysqli_real_escape_string($conn, $_POST['target_id']);
    $reason = mysqli_real_escape_string($conn, $_POST['reason']);
    $role = 'store'; // Reporting AS a store

    $sql = "INSERT INTO reports (reporter_id, target_id, reporter_role, reason) 
            VALUES ('$store_id', '$target_id', '$role', '$reason')";

    if (mysqli_query($conn, $sql)) {
        $status_msg = "<div class='alert success'>Report filed successfully. Admin will review this.</div>";
    } else {
        $status_msg = "<div class='alert danger'>Error filing report. Please try again.</div>";
    }
}

// Fetch all farmers for the dropdown
$farmers = mysqli_query($conn, "SELECT id, full_name, phone FROM farmers ORDER BY full_name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Report Farmer | Organic Garden</title>
    <link rel="stylesheet" href="store_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="report-container" style="max-width: 700px; margin: 20px auto;">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-exclamation-triangle"></i> Report Suspicious Activity</h3>
                </div>
                
                <?php echo $status_msg; ?>

                <form method="POST">
                    <div class="form-group">
                        <label>Select Farmer to Report</label>
                        <select name="target_id" required>
                            <option value="">-- Choose Farmer --</option>
                            <?php while($f = mysqli_fetch_assoc($farmers)): ?>
                                <option value="<?php echo $f['id']; ?>" <?php echo ($pre_selected_farmer == $f['id']) ? 'selected' : ''; ?>>
                                    <?php echo $f['full_name']; ?> (<?php echo $f['phone']; ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Reason for Report</label>
                        <textarea name="reason" rows="6" placeholder="Please describe the issue (e.g., Fake order, payment failure, behavior issues)..." required></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="submit_report" class="btn btn-danger">
                            <i class="fas fa-paper-plane"></i> Submit Complaint
                        </button>
                        <a href="dashboard.php" class="btn btn-secondary btn-cancel-box">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>