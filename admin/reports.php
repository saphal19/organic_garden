<?php
session_start();
include '../includes/db_connect.php';

// Security Check
if (($_SESSION['role'] ?? '') !== 'admin') exit(header("Location: ../login.php"));

$msg = "";

// 1. Delete/Resolve Report
if (isset($_GET['delete_id'])) {
    $rid = mysqli_real_escape_string($conn, $_GET['delete_id']);
    mysqli_query($conn, "DELETE FROM reports WHERE id = '$rid'");
    $msg = ["success", "Report resolved and removed."];
}

// 2. Fetch Reports with "Vice-Versa" Name Lookup
$reports_query = "SELECT r.*, 
                  CASE WHEN r.reporter_role = 'farmer' THEN f1.full_name ELSE s1.full_name END as reporter_name,
                  CASE WHEN r.reporter_role = 'farmer' THEN s2.full_name ELSE f2.full_name END as target_name,
                  CASE WHEN r.reporter_role = 'farmer' THEN 'Store' ELSE 'Farmer' END as target_role
                  FROM reports r
                  LEFT JOIN farmers f1 ON r.reporter_id = f1.id AND r.reporter_role = 'farmer'
                  LEFT JOIN stores s1 ON r.reporter_id = s1.id AND r.reporter_role = 'store'
                  LEFT JOIN stores s2 ON r.target_id = s2.id AND r.reporter_role = 'farmer'
                  LEFT JOIN farmers f2 ON r.target_id = f2.id AND r.reporter_role = 'store'
                  ORDER BY r.created_at DESC";

$reports = mysqli_query($conn, $reports_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reports Management | Admin</title>
    <link rel="stylesheet" href="admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body>
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="report-card">
                <div class="report-header">
                    <h2><i class="fas fa-exclamation-circle text-danger"></i> User Reports</h2>
                    <p>Review and resolve disputes between Farmers and Stores.</p>
                </div>

                <?php if($msg): ?>
                    <div class="alert-success">
                        <i class="fas fa-check-circle"></i> <?= $msg[1] ?>
                    </div>
                <?php endif; ?>

                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Reporter</th>
                            <th>Reported (Target)</th>
                            <th>Reason</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($reports) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($reports)): ?>
                            <tr>
                                <td class="date-cell"><?= date('M d, Y', strtotime($row['created_at'])) ?></td>
                                <td>
                                    <span class="name-main"><?= htmlspecialchars($row['reporter_name'] ?? 'Unknown') ?></span>
                                    <span class="role-badge"><?= $row['reporter_role'] ?></span>
                                </td>
                                <td>
                                    <span class="target-name"><?= htmlspecialchars($row['target_name'] ?? 'Unknown') ?></span><br>
                                    <span class="target-info">ID: #<?= $row['target_id'] ?> (<?= $row['target_role'] ?>)</span>
                                </td>
                                <td class="reason-cell">
                                    <?= htmlspecialchars($row['reason']) ?>
                                </td>
                                <td class="text-right">
                                    <a href="?delete_id=<?= $row['id'] ?>" class="btn-resolve" onclick="return confirm('Mark as resolved?')">
                                        <i class="fas fa-check"></i> Resolve
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="empty-state">
                                    <i class="fas fa-shield-alt fa-3x"></i>
                                    No active reports found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>