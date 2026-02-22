
<footer class="main-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <h4>About Organic Garden</h4>
                <p>Empowering Nepal's farmers through digital tool management and surplus vegetable trading.</p>
            </div>

            <div>
                <?php if (isset($_SESSION['farmer_id']) || isset($_SESSION['store_id'])): ?>
                    <h4>Your Platform</h4>
                    <ul style="list-style: none; padding: 0; line-height: 1.8;">
                        <li style="color: #bbb; font-size: 0.9rem;">✓ Secure Transactions</li>
                        <li style="color: #bbb; font-size: 0.9rem;">✓ Real-time Notifications</li>
                        <li style="color: #bbb; font-size: 0.9rem;">✓ Inventory Management</li>
                    </ul>
                <?php else: ?>
                    <h4>Quick Links</h4>
                    <ul style="list-style: none; padding: 0; line-height: 1.8;">
                        <li><a href="register.php?role=farmer" style="color: white; text-decoration: none;">Join as Farmer</a></li>
                        <li><a href="register.php?role=store" style="color: white; text-decoration: none;">Join as Store</a></li>
                        <li><a href="login.php" style="color: white; text-decoration: none;">Member Login</a></li>
                    </ul>
                <?php endif; ?>
            </div>

            <div>
                <h4>Contact Us</h4>
                <p>Email: organicgarden@gmail.com</p>
                <p>Phone: +977 98XXXXXXXX</p>
            </div>
        </div>
        
        <div class="footer-bottom" style="margin-top: 30px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 20px;">
            <p>&copy; <?php echo date("Y"); ?> Organic Garden Management System. All Rights Reserved.</p>
        </div>
    </div>
</footer>

<script src="assets/js/global.js"></script>
</body>
</html>