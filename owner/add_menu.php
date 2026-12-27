<?php
/**
 * Add Menu Item API
 * POST /owner/add_menu.php
 * 
 * Request body:
 * {
 *   "restaurant_id": 1,
 *   "name": "Item Name",
 *   "price": 10.50,
 *   "category_id": 1,
 *   "description": "Optional description",
 *   "image": "image_url"
 * }
 */

// Always set JSON header first
header('Content-Type: application/json; charset=utf-8');

// Suppress display of errors - we'll return them as JSON
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

try {
    // Include required files
    require_once __DIR__ . '/../db.php';
    require_once __DIR__ . '/../middleware/auth.php';

    // Verify owner role
    requireRole('owner');

    // Only accept POST requests
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Method Not Allowed', 'code' => 'METHOD_NOT_ALLOWED']);
        exit;
    }

    // Parse input
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    
    // Extract and validate inputs
    $restaurant_id = (int)($input['restaurant_id'] ?? 0);
    $name = trim($input['name'] ?? '');
    $price = isset($input['price']) ? (float)$input['price'] : null;
    $image = trim($input['image'] ?? '');
    $category_id = isset($input['category_id']) ? (int)$input['category_id'] : null;
    $description = trim($input['description'] ?? '');

    // Validate required fields
    if (!$restaurant_id) {
        http_response_code(400);
        echo json_encode(['error' => 'Restaurant ID is required']);
        exit;
    }

    if (!$name) {
        http_response_code(400);
        echo json_encode(['error' => 'Item name is required']);
        exit;
    }

    if ($price === null || $price < 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Price must be a valid number >= 0']);
        exit;
    }

    if (!$category_id || $category_id <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Category is required']);
        exit;
    }

    // Get database connection
    $pdo = getPDO();
    $userId = getUserId();

    // Step 1: Verify restaurant ownership
    $stmt = $pdo->prepare('SELECT owner_id FROM restaurants WHERE id = ? LIMIT 1');
    $stmt->execute([$restaurant_id]);
    $restaurant = $stmt->fetch();

    if (!$restaurant) {
        http_response_code(404);
        echo json_encode(['error' => 'Restaurant not found']);
        exit;
    }

    if ((int)$restaurant['owner_id'] !== $userId) {
        http_response_code(403);
        echo json_encode(['error' => 'You are not authorized to modify this restaurant']);
        exit;
    }

    // Step 2: Verify category exists and is active
    $stmt = $pdo->prepare('SELECT id FROM categories WHERE id = ? AND status = "active" LIMIT 1');
    $stmt->execute([$category_id]);
    
    if (!$stmt->fetch()) {
        http_response_code(400);
        echo json_encode(['error' => 'Selected category is invalid or inactive']);
        exit;
    }

    // Step 3: Check if item with same name already exists
    $stmt = $pdo->prepare('
        SELECT id FROM food_items 
        WHERE restaurant_id = ? AND LOWER(TRIM(name)) = LOWER(TRIM(?))
        LIMIT 1
    ');
    $stmt->execute([$restaurant_id, $name]);
    $existingItem = $stmt->fetch();

    if ($existingItem) {
        // Update existing item
        $stmt = $pdo->prepare('
            UPDATE food_items 
            SET price = ?, 
                image = ?, 
                global_category_id = ?,
                description = ?,
                status = "active",
                updated_at = NOW()
            WHERE id = ?
        ');
        $stmt->execute([$price, $image ?: null, $category_id, $description, $existingItem['id']]);
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'food_item_id' => (int)$existingItem['id'],
            'message' => "Menu item updated successfully",
            'updated' => true
        ]);
        exit;
    }

    // Step 4: Insert new item
    $stmt = $pdo->prepare('
        INSERT INTO food_items (restaurant_id, name, price, image, global_category_id, description, status) 
        VALUES (?, ?, ?, ?, ?, ?, "active")
    ');
    $stmt->execute([$restaurant_id, $name, $price, $image ?: null, $category_id, $description]);

    $itemId = (int)$pdo->lastInsertId();

    http_response_code(201);
    echo json_encode([
        'success' => true,
        'food_item_id' => $itemId,
        'message' => 'Menu item added successfully',
        'created' => true
    ]);
    exit;

} catch (PDOException $e) {
    // Database errors
    http_response_code(500);
    error_log('Database error in add_menu.php: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Database error occurred',
        'message' => 'Failed to save menu item. Please try again.'
    ]);
    exit;

} catch (Exception $e) {
    // Other errors (auth, validation, etc)
    $code = $e->getCode() ?: 500;
    $statusCode = in_array($code, [400, 401, 403, 404, 405]) ? $code : 500;
    http_response_code($statusCode);
    
    error_log('Error in add_menu.php: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'code' => $statusCode
    ]);
    exit;
}
?>
