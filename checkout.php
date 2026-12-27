<?php
/**
 * Checkout Page
 * Review order, enter delivery address, proceed to payment
 */

// SAFETY MODE: Enable error reporting for production stability
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/middleware/auth.php';

$is_logged_in = isset($_SESSION['user_id']);
$user_id = (int)($_SESSION['user_id'] ?? 0);
$user_name = $_SESSION['name'] ?? 'Guest';
$user_address = $_SESSION['address'] ?? '';
$user_phone = $_SESSION['phone'] ?? '';

$pdo = getPDO();
$cart_details = [];
$cart_total = 0;
$delivery_charge = 50;
$tax_rate = 0.05;

// Get cart details from database
if ($is_logged_in) {
    try {
        // Get user's cart
        $stmt = $pdo->prepare('SELECT id FROM cart WHERE user_id = ?');
        $stmt->execute([$user_id]);
        $cart = $stmt->fetch();
        
        if ($cart) {
            $cart_id = (int)$cart['id'];
            
            // Fetch cart items with food details
            $stmt = $pdo->prepare("
                SELECT ci.food_item_id, ci.quantity,
                       fi.name, fi.price, fi.restaurant_id,
                       r.name AS restaurant_name
                FROM cart_items ci
                JOIN food_items fi ON ci.food_item_id = fi.id
                JOIN restaurants r ON fi.restaurant_id = r.id
                WHERE ci.cart_id = ? AND fi.status = 'active'
                ORDER BY ci.created_at DESC
            ");
            $stmt->execute([$cart_id]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Build cart details
            foreach ($items as $item) {
                $subtotal = (float)$item['price'] * (int)$item['quantity'];
                $cart_total += $subtotal;
                $cart_details[] = [
                    'food_id' => (int)$item['food_item_id'],
                    'name' => $item['name'],
                    'price' => (float)$item['price'],
                    'quantity' => (int)$item['quantity'],
                    'subtotal' => $subtotal,
                    'restaurant' => $item['restaurant_name'],
                    'restaurant_id' => (int)$item['restaurant_id']
                ];
            }
        }
    } catch (Exception $e) {
        error_log('Checkout cart fetch error: ' . $e->getMessage());
    }
}

// Get user's saved addresses
$saved_addresses = [];
if ($is_logged_in) {
    try {
        $stmt = $pdo->prepare('SELECT * FROM delivery_addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC');
        $stmt->execute([$user_id]);
        $saved_addresses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log('Address fetch error: ' . $e->getMessage());
    }
}

$tax_amount = ($cart_total + $delivery_charge) * $tax_rate;
$grand_total = $cart_total + $delivery_charge + $tax_amount;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Food Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="animations.css">
    <link rel="stylesheet" href="components.css">
    <style>
        .checkout-section {
            background: white;
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
            margin-bottom: 2rem;
        }
        .address-card {
            border: 2px solid #e5e7eb;
            border-radius: 0.75rem;
            padding: 1.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 1rem;
        }
        .address-card:hover {
            border-color: #ef4444;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.15);
        }
        .address-card.selected {
            border-color: #ef4444;
            background: rgba(239, 68, 68, 0.05);
        }
        .cart-item-card {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #f3f4f6;
        }
        .cart-item-card:last-child {
            border-bottom: none;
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

<div class="max-w-7xl mx-auto py-8 px-4">
    <div class="mb-6">
        <h1 class="text-4xl font-bold mb-2">🛒 Checkout</h1>
        <p class="text-gray-600">Review your order and delivery details</p>
    </div>

    <?php if (!$is_logged_in): ?>
        <div class="checkout-section text-center">
            <div class="text-6xl mb-4">🔒</div>
            <h2 class="text-2xl font-bold mb-4">Please Login to Continue</h2>
            <p class="text-gray-600 mb-6">You need to be logged in to place an order</p>
            <a href="login.php?redirect=checkout.php" class="inline-block bg-red-500 text-white px-8 py-3 rounded-lg hover:bg-red-600 font-semibold">
                Login Now
            </a>
        </div>
    <?php elseif (empty($cart_details)): ?>
        <div class="checkout-section text-center">
            <div class="text-6xl mb-4">🛒</div>
            <h2 class="text-2xl font-bold mb-4">Your Cart is Empty</h2>
            <p class="text-gray-600 mb-6">Add some delicious food to your cart first!</p>
            <a href="restaurants.php" class="inline-block bg-red-500 text-white px-8 py-3 rounded-lg hover:bg-red-600 font-semibold">
                Browse Restaurants
            </a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left Column: Delivery Address & Order Items -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Delivery Address Section -->
                <div class="checkout-section">
                    <h2 class="text-2xl font-bold mb-6 flex items-center gap-2">
                        📍 Delivery Address
                    </h2>
                    
                    <!-- Saved Addresses -->
                    <?php if (!empty($saved_addresses)): ?>
                        <div class="mb-6">
                            <h3 class="font-semibold mb-4 text-gray-700">Saved Addresses</h3>
                            <?php foreach ($saved_addresses as $addr): ?>
                                <div class="address-card" onclick="selectAddress(<?php echo htmlspecialchars(json_encode($addr)); ?>, this)">
                                    <div class="flex justify-between items-start mb-2">
                                        <div class="flex-1">
                                            <div class="font-semibold text-lg mb-1"><?php echo htmlspecialchars($addr['address_line1']); ?></div>
                                            <?php if (!empty($addr['address_line2'])): ?>
                                                <div class="text-gray-600 mb-1"><?php echo htmlspecialchars($addr['address_line2']); ?></div>
                                            <?php endif; ?>
                                            <div class="text-gray-600 text-sm">
                                                <?php echo htmlspecialchars($addr['city'] . ', ' . $addr['state'] . ' - ' . $addr['zip_code']); ?>
                                            </div>
                                        </div>
                                        <?php if ($addr['is_default']): ?>
                                            <span class="bg-red-100 text-red-700 px-3 py-1 rounded-full text-xs font-semibold">Default</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- New Address Form -->
                    <div class="border-t pt-6">
                        <h3 class="font-semibold mb-4 text-gray-700"><?php echo empty($saved_addresses) ? 'Enter Delivery Address' : 'Or Add New Address'; ?></h3>
                        <form id="addressForm" class="space-y-4">
                            <div>
                                <label class="block text-gray-700 font-semibold mb-2">Address Line 1 *</label>
                                <input type="text" name="address_line1" id="address_line1" 
                                       value="<?php echo htmlspecialchars($user_address); ?>"
                                       class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500" 
                                       required>
                            </div>
                            <div>
                                <label class="block text-gray-700 font-semibold mb-2">Address Line 2</label>
                                <input type="text" name="address_line2" id="address_line2"
                                       class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500">
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-gray-700 font-semibold mb-2">City *</label>
                                    <input type="text" name="city" id="city" 
                                           class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500" 
                                           required>
                                </div>
                                <div>
                                    <label class="block text-gray-700 font-semibold mb-2">State *</label>
                                    <input type="text" name="state" id="state"
                                           class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500" 
                                           required>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-gray-700 font-semibold mb-2">ZIP Code *</label>
                                    <input type="text" name="zip_code" id="zip_code"
                                           class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500" 
                                           required>
                                </div>
                                <div>
                                    <label class="block text-gray-700 font-semibold mb-2">Phone Number *</label>
                                    <input type="tel" name="phone" id="phone" 
                                           value="<?php echo htmlspecialchars($user_phone); ?>"
                                           class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500" 
                                           required>
                                </div>
                            </div>
                            <div>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="save_address" id="save_address" class="w-5 h-5">
                                    <span class="text-gray-700">Save this address for future orders</span>
                                </label>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Order Items Section -->
                <div class="checkout-section">
                    <h2 class="text-2xl font-bold mb-6 flex items-center gap-2">
                        🍽️ Order Summary
                    </h2>
                    <div class="space-y-2">
                        <?php 
                        $restaurant_ids = array_unique(array_column($cart_details, 'restaurant_id'));
                        if (count($restaurant_ids) > 1): ?>
                            <div class="bg-yellow-50 border border-yellow-200 p-4 rounded-lg mb-4">
                                <p class="text-yellow-800 font-semibold">⚠️ Items from multiple restaurants detected. Please order from one restaurant at a time.</p>
                            </div>
                        <?php endif; ?>
                        
                        <?php foreach ($cart_details as $item): ?>
                            <div class="cart-item-card">
                                <div class="flex-1">
                                    <div class="font-semibold text-lg"><?php echo htmlspecialchars($item['name']); ?></div>
                                    <div class="text-gray-600 text-sm"><?php echo htmlspecialchars($item['restaurant']); ?></div>
                                </div>
                                <div class="text-right">
                                    <div class="text-gray-600 text-sm">Qty: <?php echo $item['quantity']; ?></div>
                                    <div class="font-bold text-lg">₹<?php echo number_format($item['subtotal'], 2); ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Right Column: Order Total & Payment -->
            <div class="lg:col-span-1">
                <div class="checkout-section sticky top-20">
                    <h2 class="text-2xl font-bold mb-6">Order Total</h2>
                    
                    <div class="space-y-4 mb-6 pb-6 border-b">
                        <div class="flex justify-between text-gray-700">
                            <span>Subtotal</span>
                            <span class="font-semibold">₹<?php echo number_format($cart_total, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-700">
                            <span>Delivery Charge</span>
                            <span class="font-semibold">₹<?php echo number_format($delivery_charge, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-700">
                            <span>Tax (5%)</span>
                            <span class="font-semibold">₹<?php echo number_format($tax_amount, 2); ?></span>
                        </div>
                    </div>

                    <div class="flex justify-between text-2xl font-bold mb-6">
                        <span>Total</span>
                        <span class="text-red-500">₹<?php echo number_format($grand_total, 2); ?></span>
                    </div>

                    <button onclick="placeOrder()" 
                            class="w-full bg-red-500 text-white py-4 rounded-lg hover:bg-red-600 font-bold text-lg transition shadow-lg mb-4">
                        Place Order & Pay
                    </button>
                    
                    <a href="cart.php" class="block w-full text-center border-2 border-gray-300 text-gray-700 py-3 rounded-lg hover:bg-gray-50 font-semibold transition">
                        ← Back to Cart
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
let selectedAddress = null;

function selectAddress(address, element) {
    // Remove selected class from all
    document.querySelectorAll('.address-card').forEach(el => el.classList.remove('selected'));
    element.classList.add('selected');
    selectedAddress = address;
    
    // Fill form with selected address
    document.getElementById('address_line1').value = address.address_line1 || '';
    document.getElementById('address_line2').value = address.address_line2 || '';
    document.getElementById('city').value = address.city || '';
    document.getElementById('state').value = address.state || '';
    document.getElementById('zip_code').value = address.zip_code || '';
    document.getElementById('phone').value = address.phone || '';
}

async function placeOrder() {
    // Validate address
    const addressLine1 = document.getElementById('address_line1').value.trim();
    const city = document.getElementById('city').value.trim();
    const state = document.getElementById('state').value.trim();
    const zipCode = document.getElementById('zip_code').value.trim();
    const phone = document.getElementById('phone').value.trim();
    
    if (!addressLine1 || !city || !state || !zipCode || !phone) {
        alert('Please fill in all required address fields');
        return;
    }
    
    // Check if items from multiple restaurants
    const restaurantIds = <?php echo json_encode(array_unique(array_column($cart_details, 'restaurant_id'))); ?>;
    if (restaurantIds.length > 1) {
        alert('All items must be from the same restaurant. Please separate your order.');
        return;
    }
    
    const restaurantId = restaurantIds[0];
    
    // Prepare order data
    const orderItems = <?php echo json_encode(array_map(function($item) {
        return ['food_id' => $item['food_id'], 'quantity' => $item['quantity']];
    }, $cart_details)); ?>;
    
    const deliveryAddress = {
        address_line1: addressLine1,
        address_line2: document.getElementById('address_line2').value.trim(),
        city: city,
        state: state,
        zip_code: zipCode,
        phone: phone
    };
    
    const saveAddress = document.getElementById('save_address').checked;
    
    // Calculate total with delivery and tax
    const subtotal = <?php echo $cart_total; ?>;
    const deliveryCharge = <?php echo $delivery_charge; ?>;
    const taxRate = <?php echo $tax_rate; ?>;
    const taxAmount = (subtotal + deliveryCharge) * taxRate;
    const grandTotal = subtotal + deliveryCharge + taxAmount;
    
    // Show loading
    const btn = event.target;
    const originalText = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Placing Order...';
    
    try {
        // Place order
        const response = await fetch('orders.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                restaurant_id: restaurantId,
                items: orderItems,
                delivery_address: deliveryAddress,
                total_amount: grandTotal,
                save_address: saveAddress
            })
        });
        
        const data = await response.json();
        
        if (data.success || data.order) {
            // Save address if requested
            if (saveAddress) {
                try {
                    await fetch('profile.php?action=save_address', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(deliveryAddress)
                    });
                } catch (e) {
                    console.error('Address save error:', e);
                }
            }
            
            // Cart is automatically cleared by orders.php after successful order creation
            // But we can also clear it here as a backup
            try {
                await fetch('cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ action: 'clear' })
                });
            } catch (e) {
                console.error('Cart clear error:', e);
            }
            
            const orderId = data.order?.id || data.order_id;
            // Redirect to payment page
            window.location.href = `payments.php?order_id=${orderId}`;
        } else {
            alert('❌ Error: ' + (data.error || 'Failed to place order'));
            btn.disabled = false;
            btn.textContent = originalText;
        }
    } catch (err) {
        console.error('Order placement error:', err);
        alert('❌ Error placing order. Please try again.');
        btn.disabled = false;
        btn.textContent = originalText;
    }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
