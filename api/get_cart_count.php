<?php
/**
 * AJAX: Get Cart Count
 * Returns the current number of items in user's cart
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';

header('Content-Type: application/json');

try {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'count' => 0, 'error' => 'Not logged in']);
        exit;
    }

    $user_id = (int)$_SESSION['user_id'];
    $pdo = getPDO();

    // Get cart count
    $stmt = $pdo->prepare('
        SELECT COALESCE(SUM(ci.quantity), 0) as total
        FROM cart c
        JOIN cart_items ci ON c.id = ci.cart_id
        WHERE c.user_id = ?
    ');
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $count = (int)($result['total'] ?? 0);

    echo json_encode(['success' => true, 'count' => $count]);
} catch (Exception $e) {
    error_log('Get cart count error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'count' => 0, 'error' => 'Error fetching cart count']);
}
