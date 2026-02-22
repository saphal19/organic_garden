<?php include 'includes/header.php'; ?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<link rel="stylesheet" href="style.css">

<div class="auth-container">
    <div class="auth-card">
        <h2>Welcome Back</h2>
        <p>Log in to your Organic Garden account</p>

        <form action="login_process.php" method="POST">
            <div class="form-group">
                <label>Email or Phone</label>
                <input type="text" name="user_id" required placeholder="98XXXXXXXX or Email">
            </div>

            <div class="form-group">
                <label>Password</label>
                <div class="password-wrapper">
                    <input type="password" name="password" id="loginPass" required placeholder="Enter password">
                    <i class="fa-solid fa-eye toggle-icon" id="toggleLogin" onclick="togglePass('loginPass', 'toggleLogin')"></i>
                </div>
            </div>

            <button type="submit" name="login" class="btn btn-primary btn-full">Login</button>
        </form>

        <div class="auth-footer">
            Don't have an account? <a href="register.php">Register Now</a>
        </div>
    </div>
</div>

<script>
function togglePass(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    if (input.type === "password") {
        input.type = "text";
        icon.classList.replace("fa-eye", "fa-eye-slash");
    } else {
        input.type = "password";
        icon.classList.replace("fa-eye-slash", "fa-eye");
    }
}
</script>

<?php include 'includes/footer.php'; ?>