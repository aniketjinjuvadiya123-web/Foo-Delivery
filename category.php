<?php
/**
 * Category Page
 * Display all food items in a specific category
 * URL: category.php?slug=pizza
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

$is_logged_in = isset($_SESSION['user_id']) && !empty($_SESSION['logged_in']);
$user_id = (int)($_SESSION['user_id'] ?? 0);
$pdo = getPDO();

// Get category slug from URL
$slug = $_GET['slug'] ?? '';
if (empty($slug)) {
    header('Location: index.php');
    exit;
}

// Convert slug to category name (e.g., pizza -> Pizza)
$category_name = ucfirst(strtolower($slug));

// Fetch foods from this category across all restaurants
$foods = [];
$category_info = null;

try {
    // Fetch category info (get first matching category for header)
    $stmt = $pdo->prepare("
        SELECT mc.id, mc.name, mc.description, COUNT(fi.id) as food_count
        FROM menu_categories mc
        LEFT JOIN food_items fi ON mc.id = fi.category_id AND fi.status = 'active'
        WHERE LOWER(mc.name) = LOWER(?)
        GROUP BY mc.id, mc.name, mc.description
        LIMIT 1
    ");
    $stmt->execute([$category_name]);
    $category_info = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$category_info) {
        // If exact match not found, try loose match
        $stmt = $pdo->prepare("
            SELECT mc.id, mc.name, mc.description, COUNT(fi.id) as food_count
            FROM menu_categories mc
            LEFT JOIN food_items fi ON mc.id = fi.category_id AND fi.status = 'active'
            WHERE mc.name LIKE ?
            GROUP BY mc.id, mc.name, mc.description
            LIMIT 1
        ");
        $stmt->execute(['%' . $category_name . '%']);
        $category_info = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Fetch all foods in this category
    if ($category_info) {
        $category_id = $category_info['id'];
        
        $stmt = $pdo->prepare("
            SELECT fi.id, fi.name, fi.price, fi.description, fi.image,
                   fi.restaurant_id, r.name as restaurant_name, r.rating,
                   r.location, r.delivery_time
            FROM food_items fi
            JOIN restaurants r ON fi.restaurant_id = r.id
            WHERE fi.category_id = ? AND fi.status = 'active'
            ORDER BY r.rating DESC, fi.name ASC
        ");
        $stmt->execute([$category_id]);
        $foods = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    error_log('Category fetch error: ' . $e->getMessage());
}

// Default category name if not found in database
if (!$category_info) {
    $category_info = [
        'id' => 0,
        'name' => $category_name,
        'description' => 'Browse ' . $category_name . ' items',
        'food_count' => count($foods)
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($category_info['name']); ?> - Food Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="components.css">
    <style>
        .food-card {
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .food-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        .category-header {
            background: linear-gradient(135deg, #ff6b35 0%, #f97316 100%);
        }
    </style>
</head>
<body class="bg-gray-50">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/notifications.php'; ?>
<?php include __DIR__ . '/includes/cart_sidebar.php'; ?>

<!-- Category Header -->
<div class="category-header text-white py-8">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex items-center space-x-4 mb-4">
            <a href="index.php" class="text-white hover:text-gray-100">
                <i class="fas fa-home"></i> Home
            </a>
            <span>/</span>
            <span><?php echo htmlspecialchars($category_info['name']); ?></span>
        </div>
        <h1 class="text-4xl font-bold mb-2"><?php echo htmlspecialchars($category_info['name']); ?></h1>
        <p class="text-gray-100 text-lg"><?php echo htmlspecialchars($category_info['description'] ?? ''); ?></p>
        <p class="text-sm mt-2 text-gray-200">
            <i class="fas fa-utensils"></i> <?php echo count($foods); ?> items available
        </p>
    </div>
</div>

<!-- Foods Grid -->
<div class="max-w-7xl mx-auto px-4 py-12">
    <?php if (count($foods) > 0): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php foreach ($foods as $food): ?>
                <div class="food-card bg-white rounded-xl overflow-hidden shadow-md">
                    <!-- Food Image -->
                    <div class="relative h-48 bg-gray-200 overflow-hidden">
                        <?php if (!empty($food['image'])): ?>
                            <img src="<?php echo htmlspecialchars($food['image']); ?>" 
                                 alt="<?php echo htmlspecialchars($food['name']); ?>"
                                 class="w-full h-full object-cover">
                        <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center bg-gradient-to-br from-red-100 to-orange-100">
                                <i class="fas fa-utensils text-4xl text-red-400"></i>
                            </div>
                        <?php endif; ?>
                        <div class="absolute top-3 right-3 bg-red-500 text-white px-3 py-1 rounded-full text-sm font-semibold">
                            ₹<?php echo number_format((float)$food['price'], 2); ?>
                        </div>
                    </div>

                    <!-- Food Details -->
                    <div class="p-4">
                        <h3 class="text-lg font-bold text-gray-800 mb-2">
                            <?php echo htmlspecialchars($food['name']); ?>
                        </h3>
                        
                        <p class="text-gray-600 text-sm mb-3 line-clamp-2">
                            <?php echo htmlspecialchars($food['description'] ?? 'Delicious food item'); ?>
                        </p>

                        <!-- Restaurant Info -->
                        <div class="mb-4 pb-4 border-b">
                            <div class="flex items-center justify-between text-sm">
                                <div class="flex items-center space-x-2">
                                    <i class="fas fa-store text-gray-500"></i>
                                    <span class="font-semibold text-gray-700">
                                        <?php echo htmlspecialchars($food['restaurant_name']); ?>
                                    </span>
                                </div>
                                <div class="flex items-center space-x-1 text-yellow-500">
                                    <i class="fas fa-star"></i>
                                    <span class="font-semibold text-gray-700">
                                        <?php echo number_format((float)$food['rating'], 1); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="text-xs text-gray-500 mt-1">
                                <i class="fas fa-clock"></i> <?php echo htmlspecialchars($food['delivery_time']); ?>
                            </div>
                        </div>

                        <!-- Add to Cart Button -->
                        <button onclick="addToCart(<?php echo (int)$food['id']; ?>, '<?php echo htmlspecialchars($food['name']); ?>')" 
                                class="w-full bg-gradient-to-r from-red-500 to-orange-500 hover:from-red-600 hover:to-orange-600 text-white font-bold py-2 px-4 rounded-lg transition-all duration-300 transform hover:scale-105 flex items-center justify-center space-x-2">
                            <i class="fas fa-shopping-cart"></i>
                            <span>Add to Cart</span>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="bg-white rounded-lg shadow-md p-12 text-center">
            <div class="text-6xl text-gray-300 mb-4">
                <i class="fas fa-inbox"></i>
            </div>
            <h3 class="text-2xl font-bold text-gray-800 mb-2">No items found</h3>
            <p class="text-gray-600 mb-6">There are no food items in this category yet.</p>
            <a href="index.php" class="inline-block bg-red-500 hover:bg-red-600 text-white font-bold py-2 px-6 rounded-lg transition-all">
                <i class="fas fa-arrow-left"></i> Back to Home
            </a>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
// Add to Cart Function (AJAX)
function addToCart(foodId, foodName) {
    <?php if (!$is_logged_in): ?>
        // Show login modal if not logged in
        showLoginModal();
        return;
    <?php endif; ?>

    const btn = event.target.closest('button');
    const originalContent = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';

    fetch('add_to_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            food_id: foodId,
            quantity: 1
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            btn.innerHTML = '<i class="fas fa-check"></i> Added!';
            btn.classList.add('bg-green-500', 'hover:bg-green-600');
            btn.classList.remove('from-red-500', 'to-orange-500', 'hover:from-red-600', 'hover:to-orange-600');
            
            // Update cart count in header
            updateCartCount();
            
            // Show success notification
            showNotification(foodName + ' added to cart!', 'success');
            
            // Reset button after 2 seconds
            setTimeout(() => {
                btn.disabled = false;
                btn.innerHTML = originalContent;
                btn.classList.remove('bg-green-500', 'hover:bg-green-600');
                btn.classList.add('from-red-500', 'to-orange-500', 'hover:from-red-600', 'hover:to-orange-600');
            }, 2000);
        } else {
            showNotification(data.error || 'Failed to add to cart', 'error');
            btn.disabled = false;
            btn.innerHTML = originalContent;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error adding to cart', 'error');
        btn.disabled = false;
        btn.innerHTML = originalContent;
    });
}

// Update cart count in header
function updateCartCount() {
    fetch('api/get_cart_count.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const cartBadge = document.getElementById('cart-count');
                if (cartBadge) {
                    cartBadge.textContent = data.count;
                    cartBadge.style.display = data.count > 0 ? 'inline-block' : 'none';
                }
            }
        })
        .catch(error => console.error('Error updating cart count:', error));
}

// Show notification function
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 px-6 py-3 rounded-lg text-white font-semibold z-50 animate-pulse ${
        type === 'success' ? 'bg-green-500' :
        type === 'error' ? 'bg-red-500' :
        'bg-blue-500'
    }`;
    notification.textContent = message;
    document.body.appendChild(notification);
    
    setTimeout(() => notification.remove(), 3000);
}

// Show login modal function
function showLoginModal() {
    const modal = document.getElementById('loginModal');
    if (modal) {
        modal.style.display = 'flex';
    }
}
</script>

</body>
</html>
