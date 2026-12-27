<?php
/**
 * Food Items Display & API
 * List food items from restaurants with cart functionality
 * 
 * API Endpoints:
 * - GET /food.php - list all food items (optional ?restaurant_id=X filter)
 * - GET /food.php?restaurant_id=X - list items from specific restaurant
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/middleware/auth.php';
require_once __DIR__ . '/helpers/response.php';
require_once __DIR__ . '/helpers/validation.php';
require_once __DIR__ . '/helpers/errors.php';

$pdo = getPDO();
$input = json_decode(file_get_contents('php://input'), true) ?? [];

// ============================================================================
// API - List food items
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && 
    (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false)) {
    try {
        $restaurant_id = sanitize_int($_GET['restaurant_id'] ?? null);
        
        if ($restaurant_id) {
            // Verify restaurant exists
            $stmt = $pdo->prepare('SELECT id FROM restaurants WHERE id = ?');
            $stmt->execute([$restaurant_id]);
            if (!$stmt->fetch()) {
                apiError('Restaurant not found', 'RESTAURANT_NOT_FOUND', 404);
            }
            
            // Get items from specific restaurant
            $stmt = $pdo->prepare('
                SELECT id, restaurant_id, name, description, price, image, created_at
                FROM food_items
                WHERE restaurant_id = ?
                ORDER BY name ASC
            ');
            $stmt->execute([$restaurant_id]);
        } else {
            // Get all food items
            $stmt = $pdo->query('
                SELECT id, restaurant_id, name, description, price, image, created_at
                FROM food_items
                ORDER BY restaurant_id, name ASC
            ');
        }
        
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        apiSuccess([
            'items' => $items,
            'total' => count($items)
        ], 200, 'Food items retrieved');
        
    } catch (Exception $e) {
        logError('GET /food.php error: ' . $e->getMessage());
        apiError('Failed to fetch food items', 'ITEMS_FETCH_ERROR', 500);
    }
}

// ============================================================================
// HTML Display - Food Menu Page
// ============================================================================

$is_logged_in = isset($_SESSION['user_id']);
$user_name = $_SESSION['name'] ?? 'Guest';
$cart_count = 0;

// Fetch all restaurants
$restaurants = [];
try {
    $stmt = $pdo->query('SELECT id, name, location, rating FROM restaurants ORDER BY rating DESC, name ASC');
    $restaurants = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log('Restaurants fetch error: ' . $e->getMessage());
}

// Fetch food items
$food_items = [];
try {
    $stmt = $pdo->query('
        SELECT f.id, f.restaurant_id, f.name, f.description, f.price, f.image,
               r.name AS restaurant_name, r.rating
        FROM food_items f
        JOIN restaurants r ON f.restaurant_id = r.id
        ORDER BY r.name, f.name
    ');
    $food_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log('Food items fetch error: ' . $e->getMessage());
}

// Count cart items if logged in
if ($is_logged_in && isset($_SESSION['cart'])) {
    $cart_count = count($_SESSION['cart']);
}

?>
<!DOCTYPE html>
<html>
<head>
  <title>Food Menu - Food Delivery</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="style.css">
  <style>
    .food-card {
      background: white;
      border-radius: 0.75rem;
      overflow: hidden;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
      transition: all 0.3s ease;
      display: flex;
      flex-direction: column;
    }
    .food-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15);
    }
    .food-image {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      height: 150px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 3rem;
    }
    .food-content {
      padding: 1rem;
      flex-grow: 1;
      display: flex;
      flex-direction: column;
    }
    .food-title {
      font-weight: 600;
      font-size: 1rem;
      margin-bottom: 0.25rem;
      color: #1f2937;
    }
    .food-restaurant {
      font-size: 0.875rem;
      color: #6b7280;
      margin-bottom: 0.5rem;
    }
    .food-description {
      font-size: 0.875rem;
      color: #6b7280;
      margin-bottom: 1rem;
      flex-grow: 1;
    }
    .food-footer {
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .food-price {
      font-weight: bold;
      color: #ef4444;
      font-size: 1.125rem;
    }
    .add-btn {
      background: #ef4444;
      color: white;
      padding: 0.5rem 1rem;
      border-radius: 0.375rem;
      border: none;
      cursor: pointer;
      font-weight: 600;
      transition: all 0.3s;
    }
    .add-btn:hover {
      background: #dc2626;
    }
    .restaurant-section {
      margin-bottom: 3rem;
    }
    .restaurant-header {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 2rem 1.5rem;
      margin-bottom: 2rem;
      border-radius: 0.5rem;
    }
    .restaurant-title {
      font-size: 1.5rem;
      font-weight: bold;
      margin-bottom: 0.5rem;
    }
    .restaurant-info {
      display: flex;
      gap: 1rem;
      font-size: 0.875rem;
    }
    .rating-badge {
      background: #fbbf24;
      color: #78350f;
      padding: 0.25rem 0.75rem;
      border-radius: 999px;
      font-weight: 600;
    }
  </style>
</head>
<body class="bg-gray-50">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/notifications.php'; ?>
<?php include __DIR__ . '/includes/modals.php'; ?>
<?php include __DIR__ . '/includes/cart_sidebar.php'; ?>
<?php include __DIR__ . '/includes/search_modal.php'; ?>
<?php include __DIR__ . '/includes/login_modal.php'; ?>

<!-- Hero Section -->
<div class="bg-gradient-to-r from-red-500 to-orange-500 text-white py-12 relative overflow-hidden">
  <img src="assets/images/hero-food.jpg" alt="Delicious food from restaurants" class="absolute inset-0 w-full h-full object-cover opacity-20" loading="lazy" />
  <div class="max-w-7xl mx-auto px-6 text-center relative z-10">
    <h1 class="text-4xl font-bold mb-2">Hungry? Order Food Now!</h1>
    <p class="text-lg text-red-100">Discover delicious meals from your favorite restaurants</p>
  </div>
</div>

<!-- Main Content -->
<div class="max-w-7xl mx-auto px-6 py-12">
  <?php if (empty($food_items)): ?>
    <div class="bg-gray-100 p-12 rounded-lg text-center">
      <p class="text-gray-600 text-lg mb-4">No food items available yet</p>
      <a href="restaurants.php" class="inline-block bg-red-500 text-white px-6 py-3 rounded-lg hover:bg-red-600 font-semibold">
        Browse Restaurants
      </a>
    </div>
  <?php else: ?>
    <!-- Group items by restaurant -->
    <?php 
      $groupedByRestaurant = [];
      foreach ($food_items as $item) {
        $rid = $item['restaurant_id'];
        if (!isset($groupedByRestaurant[$rid])) {
          $groupedByRestaurant[$rid] = [
            'name' => $item['restaurant_name'],
            'rating' => $item['rating'],
            'items' => []
          ];
        }
        $groupedByRestaurant[$rid]['items'][] = $item;
      }
    ?>

    <?php foreach ($groupedByRestaurant as $rid => $restaurant): ?>
      <div class="restaurant-section">
        <!-- Restaurant Header -->
        <div class="restaurant-header">
          <div class="restaurant-title"><?php echo htmlspecialchars($restaurant['name']); ?></div>
          <div class="restaurant-info">
            <span class="rating-badge">⭐ <?php echo number_format($restaurant['rating'], 1); ?></span>
            <span><?php echo count($restaurant['items']); ?> items available</span>
          </div>
        </div>

        <!-- Food Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
          <?php foreach ($restaurant['items'] as $food): ?>
            <div class="food-card">
              <div class="food-image">
                <?php if (!empty($food['image'])): ?>
                  <img src="<?php echo htmlspecialchars($food['image']); ?>" alt="<?php echo htmlspecialchars($food['name']); ?>" class="w-full h-full object-cover" loading="lazy" />
                <?php else: ?>
                  <img src="assets/images/food-placeholder.jpg" alt="<?php echo htmlspecialchars($food['name']); ?>" class="w-full h-full object-cover opacity-80" loading="lazy" />
                <?php endif; ?>
              </div>
              <div class="food-content">
                <div class="food-title"><?php echo htmlspecialchars($food['name']); ?></div>
                <div class="food-restaurant text-xs">
                  <?php echo htmlspecialchars(substr($restaurant['name'], 0, 20)); ?>
                </div>
                <?php if (!empty($food['description'])): ?>
                  <div class="food-description">
                    <?php echo htmlspecialchars(substr($food['description'], 0, 50)); ?>...
                  </div>
                <?php endif; ?>
                <div class="food-footer">
                  <span class="food-price">₹<?php echo number_format($food['price'], 2); ?></span>
                  <button class="add-btn" onclick="addToCart(<?php echo $food['id']; ?>, '<?php echo htmlspecialchars($food['name']); ?>')">
                    + Add
                  </button>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
  function addToCart(foodId, foodName) {
    <?php if (!$is_logged_in): ?>
      alert('Please login to add items to cart');
      window.location.href = 'login.php';
      return;
    <?php endif; ?>

    // Send to add_to_cart API
    fetch('add_to_cart.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      body: JSON.stringify({
        food_id: foodId,
        quantity: 1
      })
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        alert('✓ ' + foodName + ' added to cart!');
        // Optionally update cart count in UI
        if (typeof updateCartCount === 'function') {
          updateCartCount();
        }
      } else {
        alert('Error: ' + (data.error || 'Failed to add to cart'));
      }
    })
    .catch(err => {
      console.error('Error:', err);
      alert('Error adding to cart');
    });
  }
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
