<?php
/**
 * Search & Filter API
 * Provides restaurant and menu item search with multiple filters
 * 
 * API Endpoints:
 * - GET /api/search.php?q=search_term - search restaurants and items
 * - GET /api/search.php?type=restaurant&filters=... - filtered restaurant search
 * - GET /api/search.php?type=menu&restaurant_id=X&filters=... - filtered menu search
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers/errors.php';
require_once __DIR__ . '/../helpers/validation.php';

header('Content-Type: application/json');

$pdo = getPDO();
if (!$pdo) {
    apiError('Database connection failed', 'DB_ERROR', 500);
}

$type = $_GET['type'] ?? 'all'; // all, restaurant, menu
$search_query = trim($_GET['q'] ?? '');
$restaurant_id = sanitize_int($_GET['restaurant_id'] ?? null);

// Parse filter parameters
$filters = [
    'min_price' => sanitize_float($_GET['min_price'] ?? 0),
    'max_price' => sanitize_float($_GET['max_price'] ?? 999),
    'min_rating' => sanitize_float($_GET['min_rating'] ?? 0),
    'max_rating' => sanitize_float($_GET['max_rating'] ?? 5),
    'cuisine' => trim($_GET['cuisine'] ?? ''),
    'sort_by' => trim($_GET['sort_by'] ?? 'relevance'), // relevance, rating, price_low, price_high, delivery_time
    'limit' => sanitize_int($_GET['limit'] ?? 20),
    'offset' => sanitize_int($_GET['offset'] ?? 0)
];

try {
    $results = [];
    
    // ============================================================================
    // RESTAURANT SEARCH
    // ============================================================================
    if (in_array($type, ['restaurant', 'all'])) {
        $sql = "SELECT id, name, location, description, image, rating, cuisine_types, 
                       delivery_time, delivery_charge, is_active, created_at
                FROM restaurants
                WHERE is_active = 1";
        $params = [];
        
        // Add search term
        if ($search_query) {
            $sql .= " AND (name LIKE ? OR location LIKE ? OR description LIKE ? OR cuisine_types LIKE ?)";
            $search_term = "%{$search_query}%";
            $params = array_fill(0, 4, $search_term);
        }
        
        // Add rating filter
        if ($filters['min_rating'] > 0) {
            $sql .= " AND rating >= ?";
            $params[] = $filters['min_rating'];
        }
        
        // Add cuisine filter
        if ($filters['cuisine']) {
            $sql .= " AND cuisine_types LIKE ?";
            $params[] = "%{$filters['cuisine']}%";
        }
        
        // Sorting
        switch ($filters['sort_by']) {
            case 'rating':
                $sql .= " ORDER BY rating DESC";
                break;
            case 'delivery_time':
                $sql .= " ORDER BY delivery_time ASC";
                break;
            default:
                $sql .= " ORDER BY rating DESC, name ASC";
        }
        
        $sql .= " LIMIT ? OFFSET ?";
        $params[] = $filters['limit'];
        $params[] = $filters['offset'];
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $restaurants = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format restaurant results
        $results['restaurants'] = array_map(function($r) {
            return [
                'id' => (int)$r['id'],
                'name' => $r['name'],
                'location' => $r['location'],
                'description' => $r['description'],
                'rating' => (float)$r['rating'],
                'cuisine_types' => $r['cuisine_types'],
                'delivery_time' => (int)$r['delivery_time'],
                'delivery_charge' => (float)$r['delivery_charge'],
                'image' => !empty($r['image']) ? $r['image'] : "assets/images/restaurant-placeholder.jpg"
            ];
        }, $restaurants);
    }
    
    // ============================================================================
    // MENU/FOOD ITEMS SEARCH
    // ============================================================================
    if (in_array($type, ['menu', 'all'])) {
        $sql = "SELECT fi.id, fi.name, fi.description, fi.price, fi.rating, 
                       fi.category, fi.restaurant_id, r.name as restaurant_name,
                       fi.prep_time, fi.status, fi.image
                FROM food_items fi
                JOIN restaurants r ON fi.restaurant_id = r.id
                WHERE fi.status = 'active' AND r.is_active = 1";
        $params = [];
        
        // Filter by restaurant if specified
        if ($restaurant_id) {
            $sql .= " AND fi.restaurant_id = ?";
            $params[] = $restaurant_id;
        }
        
        // Add search term
        if ($search_query) {
            $sql .= " AND (fi.name LIKE ? OR fi.description LIKE ? OR fi.category LIKE ?)";
            $search_term = "%{$search_query}%";
            $params = array_merge($params, [$search_term, $search_term, $search_term]);
        }
        
        // Add price filter
        $sql .= " AND fi.price BETWEEN ? AND ?";
        $params[] = $filters['min_price'];
        $params[] = $filters['max_price'];
        
        // Add rating filter
        if ($filters['min_rating'] > 0) {
            $sql .= " AND fi.rating >= ?";
            $params[] = $filters['min_rating'];
        }
        
        // Add category/cuisine filter
        if ($filters['cuisine']) {
            $sql .= " AND fi.category LIKE ?";
            $params[] = "%{$filters['cuisine']}%";
        }
        
        // Sorting
        switch ($filters['sort_by']) {
            case 'rating':
                $sql .= " ORDER BY fi.rating DESC, fi.name ASC";
                break;
            case 'price_low':
                $sql .= " ORDER BY fi.price ASC";
                break;
            case 'price_high':
                $sql .= " ORDER BY fi.price DESC";
                break;
            case 'delivery_time':
                $sql .= " ORDER BY fi.prep_time ASC";
                break;
            default:
                $sql .= " ORDER BY fi.rating DESC, fi.name ASC";
        }
        
        $sql .= " LIMIT ? OFFSET ?";
        $params[] = $filters['limit'];
        $params[] = $filters['offset'];
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format menu results
        $results['menu_items'] = array_map(function($item) {
            return [
                'id' => (int)$item['id'],
                'name' => $item['name'],
                'description' => $item['description'],
                'price' => (float)$item['price'],
                'rating' => (float)$item['rating'],
                'category' => $item['category'],
                'restaurant_id' => (int)$item['restaurant_id'],
                'restaurant_name' => $item['restaurant_name'],
                'prep_time' => (int)$item['prep_time'],
                'image' => !empty($item['image']) ? $item['image'] : "assets/images/food-placeholder.jpg"
            ];
        }, $items);
    }
    
    // ============================================================================
    // GET AVAILABLE FILTERS/FACETS
    // ============================================================================
if (isset($_GET['action']) && $_GET['action'] === 'get_filters') {
        // Get all cuisines/categories
        $stmt = $pdo->query("
            SELECT DISTINCT category as name
            FROM food_items
            WHERE status = 'active'
            ORDER BY category ASC
        ");
        $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Get price range
        $stmt = $pdo->query("
            SELECT MIN(price) as min_price, MAX(price) as max_price
            FROM food_items
            WHERE status = 'active'
        ");
        $price_range = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'categories' => $categories,
            'price_range' => [
                'min' => (float)($price_range['min_price'] ?? 0),
                'max' => (float)($price_range['max_price'] ?? 999)
            ],
            'sort_options' => [
                'relevance' => 'Relevance',
                'rating' => 'Rating',
                'price_low' => 'Price: Low to High',
                'price_high' => 'Price: High to Low',
                'delivery_time' => 'Fastest Delivery'
            ]
        ]);
        exit;
    }
    
    // Return results
    apiSuccess($results, 200, 'Search completed successfully');
    
} catch (Exception $e) {
    apiError('Search failed: ' . $e->getMessage(), 'SEARCH_ERROR', 500);
}
