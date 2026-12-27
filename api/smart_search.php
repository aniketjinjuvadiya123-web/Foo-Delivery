<?php
/**
 * SMART SEARCH API
 * Live search for foods and restaurants via AJAX
 * Returns JSON results for both food items and restaurants
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../db.php';

try {
    // Get search query
    $query = isset($_GET['q']) ? trim($_GET['q']) : '';
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 15;
    
    // Validate input
    if (strlen($query) < 1) {
        echo json_encode([
            'success' => false,
            'message' => 'Enter at least 1 character to search',
            'foods' => [],
            'restaurants' => []
        ]);
        exit;
    }
    
    if (strlen($query) > 100) {
        echo json_encode([
            'success' => false,
            'message' => 'Search query too long',
            'foods' => [],
            'restaurants' => []
        ]);
        exit;
    }
    
    $pdo = getPDO();
    $search_term = "%{$query}%";
    
    // Search for foods
    $foods = [];
    $food_sql = "
        SELECT 
            fi.id,
            fi.name as food_name,
            fi.description,
            fi.price,
            fi.image,
            fi.category,
            fi.rating,
            fi.restaurant_id,
            r.name as restaurant_name,
            r.image as restaurant_image
        FROM food_items fi
        JOIN restaurants r ON fi.restaurant_id = r.id
        WHERE fi.status = 'active' 
            AND r.is_active = 1
            AND (fi.name LIKE ? OR fi.description LIKE ? OR fi.category LIKE ?)
        ORDER BY fi.rating DESC, fi.name ASC
        LIMIT ?
    ";
    
    $food_stmt = $pdo->prepare($food_sql);
    $food_stmt->bindValue(1, $search_term);
    $food_stmt->bindValue(2, $search_term);
    $food_stmt->bindValue(3, $search_term);
    $food_stmt->bindValue(4, $limit, PDO::PARAM_INT);
    $food_stmt->execute();
    
    $foods = [];
    while ($row = $food_stmt->fetch(PDO::FETCH_ASSOC)) {
        $foods[] = [
            'id' => (int)$row['id'],
            'type' => 'food',
            'name' => htmlspecialchars($row['food_name']),
            'price' => (float)$row['price'],
            'category' => htmlspecialchars($row['category']),
            'rating' => (float)$row['rating'],
            'restaurant_id' => (int)$row['restaurant_id'],
            'restaurant_name' => htmlspecialchars($row['restaurant_name']),
            'image' => !empty($row['image']) ? $row['image'] : 'assets/images/food-placeholder.jpg',
            'description' => htmlspecialchars(substr($row['description'], 0, 60)),
        ];
    }
    
    // Search for restaurants
    $restaurants = [];
    $rest_sql = "
        SELECT 
            id,
            name,
            image,
            location,
            rating,
            delivery_time,
            delivery_charge,
            cuisine_types
        FROM restaurants
        WHERE is_active = 1
            AND (name LIKE ? OR location LIKE ? OR cuisine_types LIKE ?)
        ORDER BY rating DESC, name ASC
        LIMIT ?
    ";
    
    $rest_stmt = $pdo->prepare($rest_sql);
    $rest_stmt->bindValue(1, $search_term);
    $rest_stmt->bindValue(2, $search_term);
    $rest_stmt->bindValue(3, $search_term);
    $rest_stmt->bindValue(4, $limit, PDO::PARAM_INT);
    $rest_stmt->execute();
    
    $restaurants = [];
    while ($row = $rest_stmt->fetch(PDO::FETCH_ASSOC)) {
        $restaurants[] = [
            'id' => (int)$row['id'],
            'type' => 'restaurant',
            'name' => htmlspecialchars($row['name']),
            'location' => htmlspecialchars($row['location']),
            'rating' => (float)$row['rating'],
            'delivery_time' => htmlspecialchars($row['delivery_time']),
            'delivery_charge' => (float)$row['delivery_charge'],
            'image' => !empty($row['image']) ? $row['image'] : 'assets/images/restaurant-placeholder.jpg',
            'cuisine_types' => htmlspecialchars($row['cuisine_types']),
        ];
    }
    
    // Return results
    echo json_encode([
        'success' => true,
        'query' => htmlspecialchars($query),
        'foods' => $foods,
        'restaurants' => $restaurants,
        'food_count' => count($foods),
        'restaurant_count' => count($restaurants),
        'total_results' => count($foods) + count($restaurants)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Search error occurred',
        'foods' => [],
        'restaurants' => []
    ]);
}
?>
