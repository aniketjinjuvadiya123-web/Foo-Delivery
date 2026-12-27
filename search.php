<?php
/**
 * Search & Filter Page
 * Browse restaurants and menu items with advanced filtering
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

$pdo = getPDO();
$is_logged_in = isset($_SESSION['user_id']) && !empty($_SESSION['logged_in']);

// Get search parameters
$search_query = trim($_GET['q'] ?? '');
$min_price = sanitize_int($_GET['min_price'] ?? 0);
$max_price = sanitize_int($_GET['max_price'] ?? 999);
$min_rating = sanitize_float($_GET['min_rating'] ?? 0);
$cuisine = trim($_GET['cuisine'] ?? '');
$sort_by = trim($_GET['sort_by'] ?? 'rating');
$type = $_GET['type'] ?? 'restaurant'; // restaurant or menu

// Helper to sanitize input
if (!function_exists('sanitize_int')) {
    function sanitize_int($val) {
        return filter_var($val, FILTER_SANITIZE_NUMBER_INT);
    }
}

if (!function_exists('sanitize_float')) {
    function sanitize_float($val) {
        return filter_var($val, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    }
}

// Build SQL based on filters
$results = [];
$search_term = "%{$search_query}%";

if ($type === 'restaurant') {
    $sql = "SELECT id, name, location, description, image, rating, cuisine_types, 
                   delivery_time, delivery_charge, is_active
            FROM restaurants
            WHERE is_active = 1";
    $params = [];
    
    if ($search_query) {
        $sql .= " AND (name LIKE ? OR location LIKE ? OR description LIKE ? OR cuisine_types LIKE ?)";
        $params = [$search_term, $search_term, $search_term, $search_term];
    }
    
    if ($min_rating > 0) {
        $sql .= " AND rating >= ?";
        $params[] = $min_rating;
    }
    
    if ($cuisine) {
        $sql .= " AND cuisine_types LIKE ?";
        $params[] = "%{$cuisine}%";
    }
    
    switch ($sort_by) {
        case 'rating':
            $sql .= " ORDER BY rating DESC";
            break;
        case 'delivery_time':
            $sql .= " ORDER BY delivery_time ASC";
            break;
        case 'delivery_charge':
            $sql .= " ORDER BY delivery_charge ASC";
            break;
        default:
            $sql .= " ORDER BY rating DESC";
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $sql = "SELECT fi.id, fi.name, fi.description, fi.price, fi.rating, fi.category,
                   fi.restaurant_id, r.name as restaurant_name, fi.prep_time, fi.image
            FROM food_items fi
            JOIN restaurants r ON fi.restaurant_id = r.id
            WHERE fi.status = 'active' AND r.is_active = 1";
    $params = [];
    
    if ($search_query) {
        $sql .= " AND (fi.name LIKE ? OR fi.description LIKE ? OR fi.category LIKE ?)";
        $params = [$search_term, $search_term, $search_term];
    }
    
    $sql .= " AND fi.price BETWEEN ? AND ?";
    $params[] = $min_price;
    $params[] = $max_price;
    
    if ($min_rating > 0) {
        $sql .= " AND fi.rating >= ?";
        $params[] = $min_rating;
    }
    
    if ($cuisine) {
        $sql .= " AND fi.category LIKE ?";
        $params[] = "%{$cuisine}%";
    }
    
    switch ($sort_by) {
        case 'rating':
            $sql .= " ORDER BY fi.rating DESC";
            break;
        case 'price_low':
            $sql .= " ORDER BY fi.price ASC";
            break;
        case 'price_high':
            $sql .= " ORDER BY fi.price DESC";
            break;
        default:
            $sql .= " ORDER BY fi.rating DESC";
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get available cuisines for filter
$cuisine_stmt = $pdo->query("
    SELECT DISTINCT LOWER(cuisine_types) as cuisine 
    FROM restaurants 
    WHERE is_active = 1 
    ORDER BY cuisine ASC
");
$cuisines = $cuisine_stmt->fetchAll(PDO::FETCH_COLUMN);

// Get price range for menu items
if ($type === 'menu') {
    $price_stmt = $pdo->query("
        SELECT MIN(price) as min_p, MAX(price) as max_p 
        FROM food_items 
        WHERE status = 'active'
    ");
    $price_data = $price_stmt->fetch(PDO::FETCH_ASSOC);
    $global_min_price = (int)($price_data['min_p'] ?? 0);
    $global_max_price = (int)($price_data['max_p'] ?? 999);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search <?php echo $type === 'restaurant' ? 'Restaurants' : 'Menu Items'; ?> - Food Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="animations.css">
    <style>
        .filter-section {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid #e0e0e0;
        }
        .filter-title {
            font-weight: 600;
            margin-bottom: 12px;
            font-size: 16px;
        }
        .filter-input {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }
        .filter-input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        .result-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }
        .result-card {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid #e0e0e0;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .result-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transform: translateY(-4px);
        }
        .result-image {
            width: 100%;
            height: 200px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
        }
        .result-content {
            padding: 15px;
        }
        .result-name {
            font-weight: 600;
            font-size: 16px;
            margin-bottom: 6px;
            color: #333;
        }
        .result-desc {
            font-size: 13px;
            color: #666;
            margin-bottom: 10px;
            line-height: 1.4;
        }
        .result-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
            color: #888;
        }
        .rating-badge {
            background: #4CAF50;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: 600;
        }
        .price-badge {
            background: #FF9800;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
        }
    </style>
</head>
<body class="bg-gray-50">

<?php include __DIR__ . '/includes/header.php'; ?>

<div class="container mx-auto px-4 py-8">
    <!-- Search Header -->
    <div class="mb-8">
        <h1 class="text-4xl font-bold mb-2">
            <?php echo $type === 'restaurant' ? '🏪 Search Restaurants' : '🍽️ Search Menu Items'; ?>
        </h1>
        <p class="text-gray-600">
            <?php echo count($results); ?> result<?php echo count($results) !== 1 ? 's' : ''; ?> found
            <?php if ($search_query): ?> for "<?php echo htmlspecialchars($search_query); ?>"<?php endif; ?>
        </p>
    </div>

    <!-- Main Content -->
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
        
        <!-- Sidebar Filters -->
        <div class="lg:col-span-1">
            <div class="sticky top-20">
                <h2 class="text-xl font-bold mb-6">Filters</h2>
                
                <form method="get" class="space-y-4">
                    <input type="hidden" name="type" value="<?php echo htmlspecialchars($type); ?>">
                    
                    <!-- Search Input -->
                    <div class="filter-section">
                        <div class="filter-title">Search</div>
                        <input type="text" name="q" value="<?php echo htmlspecialchars($search_query); ?>" 
                               placeholder="Restaurant, food, cuisine..." class="filter-input">
                    </div>
                    
                    <!-- Rating Filter -->
                    <div class="filter-section">
                        <div class="filter-title">Minimum Rating</div>
                        <select name="min_rating" class="filter-input">
                            <option value="0" <?php echo $min_rating === 0 ? 'selected' : ''; ?>>All Ratings</option>
                            <option value="3" <?php echo $min_rating === 3 ? 'selected' : ''; ?>>⭐ 3+</option>
                            <option value="3.5" <?php echo $min_rating === 3.5 ? 'selected' : ''; ?>>⭐ 3.5+</option>
                            <option value="4" <?php echo $min_rating === 4 ? 'selected' : ''; ?>>⭐ 4+</option>
                            <option value="4.5" <?php echo $min_rating === 4.5 ? 'selected' : ''; ?>>⭐ 4.5+</option>
                        </select>
                    </div>
                    
                    <!-- Cuisine Filter -->
                    <div class="filter-section">
                        <div class="filter-title">Cuisine</div>
                        <select name="cuisine" class="filter-input">
                            <option value="">All Cuisines</option>
                            <?php foreach (array_unique($cuisines) as $c): ?>
                                <option value="<?php echo htmlspecialchars($c); ?>" 
                                        <?php echo $cuisine === $c ? 'selected' : ''; ?>>
                                    <?php echo ucfirst(htmlspecialchars($c)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Price Filter (for menu items) -->
                    <?php if ($type === 'menu'): ?>
                    <div class="filter-section">
                        <div class="filter-title">Price Range</div>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" name="min_price" value="<?php echo $min_price; ?>" 
                                   placeholder="Min" class="filter-input">
                            <input type="number" name="max_price" value="<?php echo $max_price; ?>" 
                                   placeholder="Max" class="filter-input">
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Sort By -->
                    <div class="filter-section">
                        <div class="filter-title">Sort By</div>
                        <select name="sort_by" class="filter-input">
                            <option value="rating" <?php echo $sort_by === 'rating' ? 'selected' : ''; ?>>Rating</option>
                            <?php if ($type === 'menu'): ?>
                                <option value="price_low" <?php echo $sort_by === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                                <option value="price_high" <?php echo $sort_by === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                            <?php else: ?>
                                <option value="delivery_time" <?php echo $sort_by === 'delivery_time' ? 'selected' : ''; ?>>Delivery Time</option>
                                <option value="delivery_charge" <?php echo $sort_by === 'delivery_charge' ? 'selected' : ''; ?>>Delivery Charge</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    
                    <!-- Type Toggle -->
                    <div class="filter-section">
                        <div class="filter-title">Search Type</div>
                        <div class="space-y-2">
                            <label class="flex items-center cursor-pointer">
                                <input type="radio" name="type" value="restaurant" 
                                       <?php echo $type === 'restaurant' ? 'checked' : ''; ?> 
                                       onchange="this.form.submit()" class="mr-2">
                                <span>Restaurants</span>
                            </label>
                            <label class="flex items-center cursor-pointer">
                                <input type="radio" name="type" value="menu" 
                                       <?php echo $type === 'menu' ? 'checked' : ''; ?> 
                                       onchange="this.form.submit()" class="mr-2">
                                <span>Menu Items</span>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Buttons -->
                    <div class="space-y-2 pt-4">
                        <button type="submit" class="w-full bg-red-500 text-white py-2 rounded-lg font-semibold hover:bg-red-600 transition">
                            🔍 Search
                        </button>
                        <a href="<?php echo $type === 'restaurant' ? 'restaurants.php' : 'index.php'; ?>" 
                           class="w-full block text-center bg-gray-200 text-gray-800 py-2 rounded-lg font-semibold hover:bg-gray-300 transition">
                            Clear
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Results -->
        <div class="lg:col-span-3">
            <?php if (empty($results)): ?>
                <div class="text-center py-12 bg-white rounded-lg border border-gray-200">
                    <div class="text-6xl mb-4">🔍</div>
                    <h3 class="text-2xl font-bold mb-2">No results found</h3>
                    <p class="text-gray-600">Try adjusting your filters or search terms</p>
                </div>
            <?php else: ?>
                <div class="result-grid">
                    <?php foreach ($results as $result): ?>
                        <div class="result-card" onclick="<?php echo $type === 'restaurant' ? 'window.location.href=\'menu.php?restaurant_id=' . $result['id'] . '\'' : 'addToCart(' . $result['id'] . ', \'' . htmlspecialchars($result['name']) . '\', ' . $result['price'] . ')'; ?>">
                            <div class="result-image h-48 w-full overflow-hidden flex items-center justify-center bg-gray-100">
                                <?php if (!empty($result['image'])): ?>
                                    <img src="<?php echo htmlspecialchars($result['image']); ?>" alt="<?php echo htmlspecialchars($result['name']); ?>" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <span class="text-4xl"><?php echo $type === 'restaurant' ? '🏪' : '🍽️'; ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="result-content">
                                <div class="result-name"><?php echo htmlspecialchars($result['name']); ?></div>
                                <div class="result-desc">
                                    <?php echo htmlspecialchars(substr($result['description'] ?? '', 0, 80)); ?>...
                                </div>
                                <div class="result-meta">
                                    <span class="rating-badge">⭐ <?php echo $result['rating']; ?></span>
                                    <?php if ($type === 'menu'): ?>
                                        <span class="price-badge">₹<?php echo number_format($result['price'], 0); ?></span>
                                    <?php else: ?>
                                        <span class="text-sm">⏱️ <?php echo $result['delivery_time']; ?>min</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
