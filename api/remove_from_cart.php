<?php
/**
 * AJAX: Remove Item from Cart
 * Removes a food item from the shopping cart
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';

header('Content-Type: application/json');

try {
    // Check authentication
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Not logged in']);
        exit;
    }

    // Get input
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $food_id = (int)($input['food_id'] ?? 0);

    // Validate input
    if ($food_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid food_id']);
        exit;
    }

    $user_id = (int)$_SESSION['user_id'];
    $pdo = getPDO();

    // Get user's cart
    $stmt = $pdo->prepare('SELECT id FROM cart WHERE user_id = ?');
    $stmt->execute([$user_id]);
    $cart = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cart) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Cart not found']);
        exit;
    }

    $cart_id = (int)$cart['id'];

    // Remove the item
    $stmt = $pdo->prepare('
        DELETE FROM cart_items
        WHERE cart_id = ? AND food_item_id = ?
    ');
    $stmt->execute([$cart_id, $food_id]);

    // Get updated cart total
    $stmt = $pdo->prepare('
        SELECT COALESCE(SUM(ci.quantity * fi.price), 0) as total,
               COALESCE(SUM(ci.quantity), 0) as item_count
        FROM cart_items ci
        JOIN food_items fi ON ci.food_item_id = fi.id
        WHERE ci.cart_id = ?
    ');
    $stmt->execute([$cart_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'message' => 'Item removed from cart',
        'total' => (float)$result['total'],
        'item_count' => (int)$result['item_count']
    ]);
} catch (Exception $e) {
    error_log('Remove from cart error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error']);
}
