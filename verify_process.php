<?php
session_start();
include 'includes/db_connect.php';

if (isset($_POST['verify'])) {
    $user_input = $_POST['otp_input'];
    
    // Check if session exists
    if(!isset($_SESSION['temp_user'])) {
        header("Location: register.php");
        exit();
    }

    $session_otp = $_SESSION['temp_user']['otp'];

    if ($user_input == $session_otp) {
        // Data is correct, retrieve from session
        $name = $_SESSION['temp_user']['name'];
        $email = $_SESSION['temp_user']['email'];
        $phone = $_SESSION['temp_user']['phone'];
        $role = $_SESSION['temp_user']['role'];
        $pass = $_SESSION['temp_user']['password'];

        // Determine Table
        $table = ($role == 'farmer') ? 'farmers' : 'stores';

        // Insert into the specific table (Using 'full_name' as per your new SQL)
        // We set is_verified = 1
        $query = "INSERT INTO $table (full_name, email, phone, password, is_verified, otp_code) 
                  VALUES ('$name', '$email', '$phone', '$pass', 1, '$session_otp')";

        if (mysqli_query($conn, $query)) {
            // Success! Clear session
            unset($_SESSION['temp_user']);
            echo "<script>alert('Registration Successful! Please Login.'); window.location='login.php';</script>";
        } else {
            echo "Error: " . mysqli_error($conn);
        }
    } else {
        echo "<script>alert('Invalid OTP! Please try again.'); window.location='verify_otp.php';</script>";
    }
}
?>