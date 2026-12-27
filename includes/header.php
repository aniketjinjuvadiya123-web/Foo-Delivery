<?php

// Start session if not already




if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Safely require db.php
try {
require_once __DIR__ . '/../db.php';
} catch (Exception $e) {
    error_log('DB include error: ' . $e->getMessage());
}

$is_logged_in = isset($_SESSION['user_id']) && !empty($_SESSION['logged_in']);
$user_name = $_SESSION['name'] ?? 'Guest';
$user_role = $_SESSION['role'] ?? 'user';
$user_id = (int)($_SESSION['user_id'] ?? 0);

// Get cart count from database (not session)
$cart_count = 0;
if ($is_logged_in && $user_role === 'user') {
    try {
        $pdo = getPDO();
        if ($pdo !== null) {
            $stmt = $pdo->prepare('SELECT SUM(ci.quantity) as total FROM cart c JOIN cart_items ci ON c.id = ci.cart_id WHERE c.user_id = ?');
            $stmt->execute([$user_id]);
            $result = $stmt->fetch();
            $cart_count = (int)($result['total'] ?? 0);
        }
    } catch (Exception $e) {
        error_log('Cart count error: ' . $e->getMessage());
        // Continue without cart count rather than failing
    }
}
?>
<!-- Font Awesome for Food Icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />

<!-- Enhanced CSS Files for Premium UI/UX -->
<link rel="stylesheet" href="animations.css">
<link rel="stylesheet" href="components.css">

<!-- Modern Navigation Header -->
<nav class="bg-white shadow-md sticky top-0 z-50 transition-all duration-300 premium-nav" id="main-nav">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex justify-between items-center h-16 md:h-20">
      <!-- Logo with enhanced animation -->
      <a href="index.php" class="flex items-center space-x-2 group logo-link">
        <span class="text-3xl md:text-4xl transform group-hover:scale-110 group-hover:rotate-12 transition-all duration-300 plate-spin" style="animation: none;"><img src="" alt=""></span>
        <h1 class="text-xl md:text-2xl font-bold bg-gradient-to-r from-red-500 via-orange-500 to-red-600 bg-clip-text text-transparent brand-text">
          Food Delivery
        </h1>
      </a>
      
      <!-- Desktop Navigation -->
      <div class="hidden md:flex items-center space-x-6">
        <a href="index.php" class="nav-link text-gray-700 hover:text-red-500 font-medium transition-all duration-200 relative">
          <i class="fas fa-home mr-1"></i>Home
          <span class="nav-underline"></span>
        </a>
        <a href="restaurants.php" class="nav-link text-gray-700 hover:text-red-500 font-medium transition-all duration-200 relative">
          <i class="fas fa-store mr-1"></i>Restaurants
          <span class="nav-underline"></span>
        </a>
        <a href="menu.php" class="nav-link text-gray-700 hover:text-red-500 font-medium transition-all duration-200 relative">
          <i class="fas fa-bars mr-1"></i>Menu
          <span class="nav-underline"></span>
        </a>
        
        <!-- Search Icon (NEW) -->
        <button id="search-icon-btn" class="nav-link text-gray-700 hover:text-red-500 font-medium transition-all duration-200 transform hover:scale-110 flex items-center gap-2 relative" title="Search">
          <i class="fas fa-search text-lg"></i>
        </button>

        <?php if ($is_logged_in): ?>
          <?php if ($user_role === 'admin'): ?>
            <a href="admin-panel.php" class="nav-link bg-gradient-to-r from-purple-500 to-pink-500 text-white px-4 py-2 rounded-lg hover:shadow-lg font-semibold transition-all duration-200 transform hover:scale-105 flex items-center gap-2">
              <i class="fas fa-shield-alt"></i>Admin Panel
            </a>
          <?php elseif ($user_role === 'owner'): ?>
            <a href="owner-dashboard.php" class="nav-link bg-gradient-to-r from-teal-500 to-cyan-500 text-white px-4 py-2 rounded-lg hover:shadow-lg font-semibold transition-all duration-200 transform hover:scale-105 flex items-center gap-2">
              <i class="fas fa-store"></i>Owner Dashboard
            </a>
          <?php else: ?>
            <a href="orders.php" class="nav-link text-gray-700 hover:text-red-500 font-medium transition-all duration-200 relative">
              <i class="fas fa-receipt mr-1"></i>My Orders
              <span class="nav-underline"></span>
            </a>
            <a href="cart.php" class="nav-link relative text-orange-600 hover:text-orange-700 font-semibold transition-all duration-200 transform hover:scale-105 flex items-center gap-2">
              <i class="fas fa-shopping-cart"></i>Cart
              <?php if ($cart_count > 0): ?>
                <span id="cart-count-header" class="absolute -top-2 -right-3 bg-gradient-to-r from-red-500 to-pink-500 text-white text-xs font-bold rounded-full w-5 h-5 flex items-center justify-center animate-pulse shadow-lg">
                  <?php echo $cart_count; ?>
                </span>
              <?php endif; ?>
            </a>
          <?php endif; ?>
          
          <div class="flex items-center space-x-3 pl-4 border-l border-gray-300">
            <span class="text-gray-600 text-sm">Welcome,</span>
            <div class="user-avatar">
              <span class="font-semibold text-gray-800"><?php echo htmlspecialchars(substr($user_name, 0, 1)); ?></span>
            </div>
            <div class="dropdown-menu-user">
              <span class="block text-gray-800 font-semibold text-sm"><?php echo htmlspecialchars($user_name); ?></span>
              <span class="block text-gray-500 text-xs">@user</span>
            </div>
          </div>
          <a href="logout.php" class="nav-link bg-gradient-to-r from-red-500 to-orange-600 text-white px-4 py-2 rounded-lg hover:shadow-lg font-semibold transition-all duration-200 transform hover:scale-105 flex items-center gap-2">
            <i class="fas fa-sign-out-alt"></i>Logout
          </a>
        <?php else: ?>
          <a href="login.php" class="nav-link text-gray-700 hover:text-red-500 font-medium transition-colors duration-200">
            <i class="fas fa-sign-in-alt mr-1"></i>Login
          </a>
          <a href="register.php" class="nav-link bg-gradient-to-r from-red-500 to-orange-600 text-white px-5 py-2 rounded-lg hover:shadow-lg font-semibold transition-all duration-200 transform hover:scale-105 flex items-center gap-2">
            <i class="fas fa-user-plus"></i>Register
          </a>
        <?php endif; ?>
      </div>
      
      <!-- Mobile Menu Button -->
      <button id="mobile-menu-btn" class="md:hidden p-2 rounded-lg text-gray-700 hover:bg-gray-100 transition-all duration-200 hover:rotate-90">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
        </svg>
      </button>
    </div>
    
    <!-- Mobile Navigation -->
    <div id="mobile-menu" class="hidden md:hidden pb-4 space-y-3 border-t border-gray-200 mt-4 pt-4 slide-in-top">
      <a href="index.php" class="block py-2 px-4 text-gray-700 hover:text-red-500 hover:bg-gray-50 rounded-lg font-medium transition-all duration-200">
        <i class="fas fa-home mr-2"></i>Home
      </a>
      <a href="restaurants.php" class="block py-2 px-4 text-gray-700 hover:text-red-500 hover:bg-gray-50 rounded-lg font-medium transition-all duration-200">
        <i class="fas fa-store mr-2"></i>Restaurants
      </a>
      <a href="menu.php" class="block py-2 px-4 text-gray-700 hover:text-red-500 hover:bg-gray-50 rounded-lg font-medium transition-all duration-200">
        <i class="fas fa-bars mr-2"></i>Menu
      </a>
      
      <!-- Mobile Search Icon -->
      <button id="search-icon-mobile-btn" class="block w-full py-2 px-4 text-gray-700 hover:text-red-500 hover:bg-gray-50 rounded-lg font-medium transition-all duration-200 text-left">
        <i class="fas fa-search mr-2"></i>Search
      </button>
      
      <?php if ($is_logged_in): ?>
        <?php if ($user_role === 'admin'): ?>
          <a href="admin-panel.php" class="block py-2 px-4 text-purple-700 font-semibold bg-purple-50 rounded-lg">
            <i class="fas fa-shield-alt mr-2"></i>Admin Panel
          </a>
        <?php elseif ($user_role === 'owner'): ?>
          <a href="owner-dashboard.php" class="block py-2 px-4 text-blue-700 font-semibold bg-blue-50 rounded-lg">
            <i class="fas fa-store mr-2"></i>Owner Dashboard
          </a>
        <?php else: ?>
          <a href="orders.php" class="block py-2 px-4 text-gray-700 hover:text-red-500 hover:bg-gray-50 rounded-lg font-medium transition-all duration-200">
            <i class="fas fa-receipt mr-2"></i>My Orders
          </a>
          <a href="cart.php" class="block py-2 px-4 text-orange-600 font-semibold hover:bg-orange-50 rounded-lg relative transition-all duration-200">
            <i class="fas fa-shopping-cart mr-2"></i>Cart
            <?php if ($cart_count > 0): ?>
              <span class="ml-2 bg-red-500 text-white text-xs font-bold rounded-full px-2 py-1"><?php echo $cart_count; ?></span>
            <?php endif; ?>
          </a>
        <?php endif; ?>
        <div class="pt-2 border-t border-gray-200">
          <div class="px-4 py-2">
            <div class="text-sm text-gray-600 mb-2">Signed in as</div>
            <div class="font-semibold text-gray-800"><?php echo htmlspecialchars($user_name); ?></div>
          </div>
          <a href="logout.php" class="block py-2 px-4 text-red-500 font-semibold hover:bg-red-50 rounded-lg transition-all duration-200">
            <i class="fas fa-sign-out-alt mr-2"></i>Logout
          </a>
        </div>
      <?php else: ?>
        <a href="login.php" class="block py-2 px-4 text-gray-700 hover:text-red-500 hover:bg-gray-50 rounded-lg font-medium transition-all duration-200">
          <i class="fas fa-sign-in-alt mr-2"></i>Login
        </a>
        <a href="register.php" class="block py-2 px-4 bg-red-500 text-white rounded-lg text-center font-semibold hover:bg-red-600 transition-all duration-200">
          <i class="fas fa-user-plus mr-2"></i>Register
        </a>
      <?php endif; ?>
    </div>
  </div>
  
  <!-- Search Bar UI (NEW) -->
  <div id="search-bar-container" class="hidden search-bar-hidden bg-white border-t border-gray-200 shadow-lg transition-all duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
      <div class="flex items-center gap-3">
        <div class="flex-1">
          <input 
            type="text" 
            id="search-input" 
            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:border-red-500 focus:ring-2 focus:ring-red-200 transition-all duration-200 placeholder-gray-400"
            placeholder="Search for food or restaurant..."
          >
        </div>
        <button id="search-close-btn" class="p-2 text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-all duration-200">
          <i class="fas fa-times text-xl"></i>
        </button>
      </div>
      <!-- Search Results Container -->
      <div id="search-results" class="mt-4 hidden">
        <!-- Results will be populated here -->
      </div>
    </div>
  </div>
</nav>

<style>
/* Enhanced Navigation Styles */
.premium-nav {
  background: linear-gradient(135deg, #ffffff 0%, #f9fafb 100%);
  box-shadow: 0 2px 8px rgba(255, 107, 53, 0.05);
}

.premium-nav.scrolled {
  box-shadow: 0 4px 20px rgba(255, 107, 53, 0.15);
  background: rgba(255, 255, 255, 0.98);
  backdrop-filter: blur(10px);
}

.logo-link:hover .brand-text {
  animation: textShimmer 1s ease-in-out;
}

@keyframes textShimmer {
  0% {
    background-position: -1000px 0;
  }
  100% {
    background-position: 1000px 0;
  }
}

.nav-link {
  position: relative;
}

.nav-underline {
  position: absolute;
  bottom: -4px;
  left: 0;
  width: 0;
  height: 2px;
  background: linear-gradient(90deg, #ff6b35, #f97316);
  transition: width 0.3s ease;
  border-radius: 1px;
}

.nav-link:hover .nav-underline {
  width: 100%;
}

.user-avatar {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: linear-gradient(135deg, #ff6b35, #f97316);
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.3s ease;
  box-shadow: 0 2px 8px rgba(255, 107, 53, 0.3);
}

.user-avatar:hover {
  transform: scale(1.1) rotate(5deg);
  box-shadow: 0 4px 12px rgba(255, 107, 53, 0.4);
}

.dropdown-menu-user {
  hidden: hidden;
}

#mobile-menu-btn:hover {
  background: linear-gradient(135deg, rgba(255, 107, 53, 0.1), rgba(245, 158, 11, 0.1));
  transform: scale(1.05);
}

@keyframes pulse {
  0%, 100% {
    opacity: 1;
  }
  50% {
    opacity: 0.7;
  }
}

.animate-pulse {
  animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

/* NEW: Search Bar Styles */
#search-bar-container {
  overflow: hidden;
  max-height: 0;
  transition: max-height 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

#search-bar-container.search-bar-visible {
  max-height: 500px;
}

.search-bar-hidden {
  opacity: 0;
  transition: opacity 0.3s ease;
}

#search-bar-container.search-bar-visible {
  opacity: 1;
}

#search-input {
  font-size: 16px;
  box-shadow: 0 2px 8px rgba(255, 107, 53, 0.1);
}

#search-input::placeholder {
  color: #999;
}

#search-input:focus {
  box-shadow: 0 4px 16px rgba(255, 107, 53, 0.2) !important;
}

#search-close-btn {
  min-width: 44px;
  min-height: 44px;
  display: flex;
  align-items: center;
  justify-content: center;
}

#search-close-btn:hover {
  background-color: #f3f4f6 !important;
}

/* Search Results Styling */
#search-results {
  max-height: 300px;
  overflow-y: auto;
  border-top: 1px solid #e5e7eb;
  padding-top: 8px;
}

.search-result-item {
  padding: 10px 0;
  border-bottom: 1px solid #f3f4f6;
  cursor: pointer;
  transition: background-color 0.2s ease;
}

.search-result-item:hover {
  background-color: #f9fafb;
  padding-left: 8px;
}

.search-result-item:last-child {
  border-bottom: none;
}

.search-result-title {
  font-weight: 600;
  color: #1f2937;
}

.search-result-subtitle {
  font-size: 0.875rem;
  color: #6b7280;
  margin-top: 2px;
}

/* Mobile responsiveness */
@media (max-width: 768px) {
  #search-bar-container {
    position: relative;
    margin-top: -4px;
  }
  
  #search-input {
    font-size: 16px; /* Prevents zoom on iOS */
  }
}
</style>

<script>
// Enhanced Mobile menu toggle with animation
document.getElementById('mobile-menu-btn')?.addEventListener('click', function() {
  const menu = document.getElementById('mobile-menu');
  const btn = this;
  if (menu) {
    menu.classList.toggle('hidden');
    btn.classList.toggle('rotate-90');
    if (!menu.classList.contains('hidden')) {
      menu.classList.add('slide-in-top');
    }
  }
});

// ============================================
// NEW: SEARCH FUNCTIONALITY
// ============================================

// Get search elements
const searchIconBtn = document.getElementById('search-icon-btn');
const searchIconMobileBtn = document.getElementById('search-icon-mobile-btn');
const searchBarContainer = document.getElementById('search-bar-container');
const searchInput = document.getElementById('search-input');
const searchCloseBtn = document.getElementById('search-close-btn');
const mobileMenu = document.getElementById('mobile-menu');

// Toggle search bar visibility
function toggleSearchBar() {
  searchBarContainer.classList.toggle('search-bar-visible');
  
  if (searchBarContainer.classList.contains('search-bar-visible')) {
    // Show the search bar
    setTimeout(() => {
      searchInput.focus();
      // Close mobile menu if open
      if (mobileMenu && !mobileMenu.classList.contains('hidden')) {
        mobileMenu.classList.add('hidden');
        document.getElementById('mobile-menu-btn').classList.remove('rotate-90');
      }
    }, 50);
  } else {
    // Hide the search bar
    searchInput.value = '';
    document.getElementById('search-results').classList.add('hidden');
  }
}

// Close search bar
function closeSearchBar() {
  searchBarContainer.classList.remove('search-bar-visible');
  searchInput.value = '';
  document.getElementById('search-results').classList.add('hidden');
}

// Desktop search icon click
if (searchIconBtn) {
  searchIconBtn.addEventListener('click', toggleSearchBar);
}

// Mobile search icon click
if (searchIconMobileBtn) {
  searchIconMobileBtn.addEventListener('click', function() {
    toggleSearchBar();
  });
}

// Close button click
if (searchCloseBtn) {
  searchCloseBtn.addEventListener('click', closeSearchBar);
}

// ESC key closes search
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape' && searchBarContainer.classList.contains('search-bar-visible')) {
    closeSearchBar();
  }
});

// Search input focus/blur effects
if (searchInput) {
  searchInput.addEventListener('focus', function() {
    this.parentElement.parentElement.classList.add('search-focused');
  });

  searchInput.addEventListener('blur', function() {
    this.parentElement.parentElement.classList.remove('search-focused');
  });

  // Search input typing - Live AJAX search
  let searchTimeout;
  searchInput.addEventListener('input', function() {
    const query = this.value.trim();
    const resultsContainer = document.getElementById('search-results');
    
    // Clear previous timeout
    clearTimeout(searchTimeout);
    
    if (query.length < 1) {
      resultsContainer.classList.add('hidden');
      return;
    }
    
    // Show loading state
    resultsContainer.classList.remove('hidden');
    resultsContainer.innerHTML = '<div class="text-gray-500 text-sm py-4"><i class="fas fa-spinner fa-spin"></i> Searching...</div>';
    
    // Debounce search (wait 300ms after user stops typing)
    searchTimeout = setTimeout(() => {
      performSearch(query);
    }, 300);
  });
  
  // Perform actual search via API
  function performSearch(query) {
    const resultsContainer = document.getElementById('search-results');
    
    fetch('api/smart_search.php?q=' + encodeURIComponent(query))
      .then(response => {
        if (!response.ok) throw new Error('Network response was not ok');
        return response.json();
      })
      .then(data => {
        if (!data.success) {
          resultsContainer.innerHTML = '<div class="text-gray-500 text-sm py-4">No results found</div>';
          return;
        }
        
        let html = '';
        
        // Display foods
        if (data.foods && data.foods.length > 0) {
          html += '<div class="py-2 border-b border-gray-200">';
          html += '<div class="px-4 py-1 text-xs font-semibold text-gray-500 uppercase">Foods</div>';
          
          data.foods.forEach(food => {
            html += `
              <div class="search-result-item cursor-pointer px-4 py-2 hover:bg-gray-50 transition" onclick="goToFood(${food.id}, ${food.restaurant_id})">
                <div class="search-result-title text-sm font-semibold text-gray-900">${escapeHtml(food.name)}</div>
                <div class="search-result-subtitle text-xs text-gray-600">
                  ${escapeHtml(food.restaurant_name)} • ₹${food.price}
                </div>
              </div>
            `;
          });
          
          html += '</div>';
        }
        
        // Display restaurants
        if (data.restaurants && data.restaurants.length > 0) {
          html += '<div class="py-2">';
          html += '<div class="px-4 py-1 text-xs font-semibold text-gray-500 uppercase">Restaurants</div>';
          
          data.restaurants.forEach(restaurant => {
            html += `
              <div class="search-result-item cursor-pointer px-4 py-2 hover:bg-gray-50 transition" onclick="goToRestaurant(${restaurant.id})">
                <div class="search-result-title text-sm font-semibold text-gray-900">${escapeHtml(restaurant.name)}</div>
                <div class="search-result-subtitle text-xs text-gray-600">
                  ${escapeHtml(restaurant.location)} • ${escapeHtml(restaurant.cuisine_types)}
                </div>
              </div>
            `;
          });
          
          html += '</div>';
        }
        
        if (html === '') {
          html = '<div class="text-gray-500 text-sm py-4">No results found for "' + escapeHtml(query) + '"</div>';
        }
        
        resultsContainer.innerHTML = html;
        resultsContainer.classList.remove('hidden');
      })
      .catch(error => {
        console.error('Search error:', error);
        resultsContainer.innerHTML = '<div class="text-red-500 text-sm py-4">Search failed. Please try again.</div>';
      });
  }
  
  // Navigation functions for search results
  window.goToFood = function(foodId, restaurantId) {
    // Close search bar
    closeSearchBar();
    // Navigate to restaurant menu page with scroll to food
    window.location.href = 'restaurants.php?id=' + restaurantId + '#food-' + foodId;
  };
  
  window.goToRestaurant = function(restaurantId) {
    // Close search bar
    closeSearchBar();
    // Navigate to restaurant details page
    window.location.href = 'restaurants.php?id=' + restaurantId;
  };
}

// Helper function to escape HTML
function escapeHtml(text) {
  const div = document.createElement('div');
  div.textContent = text;
  return div.innerHTML;
}

// Enhanced cart count update with animation
async function updateCartCountGlobal() {
  try {
    const response = await fetch('cart.php?action=view', {
      method: 'GET',
      headers: {
        'Accept': 'application/json'
      }
    });
    const data = await response.json();
    if (data.success && data.cart) {
      const count = data.cart.reduce((sum, item) => sum + (item.quantity || 1), 0);
      const cartBadge = document.getElementById('cart-count-header');
      if (cartBadge) {
        if (count > 0) {
          cartBadge.textContent = count;
          cartBadge.style.display = 'flex';
          cartBadge.classList.add('food-pop');
        } else {
          cartBadge.style.display = 'none';
        }
      }
    }
  } catch (err) {
    console.error('Cart update error:', err);
  }
}

// Enhanced page initialization
document.addEventListener('DOMContentLoaded', function() {
  updateCartCountGlobal();
  
  // Enhanced navbar scroll effect
  const nav = document.getElementById('main-nav');
  if (nav) {
    window.addEventListener('scroll', function() {
      if (window.scrollY > 50) {
        nav.classList.add('scrolled');
      } else {
        nav.classList.remove('scrolled');
      }
    });
  }
});

// Cart update listener
document.addEventListener('cartUpdated', function(e) {
  updateCartCountGlobal();
});
</script>
