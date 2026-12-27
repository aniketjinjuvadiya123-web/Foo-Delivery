<?php
// Enable error reporting for debugging


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

$pdo = getPDO();
if ($pdo === null) {
    die('Database connection failed. Check error logs.');
}


// Fetch categories for homepage (show categories with count of active food items)
$categories = [];
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $sql = "SELECT mc.id, mc.name, COUNT(fi.id) AS food_count
                FROM menu_categories mc
                LEFT JOIN food_items fi ON mc.id = fi.category_id AND fi.status = :active
                GROUP BY mc.id, mc.name
                ORDER BY COALESCE(mc.sort_order, 9999) ASC, mc.name ASC
                LIMIT 10";

        $catStmt = $pdo->prepare($sql);
        $catStmt->execute([':active' => 'active']);
        $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log('Categories fetch error: ' . $e->getMessage());
    }
}

// Fetch featured restaurants
$restaurants = [];
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $sql = "SELECT id, name, location, description, image
                FROM restaurants
                ORDER BY COALESCE(rating, 0) DESC, name ASC
                LIMIT 6";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $restaurants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log('Restaurants fetch error: ' . $e->getMessage());
    }
}

$is_logged_in = isset($_SESSION['user_id']) && !empty($_SESSION['logged_in']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Food Delivery - Order Delicious Meals Online</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="animations.css">
    <link rel="stylesheet" href="components.css">
</head>
<body class="bg-gray-50">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/notifications.php'; ?>
<?php include __DIR__ . '/includes/modals.php'; ?>
<?php include __DIR__ . '/includes/cart_sidebar.php'; ?>
<?php include __DIR__ . '/includes/search_modal.php'; ?>
<?php include __DIR__ . '/includes/login_modal.php'; ?>

<!-- Food Slider Section -->
<section class="py-8 bg-gray-50">
    <div class="max-w-7xl mx-auto px-6">
        <div class="food-slider" id="foodSlider">
            <div class="food-slider-container">
                <!-- Slide 1: Pizza -->
                <div class="food-slide" style="background-image: url('assets/images/hero-food.jpg'); background-size: cover;">
                    <div class="food-slide-content">
                        <i class="fas fa-pizza-slice mb-4" style="font-size: 5rem; animation: rotate 3s linear infinite;"></i>
                        <h2>Delicious Pizzas</h2>
                        <p>Fresh, hot, and cheesy - delivered to your door!</p>
                    </div>
                </div>
                <!-- Slide 2: Burger -->
                <div class="food-slide" style="background: linear-gradient(135deg, #ff6b35, #f97316);">
                    <div class="food-slide-content">
                        <i class="fas fa-hamburger mb-4" style="font-size: 5rem; animation: bounce 2s infinite;"></i>
                        <h2>Juicy Burgers</h2>
                        <p>Premium burgers with the finest ingredients</p>
                    </div>
                </div>
                <!-- Slide 3: Biryani -->
                <div class="food-slide" style="background: linear-gradient(135deg, #ef4444, #dc2626);">
                    <div class="food-slide-content">
                        <i class="fas fa-utensils mb-4" style="font-size: 5rem; animation: pulse 2s infinite;"></i>
                        <h2>Pau Bhajii</h2>
                        <p>Spiced to perfection, cooked with love</p>
                    </div>
                </div>
                <!-- Slide 4: Drinks -->
                <div class="food-slide" style="background: linear-gradient(135deg, #f97316, #ff6b35);">
                    <div class="food-slide-content">
                        <i class="fas fa-cocktail mb-4" style="font-size: 5rem; animation: float 3s ease-in-out infinite;"></i>
                        <h2>Refreshing Drinks</h2>
                        <p>Cool beverages to quench your thirst</p>
                    </div>
                </div>
            </div>
            <button class="slider-arrow prev" onclick="changeSlide(-1)">
                <i class="fas fa-chevron-left"></i>
            </button>
            <button class="slider-arrow next" onclick="changeSlide(1)">
                <i class="fas fa-chevron-right"></i>
            </button>
            <div class="slider-nav">
                <span class="slider-dot active" onclick="goToSlide(0)"></span>
                <span class="slider-dot" onclick="goToSlide(1)"></span>
                <span class="slider-dot" onclick="goToSlide(2)"></span>
                <span class="slider-dot" onclick="goToSlide(3)"></span>
            </div>
        </div>
    </div>
</section>

<!-- Hero Section -->
<section class="bg-gradient-to-r from-red-500 to-orange-500 text-white py-16 relative overflow-hidden">
    <div class="max-w-7xl mx-auto px-6 relative z-10">
        <div class="text-center fade-in-section">
            <h1 class="text-4xl md:text-6xl font-bold mb-4">Delicious Food Delivered to Your Door</h1>
            <p class="text-xl md:text-2xl mb-8 text-red-100">Order from your favorite restaurants and enjoy fresh meals</p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="restaurants.php" class="btn-food">
                    <i class="fas fa-store mr-2"></i> Browse Restaurants
                </a>
                <?php if (!$is_logged_in): ?>
                <a href="register.php" class="btn-food" style="background: rgba(255,255,255,0.2); border: 2px solid white;">
                    <i class="fas fa-user-plus mr-2"></i> Get Started
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- my work -->
<!-- HTML -->
<div class="slider">
  <div class="slide-track">
    
    <img src="https://tse2.mm.bing.net/th/id/OIP.jc0joDdfKtxIQZs1mCBkWgHaEK?pid=Api&P=0&h=180" alt="img1">
    <img src="https://tse4.mm.bing.net/th/id/OIP.38CMrDRJbz2F75YooeAWvwHaEK?pid=Api&P=0&h=180" alt="img2">
    <img src="https://tse1.mm.bing.net/th/id/OIP.bdZceisgnGKXrCa1uYPjjwHaGU?pid=Api&P=0&h=180" alt="img3">
    <img src="https://tse3.mm.bing.net/th/id/OIP.IBUKwilwJEigOUbat5U0TgHaEo?pid=Api&P=0&h=180" alt="img4">
    <img src="https://tse3.mm.bing.net/th/id/OIP.ua_yQyYUJGoiVY05rLxMAgHaER?pid=Api&P=0&h=180" alt="img5">

    <!-- Duplicate images for smooth infinite effect -->
    <img src="https://tse2.mm.bing.net/th/id/OIP.jc0joDdfKtxIQZs1mCBkWgHaEK?pid=Api&P=0&h=180" alt="img1">
    <img src="https://tse4.mm.bing.net/th/id/OIP.38CMrDRJbz2F75YooeAWvwHaEK?pid=Api&P=0&h=180" alt="img2">
    <img src="https://tse1.mm.bing.net/th/id/OIP.bdZceisgnGKXrCa1uYPjjwHaGU?pid=Api&P=0&h=180" alt="img3">
    <img src="https://tse3.mm.bing.net/th/id/OIP.IBUKwilwJEigOUbat5U0TgHaEo?pid=Api&P=0&h=180" alt="img4">
    <img src="https://tse3.mm.bing.net/th/id/OIP.ua_yQyYUJGoiVY05rLxMAgHaER?pid=Api&P=0&h=180" alt="img5">

  </div>
</div>


<!-- Categories Section -->
<section class="py-12 bg-white fade-in-section">
    <div class="max-w-7xl mx-auto px-6">
        <h2 class="text-3xl font-bold mb-8 text-gray-800 text-center">
            <i class="fas fa-th-large mr-2 text-red-500"></i> Browse by Category
        </h2>
        <div class="flex gap-6 overflow-x-auto pb-4 scrollbar-hide">
            <!-- Pizza Category -->
            <div class="category-item flex-shrink-0" data-category-slug="pizza">
                <i class="fas fa-pizza-slice"></i>
                <div class="text-sm font-semibold mt-2">Pizza</div>
            </div>
            <!-- Burger Category -->
            <div class="category-item flex-shrink-0" data-category-slug="burger">
                <i class="fas fa-hamburger"></i>
                <div class="text-sm font-semibold mt-2">Burger</div>
            </div>
            <!-- Biryani Category -->
            <div class="category-item flex-shrink-0 active" data-category-slug="biryani">
                <i class="fas fa-utensils"></i>
                <div class="text-sm font-semibold mt-2">Biryani</div>
            </div>
            <!-- Drinks Category -->
            <div class="category-item flex-shrink-0" data-category-slug="drinks">
                <i class="fas fa-cocktail"></i>
                <div class="text-sm font-semibold mt-2">Drinks</div>
            </div>
            <!-- Chinese Category -->
            <div class="category-item flex-shrink-0" data-category-slug="chinese">
                <i class="fas fa-bowl-food"></i>
                <div class="text-sm font-semibold mt-2">Chinese</div>
            </div>
            <!-- Desserts Category -->
            <div class="category-item flex-shrink-0" data-category-slug="desserts">
                <i class="fas fa-ice-cream"></i>
                <div class="text-sm font-semibold mt-2">Desserts</div>
            </div>
            <!-- Fast Food Category -->
            <div class="category-item flex-shrink-0" data-category-slug="fast-food">
                <i class="fas fa-drumstick-bite"></i>
                <div class="text-sm font-semibold mt-2">Fast Food</div>
            </div>
            <!-- Vegetarian Category -->
            <div class="category-item flex-shrink-0" data-category-slug="vegetarian">
                <i class="fas fa-leaf"></i>
                <div class="text-sm font-semibold mt-2">Vegetarian</div>
            </div>
        </div>
    </div>
</section>

<!-- Featured Restaurants Section -->
<section class="py-12 bg-gray-50 fade-in-section">
    <div class="max-w-7xl mx-auto px-6">
        <h2 class="text-3xl font-bold mb-8 text-gray-800 text-center">
            <i class="fas fa-star mr-2 text-yellow-500"></i> Featured Restaurants
        </h2>
        <?php if (empty($restaurants)): ?>
            <div class="text-center py-12">
                <i class="fas fa-utensils text-6xl text-gray-400 mb-4"></i>
                <p class="text-gray-600 text-lg">No restaurants available at the moment.</p>
                <a href="restaurants.php" class="btn-food mt-4 inline-block">
                    <i class="fas fa-store mr-2"></i> View All Restaurants
                </a>
            </div>
        <?php else: ?>
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($restaurants as $i => $restaurant): ?>
                    <a href="menu.php?restaurant_id=<?php echo htmlspecialchars($restaurant['id']); ?>" 
                       class="restaurant-card food-pop hover:scale-105 transition-transform duration-300" 
                       style="animation-delay: <?php echo $i * 0.1; ?>s;">
                        <div class="restaurant-card-image">
                             <?php if (!empty($restaurant['image'])): ?>
                                 <img src="<?php echo htmlspecialchars($restaurant['image']); ?>" alt="<?php echo htmlspecialchars($restaurant['name']); ?>" class="w-full h-full object-cover hover-lift">
                             <?php else: ?>
                                 <div class="w-full h-full bg-gradient-to-r from-red-400 to-orange-400 flex items-center justify-center hover-lift">
                                     <i class="fas fa-utensils text-6xl text-white"></i>
                                 </div>
                             <?php endif; ?>
                            <div class="rating-badge">
                                <i class="fas fa-star"></i>
                                <span>4.5</span>
                            </div>
                        </div>
                        <div class="p-5">
                            <h3 class="font-bold text-xl mb-2 text-gray-800"><?php echo htmlspecialchars($restaurant['name']); ?></h3>
                            <p class="text-gray-600 text-sm mb-2 flex items-center gap-2">
                                <i class="fas fa-map-marker-alt text-red-500"></i>
                                <?php echo htmlspecialchars($restaurant['location'] ?? 'Location'); ?>
                            </p>
                            <?php if (!empty($restaurant['description'])): ?>
                                <p class="text-gray-700 text-sm mb-4"><?php echo htmlspecialchars(substr($restaurant['description'], 0, 80)); ?><?php echo strlen($restaurant['description']) > 80 ? '...' : ''; ?></p>
                            <?php endif; ?>
                            <button class="w-full btn-food hover:scale-105 transition-transform duration-200">
                                <i class="fas fa-eye mr-2"></i> View Menu
                            </button>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-8">
                <a href="restaurants.php" class="btn-food">
                    <i class="fas fa-arrow-right mr-2"></i> View All Restaurants
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- How It Works Section -->
<section class="py-12 bg-white fade-in-section">
    <div class="max-w-7xl mx-auto px-6">
        <h2 class="text-3xl font-bold mb-10 text-center text-gray-800">
            <i class="fas fa-cogs mr-2 text-red-500"></i> How It Works
        </h2>
        <div class="grid md:grid-cols-4 gap-6">
            <div class="how-it-works-item slide-in-left hover:scale-110 transition-transform duration-300" style="animation-delay: 0s;">
                <i class="fas fa-store"></i>
                <h3 class="font-bold text-lg mb-2">Choose Restaurant</h3>
                <p class="text-gray-600">Browse from hundreds of restaurants</p>
            </div>
            <div class="how-it-works-item slide-in-left hover:scale-110 transition-transform duration-300" style="animation-delay: 0.1s;">
                <i class="fas fa-utensils"></i>
                <h3 class="font-bold text-lg mb-2">Select Food</h3>
                <p class="text-gray-600">Pick your favorite dishes</p>
            </div>
            <div class="how-it-works-item slide-in-left hover:scale-110 transition-transform duration-300" style="animation-delay: 0.2s;">
                <i class="fas fa-shopping-cart"></i>
                <h3 class="font-bold text-lg mb-2">Place Order</h3>
                <p class="text-gray-600">Checkout securely</p>
            </div>
            <div class="how-it-works-item slide-in-left hover:scale-110 transition-transform duration-300" style="animation-delay: 0.3s;">
                <i class="fas fa-motorcycle"></i>
                <h3 class="font-bold text-lg mb-2">Enjoy Food</h3>
                <p class="text-gray-600">Fast delivery to your door</p>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="py-12 bg-gradient-to-r from-orange-50 to-red-50 fade-in-section">
    <div class="max-w-7xl mx-auto px-6">
        <div class="grid md:grid-cols-3 gap-8">
            <div class="text-center p-6 rounded-2xl bg-white shadow-lg hover:shadow-xl transition-all duration-300 transform hover:-translate-y-2 fade-in-up" style="animation-delay: 0s;">
                <i class="fas fa-shipping-fast text-5xl mb-4 text-red-500 hover-scale"></i>
                <h3 class="font-bold text-xl mb-2">Fast Delivery</h3>
                <p class="text-gray-700">Quick and reliable delivery service</p>
            </div>
            <div class="text-center p-6 rounded-2xl bg-white shadow-lg hover:shadow-xl transition-all duration-300 transform hover:-translate-y-2 fade-in-up" style="animation-delay: 0.1s;">
                <i class="fas fa-lock text-5xl mb-4 text-green-500 hover-scale"></i>
                <h3 class="font-bold text-xl mb-2">Secure Payments</h3>
                <p class="text-gray-700">Safe and encrypted payment methods</p>
            </div>
            <div class="text-center p-6 rounded-2xl bg-white shadow-lg hover:shadow-xl transition-all duration-300 transform hover:-translate-y-2 fade-in-up" style="animation-delay: 0.2s;">
                <i class="fas fa-star text-5xl mb-4 text-yellow-500 hover-scale"></i>
                <h3 class="font-bold text-xl mb-2">Best Quality</h3>
                <p class="text-gray-700">Fresh ingredients from top restaurants</p>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<?php include __DIR__ . '/includes/footer.php'; ?>


<script>
    // Food Slider Functionality
    let currentSlide = 0;
    const totalSlides = 4;
    let sliderInterval;

    function initSlider() {
        const container = document.querySelector('.food-slider-container');
        const dots = document.querySelectorAll('.slider-dot');
        
        // Auto-play slider
        sliderInterval = setInterval(() => {
            currentSlide = (currentSlide + 1) % totalSlides;
            updateSlider();
        }, 5000);
        
        // Pause on hover
        const slider = document.getElementById('foodSlider');
        if (slider) {
            slider.addEventListener('mouseenter', () => clearInterval(sliderInterval));
            slider.addEventListener('mouseleave', () => {
                sliderInterval = setInterval(() => {
                    currentSlide = (currentSlide + 1) % totalSlides;
                    updateSlider();
                }, 5000);
            });
        }
    }

    function updateSlider() {
        const container = document.querySelector('.food-slider-container');
        const dots = document.querySelectorAll('.slider-dot');
        
        if (container) {
            container.style.transform = `translateX(-${currentSlide * 25}%)`;
        }
        
        dots.forEach((dot, index) => {
            if (index === currentSlide) {
                dot.classList.add('active');
            } else {
                dot.classList.remove('active');
            }
        });
    }

    function changeSlide(direction) {
        currentSlide = (currentSlide + direction + totalSlides) % totalSlides;
        updateSlider();
        clearInterval(sliderInterval);
        initSlider();
    }

    function goToSlide(index) {
        currentSlide = index;
        updateSlider();
        clearInterval(sliderInterval);
        initSlider();
    }

    // Category filtering with smooth animations
    document.querySelectorAll('.category-item').forEach(item => {
        item.addEventListener('click', function() {
            const categorySlug = this.dataset.categorySlug || null;
            
            // Update active state with animation
            document.querySelectorAll('.category-item').forEach(i => {
                i.classList.remove('active');
            });
            this.classList.add('active');
            
            // Smooth scroll to restaurants section
            const restaurantSection = document.querySelector('section:nth-of-type(3)');
            if (restaurantSection) {
                restaurantSection.scrollIntoView({ 
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    // Scroll animations
    function handleScrollAnimations() {
        const sections = document.querySelectorAll('.fade-in-section');
        sections.forEach(section => {
            const elementTop = section.getBoundingClientRect().top;
            const elementVisible = 150;
            
            if (elementTop < window.innerHeight - elementVisible) {
                section.classList.add('visible');
            }
        });
    }

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        initSlider();
        handleScrollAnimations();
        window.addEventListener('scroll', handleScrollAnimations);
        
        // Update cart count from database
        updateCartCountFromDB();
    });

    // Update cart count from database
    async function updateCartCountFromDB() {
        try {
            const response = await fetch('cart.php?action=view', {
                method: 'GET',
                headers: { 
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin'
            });
            
            if (!response.ok) {
                // If not logged in (401) or server error, just skip
                return;
            }
            
            const data = await response.json();
            if (data && data.success && data.cart) {
                const count = data.cart.reduce((sum, item) => sum + (item.quantity || 1), 0);
                const cartBadge = document.querySelector('#cart-count');
                if (cartBadge) {
                    cartBadge.textContent = count;
                    cartBadge.style.display = count > 0 ? 'flex' : 'none';
                }
            }
        } catch (err) {
            // Silently fail - cart count update is not critical
        }
    }
</script>

</body>
</html>
