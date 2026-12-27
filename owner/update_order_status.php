<?php
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../middleware/auth.php';

requireRole('owner');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$order_id = (int)($input['order_id'] ?? 0);
$status = $input['status'] ?? '';

$valid = ['pending','preparing','completed'];
if (!$order_id || !in_array($status, $valid)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid parameters']);
    exit;
}

try {
    $pdo = getPDO();
    // Verify this order belongs to one of the owner's restaurants
    $stmt = $pdo->prepare('SELECT o.restaurant_id, r.owner_id, o.user_id FROM orders o JOIN restaurants r ON r.id = o.restaurant_id WHERE o.id = :oid LIMIT 1');
    $stmt->execute([':oid' => $order_id]);
    $row = $stmt->fetch();
    if (!$row || (int)$row['owner_id'] !== getUserId()) {
        http_response_code(403);
        echo json_encode(['error' => 'Not authorized']);
        exit;
    }

    $ustmt = $pdo->prepare('UPDATE orders SET status = :status WHERE id = :id');
    $ustmt->execute([':status' => $status, ':id' => $order_id]);

    // Notify user (simple notification)
    $msg = sprintf('Your order #%d status updated to %s', $order_id, $status);
    $nstmt = $pdo->prepare('INSERT INTO notifications (owner_id, message) VALUES (:owner_id, :message)');
    // For now, write notification to owner notifications table as well (owner sees it)
    $nstmt->execute([':owner_id' => getUserId(), ':message' => $msg]);

    echo json_encode(['success' => true]);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error', 'message' => $e->getMessage()]);
    exit;
}
