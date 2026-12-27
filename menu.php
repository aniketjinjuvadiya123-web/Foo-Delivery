<?php
session_start();
require_once __DIR__ . '/db.php';

$restaurant_id = isset($_GET['restaurant_id']) ? intval($_GET['restaurant_id']) : null;
$restaurant_info = null;

if ($restaurant_id) {
    $stmt = $pdo->prepare('SELECT id, name, location, description, image FROM restaurants WHERE id = ?');
    $stmt->execute([$restaurant_id]);
    $restaurant_info = $stmt->fetch(PDO::FETCH_ASSOC);
}

$food_items = [];
try {
    if ($restaurant_id) {
        $stmt = $pdo->prepare('
            SELECT f.id, f.restaurant_id, f.name, f.price, f.image, f.status
            FROM food_items f
            WHERE f.restaurant_id = ? AND (f.status = "active" OR f.status IS NULL)
            ORDER BY f.name ASC
        ');
        $stmt->execute([$restaurant_id]);
    } else {
        $stmt = $pdo->query('
            SELECT f.id, f.restaurant_id, f.name, f.price, f.image, f.status, 
                   r.name AS restaurant_name
            FROM food_items f
            JOIN restaurants r ON f.restaurant_id = r.id
            WHERE f.status = "active" OR f.status IS NULL
            ORDER BY r.name, f.name
        ');
    }
    $food_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $food_items = [];
}

?>
<!DOCTYPE html>
<html>
<head>
  <title>Menu - Food Delivery</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="animations.css">
  <link rel="stylesheet" href="components.css">
  <style>
    .food-card {
      transition: transform 0.2s, box-shadow 0.2s;
    }
    .food-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    }
    .img-placeholder {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      width: 100%;
      height: 200px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      border-radius: 0.75rem;
      margin-bottom: 1rem;
    }
  </style>
</head>
<body class="bg-gray-50 p-6">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/notifications.php'; ?>
<?php include __DIR__ . '/includes/modals.php'; ?>
<?php include __DIR__ . '/includes/cart_sidebar.php'; ?>
<?php include __DIR__ . '/includes/search_modal.php'; ?>
<?php include __DIR__ . '/includes/login_modal.php'; ?>

<div class="max-w-6xl mx-auto">
  <!-- Restaurant Info Header (if viewing specific restaurant) -->
  <?php if ($restaurant_info): ?>
    <div class="bg-gradient-to-r from-red-500 to-orange-500 text-white p-6 rounded-xl mb-6 shadow-lg flex flex-col md:flex-row md:items-center gap-6">
      <?php if (!empty($restaurant_info['image'])): ?>
        <img src="<?php echo htmlspecialchars($restaurant_info['image']); ?>" alt="<?php echo htmlspecialchars($restaurant_info['name']); ?>" class="w-24 h-24 rounded-lg object-cover bg-white shadow-md border-2 border-white">
      <?php else: ?>
        <div class="w-24 h-24 rounded-lg bg-white bg-opacity-20 flex items-center justify-center text-4xl shadow-md border-2 border-white border-opacity-35 text-white">🏪</div>
      <?php endif; ?>
      <div class="flex-1 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
          <h1 class="text-3xl font-bold mb-2"><?php echo htmlspecialchars($restaurant_info['name']); ?></h1>
          <p class="text-gray-100 mb-1">📍 <?php echo htmlspecialchars($restaurant_info['location'] ?? 'Location not specified'); ?></p>
          <?php if (!empty($restaurant_info['description'])): ?>
            <p class="text-gray-200 text-sm"><?php echo htmlspecialchars(substr($restaurant_info['description'], 0, 150)); ?><?php echo strlen($restaurant_info['description']) > 150 ? '...' : ''; ?></p>
          <?php endif; ?>
        </div>
        <a href="restaurants.php" class="mt-4 md:mt-0 bg-white text-red-500 px-4 py-2 rounded-lg hover:bg-gray-100 font-semibold transition self-start md:self-center">
          ← Back to Restaurants
        </a>
      </div>
    </div>
  <?php else: ?>
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-3xl font-bold">All Menu Items 🍔</h1>
      <a href="restaurants.php" class="text-blue-600 hover:text-blue-700 font-semibold">Browse Restaurants</a>
    </div>
  <?php endif; ?>
  
  <div class="flex justify-end mb-6">
    <a href="cart.php" class="relative bg-white p-2 rounded-full shadow flex items-center justify-center w-12 h-12 hover:shadow-lg">
      <span class="text-2xl">🛒</span>
      <span id="cart-count" class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center text-xs font-bold">0</span>
    </a>
  </div>

  <?php if (empty($food_items)): ?>
    <div class="bg-white p-8 rounded-lg shadow text-center">
      <p class="text-gray-600 text-lg mb-4">No menu items available</p>
      <a href="restaurants.php" class="bg-red-500 text-white px-6 py-3 rounded hover:bg-red-600 inline-block">
        View Restaurants
      </a>
    </div>
  <?php else: ?>
    <div class="grid md:grid-cols-3 lg:grid-cols-4 gap-6">
      <?php foreach ($food_items as $i => $item): ?>
        <div class="food-card bg-white p-4 rounded-xl shadow food-pop hover:shadow-xl transition" 
             data-product data-food-id="<?php echo htmlspecialchars($item['id']); ?>"
             style="animation-delay: <?php echo ($i % 12) * 0.05; ?>s;">
          <?php if (!empty($item['image'])): ?>
            <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="rounded mb-3 w-full h-48 object-cover hover-tilt">
          <?php else: ?>
            <img src="assets/images/food-placeholder.jpg" alt="<?php echo htmlspecialchars($item['name']); ?>" class="rounded mb-3 w-full h-48 object-cover opacity-80 hover-tilt">
          <?php endif; ?>
          
          <h3 class="font-semibold text-lg mb-1"><?php echo htmlspecialchars($item['name']); ?></h3>
          <?php if (!$restaurant_id && !empty($item['restaurant_name'])): ?>
            <p class="text-gray-500 text-xs mb-2"><?php echo htmlspecialchars($item['restaurant_name']); ?></p>
          <?php endif; ?>
          <p class="text-red-500 font-bold text-xl mb-3">₹<?php echo number_format($item['price'], 2); ?></p>
          
          <button data-add-cart data-food-id="<?php echo htmlspecialchars($item['id']); ?>" 
                  class="w-full bg-red-500 text-white px-4 py-2 rounded hover:bg-red-600 transition hover:scale-105 transform duration-200">
            Add to Cart
          </button>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <a href="cart.php" class="fixed bottom-6 right-6 bg-green-500 text-white px-6 py-3 rounded-full shadow hover:bg-green-600 text-lg font-semibold">
    View Cart 🛒
  </a>
</div>

<script>
  // Add to Cart functionality
  document.querySelectorAll('[data-add-cart]').forEach(button => {
    button.addEventListener('click', function(e) {
      e.preventDefault();
      const foodId = parseInt(this.dataset.foodId);
      if (!foodId) {
        alert('Invalid item selected');
        return;
      }
      
      const btn = this;
      btn.disabled = true;
      btn.textContent = 'Adding...';
      
      fetch('add_to_cart.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: JSON.stringify({ food_id: foodId, quantity: 1 })
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          alert('✓ Item added to cart!');
          btn.textContent = 'Add to Cart';
          btn.disabled = false;
          // Update cart count
          fetch('cart.php?action=view')
            .then(r => r.json())
            .then(d => {
              if (d.success && d.cart) {
                const count = d.cart.reduce((sum, item) => sum + (item.quantity || 1), 0);
                const badge = document.getElementById('cart-count');
                if (badge) badge.textContent = count;
              }
            });
        } else {
          alert('Error: ' + (data.error || 'Failed to add to cart'));
          btn.textContent = 'Add to Cart';
          btn.disabled = false;
        }
      })
      .catch(err => {
        console.error('Error:', err);
        alert('Network error. Please try again.');
        btn.textContent = 'Add to Cart';
        btn.disabled = false;
      });
    });
  });
  
  // Load initial cart count on page load
  window.addEventListener('DOMContentLoaded', function() {
    fetch('cart.php?action=view')
      .then(r => r.json())
      .then(d => {
        if (d.success && d.cart) {
          const count = d.cart.reduce((sum, item) => sum + (item.quantity || 1), 0);
          const badge = document.getElementById('cart-count');
          if (badge) badge.textContent = count;
        }
      });
  });
</script>

</body>
</html>