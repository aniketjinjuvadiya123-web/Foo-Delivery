<?php
/**
 * ADD TO CART API ENDPOINT
 * =====================
 * Handles adding items to user's shopping cart with proper validation,
 * error handling, and transaction safety.
 *
 * Method: POST
 * Content-Type: application/json or form-data
 * 
 * Input:
 *   - food_id (required): ID of food item to add
 *   - quantity (optional): Quantity to add (default: 1)
 * 
 * Response:
 *   Success (201): { success: true, message, food_id, quantity, cart_count, is_new: bool }
 *   Error (400/401/404/500): { error: string, code: string }
 * 
 * @requires Session authentication (user must be logged in)
 * @requires Database connection
 */

// =====================
// INITIALIZATION
// =====================

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include required files
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/middleware/auth.php';
require_once __DIR__ . '/helpers/validation.php';
require_once __DIR__ . '/helpers/errors.php';

// Set JSON response header
header('Content-Type: application/json; charset=utf-8');

// Require user to be logged in (returns JSON error if not authenticated)
requireLogin();

// Get database connection
$pdo = getPDO();

// =====================
// INPUT PARSING & VALIDATION
// =====================

try {
    // Parse input from JSON body or POST parameters
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    
    // Get user ID from session
    $user_id = (int)$_SESSION['user_id'];
    
    // Extract and sanitize inputs
    $food_id = sanitize_int($input['food_id'] ?? $_POST['food_id'] ?? null);
    $quantity = sanitize_int($input['quantity'] ?? $_POST['quantity'] ?? 1);
    
    // Validate food_id
    if (!$food_id || $food_id <= 0) {
        apiError(
            'Please select a valid food item',
            'INVALID_FOOD_ID',
            400
        );
    }
    
    // Validate quantity
    if (!$quantity || $quantity <= 0 || $quantity > 100) {
        apiError(
            'Quantity must be between 1 and 100',
            'INVALID_QUANTITY',
            400
        );
    }
    
    // =====================
    // VERIFY FOOD ITEM EXISTS & IS ACTIVE
    // =====================
    
    $stmt = $pdo->prepare('
        SELECT id, name, price, restaurant_id, status
        FROM food_items
        WHERE id = ?
        LIMIT 1
    ');
    $stmt->execute([$food_id]);
    $food = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$food) {
        apiError(
            'This food item is no longer available',
            'FOOD_NOT_FOUND',
            404
        );
    }
    
    if ($food['status'] !== 'active' && $food['status'] !== null) {
        apiError(
            'This item is currently unavailable',
            'FOOD_INACTIVE',
            400
        );
    }
    
    // =====================
    // VERIFY RESTAURANT EXISTS & IS ACTIVE
    // =====================
    
    $stmt = $pdo->prepare('
        SELECT id, name, is_approved
        FROM restaurants
        WHERE id = ?
        LIMIT 1
    ');
    $stmt->execute([$food['restaurant_id']]);
    $restaurant = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$restaurant || !$restaurant['is_approved']) {
        apiError(
            'Restaurant is no longer available',
            'RESTAURANT_UNAVAILABLE',
            400
        );
    }
    
    // =====================
    // CART OPERATIONS (WITH TRANSACTION)
    // =====================
    
    $pdo->beginTransaction();
    
    try {
        // Step 1: Get or create user's cart
        $stmt = $pdo->prepare('
            SELECT id
            FROM cart
            WHERE user_id = ?
            LIMIT 1
        ');
        $stmt->execute([$user_id]);
        $cart = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$cart) {
            // Create new cart
            $stmt = $pdo->prepare('
                INSERT INTO cart (user_id, created_at, updated_at)
                VALUES (?, NOW(), NOW())
            ');
            $stmt->execute([$user_id]);
            $cart_id = (int)$pdo->lastInsertId();
            $is_new_cart = true;
        } else {
            $cart_id = (int)$cart['id'];
            $is_new_cart = false;
        }
        
        // Step 2: Check if item already exists in cart
        $stmt = $pdo->prepare('
            SELECT id, quantity
            FROM cart_items
            WHERE cart_id = ? AND food_item_id = ?
            LIMIT 1
        ');
        $stmt->execute([$cart_id, $food_id]);
        $existing_item = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $is_new_item = false;
        $final_quantity = $quantity;
        
        if ($existing_item) {
            // Item already in cart - update quantity
            $new_quantity = (int)$existing_item['quantity'] + $quantity;
            
            // Cap at 100 items
            if ($new_quantity > 100) {
                $new_quantity = 100;
            }
            
            $stmt = $pdo->prepare('
                UPDATE cart_items
                SET quantity = ?, updated_at = NOW()
                WHERE id = ?
            ');
            $stmt->execute([$new_quantity, $existing_item['id']]);
            $final_quantity = $new_quantity;
            
        } else {
            // New item - insert into cart
            $stmt = $pdo->prepare('
                INSERT INTO cart_items (cart_id, food_item_id, quantity, created_at, updated_at)
                VALUES (?, ?, ?, NOW(), NOW())
            ');
            $stmt->execute([$cart_id, $food_id, $quantity]);
            $is_new_item = true;
        }
        
        // Step 3: Update cart timestamp
        $stmt = $pdo->prepare('
            UPDATE cart
            SET updated_at = NOW()
            WHERE id = ?
        ');
        $stmt->execute([$cart_id]);
        
        // Step 4: Get updated cart count
        $stmt = $pdo->prepare('
            SELECT COALESCE(SUM(quantity), 0) as total
            FROM cart_items
            WHERE cart_id = ?
        ');
        $stmt->execute([$cart_id]);
        $cart_count = (int)$stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Commit transaction
        $pdo->commit();
        
        // =====================
        // PREPARE SUCCESS RESPONSE
        // =====================
        
        $response_message = $is_new_item
            ? $food['name'] . ' added to cart'
            : $food['name'] . ' quantity updated';
        
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => $response_message,
            'food_id' => $food_id,
            'quantity' => $final_quantity,
            'cart_count' => $cart_count,
            'is_new_item' => $is_new_item,
            'is_new_cart' => $is_new_cart,
            'food_name' => $food['name'],
            'food_price' => (float)$food['price']
        ]);
        exit;
        
    } catch (Exception $e) {
        // Rollback on error
        $pdo->rollBack();
        throw $e;
    }
    
} catch (Exception $e) {
    // Log error for debugging
    error_log('Add to Cart Error: ' . $e->getMessage() . ' | Stack: ' . $e->getTraceAsString());
    
    // Return user-friendly error
    apiError(
        'Could not add item to cart. Please try again.',
        'CART_ERROR',
        500
    );
}
