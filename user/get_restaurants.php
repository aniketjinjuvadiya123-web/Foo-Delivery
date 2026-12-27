<?php
require_once __DIR__ . '/../db.php';

// Optional ?restaurant_id= for menu
$restaurantId = isset($_GET['restaurant_id']) ? (int)$_GET['restaurant_id'] : 0;

try {
    $pdo = getPDO();
    if ($restaurantId) {
        $stmt = $pdo->prepare('SELECT id, owner_id, name, location, description FROM restaurants WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $restaurantId]);
        $rest = $stmt->fetch();
        if (!$rest) {
            http_response_code(404);
            echo json_encode(['error' => 'Restaurant not found']);
            exit;
        }
        $mstmt = $pdo->prepare('SELECT id, name, price, image, status FROM food_items WHERE restaurant_id = :rid AND status = "active"');
        $mstmt->execute([':rid' => $restaurantId]);
        $rest['menu'] = $mstmt->fetchAll();
        echo json_encode(['success' => true, 'restaurant' => $rest]);
        exit;
    }

    // List all restaurants
    $stmt = $pdo->query('SELECT id, owner_id, name, location, description FROM restaurants ORDER BY created_at DESC');
    $list = $stmt->fetchAll();
    echo json_encode(['success' => true, 'restaurants' => $list]);
    exit;

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error', 'message' => $e->getMessage()]);
    exit;
}
