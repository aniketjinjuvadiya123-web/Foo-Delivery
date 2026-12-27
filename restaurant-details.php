<?php
/**
 * Restaurant Details Page
 * Displays full restaurant profile with menu, hours, reviews, and order options
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

$restaurant_id = intval($_GET['id'] ?? 0);

if (!$restaurant_id) {
    header('Location: restaurants.php');
    exit;
}

try {
    $pdo = getPDO();
    if (!$pdo) throw new Exception('Database connection');
    
    // Get restaurant details
    $stmt = $pdo->prepare('
        SELECT * FROM restaurants 
        WHERE id = :id AND is_approved = 1
    ');
    $stmt->execute([':id' => $restaurant_id]);
    $restaurant = $stmt->fetch();
    
    if (!$restaurant) {
        header('Location: restaurants.php?error=Restaurant not found');
        exit;
    }
    
    // Get menu categories with items
    $menuStmt = $pdo->prepare('
        SELECT 
            mc.id, mc.name as category_name, mc.description,
            fi.id as item_id, fi.name, fi.price, fi.image, fi.description as item_desc
        FROM menu_categories mc
        LEFT JOIN food_items fi ON mc.id = fi.category_id 
            AND fi.restaurant_id = :rest_id 
            AND fi.status = "active"
        WHERE mc.restaurant_id = :rest_id
        ORDER BY mc.sort_order, mc.created_at, fi.name
    ');
    $menuStmt->execute([':rest_id' => $restaurant_id]);
    $menuData = $menuStmt->fetchAll();
    
    // Reorganize menu
    $categories = [];
    foreach ($menuData as $row) {
        $catId = $row['id'];
        if (!isset($categories[$catId])) {
            $categories[$catId] = [
                'id' => $catId,
                'name' => $row['category_name'],
                'description' => $row['description'],
                'items' => []
            ];
        }
        if ($row['item_id']) {
            $categories[$catId]['items'][] = $row;
        }
    }
    
    // Get hours
    $hoursStmt = $pdo->prepare('
        SELECT * FROM restaurant_hours 
        WHERE restaurant_id = :rest_id
        ORDER BY FIELD(day_of_week, "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday")
    ');
    $hoursStmt->execute([':rest_id' => $restaurant_id]);
    $hours = $hoursStmt->fetchAll();
    
    // Get reviews
    $reviewsStmt = $pdo->prepare('
        SELECT 
            rr.id, rr.rating, rr.comment, rr.created_at,
            u.name as reviewer_name
        FROM restaurant_reviews rr
        JOIN users u ON rr.user_id = u.id
        WHERE rr.restaurant_id = :rest_id
        ORDER BY rr.created_at DESC
        LIMIT 10
    ');
    $reviewsStmt->execute([':rest_id' => $restaurant_id]);
    $reviews = $reviewsStmt->fetchAll();
    
    // Get cuisines
    $cuisStmt = $pdo->prepare('SELECT cuisine_type FROM restaurant_cuisines WHERE restaurant_id = :rest_id');
    $cuisStmt->execute([':rest_id' => $restaurant_id]);
    $cuisines = $cuisStmt->fetchAll(PDO::FETCH_COLUMN);
    
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
}

$user_id = $_SESSION['user_id'] ?? null;
$is_favorite = false;

if ($user_id) {
    $favStmt = $pdo->prepare('SELECT id FROM restaurant_favorites WHERE user_id = :uid AND restaurant_id = :rid');
    $favStmt->execute([':uid' => $user_id, ':rid' => $restaurant_id]);
    $is_favorite = $favStmt->fetch() !== false;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($restaurant['name']); ?> - Food Delivery</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .restaurant-hero {
            background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('<?php echo !empty($restaurant['image']) ? htmlspecialchars($restaurant['image']) : 'assets/images/hero-restaurants.jpg'; ?>') center/cover;
            color: white;
            padding: 60px 20px;
            text-align: center;
            min-height: 300px;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
        }

        .restaurant-header {
            background: white;
            padding: 30px 20px;
            border-bottom: 1px solid #eee;
        }

        .restaurant-info {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            align-items: center;
        }

        .restaurant-meta {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .rating {
            background: #ffc107;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: bold;
        }

        .favorites-btn {
            background: #ff6b6b;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }

        .favorites-btn.active {
            background: #c92a2a;
        }

        .menu-section {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .category-menu {
            margin-bottom: 40px;
        }

        .category-title {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 20px;
            color: #333;
            border-left: 4px solid #ff6b6b;
            padding-left: 10px;
        }

        .food-items {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }

        .food-card {
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            overflow: hidden;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .food-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .food-image {
            width: 100%;
            height: 180px;
            background: #f0f0f0;
            overflow: hidden;
        }

        .food-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .food-info {
            padding: 15px;
        }

        .food-name {
            font-weight: bold;
            margin-bottom: 5px;
        }

        .food-desc {
            font-size: 12px;
            color: #666;
            margin-bottom: 10px;
        }

        .food-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .food-price {
            font-size: 18px;
            font-weight: bold;
            color: #ff6b6b;
        }

        .add-to-cart-btn {
            background: #ff6b6b;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
        }

        .reviews-section {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .review-card {
            background: #f9f9f9;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 4px;
        }

        .review-rating {
            color: #ffc107;
            font-weight: bold;
        }

        .hours-table {
            width: 100%;
            border-collapse: collapse;
        }

        .hours-table td {
            padding: 10px;
            border-bottom: 1px solid #eee;
        }

        .hours-table tr:hover {
            background: #f9f9f9;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>

    <div class="restaurant-hero">
        <h1><?php echo htmlspecialchars($restaurant['name']); ?></h1>
    </div>

    <div class="restaurant-header">
        <div class="restaurant-info">
            <div>
                <h2><?php echo htmlspecialchars($restaurant['name']); ?></h2>
                <p><?php echo htmlspecialchars($restaurant['description']); ?></p>
                <p style="margin-top: 10px; color: #666;">
                    📍 <?php echo htmlspecialchars($restaurant['location']); ?>
                </p>
            </div>
            <div class="restaurant-meta">
                <div class="meta-item">
                    <span class="rating">★ <?php echo number_format($restaurant['rating'], 1); ?></span>
                </div>
                <div class="meta-item">
                    ⏱️ <?php echo htmlspecialchars($restaurant['delivery_time']); ?>
                </div>
                <?php if ($user_id): ?>
                <div class="meta-item">
                    <button class="favorites-btn <?php echo $is_favorite ? 'active' : ''; ?>" 
                            onclick="toggleFavorite(<?php echo $restaurant_id; ?>)">
                        ❤️ <?php echo $is_favorite ? 'Remove' : 'Add'; ?> to Favorites
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Operating Hours -->
    <div class="restaurant-header">
        <div class="restaurant-info" style="grid-template-columns: 1fr;">
            <div>
                <h3>Operating Hours</h3>
                <table class="hours-table">
                    <?php foreach ($hours as $hour): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($hour['day_of_week']); ?></td>
                        <td><?php echo htmlspecialchars($hour['open_time']); ?> - <?php echo htmlspecialchars($hour['close_time']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </div>
    </div>

    <!-- Menu -->
    <div class="menu-section">
        <h2 style="font-size: 28px; margin-bottom: 30px;">Menu</h2>
        
        <?php foreach ($categories as $category): ?>
        <div class="category-menu">
            <div class="category-title">
                <?php echo htmlspecialchars($category['name']); ?>
                <?php if ($category['description']): ?>
                <p style="font-size: 12px; color: #666; font-weight: normal; margin-top: 5px;">
                    <?php echo htmlspecialchars($category['description']); ?>
                </p>
                <?php endif; ?>
            </div>
            
            <div class="food-items">
                <?php foreach ($category['items'] as $item): ?>
                <div class="food-card">
                    <div class="food-image">
                        <?php if (!empty($item['image'])): ?>
                            <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                        <?php else: ?>
                            <img src="assets/images/food-placeholder.jpg" alt="<?php echo htmlspecialchars($item['name']); ?>" class="opacity-80">
                        <?php endif; ?>
                    </div>
                    
                    <div class="food-info">
                        <div class="food-name"><?php echo htmlspecialchars($item['name']); ?></div>
                        <div class="food-desc"><?php echo htmlspecialchars(substr($item['item_desc'] ?? '', 0, 100)); ?></div>
                        <div class="food-footer">
                            <span class="food-price">₹<?php echo number_format($item['price'], 2); ?></span>
                            <button class="add-to-cart-btn" onclick="addToCart(<?php echo $item['item_id']; ?>, '<?php echo htmlspecialchars($item['name']); ?>', <?php echo $item['price']; ?>)">
                                Add to Cart
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Reviews -->
    <div class="reviews-section">
        <h2 style="font-size: 24px; margin-bottom: 20px;">Reviews (<?php echo count($reviews); ?>)</h2>
        
        <?php if (empty($reviews)): ?>
        <p style="color: #999;">No reviews yet. Be the first to review!</p>
        <?php else: ?>
        <?php foreach ($reviews as $review): ?>
        <div class="review-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                <strong><?php echo htmlspecialchars($review['reviewer_name']); ?></strong>
                <span class="review-rating">★ <?php echo $review['rating']; ?>/5</span>
            </div>
            <p><?php echo htmlspecialchars($review['comment']); ?></p>
            <small style="color: #999;"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></small>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script>
        function addToCart(foodId, name, price) {
            if (!<?php echo $user_id ? 'true' : 'false'; ?>) {
                alert('Please login to add items to cart');
                window.location.href = 'login.php';
                return;
            }

            const formData = new FormData();
            formData.append('action', 'add');
            formData.append('food_item_id', foodId);
            formData.append('quantity', 1);

            fetch('add_to_cart.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(name + ' added to cart!');
                    // Optionally update cart display
                } else {
                    alert('Error: ' + (data.error || 'Failed to add to cart'));
                }
            })
            .catch(error => console.error('Error:', error));
        }

        function toggleFavorite(restaurantId) {
            const method = <?php echo $is_favorite ? 'true' : 'false'; ?> ? 'DELETE' : 'POST';
            
            fetch('api/favorites.php', {
                method: method,
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id: restaurantId})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert('Error: ' + (data.error || 'Failed'));
                }
            })
            .catch(error => console.error('Error:', error));
        }
    </script>
</body>
</html>
