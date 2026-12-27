<?php
/**
 * Orders API & Display
 * Handle order creation, listing, and management
 * 
 * API Endpoints:
 * - GET /orders.php - list user's orders
 * - POST /orders.php - create new order
 */

// Check if this is an API request early
$isApiRequest = ($_SERVER['REQUEST_METHOD'] === 'POST') || 
                (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);

// Suppress error display for API requests
if ($isApiRequest) {
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/middleware/auth.php';
require_once __DIR__ . '/helpers/response.php';
require_once __DIR__ . '/helpers/validation.php';
require_once __DIR__ . '/helpers/errors.php';
require_once __DIR__ . '/helpers/email.php';

// Set JSON header immediately for API requests to prevent HTML output
if ($isApiRequest) {
    header('Content-Type: application/json; charset=utf-8');
}

// Require login for API access
if ($isApiRequest) {
    requireLogin();
}

$pdo = getPDO();
$input = json_decode(file_get_contents('php://input'), true) ?? [];

// ============================================================================
// GET - List user's orders
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && 
    (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false)) {
    requireLogin();
    
    try {
        $user_id = getUserId();
        
        // Fetch all orders for current user with items and payment status
        $stmt = $pdo->prepare('
            SELECT o.id, o.user_id, o.restaurant_id, o.total_amount, o.status, o.created_at
            FROM orders o
            WHERE o.user_id = ?
            ORDER BY o.created_at DESC
        ');
        $stmt->execute([$user_id]);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get order items for each order
        foreach ($orders as &$order) {
            $itemStmt = $pdo->prepare('
                SELECT oi.id, oi.food_item_id, oi.quantity, oi.price,
                       fi.name, fi.restaurant_id
                FROM order_items oi
                JOIN food_items fi ON oi.food_item_id = fi.id
                WHERE oi.order_id = ?
            ');
            $itemStmt->execute([$order['id']]);
            $order['items'] = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        apiSuccess(['orders' => $orders], 200, 'Orders retrieved successfully');
        
    } catch (Exception $e) {
        logError('Get orders error: ' . $e->getMessage(), ['user_id' => getUserId()]);
        apiError('Failed to fetch orders', 'ORDERS_FETCH_ERROR', 500);
    }
}

// ============================================================================
// POST - Create new order
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireLogin();
    
    try {
        $user_id = getUserId();
        $items = $input['items'] ?? [];
        $restaurant_id = sanitize_int($input['restaurant_id'] ?? null);
        $delivery_address = $input['delivery_address'] ?? null;
        
        // Validation
        if (empty($items)) {
            apiError('No items provided', 'NO_ITEMS', 400);
        }
        
        // Format delivery address if provided
        $delivery_address_text = null;
        if ($delivery_address && is_array($delivery_address)) {
            $parts = array_filter([
                $delivery_address['address_line1'] ?? '',
                $delivery_address['address_line2'] ?? '',
                ($delivery_address['city'] ?? '') . ', ' . ($delivery_address['state'] ?? '') . ' - ' . ($delivery_address['zip_code'] ?? ''),
                'Phone: ' . ($delivery_address['phone'] ?? '')
            ]);
            $delivery_address_text = implode("\n", $parts);
        }
        
        if (!is_array($items)) {
            apiError('Items must be an array', 'INVALID_ITEMS', 400);
        }
        
        // Verify restaurant exists (if provided)
        if ($restaurant_id) {
            $stmt = $pdo->prepare('SELECT id FROM restaurants WHERE id = ?');
            $stmt->execute([$restaurant_id]);
            if (!$stmt->fetch()) {
                apiError('Restaurant not found', 'RESTAURANT_NOT_FOUND', 404);
            }
        }
        
        // Calculate total and verify all items exist
        $subtotal = 0.0;
        $validatedItems = [];
        
        $stmt = $pdo->prepare('SELECT id, name, price, restaurant_id FROM food_items WHERE id = ? AND status = "active"');
        
        foreach ($items as $item) {
            $food_id = sanitize_int($item['food_id'] ?? $item['id'] ?? null);
            $quantity = sanitize_int($item['quantity'] ?? 1);
            
            if (!$food_id || $quantity <= 0 || $quantity > 100) {
                apiError("Invalid item: food_id=$food_id, quantity=$quantity", 'INVALID_ITEM', 400);
            }
            
            // Fetch item price
            $stmt->execute([$food_id]);
            $foodItem = $stmt->fetch();
            
            if (!$foodItem) {
                apiError("Food item #$food_id not found or inactive", 'ITEM_NOT_FOUND', 404);
            }
            
            // If restaurant_id provided, verify item belongs to this restaurant
            if ($restaurant_id && (int)$foodItem['restaurant_id'] !== $restaurant_id) {
                apiError(
                    "Item #$food_id does not belong to restaurant #$restaurant_id",
                    'ITEM_RESTAURANT_MISMATCH',
                    400
                );
            }
            
            $itemTotal = (float)$foodItem['price'] * $quantity;
            $subtotal += $itemTotal;
            
            $validatedItems[] = [
                'food_id' => $food_id,
                'name' => $foodItem['name'],
                'quantity' => $quantity,
                'price' => (float)$foodItem['price']
            ];
        }
        
        // Use restaurant from first item if not provided
        if (!$restaurant_id && !empty($validatedItems)) {
            $stmt = $pdo->prepare('SELECT restaurant_id FROM food_items WHERE id = ?');
            $stmt->execute([$validatedItems[0]['food_id']]);
            $firstItem = $stmt->fetch();
            $restaurant_id = (int)($firstItem['restaurant_id'] ?? null);
        }
        
        // Get provided total (includes delivery + tax) or calculate from subtotal
        $provided_total = sanitize_float($input['total_amount'] ?? null);
        $delivery_charge = 50;
        $tax_rate = 0.05;
        $tax_amount = ($subtotal + $delivery_charge) * $tax_rate;
        $calculated_total = $subtotal + $delivery_charge + $tax_amount;
        
        // Use provided total if given, otherwise calculate
        $total_amount = $provided_total !== null ? $provided_total : $calculated_total;
        
        // Begin transaction
        $pdo->beginTransaction();
        
        try {
            // Insert order
            $stmt = $pdo->prepare('
                INSERT INTO orders (user_id, restaurant_id, total_amount, status, delivery_address, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ');
            $stmt->execute([$user_id, $restaurant_id, $total_amount, 'pending', $delivery_address_text]);
            $order_id = (int)$pdo->lastInsertId();
            
            // Insert initial pending payment entry
            $payStmt = $pdo->prepare('
                INSERT INTO payments (order_id, user_id, amount, payment_method, payment_status, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, NOW(), NOW())
            ');
            $payStmt->execute([$order_id, $user_id, $total_amount, 'cod', 'pending']);
            
            // Insert order items
            $itemStmt = $pdo->prepare('
                INSERT INTO order_items (order_id, food_item_id, quantity, price)
                VALUES (?, ?, ?, ?)
            ');
            
            foreach ($validatedItems as $item) {
                $itemStmt->execute([
                    $order_id,
                    $item['food_id'],
                    $item['quantity'],
                    $item['price']
                ]);
            }
            
            // Get user and restaurant details for notifications
            $userStmt = $pdo->prepare('SELECT name, email, phone FROM users WHERE id = ?');
            $userStmt->execute([$user_id]);
            $user = $userStmt->fetch();
            
            $restStmt = $pdo->prepare('SELECT owner_id, name FROM restaurants WHERE id = ?');
            $restStmt->execute([$restaurant_id]);
            $restaurant_data = $restStmt->fetch();
            
            // Create notification for restaurant owner
            if ($restaurant_data) {
                $notifStmt = $pdo->prepare('INSERT INTO notifications (owner_id, message) VALUES (?, ?)');
                $message = sprintf('New order #%d received - Total: ₹%.2f', $order_id, $total_amount);
                $notifStmt->execute([$restaurant_data['owner_id'], $message]);
                
                // Send email to restaurant owner
                $ownerEmailStmt = $pdo->prepare('SELECT email FROM users WHERE id = ?');
                $ownerEmailStmt->execute([$restaurant_data['owner_id']]);
                $owner = $ownerEmailStmt->fetch();
                
                if ($owner && $owner['email']) {
                    $order_details = [
                        'items' => $validatedItems,
                        'customer_name' => $user['name'] ?? 'Guest',
                        'customer_phone' => $user['phone'] ?? 'N/A',
                        'delivery_address' => $delivery_address_text ?? 'N/A',
                        'total' => number_format($total_amount, 2),
                        'created_at' => date('d-m-Y H:i:s')
                    ];
                    sendRestaurantOrderNotification(
                        $owner['email'],
                        $restaurant_data['name'],
                        $order_id,
                        $order_details
                    );
                }
            }
            
            // Send order confirmation email to user
            if ($user && $user['email']) {
                $order_details = [
                    'items' => array_map(function($item) {
                        return [
                            'name' => $item['food_id'],
                            'quantity' => $item['quantity'],
                            'price' => number_format($item['price'] * $item['quantity'], 2)
                        ];
                    }, $validatedItems),
                    'restaurant_name' => $restaurant_data['name'] ?? 'Restaurant',
                    'subtotal' => number_format($subtotal, 2),
                    'delivery_charge' => number_format($delivery_charge, 2),
                    'tax' => number_format($tax_amount, 2),
                    'total' => number_format($total_amount, 2),
                    'delivery_address' => $delivery_address_text ?? 'N/A',
                    'created_at' => date('d-m-Y H:i:s')
                ];
                sendOrderConfirmationEmail(
                    $user['email'],
                    $user['name'],
                    $order_id,
                    $order_details
                );
            }
            
            // Clear user's cart after successful order
            $cartStmt = $pdo->prepare('SELECT id FROM cart WHERE user_id = ?');
            $cartStmt->execute([$user_id]);
            $userCart = $cartStmt->fetch();
            if ($userCart) {
                $cartId = (int)$userCart['id'];
                $clearStmt = $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ?');
                $clearStmt->execute([$cartId]);
            }
            
            // Commit transaction
            $pdo->commit();
            
            // Log order creation
            logError("Order created", [
                'order_id' => $order_id,
                'user_id' => $user_id,
                'total' => $total_amount,
                'items_count' => count($validatedItems)
            ]);
            
            apiSuccess(
                [
                    'order' => [
                        'id' => $order_id,
                        'total' => $total_amount,
                        'status' => 'pending',
                        'items' => $validatedItems
                    ]
                ],
                201,
                'Order created successfully'
            );
            
        } catch (Exception $e) {
            $pdo->rollBack();
            logError('Order creation failed: ' . $e->getMessage(), [
                'user_id' => $user_id,
                'error' => $e->getMessage()
            ]);
            apiError('Failed to create order', 'ORDER_CREATION_ERROR', 500);
        }
        
    } catch (Exception $e) {
        logError('POST /orders.php error: ' . $e->getMessage());
        apiError('Server error', 'SERVER_ERROR', 500);
    }
}

// If we reach here and it's an API request, something went wrong - return error
if ($isApiRequest) {
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error', 'code' => 'INTERNAL_ERROR']);
    exit;
}

// ============================================================================
// HTML Display - Orders Page
// ============================================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$is_logged_in = isset($_SESSION['user_id']);
$user_id = (int)($_SESSION['user_id'] ?? 0);
$user_name = $_SESSION['name'] ?? 'Guest';

$user_orders = [];
if ($is_logged_in) {
    try {
        $stmt = $pdo->prepare('
            SELECT o.id, o.total_amount, o.status, o.created_at, p.payment_status, p.payment_method
            FROM orders o
            LEFT JOIN payments p ON o.id = p.order_id
            WHERE o.user_id = ?
            ORDER BY o.created_at DESC
            LIMIT 20
        ');
        $stmt->execute([$user_id]);
        $user_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log('Orders fetch error: ' . $e->getMessage());
    }
}

?>
<!DOCTYPE html>
<html>
<head>
  <title>My Orders</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="animations.css">
  <link rel="stylesheet" href="components.css">
  <style>
    .order-card {
      border-left: 4px solid #ef4444;
      transition: all 0.3s ease;
    }
    .order-card:hover {
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    }
    .status-badge {
      display: inline-block;
      padding: 0.5rem 1rem;
      border-radius: 999px;
      font-size: 0.875rem;
      font-weight: 600;
    }
    .status-pending {
      background: #fef3c7;
      color: #92400e;
    }
    .status-confirmed {
      background: #dbeafe;
      color: #1e40af;
    }
    .status-delivered {
      background: #dcfce7;
      color: #166534;
    }
    .status-cancelled {
      background: #fee2e2;
      color: #991b1b;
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

<div class="max-w-4xl mx-auto py-12 px-6">
  <h1 class="text-4xl font-bold mb-2">📦 My Orders</h1>
  <p class="text-gray-600 mb-8">Track your food delivery orders</p>

  <?php if (!$is_logged_in): ?>
    <div class="bg-blue-50 border border-blue-200 p-6 rounded-lg text-center">
      <p class="text-gray-700 mb-4">Please login to view your orders</p>
      <a href="login.php" class="inline-block bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
        Login Now
      </a>
    </div>
  <?php elseif (empty($user_orders)): ?>
    <div class="bg-gray-100 p-12 rounded-lg text-center">
      <img src="assets/images/no-orders.jpg" alt="No orders" class="w-32 h-32 mx-auto mb-4 object-cover rounded-lg" loading="lazy" />
      <p class="text-gray-600 text-lg mb-4">No orders yet</p>
      <p class="text-gray-500 mb-6">Start ordering delicious food from your favorite restaurants!</p>
      <a href="food.php" class="inline-block bg-red-500 text-white px-6 py-3 rounded-lg hover:bg-red-600 font-semibold">
        Browse Food
      </a>
    </div>
  <?php else: ?>
    <div class="space-y-6">
      <?php foreach ($user_orders as $order): ?>
        <div class="order-card bg-white p-6 rounded-lg shadow-md">
          <div class="flex justify-between items-start mb-4">
            <div>
              <h3 class="text-xl font-bold">Order #<?php echo htmlspecialchars($order['id']); ?></h3>
              <p class="text-gray-600 text-sm">
                <?php echo date('F d, Y · g:i A', strtotime($order['created_at'])); ?>
              </p>
            </div>
            <div class="text-right">
              <p class="text-2xl font-bold text-red-500">₹<?php echo number_format($order['total_amount'], 2); ?></p>
            </div>
          </div>

          <div class="flex gap-4 flex-wrap mb-4">
            <span class="status-badge status-<?php echo htmlspecialchars($order['status']); ?>">
              <?php echo ucfirst(htmlspecialchars($order['status'])); ?>
            </span>
            <span class="status-badge status-<?php echo htmlspecialchars($order['payment_status'] ?? 'pending'); ?>">
              Payment: <?php echo ucfirst(htmlspecialchars($order['payment_status'] ?? 'Pending')); ?>
            </span>
          </div>

          <div class="flex gap-4">
            <a href="payments.php?order_id=<?php echo $order['id']; ?>" class="text-blue-600 hover:text-blue-700 font-semibold">
              View Details
            </a>
            <?php if ($order['payment_status'] === 'pending'): ?>
              <a href="payments.php?order_id=<?php echo $order['id']; ?>" class="text-red-600 hover:text-red-700 font-semibold">
                Pay Now
              </a>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<footer class="bg-gray-900 text-white text-center py-6 mt-12">
  <p>© 2026 Food Delivery. All rights reserved.</p>
</footer>

</body>
</html>
?>
