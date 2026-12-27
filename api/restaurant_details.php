<?php
/**
 * Restaurant Details API
 * Endpoints:
 * GET /api/restaurants/{id} - Get complete restaurant details with menu, hours, reviews, etc.
 * GET /api/restaurants/{id}/menu - Get restaurant menu with categories
 * GET /api/restaurants/{id}/hours - Get operating hours
 * GET /api/restaurants/{id}/info - Get full info (cuisines, specials, FAQs)
 */

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers/response.php';

$method = strtoupper($_SERVER['REQUEST_METHOD']);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$parts = explode('/', trim($path, '/'));

// Extract restaurant ID and action
$restaurant_id = null;
$action = null;

for ($i = count($parts) - 1; $i >= 0; $i--) {
    if ($parts[$i] === 'restaurants' && isset($parts[$i + 1])) {
        $restaurant_id = intval($parts[$i + 1]);
        if (isset($parts[$i + 2])) {
            $action = $parts[$i + 2];
        }
        break;
    }
}

try {
    $pdo = getPDO();
    if (!$pdo) throw new Exception('Database connection failed');
    
    if ($method !== 'GET') {
        json_response(['error' => 'Only GET requests allowed'], 405);
    }
    
    if ($action === 'menu') {
        // Get restaurant menu with categories
        if (!$restaurant_id) {
            json_response(['error' => 'Restaurant ID required'], 400);
        }
        
        // Verify restaurant exists
        $restStmt = $pdo->prepare('SELECT id FROM restaurants WHERE id = :id AND is_approved = 1');
        $restStmt->execute([':id' => $restaurant_id]);
        if (!$restStmt->fetch()) {
            json_response(['error' => 'Restaurant not found'], 404);
        }
        
        // Get categories with items
        $stmt = $pdo->prepare('
            SELECT 
                mc.id as category_id, mc.name as category_name, mc.description as category_desc,
                mc.sort_order,
                fi.id as item_id, fi.name as item_name, fi.price, fi.image,
                fi.description as item_desc, fi.status
            FROM menu_categories mc
            LEFT JOIN food_items fi ON mc.id = fi.category_id AND fi.restaurant_id = :rest_id AND fi.status = "active"
            WHERE mc.restaurant_id = :rest_id
            ORDER BY mc.sort_order ASC, mc.created_at ASC, fi.name ASC
        ');
        $stmt->execute([':rest_id' => $restaurant_id]);
        $results = $stmt->fetchAll();
        
        // Reorganize into categories with items
        $categories = [];
        foreach ($results as $row) {
            $catId = $row['category_id'];
            if (!isset($categories[$catId])) {
                $categories[$catId] = [
                    'id' => $catId,
                    'name' => $row['category_name'],
                    'description' => $row['category_desc'],
                    'items' => []
                ];
            }
            
            if ($row['item_id']) {
                $categories[$catId]['items'][] = [
                    'id' => $row['item_id'],
                    'name' => $row['item_name'],
                    'price' => floatval($row['price']),
                    'image' => $row['image'],
                    'description' => $row['item_desc']
                ];
            }
        }
        
        json_response([
            'success' => true,
            'restaurant_id' => $restaurant_id,
            'categories' => array_values($categories)
        ]);
        
    } else if ($action === 'hours') {
        // Get operating hours
        if (!$restaurant_id) {
            json_response(['error' => 'Restaurant ID required'], 400);
        }
        
        $stmt = $pdo->prepare('
            SELECT day_of_week, open_time, close_time
            FROM restaurant_hours
            WHERE restaurant_id = :rest_id
            ORDER BY FIELD(day_of_week, "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday")
        ');
        $stmt->execute([':rest_id' => $restaurant_id]);
        $hours = $stmt->fetchAll();
        
        // Check if open now
        $current_day = strtotime('now');
        $current_time = date('H:i', $current_day);
        $day_name = date('l', $current_day);
        
        $is_open = false;
        foreach ($hours as $hour) {
            if ($hour['day_of_week'] === $day_name) {
                $is_open = ($current_time >= $hour['open_time'] && $current_time <= $hour['close_time']);
                break;
            }
        }
        
        json_response([
            'success' => true,
            'hours' => $hours,
            'is_open_now' => $is_open,
            'current_day' => $day_name,
            'current_time' => $current_time
        ]);
        
    } else if ($action === 'info') {
        // Get full restaurant info
        if (!$restaurant_id) {
            json_response(['error' => 'Restaurant ID required'], 400);
        }
        
        // Verify restaurant exists
        $restStmt = $pdo->prepare('SELECT id FROM restaurants WHERE id = :id AND is_approved = 1');
        $restStmt->execute([':id' => $restaurant_id]);
        if (!$restStmt->fetch()) {
            json_response(['error' => 'Restaurant not found'], 404);
        }
        
        // Get cuisines
        $cuisStmt = $pdo->prepare('SELECT cuisine_type FROM restaurant_cuisines WHERE restaurant_id = :rest_id');
        $cuisStmt->execute([':rest_id' => $restaurant_id]);
        $cuisines = $cuisStmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Get tags
        $tagsStmt = $pdo->prepare('SELECT tag FROM restaurant_tags WHERE restaurant_id = :rest_id');
        $tagsStmt->execute([':rest_id' => $restaurant_id]);
        $tags = $tagsStmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Get FAQs
        $faqStmt = $pdo->prepare('
            SELECT question, answer FROM restaurant_faqs 
            WHERE restaurant_id = :rest_id
            LIMIT 10
        ');
        $faqStmt->execute([':rest_id' => $restaurant_id]);
        $faqs = $faqStmt->fetchAll();
        
        // Get specials
        $specialsStmt = $pdo->prepare('
            SELECT title, description, start_date, end_date 
            FROM restaurant_specials
            WHERE restaurant_id = :rest_id
            AND start_date <= CURDATE()
            AND end_date >= CURDATE()
        ');
        $specialsStmt->execute([':rest_id' => $restaurant_id]);
        $specials = $specialsStmt->fetchAll();
        
        json_response([
            'success' => true,
            'cuisines' => $cuisines,
            'tags' => $tags,
            'faqs' => $faqs,
            'active_specials' => $specials
        ]);
        
    } else {
        // Get complete restaurant details
        if (!$restaurant_id) {
            json_response(['error' => 'Restaurant ID required'], 400);
        }
        
        // Get restaurant details
        $stmt = $pdo->prepare('
            SELECT 
                id, owner_id, name, location, description, image,
                rating, delivery_time, is_approved, created_at
            FROM restaurants
            WHERE id = :id AND is_approved = 1
            LIMIT 1
        ');
        $stmt->execute([':id' => $restaurant_id]);
        $restaurant = $stmt->fetch();
        
        if (!$restaurant) {
            json_response(['error' => 'Restaurant not found'], 404);
        }
        
        // Get stats
        $statsStmt = $pdo->prepare('
            SELECT 
                COUNT(DISTINCT rr.id) as total_reviews,
                COUNT(DISTINCT o.id) as total_orders
            FROM restaurants r
            LEFT JOIN restaurant_reviews rr ON r.id = rr.restaurant_id
            LEFT JOIN orders o ON r.id = o.restaurant_id AND o.status = "completed"
            WHERE r.id = :id
        ');
        $statsStmt->execute([':id' => $restaurant_id]);
        $stats = $statsStmt->fetch();
        
        // Get cuisines
        $cuisStmt = $pdo->prepare('SELECT cuisine_type FROM restaurant_cuisines WHERE restaurant_id = :rest_id LIMIT 5');
        $cuisStmt->execute([':rest_id' => $restaurant_id]);
        $cuisines = $cuisStmt->fetchAll(PDO::FETCH_COLUMN);
        
        json_response([
            'success' => true,
            'restaurant' => $restaurant,
            'stats' => $stats,
            'cuisines' => $cuisines
        ]);
    }
    
} catch (Exception $e) {
    error_log('Restaurant Details API Error: ' . $e->getMessage());
    json_response(['error' => 'An error occurred'], 500);
}
?>
