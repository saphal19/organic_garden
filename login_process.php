<?php
session_start();
include 'includes/db_connect.php';

if (isset($_POST['login'])) {
    $user_id  = mysqli_real_escape_string($conn, $_POST['user_id']); // Email or Phone
    $password = $_POST['password'];

    $user = null;
    $role = '';

    // --- STEP 1: Check FARMERS Table ---
    $query_farmer = "SELECT * FROM farmers WHERE email='$user_id' OR phone='$user_id' LIMIT 1";
    $res_farmer = mysqli_query($conn, $query_farmer);

    if (mysqli_num_rows($res_farmer) > 0) {
        $user = mysqli_fetch_assoc($res_farmer);
        $role = 'farmer';
    } 
    // --- STEP 2: Check STORES Table ---
    else {
        $query_store = "SELECT * FROM stores WHERE email='$user_id' OR phone='$user_id' LIMIT 1";
        $res_store = mysqli_query($conn, $query_store);
        
        if (mysqli_num_rows($res_store) > 0) {
            $user = mysqli_fetch_assoc($res_store);
            $role = 'store';
        }
        // --- STEP 3: Check ADMINS Table ---
        else {
            $query_admin = "SELECT * FROM admins WHERE email='$user_id' LIMIT 1";
            $res_admin = mysqli_query($conn, $query_admin);
            
            if (mysqli_num_rows($res_admin) > 0) {
                $user = mysqli_fetch_assoc($res_admin);
                $role = 'admin';
            }
        }
    }

    // 
    if ($user) {
        
        // block check garxa adminle block unblock gareko xa xaina
        if ($role !== 'admin' && isset($user['status']) && $user['status'] === 'blocked') {
            echo "<script>alert('Your account has been blocked by the Admin. Please contact support.'); window.location='login.php';</script>";
            exit();
        }

        // 2. VERIFICATION CHECK: Skip for Admin
        if ($role !== 'admin' && $user['is_verified'] == 0) {
            echo "<script>alert('Please verify your OTP first!'); window.location='verify_otp.php';</script>";
            exit();
        }

        // 3. PASSWORD VERIFICATION
        if (password_verify($password, $user['password'])) {
            
            // Set Session Variables
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['role']      = $role;
            
            // Set both versions of the name to ensure dashboards display it
            $_SESSION['name']      = $user['full_name']; 
            $_SESSION['user_name'] = $user['full_name']; 

            //Rredirect based on role
            switch ($role) {
                case 'farmer':
                    header("Location: farmer/dashboard.php");
                    break;
                case 'store':
                    header("Location: store/dashboard.php");
                    break;
                case 'admin':
                    header("Location: admin/dashboard.php");
                    break;
                default:
                    header("Location: login.php");
            }
            exit();

        } else {
            echo "<script>alert('Incorrect Password!'); window.location='login.php';</script>";
        }

    } else {
        echo "<script>alert('No account found with this Email or Phone!'); window.location='login.php';</script>";
    }
}
?>