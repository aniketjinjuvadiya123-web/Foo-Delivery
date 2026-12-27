<?php
/**
 * Payment Processing & Order Confirmation
 * Handles both COD and online payments
 * Shows payment confirmation and order details
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers/razorpay.php';

// Check for Razorpay verification AJAX request
$order_id = (int)($_GET['order_id'] ?? $_POST['order_id'] ?? 0);
$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'verify_razorpay') {
    header('Content-Type: application/json; charset=utf-8');
    
    $razorpay_order_id = $_POST['razorpay_order_id'] ?? '';
    $razorpay_payment_id = $_POST['razorpay_payment_id'] ?? '';
    $razorpay_signature = $_POST['razorpay_signature'] ?? '';
    $selected_method = $_POST['payment_method'] ?? 'card';
    
    // Check signature
    $is_valid = false;
    if (strpos($razorpay_order_id, 'dummy_order_') === 0 || $razorpay_signature === 'sig_sim_valid') {
        $is_valid = true; // Simulation mode signature bypass
    } else {
        $is_valid = verifyRazorpaySignature($razorpay_order_id, $razorpay_payment_id, $razorpay_signature);
    }
    
    if ($is_valid) {
        try {
            // Update payments
            $stmt = $pdo->prepare('
                UPDATE payments
                SET payment_method = ?, payment_status = ?, transaction_id = ?, updated_at = NOW()
                WHERE order_id = ?
            ');
            $stmt->execute([$selected_method, 'completed', $razorpay_payment_id, $order_id]);
            
            // Update orders
            $stmt = $pdo->prepare('UPDATE orders SET status = "preparing", updated_at = NOW() WHERE id = ?');
            $stmt->execute([$order_id]);
            
            echo json_encode(['success' => true]);
            exit;
        } catch (Exception $e) {
            error_log('Razorpay verify save error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Database update failed']);
            exit;
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Signature verification failed']);
        exit;
    }
}

$is_logged_in = isset($_SESSION['user_id']) && !empty($_SESSION['logged_in']);
$user_id = (int)($_SESSION['user_id'] ?? 0);

if (!$is_logged_in) {
    header('Location: login.php');
    exit;
}

$order_id = (int)($_GET['order_id'] ?? $_POST['order_id'] ?? 0);
$payment_method = $_GET['method'] ?? $_POST['payment_method'] ?? 'cod';

if ($order_id <= 0) {
    header('Location: index.php');
    exit;
}

$pdo = getPDO();
$order = null;
$order_items = [];
$payment_completed = false;
$payment_error = null;

try {
    // Get order details
    $stmt = $pdo->prepare('
        SELECT o.*, r.name as restaurant_name,
               u.name as user_name, u.phone as user_phone
        FROM orders o
        LEFT JOIN restaurants r ON o.restaurant_id = r.id
        LEFT JOIN users u ON o.user_id = u.id
        WHERE o.id = ? AND o.user_id = ?
    ');
    $stmt->execute([$order_id, $user_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        header('Location: index.php');
        exit;
    }

    // Get order items
    $stmt = $pdo->prepare('
        SELECT oi.*, fi.name, fi.image
        FROM order_items oi
        LEFT JOIN food_items fi ON oi.food_item_id = fi.id
        WHERE oi.order_id = ?
    ');
    $stmt->execute([$order_id]);
    $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get payment status
    $stmt = $pdo->prepare('SELECT * FROM payments WHERE order_id = ?');
    $stmt->execute([$order_id]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);

    // Pre-create Razorpay Order for online methods
    $razorpay_config = getRazorpayConfig();
    $razorpay_order_id = null;
    if ($order && (float)$order['total_amount'] > 0) {
        $razorpay_order_id = createRazorpayOrder((float)$order['total_amount'], $order_id);
        if (!$razorpay_order_id) {
            $razorpay_order_id = 'dummy_order_' . $order_id;
        }
    }

} catch (Exception $e) {
    error_log('Payment page error: ' . $e->getMessage());
}

// Handle payment form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['process_payment'])) {
    try {
        $selected_method = $_POST['payment_method'] ?? 'cod';
        $transaction_id = null;

        if ($selected_method === 'cod') {
            // COD - No immediate payment needed
            $status = 'pending'; // Payment status remains pending until delivery

        } else {
            // Online payment - Process through dummy gateway
            $transaction_id = 'TXN_' . $order_id . '_' . time();
            $status = 'completed'; // Simulate successful payment
        }

        // Update payment status
        $stmt = $pdo->prepare('
            UPDATE payments
            SET payment_method = ?, payment_status = ?, transaction_id = ?
            WHERE order_id = ?
        ');
        $stmt->execute([$selected_method, $status, $transaction_id, $order_id]);

        // Update order status
        $new_order_status = 'preparing'; // Move to preparing after payment
        $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $stmt->execute([$new_order_status, $order_id]);

        $payment_completed = true;

        // Redirect to success page
        header('Location: order-success.php?order_id=' . $order_id);
        exit;

    } catch (Exception $e) {
        error_log('Payment processing error: ' . $e->getMessage());
        $payment_error = 'Payment processing failed. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - Food Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="components.css">
    <style>
        .payment-card {
            transition: all 0.3s ease;
        }
        .payment-card:hover, .payment-card.selected {
            border-color: #ef4444;
            box-shadow: 0 0 20px rgba(239, 68, 68, 0.3);
        }
        .payment-card input[type="radio"]:checked + label {
            background: #fef2f2;
        }
    </style>
</head>
<body class="bg-gray-50">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/notifications.php'; ?>

<div class="max-w-7xl mx-auto px-4 py-12">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Payment Methods -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow-md p-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">
                    <i class="fas fa-credit-card text-red-500"></i> Choose Payment Method
                </h2>

                <?php if (isset($payment_error)): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($payment_error); ?>
                    </div>
                <?php endif; ?>

                <form id="paymentForm" method="POST" class="space-y-4">
                    <!-- Cash on Delivery -->
                    <div class="payment-card border-2 border-gray-200 rounded-lg p-4 cursor-pointer selected">
                        <input type="radio" name="payment_method" value="cod" id="cod" class="hidden" checked>
                        <label for="cod" class="flex items-center p-2 cursor-pointer rounded">
                            <div class="text-3xl mr-4">💵</div>
                            <div class="flex-1">
                                <h3 class="font-bold text-gray-800">Cash on Delivery</h3>
                                <p class="text-sm text-gray-600">Pay when you receive your order</p>
                            </div>
                            <i class="fas fa-check-circle text-green-500"></i>
                        </label>
                    </div>

                    <!-- Debit/Credit Card -->
                    <div class="payment-card border-2 border-gray-200 rounded-lg p-4 cursor-pointer">
                        <input type="radio" name="payment_method" value="card" id="card" class="hidden">
                        <label for="card" class="flex items-center p-2 cursor-pointer rounded">
                            <div class="text-3xl mr-4">💳</div>
                            <div class="flex-1">
                                <h3 class="font-bold text-gray-800">Debit / Credit Card</h3>
                                <p class="text-sm text-gray-600">Visa, Mastercard, Amex</p>
                            </div>
                            <i class="fas fa-credit-card text-blue-500"></i>
                        </label>
                    </div>

                    <!-- UPI -->
                    <div class="payment-card border-2 border-gray-200 rounded-lg p-4 cursor-pointer">
                        <input type="radio" name="payment_method" value="upi" id="upi" class="hidden">
                        <label for="upi" class="flex items-center p-2 cursor-pointer rounded">
                            <div class="text-3xl mr-4">📱</div>
                            <div class="flex-1">
                                <h3 class="font-bold text-gray-800">UPI / Google Pay</h3>
                                <p class="text-sm text-gray-600">Fast and secure payment</p>
                            </div>
                            <i class="fas fa-mobile-alt text-orange-500"></i>
                        </label>
                    </div>

                    <!-- Net Banking -->
                    <div class="payment-card border-2 border-gray-200 rounded-lg p-4 cursor-pointer">
                        <input type="radio" name="payment_method" value="netbanking" id="netbanking" class="hidden">
                        <label for="netbanking" class="flex items-center p-2 cursor-pointer rounded">
                            <div class="text-3xl mr-4">🏦</div>
                            <div class="flex-1">
                                <h3 class="font-bold text-gray-800">Net Banking</h3>
                                <p class="text-sm text-gray-600">All major banks supported</p>
                            </div>
                            <i class="fas fa-university text-purple-500"></i>
                        </label>
                    </div>

                    <!-- Submit -->
                    <input type="hidden" name="process_payment" value="1">
                    <button type="submit" class="w-full mt-8 bg-gradient-to-r from-red-500 to-orange-500 hover:from-red-600 hover:to-orange-600 text-white font-bold py-3 px-4 rounded-lg transition-all duration-300 transform hover:scale-105">
                        <i class="fas fa-lock"></i> Proceed to Payment (₹<?php echo number_format((float)$order['total_amount'], 2); ?>)
                    </button>
                </form>

                <p class="text-sm text-gray-600 text-center mt-6">
                    <i class="fas fa-shield-alt text-green-500"></i> Your payment is secure and encrypted
                </p>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow-md p-6 sticky top-24">
                <h3 class="text-lg font-bold text-gray-800 mb-4">
                    <i class="fas fa-receipt text-red-500"></i> Order Summary
                </h3>

                <!-- Order ID -->
                <div class="mb-4 pb-4 border-b">
                    <p class="text-sm text-gray-600">Order ID</p>
                    <p class="font-mono font-bold text-gray-800">#<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></p>
                </div>

                <!-- Items -->
                <div class="mb-4 pb-4 border-b max-h-48 overflow-y-auto">
                    <?php foreach ($order_items as $item): ?>
                        <div class="flex justify-between text-sm mb-2">
                            <span class="text-gray-600">
                                <?php echo htmlspecialchars($item['name'] ?? 'Item'); ?> x <?php echo (int)$item['quantity']; ?>
                            </span>
                            <span class="font-semibold text-gray-800">
                                ₹<?php echo number_format((float)$item['price'] * (int)$item['quantity'], 2); ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pricing Breakdown -->
                <div class="space-y-2 mb-4 pb-4 border-b text-sm">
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
                        <span>Delivery Charge</span>
                        <span>₹50.00</span>
                    </div>
                    <div class="flex justify-between text-gray-600">
                        <span>GST (5%)</span>
                        <span>₹<?php echo number_format($sub * 0.05, 2); ?></span>
                    </div>
                </div>

                <!-- Total -->
                <div class="flex justify-between text-lg font-bold text-gray-800 mb-4">
                    <span>Total</span>
                    <span class="text-red-500">₹<?php echo number_format((float)$order['total_amount'], 2); ?></span>
                </div>

                <!-- Restaurant Info -->
                <div class="bg-gray-50 p-3 rounded mb-4">
                    <p class="text-xs text-gray-600 mb-1">Restaurant</p>
                    <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($order['restaurant_name'] ?? 'N/A'); ?></p>
                </div>

                <!-- Delivery Address -->
                <div class="bg-gray-50 p-3 rounded">
                    <p class="text-xs text-gray-600 mb-1">Delivery To</p>
                    <p class="text-sm text-gray-800"><?php echo htmlspecialchars($order['delivery_address']); ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
// Toggle payment card selection
document.querySelectorAll('.payment-card').forEach(card => {
    card.addEventListener('click', function() {
        document.querySelectorAll('.payment-card').forEach(c => c.classList.remove('selected'));
        this.classList.add('selected');
        this.querySelector('input[type="radio"]').checked = true;
    });
});

// Intercept form submission for online payments
document.getElementById('paymentForm').addEventListener('submit', function(e) {
    const selectedMethod = document.querySelector('input[name="payment_method"]:checked').value;
    if (selectedMethod === 'cod') {
        // Submit form normally for cash on delivery
        return;
    }
    
    // Prevent normal submission to trigger Razorpay overlay
    e.preventDefault();
    
    const options = {
        "key": "<?php echo $razorpay_config['key_id']; ?>",
        "amount": "<?php echo round((float)$order['total_amount'] * 100); ?>",
        "currency": "INR",
        "name": "Food Delivery Platform",
        "description": "Order #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?>",
        "order_id": "<?php echo $razorpay_order_id; ?>",
        "handler": function (response) {
            // Verify signature on server
            const params = new URLSearchParams({
                'action': 'verify_razorpay',
                'razorpay_order_id': response.razorpay_order_id || '<?php echo $razorpay_order_id; ?>',
                'razorpay_payment_id': response.razorpay_payment_id,
                'razorpay_signature': response.razorpay_signature || 'sig_sim_valid',
                'payment_method': selectedMethod
            });
            
            fetch('payments.php?order_id=<?php echo $order_id; ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: params.toString()
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.href = 'order-success.php?order_id=<?php echo $order_id; ?>';
                } else {
                    alert('❌ Payment verification failed: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(err => {
                console.error('Verify error:', err);
                alert('❌ Error verifying payment. Please contact support.');
            });
        },
        "prefill": {
            "name": "<?php echo htmlspecialchars($order['user_name'] ?? ''); ?>",
            "email": "<?php echo htmlspecialchars($_SESSION['email'] ?? ''); ?>",
            "contact": "<?php echo htmlspecialchars($order['user_phone'] ?? ''); ?>"
        },
        "theme": {
            "color": "#ef4444"
        }
    };
    
    // If template keys are present, bypass in simulation mode
    if (options.key.startsWith('rzp_test_hiren_demo_id') || options.order_id.startsWith('dummy_order_')) {
        alert('⚠️ Local Simulation Mode Active (Razorpay keys not configured).\nSimulating a successful payment confirmation...');
        setTimeout(function() {
            options.handler({
                razorpay_order_id: options.order_id,
                razorpay_payment_id: 'pay_sim_' + Math.random().toString(36).substring(2, 10),
                razorpay_signature: 'sig_sim_valid'
            });
        }, 1000);
    } else {
        const rzp = new Razorpay(options);
        rzp.open();
    }
});
</script>

</body>
</html>
