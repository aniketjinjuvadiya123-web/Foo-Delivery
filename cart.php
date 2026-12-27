<?php
/**
 * Shopping Cart Management
 * Database-based cart with add, remove, update quantity functions
 * 
 * API Endpoints:
 * - POST /cart.php {action: 'add', food_id, quantity}
 * - POST /cart.php {action: 'remove', food_id}
 * - POST /cart.php {action: 'update', food_id, quantity}
 * - POST /cart.php {action: 'clear'}
 * - GET /cart.php?action=view - view cart (JSON)
 */

// Suppress error display (errors logged instead)
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);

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
// API - Cart operations (JSON)
// ============================================================================
if (($_SERVER['REQUEST_METHOD'] === 'POST' || !empty($_GET['action'])) &&
  (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false ||
   stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false)) {

  // SET JSON HEADER ONLY FOR API REQUESTS - NOT AT TOP
  header('Content-Type: application/json; charset=utf-8');

  $action = $input['action'] ?? ($_GET['action'] ?? null);

    if (!$action) {
        apiError('action parameter required', 'MISSING_PARAM', 400);
    }
    
    // VIEW CART - Allow for unauthenticated users (show empty cart)
    if ($action === 'view') {
        // If user is not logged in, return empty cart
        if (!isset($_SESSION['user_id']) || empty($_SESSION['logged_in'])) {
            apiSuccess([
                'cart' => [],
                'total' => 0,
                'item_count' => 0
            ], 200, 'Cart retrieved');
        }
        
        try {
            $user_id = getUserId();
            
            // Get or create cart
            $stmt = $pdo->prepare('SELECT id FROM cart WHERE user_id = ?');
            $stmt->execute([$user_id]);
            $cart = $stmt->fetch();
            
            if (!$cart) {
                apiSuccess([
                    'cart' => [],
                    'total' => 0,
                    'item_count' => 0
                ], 200, 'Cart retrieved');
            }
            
            $cart_id = (int)$cart['id'];
            
            // Fetch cart items with food details
            $stmt = $pdo->prepare("
                SELECT ci.id, ci.food_item_id, ci.quantity,
                       fi.name, fi.price, fi.restaurant_id, fi.image,
                       r.name AS restaurant_name
                FROM cart_items ci
                JOIN food_items fi ON ci.food_item_id = fi.id
                JOIN restaurants r ON fi.restaurant_id = r.id
                WHERE ci.cart_id = ?
                ORDER BY ci.created_at DESC
            ");
            $stmt->execute([$cart_id]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $cartItems = [];
            $total = 0;
            
            foreach ($items as $item) {
                $subtotal = (float)$item['price'] * (int)$item['quantity'];
                $total += $subtotal;
                $cartItems[] = [
                    'id' => (int)$item['id'],
                    'food_id' => (int)$item['food_item_id'],
                    'name' => $item['name'],
                    'price' => (float)$item['price'],
                    'image' => $item['image'],
                    'quantity' => (int)$item['quantity'],
                    'subtotal' => $subtotal,
                    'restaurant_id' => (int)$item['restaurant_id'],
                    'restaurant_name' => $item['restaurant_name']
                ];
            }
            
            apiSuccess([
                'cart' => $cartItems,
                'total' => $total,
                'item_count' => count($cartItems)
            ], 200, 'Cart retrieved');
            
        } catch (Exception $e) {
            logError('Cart view error: ' . $e->getMessage());
            apiError('Failed to fetch cart', 'CART_ERROR', 500);
        }
    }
    
    // All other cart actions require login
    requireLogin();
    
    $user_id = getUserId();
    
    // ADD TO CART (redirects to add_to_cart.php logic)
    if ($action === 'add') {
        try {
            $food_id = sanitize_int($input['food_id'] ?? null);
            $quantity = sanitize_int($input['quantity'] ?? 1);
            
            if (!$food_id || $quantity <= 0) {
                apiError('Invalid food_id or quantity', 'INVALID_PARAM', 400);
            }
            
            // Get or create cart
            $stmt = $pdo->prepare('SELECT id FROM cart WHERE user_id = ?');
            $stmt->execute([$user_id]);
            $cart = $stmt->fetch();
            
            if (!$cart) {
                $stmt = $pdo->prepare('INSERT INTO cart (user_id) VALUES (?)');
                $stmt->execute([$user_id]);
                $cart_id = (int)$pdo->lastInsertId();
            } else {
                $cart_id = (int)$cart['id'];
            }
            
            // Check if item exists
            $stmt = $pdo->prepare('SELECT id, name, price FROM food_items WHERE id = ? AND status = "active"');
            $stmt->execute([$food_id]);
            $food = $stmt->fetch();
            
            if (!$food) {
                apiError('Food item not found', 'NOT_FOUND', 404);
            }
            
            // Check if already in cart
            $stmt = $pdo->prepare('SELECT id, quantity FROM cart_items WHERE cart_id = ? AND food_item_id = ?');
            $stmt->execute([$cart_id, $food_id]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                $new_qty = (int)$existing['quantity'] + $quantity;
                if ($new_qty > 100) $new_qty = 100;
                $stmt = $pdo->prepare('UPDATE cart_items SET quantity = ?, updated_at = NOW() WHERE id = ?');
                $stmt->execute([$new_qty, $existing['id']]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO cart_items (cart_id, food_item_id, quantity) VALUES (?, ?, ?)');
                $stmt->execute([$cart_id, $food_id, $quantity]);
            }
            
            // Update cart timestamp
            $stmt = $pdo->prepare('UPDATE cart SET updated_at = NOW() WHERE id = ?');
            $stmt->execute([$cart_id]);
            
            // Get cart count
            $stmt = $pdo->prepare('SELECT SUM(quantity) as total FROM cart_items WHERE cart_id = ?');
            $stmt->execute([$cart_id]);
            $cart_count = (int)($stmt->fetch()['total'] ?? 0);
            
            apiSuccess([
                'success' => true,
                'message' => $food['name'] . ' added to cart',
                'cart_count' => $cart_count
            ], 201, 'Item added to cart');
            
        } catch (Exception $e) {
            logError('Add to cart error: ' . $e->getMessage());
            apiError('Failed to add item', 'CART_ERROR', 500);
        }
    }
    
    // REMOVE FROM CART
    if ($action === 'remove') {
        try {
            $food_id = sanitize_int($input['food_id'] ?? null);
            
            if (!$food_id) {
                apiError('food_id is required', 'MISSING_PARAM', 400);
            }
            
            // Get cart
            $stmt = $pdo->prepare('SELECT id FROM cart WHERE user_id = ?');
            $stmt->execute([$user_id]);
            $cart = $stmt->fetch();
            
            if (!$cart) {
                apiError('Cart not found', 'NOT_FOUND', 404);
            }
            
            $cart_id = (int)$cart['id'];
            
            // Remove item
            $stmt = $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ? AND food_item_id = ?');
            $stmt->execute([$cart_id, $food_id]);
            
            // Update cart timestamp
            $stmt = $pdo->prepare('UPDATE cart SET updated_at = NOW() WHERE id = ?');
            $stmt->execute([$cart_id]);
            
            // Get cart count
            $stmt = $pdo->prepare('SELECT SUM(quantity) as total FROM cart_items WHERE cart_id = ?');
            $stmt->execute([$cart_id]);
            $cart_count = (int)($stmt->fetch()['total'] ?? 0);
            
            apiSuccess([
                'success' => true,
                'cart_count' => $cart_count
            ], 200, 'Item removed from cart');
            
        } catch (Exception $e) {
            logError('Remove from cart error: ' . $e->getMessage());
            apiError('Failed to remove item', 'CART_ERROR', 500);
        }
    }
    
    // UPDATE QUANTITY
    if ($action === 'update') {
        try {
            $food_id = sanitize_int($input['food_id'] ?? null);
            $quantity = sanitize_int($input['quantity'] ?? 1);
            
            if (!$food_id || $quantity <= 0) {
                apiError('Invalid food_id or quantity', 'INVALID_PARAM', 400);
            }
            
            if ($quantity > 100) {
                apiError('Quantity cannot exceed 100', 'INVALID_PARAM', 400);
            }
            
            // Get cart
            $stmt = $pdo->prepare('SELECT id FROM cart WHERE user_id = ?');
            $stmt->execute([$user_id]);
            $cart = $stmt->fetch();
            
            if (!$cart) {
                apiError('Cart not found', 'NOT_FOUND', 404);
            }
            
            $cart_id = (int)$cart['id'];
            
            // Update quantity
            $stmt = $pdo->prepare('UPDATE cart_items SET quantity = ?, updated_at = NOW() WHERE cart_id = ? AND food_item_id = ?');
            $stmt->execute([$quantity, $cart_id, $food_id]);
            
            if ($stmt->rowCount() === 0) {
                apiError('Item not in cart', 'NOT_FOUND', 404);
            }
            
            // Update cart timestamp
            $stmt = $pdo->prepare('UPDATE cart SET updated_at = NOW() WHERE id = ?');
            $stmt->execute([$cart_id]);
            
            apiSuccess([
                'success' => true,
                'quantity' => $quantity
            ], 200, 'Cart updated');
            
        } catch (Exception $e) {
            logError('Update cart error: ' . $e->getMessage());
            apiError('Failed to update cart', 'CART_ERROR', 500);
        }
    }
    
    // CLEAR CART
    if ($action === 'clear') {
        try {
            // Get cart
            $stmt = $pdo->prepare('SELECT id FROM cart WHERE user_id = ?');
            $stmt->execute([$user_id]);
            $cart = $stmt->fetch();
            
            if ($cart) {
                $cart_id = (int)$cart['id'];
                // Delete all items
                $stmt = $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ?');
                $stmt->execute([$cart_id]);
                
                // Update cart timestamp
                $stmt = $pdo->prepare('UPDATE cart SET updated_at = NOW() WHERE id = ?');
                $stmt->execute([$cart_id]);
            }
            
            apiSuccess(['success' => true], 200, 'Cart cleared');
            
        } catch (Exception $e) {
            logError('Clear cart error: ' . $e->getMessage());
            apiError('Failed to clear cart', 'CART_ERROR', 500);
        }
    }
    
    // Unknown action
    apiError('Unknown action', 'INVALID_ACTION', 400);
}

// ============================================================================
// HTML Display - Shopping Cart Page
// ============================================================================

$is_logged_in = isset($_SESSION['user_id']);
$user_id = (int)($_SESSION['user_id'] ?? 0);
$user_name = $_SESSION['name'] ?? 'Guest';
$cart_details = [];
$cart_total = 0;

// Get cart from database
if ($is_logged_in) {
    try {
        $stmt = $pdo->prepare('SELECT id FROM cart WHERE user_id = ?');
        $stmt->execute([$user_id]);
        $cart = $stmt->fetch();
        
        if ($cart) {
            $cart_id = (int)$cart['id'];
            
            $stmt = $pdo->prepare("
                SELECT ci.id, ci.food_item_id, ci.quantity,
                       fi.name, fi.price, fi.restaurant_id, fi.image,
                       r.name AS restaurant_name
                FROM cart_items ci
                JOIN food_items fi ON ci.food_item_id = fi.id
                JOIN restaurants r ON fi.restaurant_id = r.id
                WHERE ci.cart_id = ?
                ORDER BY ci.created_at DESC
            ");
            $stmt->execute([$cart_id]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($items as $item) {
                $subtotal = (float)$item['price'] * (int)$item['quantity'];
                $cart_total += $subtotal;
                $cart_details[] = [
                    'id' => (int)$item['id'],
                    'food_id' => (int)$item['food_item_id'],
                    'name' => $item['name'],
                    'price' => (float)$item['price'],
                    'image' => $item['image'],
                    'quantity' => (int)$item['quantity'],
                    'subtotal' => $subtotal,
                    'restaurant' => $item['restaurant_name'],
                    'restaurant_id' => (int)$item['restaurant_id']
                ];
            }
        }
    } catch (Exception $e) {
        error_log('Cart details fetch error: ' . $e->getMessage());
    }
}

?>
<!DOCTYPE html>
<html>
<head>
  <title>Shopping Cart - Food Delivery</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="animations.css">
  <link rel="stylesheet" href="components.css">
  <style>
    .cart-item {
      display: grid;
      grid-template-columns: 2fr 1fr 1fr 1fr 1fr;
      align-items: center;
      gap: 1rem;
      padding: 1rem;
      border-bottom: 1px solid #e5e7eb;
    }
    .cart-item:hover {
      background: #f9fafb;
    }
    .qty-btn {
      background: #f3f4f6;
      border: 1px solid #d1d5db;
      padding: 0.25rem 0.5rem;
      border-radius: 0.25rem;
      cursor: pointer;
      font-weight: 600;
    }
    .qty-btn:hover {
      background: #e5e7eb;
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


<div class="max-w-7xl mx-auto py-12 px-6">
  <div class="mb-8">
    <h1 class="text-4xl font-bold mb-2">🛒 Shopping Cart</h1>
    <p class="text-gray-600 mb-8">Review and manage your orders</p>
  </div>

  <?php if (!$is_logged_in): ?>
    <div class="bg-blue-50 border border-blue-200 p-6 rounded-lg text-center">
      <p class="text-gray-700 mb-4">Please login to view your cart</p>
      <a href="login.php" class="inline-block bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
        Login Now
      </a>
    </div>
  <?php elseif (empty($cart_details)): ?>
    <div class="bg-gray-100 p-12 rounded-lg text-center">
      <div class="text-6xl mb-4">🛒</div>
      <p class="text-gray-600 text-lg mb-4">Your cart is empty</p>
      <p class="text-gray-500 mb-6">Add some delicious food to get started!</p>
      <a href="restaurants.php" class="inline-block bg-red-500 text-white px-6 py-3 rounded-lg hover:bg-red-600 font-semibold">
        Continue Shopping
      </a>
    </div>
  <?php else: ?>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
      <!-- Cart Items -->
      <div class="lg:col-span-2">
        <div class="bg-white rounded-lg shadow-lg">
          <!-- Header -->
          <div class="cart-item font-bold bg-gray-100 border-b-2">
            <div>Item</div>
            <div class="text-right">Price</div>
            <div class="text-center">Qty</div>
            <div class="text-right">Subtotal</div>
            <div class="text-center">Action</div>
          </div>

          <!-- Items -->
          <?php foreach ($cart_details as $item): ?>
            <div class="cart-item">
              <div class="flex items-center gap-3">
                <?php if (!empty($item['image'])): ?>
                  <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="w-12 h-12 rounded object-cover shadow-sm">
                <?php else: ?>
                  <div class="w-12 h-12 bg-gray-100 flex items-center justify-center rounded text-lg border">🍽️</div>
                <?php endif; ?>
                <div>
                  <div class="font-semibold text-gray-900"><?php echo htmlspecialchars($item['name']); ?></div>
                  <div class="text-sm text-gray-600"><?php echo htmlspecialchars($item['restaurant']); ?></div>
                </div>
              </div>
              <div class="text-right font-semibold">₹<?php echo number_format($item['price'], 2); ?></div>
              <div class="text-center flex items-center justify-center gap-2">
                <button class="qty-btn" onclick="updateQty(<?php echo $item['food_id']; ?>, <?php echo $item['quantity'] - 1; ?>)">−</button>
                <span class="w-8 text-center"><?php echo $item['quantity']; ?></span>
                <button class="qty-btn" onclick="updateQty(<?php echo $item['food_id']; ?>, <?php echo $item['quantity'] + 1; ?>)">+</button>
              </div>
              <div class="text-right font-semibold">₹<?php echo number_format($item['subtotal'], 2); ?></div>
              <div class="text-center">
                <button onclick="removeItem(<?php echo $item['food_id']; ?>)" class="text-red-600 hover:text-red-700 font-semibold text-sm">
                  Remove
                </button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Summary & Checkout -->
      <div class="lg:col-span-1">
        <div class="bg-white rounded-lg shadow-lg p-6 sticky top-20">
          <h2 class="text-2xl font-bold mb-6">Order Summary</h2>
          
          <div class="space-y-4 mb-6 pb-6 border-b">
            <div class="flex justify-between text-gray-600">
              <span>Subtotal</span>
              <span>₹<?php echo number_format($cart_total, 2); ?></span>
            </div>
            <div class="flex justify-between text-gray-600">
              <span>Delivery Charges</span>
              <span>₹50</span>
            </div>
            <div class="flex justify-between text-gray-600">
              <span>Taxes & Fees</span>
              <span>₹<?php echo number_format(($cart_total + 50) * 0.05, 2); ?></span>
            </div>
          </div>

          <div class="flex justify-between text-2xl font-bold mb-6">
            <span>Total</span>
            <span class="text-red-500">₹<?php echo number_format($cart_total + 50 + (($cart_total + 50) * 0.05), 2); ?></span>
          </div>

          <a href="checkout.php" class="block w-full bg-red-500 text-white py-3 rounded-lg hover:bg-red-600 font-bold text-center mb-3">
            Proceed to Checkout
          </a>
          <a href="restaurants.php" class="block w-full border-2 border-gray-300 text-gray-700 py-3 rounded-lg hover:bg-gray-50 font-bold text-center">
            Continue Shopping
          </a>

          <button onclick="clearCart()" class="w-full mt-4 text-red-600 hover:text-red-700 font-semibold text-sm py-2">
            Clear Cart
          </button>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
  function updateQty(foodId, newQty) {
    if (newQty <= 0) {
      if (confirm('Remove this item from cart?')) {
        removeItem(foodId);
      }
      return;
    }
    
    if (newQty > 100) {
      alert('Cannot add more than 100 items');
      return;
    }

    fetch('cart.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      body: JSON.stringify({
        action: 'update',
        food_id: foodId,
        quantity: newQty
      })
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        location.reload();
      } else {
        alert('Error: ' + (data.error || 'Failed to update'));
      }
    })
    .catch(err => {
      console.error('Error:', err);
      alert('Error updating cart');
    });
  }

  function removeItem(foodId) {
    if (!confirm('Remove this item from cart?')) return;

    fetch('cart.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      body: JSON.stringify({
        action: 'remove',
        food_id: foodId
      })
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        location.reload();
      } else {
        alert('Error: ' + (data.error || 'Failed to remove'));
      }
    })
    .catch(err => {
      console.error('Error:', err);
      alert('Error removing item');
    });
  }

  function clearCart() {
    if (!confirm('Are you sure you want to clear your entire cart?')) return;

    fetch('cart.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      body: JSON.stringify({
        action: 'clear'
      })
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        location.reload();
      }
    })
    .catch(err => console.error('Error:', err));
  }
</script>

</body>
</html>
