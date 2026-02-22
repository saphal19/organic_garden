<?php
session_start();
include '../includes/db_connect.php';

if (($_SESSION['role'] ?? '') !== 'admin') exit(header("Location: ../login.php"));

// Handle Status Toggle
if (isset($_GET['toggle_status'])) {
    $uid = mysqli_real_escape_string($conn, $_GET['id']);
    $type = $_GET['type']; 
    $current_status = mysqli_real_escape_string($conn, $_GET['status']);
    
    // Security Whitelist for table names
    $allowed_tables = ['farmers', 'stores'];
    if (in_array($type, $allowed_tables)) {
        $new_status = ($current_status == 'active') ? 'blocked' : 'active';
        mysqli_query($conn, "UPDATE $type SET status = '$new_status' WHERE id = '$uid'");
    }
    
    header("Location: manage_users.php");
    exit();
}

// Queries with wallet_balance removed
$farmers = mysqli_query($conn, "SELECT id, full_name, email, phone, status FROM farmers ORDER BY id DESC");
$stores = mysqli_query($conn, "SELECT id, full_name, email, phone, status FROM stores ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Users | Admin</title>
    <link rel="stylesheet" href="admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        .admin-table {
            table-layout: fixed !important;
            width: 100%;
            border-collapse: collapse;
        }

        /* Adjusted column widths now that wallet is gone */
        .col-id { width: 80px; }
        .col-user { width: 30%; }
        .col-contact { width: 30%; }
        .col-status { width: 20%; }
        .col-action { width: 20%; }

        .is-hidden { display: none !important; }
        
        .user-row {
            height: 65px;
            contain: paint;
        }

        .phone-text {
            color: #64748b;
            font-size: 0.85rem;
            display: block;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <h2 style="margin-bottom: 20px;">User Management</h2>

            <div class="search-container" style="margin-bottom: 25px;">
                <i class="fas fa-search" style="color: #94a3b8;"></i>
                <input type="text" id="userSearch" class="search-input" 
                       placeholder="Search by name, email, phone or ID..." oninput="filterUsers()">
            </div>

            <div class="report-card" style="margin-bottom: 30px;">
                <h3><i class="fas fa-tractor"></i> Farmers</h3>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th class="col-id">ID</th>
                            <th class="col-user">Name</th>
                            <th class="col-contact">Contact Info</th>
                            <th class="col-status">Status</th>
                            <th class="col-action">Action</th>
                        </tr>
                    </thead>
                    <tbody id="farmerTableBody">
                        <?php while($f = mysqli_fetch_assoc($farmers)): ?>
                        <tr class="user-row" data-search="<?= strtolower(htmlspecialchars($f['full_name'] . ' ' . $f['email'] . ' ' . $f['phone'] . ' ' . $f['id'])) ?>">
                            <td>#<?= $f['id'] ?></td>
                            <td><strong><?= htmlspecialchars($f['full_name']) ?></strong></td>
                            <td>
                                <span><?= htmlspecialchars($f['email']) ?></span>
                                <span class="phone-text"><i class="fas fa-phone-alt" style="font-size: 0.7rem;"></i> <?= htmlspecialchars($f['phone']) ?></span>
                            </td>
                            <td><span class="badge badge-<?= $f['status'] ?>"><?= ucfirst($f['status']) ?></span></td>
                            <td>
                                <a href="?toggle_status=1&id=<?= $f['id'] ?>&type=farmers&status=<?= $f['status'] ?>" 
                                   class="btn-action" style="background: <?= $f['status'] == 'active' ? '#e74c3c' : '#27ae60' ?>; color: white; padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 0.8rem; display: inline-block;">
                                    <i class="fas <?= $f['status'] == 'active' ? 'fa-user-slash' : 'fa-user-check' ?>"></i>
                                    <?= $f['status'] == 'active' ? 'Block' : 'Unblock' ?>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <div class="report-card">
                <h3><i class="fas fa-store"></i> Stores</h3>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th class="col-id">ID</th>
                            <th class="col-user">Store Name</th>
                            <th class="col-contact">Contact Info</th>
                            <th class="col-status">Status</th>
                            <th class="col-action">Action</th>
                        </tr>
                    </thead>
                    <tbody id="storeTableBody">
                        <?php while($s = mysqli_fetch_assoc($stores)): ?>
                        <tr class="user-row" data-search="<?= strtolower(htmlspecialchars($s['full_name'] . ' ' . $s['email'] . ' ' . $s['phone'] . ' ' . $s['id'])) ?>">
                            <td>#<?= $s['id'] ?></td>
                            <td><strong><?= htmlspecialchars($s['full_name']) ?></strong></td>
                            <td>
                                <span><?= htmlspecialchars($s['email']) ?></span>
                                <span class="phone-text"><i class="fas fa-phone-alt" style="font-size: 0.7rem;"></i> <?= htmlspecialchars($s['phone']) ?></span>
                            </td>
                            <td><span class="badge badge-<?= $s['status'] ?>"><?= ucfirst($s['status']) ?></span></td>
                            <td>
                                <a href="?toggle_status=1&id=<?= $s['id'] ?>&type=stores&status=<?= $s['status'] ?>" 
                                   class="btn-action" style="background: <?= $s['status'] == 'active' ? '#e74c3c' : '#27ae60' ?>; color: white; padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 0.8rem; display: inline-block;">
                                    <i class="fas <?= $s['status'] == 'active' ? 'fa-user-slash' : 'fa-user-check' ?>"></i>
                                    <?= $s['status'] == 'active' ? 'Block' : 'Unblock' ?>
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
    function filterUsers() {
        const query = document.getElementById('userSearch').value.toLowerCase();
        const rows = document.querySelectorAll('.user-row');

        window.requestAnimationFrame(() => {
            rows.forEach(row => {
                const searchData = row.getAttribute('data-search');
                if (searchData.includes(query)) {
                    row.classList.remove('is-hidden');
                } else {
                    row.classList.add('is-hidden');
                }
            });
        });
    }
    </script>
</body>
</html>