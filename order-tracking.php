<?php
/**
 * Order Tracking Page
 * Real-time order status tracking for users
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
$payment = null;

try {
    $stmt = $pdo->prepare('
        SELECT o.*, r.name as restaurant_name, r.location, r.delivery_time,
               u.name as user_name, u.phone as user_phone
        FROM orders o
        LEFT JOIN restaurants r ON o.restaurant_id = r.id
        LEFT JOIN users u ON o.user_id = u.id
        WHERE o.id = ? AND o.user_id = ?
    ');
    $stmt->execute([$order_id, $user_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($order) {
        $stmt = $pdo->prepare('
            SELECT oi.*, fi.name, fi.image
            FROM order_items oi
            LEFT JOIN food_items fi ON oi.food_item_id = fi.id
            WHERE oi.order_id = ?
        ');
        $stmt->execute([$order_id]);
        $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare('SELECT * FROM payments WHERE order_id = ?');
        $stmt->execute([$order_id]);
        $payment = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    error_log('Order tracking error: ' . $e->getMessage());
}

if (!$order) {
    header('Location: index.php');
    exit;
}

// Status timeline
$statuses = ['pending' => 'Pending', 'preparing' => 'Preparing', 'out_for_delivery' => 'Out for Delivery', 'completed' => 'Delivered', 'cancelled' => 'Cancelled'];
$current_status = $order['status'] ?? 'pending';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Order - Food Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-gray-50">

<?php include __DIR__ . '/includes/header.php'; ?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <div class="mb-8">
        <a href="orders.php" class="text-red-500 hover:text-red-600">
            <i class="fas fa-arrow-left"></i> Back to Orders
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Main Tracking Content -->
        <div class="lg:col-span-2">
            <!-- Order Status Header -->
            <div class="bg-white rounded-lg shadow-md p-8 mb-8">
                <div class="flex justify-between items-start mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-800">Order #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></h1>
                        <p class="text-gray-600 mt-1">
                            <i class="fas fa-calendar"></i> <?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?>
                        </p>
                    </div>
                    <span class="px-4 py-2 rounded-full text-white font-bold
                        <?php 
                        if ($current_status === 'completed') echo 'bg-green-500';
                        elseif ($current_status === 'out_for_delivery') echo 'bg-blue-500';
                        elseif ($current_status === 'preparing') echo 'bg-orange-500';
                        elseif ($current_status === 'cancelled') echo 'bg-red-500';
                        else echo 'bg-yellow-500';
                        ?>
                    ">
                        <?php echo ucfirst(str_replace('_', ' ', $current_status)); ?>
                    </span>
                </div>

                <!-- Status Timeline -->
                <div class="mt-8">
                    <div class="flex items-center justify-between mb-8">
                        <!-- Pending -->
                        <div class="flex flex-col items-center">
                            <div class="w-12 h-12 rounded-full bg-green-500 text-white flex items-center justify-center mb-2">
                                <i class="fas fa-check"></i>
                            </div>
                            <p class="text-sm font-semibold text-gray-800">Pending</p>
                        </div>

                        <!-- Line -->
                        <div class="flex-1 mx-2 mb-6">
                            <div class="h-1 <?php echo in_array($current_status, ['preparing', 'out_for_delivery', 'completed']) ? 'bg-green-500' : 'bg-gray-300'; ?>"></div>
                        </div>

                        <!-- Preparing -->
                        <div class="flex flex-col items-center">
                            <div class="w-12 h-12 rounded-full <?php echo in_array($current_status, ['preparing', 'out_for_delivery', 'completed']) ? 'bg-green-500' : 'bg-gray-300'; ?> text-white flex items-center justify-center mb-2">
                                <i class="fas fa-<?php echo in_array($current_status, ['preparing', 'out_for_delivery', 'completed']) ? 'check' : 'hourglass-half'; ?>"></i>
                            </div>
                            <p class="text-sm font-semibold text-gray-800">Preparing</p>
                        </div>

                        <!-- Line -->
                        <div class="flex-1 mx-2 mb-6">
                            <div class="h-1 <?php echo in_array($current_status, ['out_for_delivery', 'completed']) ? 'bg-green-500' : 'bg-gray-300'; ?>"></div>
                        </div>

                        <!-- Out for Delivery -->
                        <div class="flex flex-col items-center">
                            <div class="w-12 h-12 rounded-full <?php echo in_array($current_status, ['out_for_delivery', 'completed']) ? 'bg-green-500' : 'bg-gray-300'; ?> text-white flex items-center justify-center mb-2">
                                <i class="fas fa-<?php echo in_array($current_status, ['out_for_delivery', 'completed']) ? 'check' : 'truck'; ?>"></i>
                            </div>
                            <p class="text-sm font-semibold text-gray-800">Out for Delivery</p>
                        </div>

                        <!-- Line -->
                        <div class="flex-1 mx-2 mb-6">
                            <div class="h-1 <?php echo $current_status === 'completed' ? 'bg-green-500' : 'bg-gray-300'; ?>"></div>
                        </div>

                        <!-- Delivered -->
                        <div class="flex flex-col items-center">
                            <div class="w-12 h-12 rounded-full <?php echo $current_status === 'completed' ? 'bg-green-500' : 'bg-gray-300'; ?> text-white flex items-center justify-center mb-2">
                                <i class="fas fa-home"></i>
                            </div>
                            <p class="text-sm font-semibold text-gray-800">Delivered</p>
                        </div>
                    </div>
                </div>

                <!-- Auto-refresh info -->
                <p class="text-sm text-gray-600 text-center mt-6">
                    <i class="fas fa-sync-alt"></i> Page auto-refreshes every 5 seconds
                </p>
            </div>

            <!-- Restaurant Info -->
            <div class="bg-white rounded-lg shadow-md p-8 mb-8">
                <h3 class="text-xl font-bold text-gray-800 mb-4">Restaurant Details</h3>
                <div class="flex items-start justify-between">
                    <div>
                        <p class="font-bold text-gray-800 text-lg"><?php echo htmlspecialchars($order['restaurant_name'] ?? 'N/A'); ?></p>
                        <p class="text-gray-600 text-sm mt-1">
                            <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($order['location'] ?? ''); ?>
                        </p>
                        <p class="text-gray-600 text-sm">
                            <i class="fas fa-clock"></i> Delivery in <?php echo htmlspecialchars($order['delivery_time'] ?? '30-40 mins'); ?>
                        </p>
                    </div>
                    <button onclick="callRestaurant()" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg flex items-center space-x-2">
                        <i class="fas fa-phone"></i> <span>Call</span>
                    </button>
                </div>
            </div>

            <!-- Order Items -->
            <div class="bg-white rounded-lg shadow-md p-8">
                <h3 class="text-xl font-bold text-gray-800 mb-4">Order Items</h3>
                <div class="space-y-3">
                    <?php foreach ($order_items as $item): ?>
                        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                            <div>
                                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($item['name'] ?? 'Item'); ?></p>
                                <p class="text-sm text-gray-600">Quantity: <?php echo (int)$item['quantity']; ?></p>
                            </div>
                            <p class="font-bold text-gray-800">₹<?php echo number_format((float)$item['price'] * (int)$item['quantity'], 2); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="lg:col-span-1">
            <!-- Delivery Address -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                <h4 class="font-bold text-gray-800 mb-3">
                    <i class="fas fa-map-marker-alt text-red-500"></i> Delivery Address
                </h4>
                <p class="text-gray-700 text-sm"><?php echo htmlspecialchars($order['delivery_address']); ?></p>
            </div>

            <!-- Order Summary -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                <h4 class="font-bold text-gray-800 mb-4">Order Summary</h4>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between text-gray-600">
                        <span>Subtotal</span>
                        <span>₹<?php 
                            $sub = 0;
                            foreach ($order_items as $item) {
                                $sub += (float)$item['price'] * (int)$item['quantity'];
                            }
                            echo number_format($sub, 2);
                        ?></span>
                    </div>
                    <div class="flex justify-between text-gray-600">
                        <span>Delivery</span>
                        <span>₹50.00</span>
                    </div>
                    <div class="flex justify-between text-gray-600">
                        <span>GST</span>
                        <span>₹<?php echo number_format($sub * 0.05, 2); ?></span>
                    </div>
                    <div class="flex justify-between font-bold text-gray-800 pt-2 border-t">
                        <span>Total</span>
                        <span>₹<?php echo number_format((float)$order['total_amount'], 2); ?></span>
                    </div>
                </div>
            </div>

            <!-- Payment Status -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                <h4 class="font-bold text-gray-800 mb-3">Payment Status</h4>
                <p class="text-sm">
                    <span class="inline-block px-3 py-1 rounded-full text-sm font-semibold
                        <?php 
                        $payment_status = $payment['payment_status'] ?? 'pending';
                        if ($payment_status === 'completed') echo 'bg-green-100 text-green-700';
                        elseif ($payment_status === 'failed') echo 'bg-red-100 text-red-700';
                        else echo 'bg-yellow-100 text-yellow-700';
                        ?>
                    ">
                        <?php echo ucfirst($payment_status); ?>
                    </span>
                </p>
                <p class="text-xs text-gray-600 mt-2">
                    Method: <strong><?php echo ucfirst($payment['payment_method'] ?? 'N/A'); ?></strong>
                </p>
            </div>

            <!-- Help -->
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                <h4 class="font-bold text-gray-800 mb-2">Need Help?</h4>
                <p class="text-sm text-gray-700 mb-3">Contact our support team</p>
                <a href="contact-us.php" class="block w-full bg-blue-500 hover:bg-blue-600 text-white text-center font-bold py-2 rounded">
                    <i class="fas fa-headset"></i> Contact Support
                </a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
// Auto-refresh page every 5 seconds
setInterval(() => {
    location.reload();
}, 5000);

function callRestaurant() {
    alert('Calling restaurant feature will be enabled soon!');
}
</script>

</body>
</html>
