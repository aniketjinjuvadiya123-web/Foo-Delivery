<?php
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../middleware/auth.php';

requireRole('owner');

try {
    $pdo = getPDO();
    if (!$pdo || !($pdo instanceof PDO)) {
        throw new Exception('Database connection failed');
    }

    $ownerId = getUserId();

    $sql = "SELECT o.id as order_id, o.user_id, o.restaurant_id, o.total_amount, o.status, o.created_at,
                   u.name as user_name, r.name as restaurant_name
            FROM orders o
            JOIN restaurants r ON r.id = o.restaurant_id
            LEFT JOIN users u ON u.id = o.user_id
            WHERE r.owner_id = :owner_id
            ORDER BY o.created_at DESC
            LIMIT 200";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':owner_id' => $ownerId]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($orders as &$ord) {
        $stmt2 = $pdo->prepare(
            'SELECT oi.quantity, oi.price, fi.name
             FROM order_items oi
             JOIN food_items fi ON fi.id = oi.food_item_id
             WHERE oi.order_id = :oid'
        );
        $stmt2->execute([':oid' => $ord['order_id']]);
        $ord['items'] = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    }

    $nstmt = $pdo->prepare(
        'SELECT COUNT(*) FROM notifications
         WHERE owner_id = :owner_id AND is_read = 0'
    );
    $nstmt->execute([':owner_id' => $ownerId]);
    $unread = (int)$nstmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'orders' => $orders,
        'unread_notifications' => $unread
    ]);
    exit;

} catch (Exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Server error'
    ]);
    exit;
}
