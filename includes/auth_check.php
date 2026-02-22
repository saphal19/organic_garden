<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Check if the user is even logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php?error=unauthorized");
    exit();
}


// 2. Function to check specific roles (used inside dashboard pages)
function checkRole($allowed_role) {
    if ($_SESSION['role'] !== $allowed_role) {
        // If a Farmer tries to enter Admin area, kick them to their own dashboard
        header("Location: ../" . $_SESSION['role'] . "/dashboard.php?error=access_denied");
        exit();
    }
}
?>