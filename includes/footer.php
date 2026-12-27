<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!-- Professional Footer -->
<footer class="mt-20" style="background: linear-gradient(135deg, #2c2c2c 0%, #1a1a1a 100%); color: white;">
    <div class="max-w-7xl mx-auto px-6 py-12">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            <!-- Company Info -->
            <div>
                <h3 class="text-2xl font-bold mb-4 flex items-center gap-2 text-white">
                    <i class="fas fa-utensils text-red-500"></i> Food Delivery
                </h3>
                <p class="text-gray-400 text-sm mb-6">
                    Your trusted food delivery partner. Order delicious meals from your favorite restaurants and enjoy fast, reliable delivery.
                </p>
                <div class="flex gap-4">
                    <a href="#" class="footer-icon">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="#" class="footer-icon">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a href="#" class="footer-icon">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <a href="#" class="footer-icon">
                        <i class="fab fa-youtube"></i>
                    </a>
                </div>
            </div>
            
            <!-- Quick Links -->
            <div>
                <h4 class="font-bold mb-4 text-lg text-white">
                    <i class="fas fa-link mr-2 text-red-500"></i> Quick Links
                </h4>
                <ul class="space-y-3">
                    <li><a href="index.php" class="footer-link"><i class="fas fa-home mr-2"></i> Home</a></li>
                    <li><a href="restaurants.php" class="footer-link"><i class="fas fa-store mr-2"></i> Restaurants</a></li>
                    <li><a href="menu.php" class="footer-link"><i class="fas fa-utensils mr-2"></i> Menu</a></li>
                    <?php if (!isset($_SESSION['user_id'])): ?>
                        <li><a href="register.php" class="footer-link"><i class="fas fa-user-plus mr-2"></i> Register</a></li>
                        <li><a href="login.php" class="footer-link"><i class="fas fa-sign-in-alt mr-2"></i> Login</a></li>
                    <?php else: ?>
                        <li><a href="orders.php" class="footer-link"><i class="fas fa-list-alt mr-2"></i> My Orders</a></li>
                        <li><a href="cart.php" class="footer-link"><i class="fas fa-shopping-cart mr-2"></i> Cart</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            
            <!-- Support -->
            <div>
                <h4 class="font-bold mb-4 text-lg text-white">
                    <i class="fas fa-headset mr-2 text-red-500"></i> Support
                </h4>
                <ul class="space-y-3">
                    <li><a href="contact-us.php" class="footer-link"><i class="fas fa-envelope mr-2"></i> Contact Us</a></li>
                    <li><a href="faq.php" class="footer-link"><i class="fas fa-question-circle mr-2"></i> FAQs</a></li>
                    <li><a href="about-us.php" class="footer-link"><i class="fas fa-info-circle mr-2"></i> About Us</a></li>
                    <li><a href="terms.php" class="footer-link"><i class="fas fa-file-contract mr-2"></i> Terms of Service</a></li>
                    <li><a href="privacy-policy.php" class="footer-link"><i class="fas fa-shield-alt mr-2"></i> Privacy Policy</a></li>
                </ul>
            </div>
            
            <!-- Contact -->
            <div>
                <h4 class="font-bold mb-4 text-lg text-white">
                    <i class="fas fa-phone mr-2 text-red-500"></i> Contact Us
                </h4>
                <ul class="space-y-3">
                    <li class="flex items-center gap-3 text-gray-400 hover:text-white transition">
                        <i class="fas fa-envelope text-red-500"></i>
                        <span>aniketjinjuvadiya123@gmail.com</span>
                    </li>
                    <li class="flex items-center gap-3 text-gray-400 hover:text-white transition">
                        <i class="fas fa-phone text-red-500"></i>
                        <span>+91 9638420425</span>
                    </li>
                    <li class="flex items-start gap-3 text-gray-400 hover:text-white transition">
                        <i class="fas fa-map-marker-alt text-red-500 mt-1"></i>
                        <span>123 Food Street, Rajkot, Gujarat, India, 360001.</span>
                    </li>
                </ul>
            </div>
        </div>
        
        <!-- Bottom Bar -->
        <div class="border-t border-gray-700 mt-8 pt-8 flex flex-col md:flex-row justify-between items-center">
            <p class="text-gray-400 text-sm">
                <i class="fas fa-copyright mr-2"></i> <?php echo date('Y'); ?> Food Delivery. All rights reserved.
            </p>
            <div class="flex gap-6 mt-4 md:mt-0">
                <a href="privacy-policy.php" class="footer-link text-sm">Privacy</a>
                <a href="terms.php" class="footer-link text-sm">Terms</a>
                <a href="about-us.php" class="footer-link text-sm">About</a>
            </div>
        </div>
    </div>
</footer>

<!-- Common scripts -->
<script>
    // Global cart management
    function getCart() {
        return JSON.parse(sessionStorage.getItem('cart') || '[]');
    }
    
    function saveCart(cart) {
        sessionStorage.setItem('cart', JSON.stringify(cart));
        updateCartCount();
    }
    
    function updateCartCount() {
        const cart = getCart();
        const count = cart.reduce((sum, item) => sum + (item.quantity || 1), 0);
        const cartBadges = document.querySelectorAll('#cart-count, .cart-count');
        cartBadges.forEach(badge => {
            if (badge) {
                badge.textContent = count;
                badge.style.display = count > 0 ? 'flex' : 'none';
            }
        });
    }
    
    // Initialize cart count on page load
    document.addEventListener('DOMContentLoaded', updateCartCount);
</script>
