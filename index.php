<?php 
session_start();
include 'includes/db_connect.php';
include 'includes/header.php'; 
?>

<link rel="stylesheet" href="style.css">

<section class="hero">
    <div class="container">
        <h1>Fresh from Nepal's Soil to Your Store</h1>
        <p>The digital bridge connecting organic farmers with commercial stores. Track production, manage inventory, and grow together.</p>
        <div class="hero-btns">
            <a href="register.php?role=farmer" class="btn btn-primary">Join as a Farmer</a>
            <a href="register.php?role=store" class="btn btn-outline">Register your Store</a>
        </div>
    </div>
</section>

<section class="features">
    <div class="container">
        <div class="section-title">
            <h2>How It Works</h2>
            <div class="underline"></div>
        </div>

        <div class="feature-grid">
            <div class="feature-card">
                <div class="icon">🌿</div>
                <h3>For Farmers</h3>
                <p>Record your vegetable production and self-consumption. Automatically calculate surplus to sell for profit.</p>
            </div>

            <div class="feature-card">
                <div class="icon">🛒</div>
                <h3>For Stores</h3>
                <p>Manage your inventory of organic seeds and tools. Buy high-quality, verified produce directly from local farmers.</p>
            </div>

            <div class="feature-card">
                <div class="icon">💰</div>
                <h3>Digital Wallet</h3>
                <p>Secure transactions with an integrated wallet. Track every credit and debit from your seasonal trades.</p>
            </div>
        </div>
    </div>
</section>

<section class="cta">
    <div class="container">
        <h2>Ready to digitize your organic journey?</h2>
        <a href="register.php" class="btn btn-primary">Create Free Account</a>
    </div>
</section>

<?php include 'includes/footer.php'; ?>