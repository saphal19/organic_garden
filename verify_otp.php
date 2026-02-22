<?php 
session_start();
include 'includes/header.php'; 
if (!isset($_SESSION['temp_user'])) { header("Location: register.php"); exit(); }
?>

<link rel="stylesheet" href="style.css">

<div class="auth-container">
    <div class="auth-card">
        <h2>Email Verification</h2>
        <p>A 6-digit code has been sent to <strong><?php echo $_SESSION['temp_user']['email']; ?></strong>. Please check your inbox (or spam).</p>

        <form action="verify_process.php" method="POST">
            <div class="form-group">
                <input type="text" name="otp_input" maxlength="6" required 
                       class="otp-input-center" placeholder="Enter 6-digit Code">
            </div>
            <button type="submit" name="verify" class="btn btn-primary btn-full">Verify Account</button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>