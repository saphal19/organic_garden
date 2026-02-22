<?php
session_start();
include '../includes/db_connect.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'farmer') {
    header("Location: ../login.php");
    exit();
}

$farmer_id = $_SESSION['user_id'];
$msg = "";

//record deletion
if (isset($_GET['delete'])) {
    $id = mysqli_real_escape_string($conn, $_GET['delete']);
    mysqli_query($conn, "DELETE FROM production_records WHERE id = '$id' AND farmer_id = '$farmer_id'");
    header("Location: production.php?deleted=1");
    exit();
}

//form submission
if (isset($_POST['add_record'])) {
    $veg = mysqli_real_escape_string($conn, $_POST['veg_name']);
    $total = (float)$_POST['total_produced'];
    $consumed = (float)$_POST['self_consumed'];
    $date = mysqli_real_escape_string($conn, $_POST['record_date']);

    $sql = "INSERT INTO production_records (farmer_id, vegetable_name, total_produced, self_consumed, record_date) 
            VALUES ('$farmer_id', '$veg', '$total', '$consumed', '$date')";
    
    if (mysqli_query($conn, $sql)) {
        $msg = "<div class='alert-success' style='padding:15px; background:#d4edda; color:#155724; border-radius:8px; margin-bottom:20px;'>
                <i class='fas fa-check-circle'></i> Record saved successfully!</div>";
    } else {
        $msg = "<div class='alert-danger'>Error: " . mysqli_error($conn) . "</div>";
    }
}

// get aggregate stats for table
$stats = mysqli_query($conn, "SELECT SUM(surplus_quantity) as total_surplus FROM production_records WHERE farmer_id = '$farmer_id'");
$stats_data = mysqli_fetch_assoc($stats);
$display_surplus = $stats_data['total_surplus'] ?? 0;

// get history for the table
$history = mysqli_query($conn, "SELECT * FROM production_records WHERE farmer_id = '$farmer_id' ORDER BY record_date DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Production Tracking | Organic Garden</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="../style.css"> <link rel="stylesheet" href="farmer_style.css"> </head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>

        <main class="main-content" style="padding: 20px;">
            <div class="header-card" style="display: flex; justify-content: space-between; align-items: center;">
                <div class="header-text">
                    <h1><i class="fas fa-seedling"></i> Production Tracking</h1>
                    <p>Manage your crops and track surplus for store requests.</p>
                </div>
                <div class="header-stats" style="background: rgba(255,255,255,0.2); padding: 15px; border-radius: 12px; text-align: right;">
                    <small style="display: block; opacity: 0.9;">Total Surplus Available</small>
                    <strong style="font-size: 1.5rem;"><?php echo number_format($display_surplus, 2); ?> KG</strong>
                </div>
            </div>

            <?php echo $msg; ?>

            <div class="stats-grid" style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-top: 20px;">
                <div class="data-card">
                    <h3 class="card-title" style="margin-bottom: 20px;"><i class="fas fa-plus"></i> New Harvest Entry</h3>
                    <form method="POST" class="pro-form">
                        <div class="form-group" style="margin-bottom: 15px;">
                            <label style="display:block; margin-bottom: 5px;">Vegetable Name</label>
                            <div class="input-icon" style="position: relative;">
                                <i class="fas fa-leaf" style="position: absolute; left: 12px; top: 12px; color: #2d6a4f;"></i>
                                <input type="text" name="veg_name" placeholder="e.g. Green Spinach" required 
                                       style="width: 100%; padding: 10px 10px 10px 35px; border: 1px solid #ddd; border-radius: 8px;">
                            </div>
                        </div>

                        <div class="form-row" style="display: flex; gap: 15px; margin-bottom: 15px;">
                            <div class="form-group" style="flex: 1;">
                                <label style="display:block; margin-bottom: 5px;">Total Produced (KG)</label>
                                <input type="number" step="0.01" name="total_produced" placeholder="0.00" required 
                                       style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px;">
                            </div>
                            <div class="form-group" style="flex: 1;">
                                <label style="display:block; margin-bottom: 5px;">Self Consumed (KG)</label>
                                <input type="number" step="0.01" name="self_consumed" placeholder="0.00" required 
                                       style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px;">
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 20px;">
                            <label style="display:block; margin-bottom: 5px;">Harvest Date</label>
                            <input type="date" name="record_date" value="<?php echo date('Y-m-d'); ?>" required 
                                   style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px;">
                        </div>
                        
                        <button type="submit" name="add_record" class="btn-primary" style="width: 100%; padding: 12px; cursor: pointer;">
                            <i class="fas fa-save"></i> Save Production Record
                        </button>
                    </form>
                </div>

                <div class="data-card" style="background: linear-gradient(135deg, #f8fff9 0%, #e8f5e9 100%); border: 1px solid #c8e6c9;">
                    <h3 class="card-title"><i class="fas fa-chart-pie"></i> Logic Overview</h3>
                    <ul style="list-style: none; padding: 0; margin-top: 15px;">
                        <li style="margin-bottom: 12px;"><i class="fas fa-check" style="color: #2d6a4f;"></i> <strong>Self-Consumption:</strong> Amount kept for personal use.</li>
                        <li style="margin-bottom: 12px;"><i class="fas fa-check" style="color: #2d6a4f;"></i> <strong>Surplus:</strong> Automatically calculated for selling.</li>
                        <li style="margin-bottom: 12px;"><i class="fas fa-check" style="color: #2d6a4f;"></i> <strong>Saleable:</strong> Only Surplus can be requested by stores.</li>
                    </ul>
                </div>
            </div>

            <div class="data-card" style="margin-top: 20px;">
                <div class="table-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <h3><i class="fas fa-history"></i> Production History</h3>
                    <input type="text" id="tableSearch" placeholder="Search crops..." onkeyup="searchTable()" 
                           style="padding: 8px; border: 1px solid #ddd; border-radius: 20px; width: 200px;">
                </div>
                
                <table id="prodTable" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f4f4f4; text-align: left;">
                            <th style="padding: 12px;">Date</th>
                            <th>Crop Name</th>
                            <th>Total Produced</th>
                            <th>Consumed</th>
                            <th>Surplus</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($history)): ?>
                        <tr style="border-bottom: 1px solid #eee;">
                            <td style="padding: 12px;"><?php echo date('M d, Y', strtotime($row['record_date'])); ?></td>
                            <td><strong><?php echo htmlspecialchars($row['vegetable_name']); ?></strong></td>
                            <td><?php echo $row['total_produced']; ?> KG</td>
                            <td><?php echo $row['self_consumed']; ?> KG</td>
                            <td><span style="background: #e8f5e9; color: #2d6a4f; padding: 4px 8px; border-radius: 5px; font-weight: bold;">
                                <?php echo $row['surplus_quantity']; ?> KG</span>
                            </td>
                            <td>
                                <a href="?delete=<?php echo $row['id']; ?>" style="color: #d32f2f;" onclick="return confirm('Delete this record?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script>
    function searchTable() {
        var input, filter, table, tr, td, i, txtValue;
        input = document.getElementById("tableSearch");
        filter = input.value.toUpperCase();
        table = document.getElementById("prodTable");
        tr = table.getElementsByTagName("tr");
        for (i = 1; i < tr.length; i++) {
            td = tr[i].getElementsByTagName("td")[1];
            if (td) {
                txtValue = td.textContent || td.innerText;
                tr[i].style.display = txtValue.toUpperCase().indexOf(filter) > -1 ? "" : "none";
            }
        }
    }
    </script>
</body>
</html>