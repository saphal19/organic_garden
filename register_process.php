<?php
session_start();
include 'includes/db_connect.php';
include 'includes/mail.php'; 

if (isset($_POST['register'])) {
    // Sanitize inputs
    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $phone    = mysqli_real_escape_string($conn, $_POST['phone']);
    $role     = mysqli_real_escape_string($conn, $_POST['role']); // 'farmer' or 'store'
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    //determine which table to check based on role
    $table = ($role == 'farmer') ? 'farmers' : 'stores';

    //Check if Email or Phone already exists in that table
    $check_query = "SELECT id FROM $table WHERE email='$email' OR phone='$phone'";
    $check_result = mysqli_query($conn, $check_query);

    if (mysqli_num_rows($check_result) > 0) {
        echo "<script>alert('Email or Phone already registered as a " . ucfirst($role) . "!'); window.location='register.php';</script>";
        exit();
    }

    // Prepare Data
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $otp = rand(100000, 999999);

    // Send Email
    if (sendOTP($email, $fullname, $otp)) {
        // Save to temporary session
        $_SESSION['temp_user'] = [
            'name'     => $fullname,
            'email'    => $email,
            'phone'    => $phone,
            'role'     => $role,
            'password' => $hashed_password,
            'otp'      => $otp
        ];

        header("Location: verify_otp.php");
        exit();
    } else {
        echo "<script>alert('Error: Could not send verification email. Please check your internet or SMTP settings.'); window.location='register.php';</script>";
    }
}
?>