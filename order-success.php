<?php
/**
 * Order Success Page
 * Shows after payment is completed
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

$is_logged_in = isset($_SESSION['user_id']) && !empty($_SESSION['logged_in']);
$user_id = (int)($_SESSION['user_id'] ?? 0);

if (!$is_logged_in) {
    header('Location: login.php');
    exit;
}

$order_id = (int)($_GET['order_id'] ?? 0);
if ($order_id <= 0) {
    header('Location: index.php');
    exit;
}

$pdo = getPDO();
$order = null;
$order_items = [];

try {
    $stmt = $pdo->prepare('
        SELECT o.*, r.name as restaurant_name, r.location
        FROM orders o
        LEFT JOIN restaurants r ON o.restaurant_id = r.id
        WHERE o.id = ? AND o.user_id = ?
    ');
    $stmt->execute([$order_id, $user_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($order) {
        $stmt = $pdo->prepare('
            SELECT oi.*, fi.name
            FROM order_items oi
            LEFT JOIN food_items fi ON oi.food_item_id = fi.id
            WHERE oi.order_id = ?
        ');
        $stmt->execute([$order_id]);
        $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    error_log('Order success page error: ' . $e->getMessage());
}

if (!$order) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmed - Food Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-gray-50">

<?php include __DIR__ . '/includes/header.php'; ?>

<div class="min-h-screen flex items-center justify-center px-4">
    <div class="w-full max-w-2xl">
        <!-- Success Card -->
        <div class="bg-white rounded-xl shadow-xl p-8 text-center">
            <!-- Success Icon -->
            <div class="inline-flex items-center justify-center w-20 h-20 bg-green-100 rounded-full mb-6 animate-bounce">
                <i class="fas fa-check text-4xl text-green-500"></i>
            </div>

            <!-- Success Message -->
            <h1 class="text-4xl font-bold text-gray-800 mb-2">Order Confirmed!</h1>
            <p class="text-xl text-gray-600 mb-8">Your order has been placed successfully</p>

            <!-- Order Details -->
            <div class="bg-gray-50 rounded-lg p-6 mb-8">
                <div class="grid grid-cols-2 gap-4 md:gap-8">
                    <!-- Order ID -->
                    <div class="text-center">
                        <p class="text-gray-600 text-sm mb-1">Order ID</p>
                        <p class="text-2xl font-bold text-gray-800 font-mono">#<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></p>
                    </div>

                    <!-- Restaurant -->
                    <div class="text-center">
                        <p class="text-gray-600 text-sm mb-1">Restaurant</p>
                        <p class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($order['restaurant_name'] ?? 'N/A'); ?></p>
                    </div>

                    <!-- Total Amount -->
                    <div class="text-center">
                        <p class="text-gray-600 text-sm mb-1">Total Amount</p>
                        <p class="text-2xl font-bold text-red-500">₹<?php echo number_format((float)$order['total_amount'], 2); ?></p>
                    </div>

                    <!-- Status -->
                    <div class="text-center">
                        <p class="text-gray-600 text-sm mb-1">Order Status</p>
                        <span class="inline-block px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-sm font-semibold">
                            <i class="fas fa-hourglass-half"></i> Preparing
                        </span>
                    </div>
                </div>
            </div>

            <!-- Order Items Summary -->
            <div class="mb-8">
                <h3 class="text-lg font-bold text-gray-800 mb-4">Order Items</h3>
                <div class="space-y-2">
                    <?php foreach ($order_items as $item): ?>
                        <div class="flex justify-between items-center p-2 bg-gray-50 rounded">
                            <span class="text-gray-700">
                                <?php echo htmlspecialchars($item['name'] ?? 'Item'); ?> x <?php echo (int)$item['quantity']; ?>
                            </span>
                            <span class="font-semibold text-gray-800">
                                ₹<?php echo number_format((float)$item['price'] * (int)$item['quantity'], 2); ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Delivery Info -->
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-8 text-left">
                <h4 class="font-semibold text-gray-800 mb-2">
                    <i class="fas fa-map-marker-alt text-blue-500"></i> Delivery Address
                </h4>
                <p class="text-gray-700"><?php echo htmlspecialchars($order['delivery_address']); ?></p>
            </div>

            <!-- What's Next -->
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-8">
                <h4 class="font-semibold text-gray-800 mb-2">What's Next?</h4>
                <ul class="text-sm text-gray-700 space-y-1 text-left">
                    <li><i class="fas fa-check text-green-500"></i> Your order is confirmed and sent to the restaurant</li>
                    <li><i class="fas fa-clock text-orange-500"></i> Restaurant will start preparing your food</li>
                    <li><i class="fas fa-truck text-blue-500"></i> We'll assign a delivery partner soon</li>
                    <li><i class="fas fa-home text-red-500"></i> Your food will arrive at your doorstep</li>
                </ul>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row gap-4">
                <a href="order-tracking.php?order_id=<?php echo $order_id; ?>" 
                   class="flex-1 bg-gradient-to-r from-red-500 to-orange-500 hover:from-red-600 hover:to-orange-600 text-white font-bold py-3 px-6 rounded-lg transition-all">
                    <i class="fas fa-eye"></i> Track Order
                </a>
                <a href="index.php" 
                   class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-3 px-6 rounded-lg transition-all">
                    <i class="fas fa-home"></i> Continue Shopping
                </a>
            </div>

            <!-- Support -->
            <p class="text-sm text-gray-600 mt-8">
                Need help? <a href="contact-us.php" class="text-red-500 hover:text-red-600 font-semibold">Contact us</a>
            </p>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
