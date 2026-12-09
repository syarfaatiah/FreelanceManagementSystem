<footer class="footer">
    <div class="footer-container">
        <div class="footer-brand">
            <div class="footer-logo">Do4Me.</div>
            <p>Malaysia's trusted freelance marketplace. Connect with skilled local talent and get your projects done right.</p>
            <div class="footer-badges">
                <span><i class="fas fa-shield-alt"></i> Secure Payments</span>
                <span><i class="fas fa-star"></i> Verified Talent</span>
                <span><i class="fas fa-headset"></i> 24/7 Support</span>
            </div>
        </div>
        <div class="footer-links">
            <div class="footer-col">
                <h4>Platform</h4>
                <a href="<?= BASE_URL ?>/homepage.php">Browse Services</a>
                <a href="<?= BASE_URL ?>/signup.php">Become a Freelancer</a>
                <a href="<?= BASE_URL ?>/signup.php">Post a Job</a>
            </div>
            <div class="footer-col">
                <h4>Categories</h4>
                <a href="<?= BASE_URL ?>/homepage.php?cat=Technology+%26+Coding">Tech & Coding</a>
                <a href="<?= BASE_URL ?>/homepage.php?cat=Graphics+Design">Graphics Design</a>
                <a href="<?= BASE_URL ?>/homepage.php?cat=Content+Creation">Content Creation</a>
            </div>
            <div class="footer-col">
                <h4>Company</h4>
                <a href="#">About Us</a>
                <a href="#">Terms of Service</a>
                <a href="#">Privacy Policy</a>
            </div>
        </div>
    </div>
    <div class="footer-bottom" style="display:flex; justify-content:space-between; align-items:center;">
    <p>© 2026 Do4Me. All rights reserved.</p>
    
    <div class="footer-socials">
        <a href="https://facebook.com/yourpage" target="_blank" rel="noopener"><i class="fab fa-facebook-f"></i></a>
        <a href="https://instagram.com/yourpage" target="_blank" rel="noopener"><i class="fab fa-instagram"></i></a>
        <a href="https://twitter.com/yourpage" target="_blank" rel="noopener"><i class="fab fa-twitter"></i></a>
    </div>
</div>
</footer>

<script src="<?= BASE_URL ?>/js/main.js"></script>
<script>
// Dropdown toggle
const userMenuBtn = document.getElementById('userMenuBtn');
const userDropdown = document.getElementById('userDropdown');
if (userMenuBtn && userDropdown) {
    userMenuBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        userDropdown.classList.toggle('show');
    });
    document.addEventListener('click', function () {
        userDropdown.classList.remove('show');
    });
}
// Mobile menu toggle
const navToggle = document.getElementById('navToggle');
const mobileMenu = document.getElementById('mobileMenu');
if (navToggle && mobileMenu) {
    navToggle.addEventListener('click', function () {
        mobileMenu.classList.toggle('open');
    });
}
</script>
</body>
</html>
