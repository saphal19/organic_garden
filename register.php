<?php 
include 'includes/header.php'; 
// Get role from landing page link
$selected_role = isset($_GET['role']) ? $_GET['role'] : 'farmer';
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<link rel="stylesheet" href="style.css">

<div class="auth-container">
    <div class="auth-card">
        <h2>Create Account</h2>
        <p>Join the Organic Garden network</p>

        <form action="register_process.php" method="POST">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="fullname" required placeholder="Enter full name">
            </div>

            <div class="form-group">
                <label>Register As</label>
                <select name="role" required>
                    <option value="farmer" <?php echo ($selected_role == 'farmer') ? 'selected' : ''; ?>>Farmer</option>
                    <option value="store" <?php echo ($selected_role == 'store') ? 'selected' : ''; ?>>Store Owner</option>
                </select>
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" required placeholder="example@gmail.com">
            </div>

            <div class="form-group">
                <label>Nepal Phone Number</label>
                <input type="text" name="phone" required pattern="9[678][0-9]{8}" placeholder="98XXXXXXXX">
            </div>

            <div class="form-group">
                <label>Password</label>
                <div class="password-wrapper">
                    <input type="password" name="password" id="regPass" required minlength="6" placeholder="Min. 6 characters">
                    <i class="fa-solid fa-eye toggle-icon" id="toggleReg" onclick="togglePass('regPass', 'toggleReg')"></i>
                </div>
            </div>

            <button type="submit" name="register" class="btn btn-primary btn-full">Send OTP Code</button>
        </form>

        <div class="auth-footer">
            Already have an account? <a href="login.php">Login here</a>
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