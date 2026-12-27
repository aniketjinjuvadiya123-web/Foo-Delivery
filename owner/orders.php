<?php
/**
 * Owner Orders Management
 * Restaurant owner can view and manage orders
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';

// Check if user is owner
$is_owner = isset($_SESSION['user_id']) && $_SESSION['role'] === 'owner';
if (!$is_owner) {
    header('Location: ../login.php');
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$pdo = getPDO();

// Get owner's restaurant(s)
$restaurants = [];
$orders = [];
$order_status_update_msg = null;

try {
    // Get owner's restaurants
    $stmt = $pdo->prepare('SELECT id, name FROM restaurants WHERE owner_id = ?');
    $stmt->execute([$user_id]);
    $restaurants = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Handle order status update
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['update_status'])) {
        $order_id = (int)$_POST['order_id'];
        $new_status = $_POST['status'] ?? null;
        $valid_statuses = ['pending', 'preparing', 'out_for_delivery', 'completed', 'cancelled'];

        if (in_array($new_status, $valid_statuses)) {
            // Verify order belongs to this owner's restaurant
            $verify = $pdo->prepare('
                SELECT o.id FROM orders o
                JOIN restaurants r ON o.restaurant_id = r.id
                WHERE o.id = ? AND r.owner_id = ?
            ');
            $verify->execute([$order_id, $user_id]);
            
            if ($verify->fetch()) {
                $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
                $stmt->execute([$new_status, $order_id]);
                
                // If completed, mark payment as completed (for COD)
                if ($new_status === 'completed') {
                    $payment_stmt = $pdo->prepare('
                        UPDATE payments
                        SET payment_status = "completed"
                        WHERE order_id = ? AND payment_method = "cod"
                    ');
                    $payment_stmt->execute([$order_id]);
                }
                
                $order_status_update_msg = 'Order status updated successfully!';
            }
        }
    }

    // Get all orders for owner's restaurants
    if (!empty($restaurants)) {
        $restaurant_ids = array_column($restaurants, 'id');
        $placeholders = implode(',', array_fill(0, count($restaurant_ids), '?'));
        
        $stmt = $pdo->prepare("
            SELECT o.id, o.total_amount, o.status, o.delivery_address, o.created_at,
                   r.name as restaurant_name,
                   u.name as user_name, u.phone as user_phone,
                   COUNT(oi.id) as item_count
            FROM orders o
            JOIN restaurants r ON o.restaurant_id = r.id
            LEFT JOIN users u ON o.user_id = u.id
            LEFT JOIN order_items oi ON o.id = oi.order_id
            WHERE o.restaurant_id IN ($placeholders)
            GROUP BY o.id
            ORDER BY o.created_at DESC
        ");
        $stmt->execute($restaurant_ids);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (Exception $e) {
    error_log('Owner orders error: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - Owner Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
</head>
<body class="bg-gray-50">

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-800 mb-2">
            <i class="fas fa-shopping-bag text-red-500"></i> Manage Orders
        </h1>
        <p class="text-gray-600">View and manage all orders for your restaurant</p>
    </div>

    <!-- Success Message -->
    <?php if ($order_status_update_msg): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($order_status_update_msg); ?>
        </div>
    <?php endif; ?>

    <!-- Orders Table -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <?php if (count($orders) > 0): ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-100 border-b-2 border-gray-300">
                        <tr>
                            <th class="px-4 py-3 text-left text-gray-800 font-bold">Order ID</th>
                            <th class="px-4 py-3 text-left text-gray-800 font-bold">Customer</th>
                            <th class="px-4 py-3 text-left text-gray-800 font-bold">Items</th>
                            <th class="px-4 py-3 text-left text-gray-800 font-bold">Amount</th>
                            <th class="px-4 py-3 text-left text-gray-800 font-bold">Status</th>
                            <th class="px-4 py-3 text-left text-gray-800 font-bold">Time</th>
                            <th class="px-4 py-3 text-left text-gray-800 font-bold">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr class="border-b hover:bg-gray-50">
                                <td class="px-4 py-4 font-bold text-gray-800">
                                    #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="text-gray-800 font-semibold"><?php echo htmlspecialchars($order['user_name'] ?? 'Guest'); ?></div>
                                    <div class="text-sm text-gray-600"><?php echo htmlspecialchars($order['user_phone'] ?? ''); ?></div>
                                </td>
                                <td class="px-4 py-4">
                                    <span class="inline-block px-2 py-1 bg-blue-100 text-blue-700 rounded text-sm">
                                        <?php echo (int)$order['item_count']; ?> items
                                    </span>
                                </td>
                                <td class="px-4 py-4 font-bold text-red-500">
                                    ₹<?php echo number_format((float)$order['total_amount'], 2); ?>
                                </td>
                                <td class="px-4 py-4">
                                    <span class="px-3 py-1 rounded-full text-sm font-semibold
                                        <?php 
                                        if ($order['status'] === 'completed') echo 'bg-green-100 text-green-700';
                                        elseif ($order['status'] === 'out_for_delivery') echo 'bg-blue-100 text-blue-700';
                                        elseif ($order['status'] === 'preparing') echo 'bg-orange-100 text-orange-700';
                                        elseif ($order['status'] === 'cancelled') echo 'bg-red-100 text-red-700';
                                        else echo 'bg-yellow-100 text-yellow-700';
                                        ?>
                                    ">
                                        <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-sm text-gray-600">
                                    <?php echo date('M d, H:i', strtotime($order['created_at'])); ?>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex space-x-2">
                                        <!-- View Details -->
                                        <button onclick="viewDetails(<?php echo $order['id']; ?>)" 
                                                class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded text-sm transition-all">
                                            <i class="fas fa-eye"></i> View
                                        </button>

                                        <!-- Update Status -->
                                        <form method="POST" class="inline" onsubmit="return confirm('Update order status?');">
                                            <input type="hidden" name="update_status" value="1">
                                            <input type="hidden" name="order_id" value="<?php echo (int)$order['id']; ?>">
                                            <select name="status" class="px-2 py-1 border border-gray-300 rounded text-sm" onchange="this.form.submit();">
                                                <option value="">Change status...</option>
                                                <option value="preparing" <?php echo $order['status'] === 'preparing' ? 'selected' : ''; ?>>Preparing</option>
                                                <option value="out_for_delivery" <?php echo $order['status'] === 'out_for_delivery' ? 'selected' : ''; ?>>Out for Delivery</option>
                                                <option value="completed" <?php echo $order['status'] === 'completed' ? 'selected' : ''; ?>>Delivered</option>
                                                <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancel</option>
                                            </select>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="p-12 text-center">
                <div class="text-6xl text-gray-300 mb-4">
                    <i class="fas fa-inbox"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-800 mb-2">No Orders Yet</h3>
                <p class="text-gray-600">You haven't received any orders yet. They will appear here soon!</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mt-8">
        <?php 
            $stats = ['preparing' => 0, 'out_for_delivery' => 0, 'completed' => 0, 'cancelled' => 0];
            foreach ($orders as $order) {
                if (isset($stats[$order['status']])) {
                    $stats[$order['status']]++;
                }
            }
        ?>
        <div class="bg-white rounded-lg shadow-md p-6 text-center">
            <div class="text-3xl text-orange-500 mb-2">📦</div>
            <p class="text-gray-600 text-sm">Preparing</p>
            <p class="text-3xl font-bold text-gray-800"><?php echo $stats['preparing']; ?></p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 text-center">
            <div class="text-3xl text-blue-500 mb-2">🚚</div>
            <p class="text-gray-600 text-sm">Out for Delivery</p>
            <p class="text-3xl font-bold text-gray-800"><?php echo $stats['out_for_delivery']; ?></p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 text-center">
            <div class="text-3xl text-green-500 mb-2">✓</div>
            <p class="text-gray-600 text-sm">Completed</p>
            <p class="text-3xl font-bold text-gray-800"><?php echo $stats['completed']; ?></p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 text-center">
            <div class="text-3xl text-red-500 mb-2">✕</div>
            <p class="text-gray-600 text-sm">Cancelled</p>
            <p class="text-3xl font-bold text-gray-800"><?php echo $stats['cancelled']; ?></p>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
function viewDetails(orderId) {
    // Open detailed order view in modal or separate page
    alert('Order details for #' + String(orderId).padStart(6, '0') + ' will be displayed here');
}
</script>

</body>
</html>
