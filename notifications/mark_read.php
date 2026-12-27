<?php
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
$nid = isset($input['notification_id']) ? (int)$input['notification_id'] : 0;

try {
    $pdo = getPDO();
    if ($nid) {
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = :id AND owner_id = :oid');
        $stmt->execute([':id' => $nid, ':oid' => getUserId()]);
    } else {
        // mark all as read
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE owner_id = :oid');
        $stmt->execute([':oid' => getUserId()]);
    }
    echo json_encode(['success' => true]);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error', 'message' => $e->getMessage()]);
    exit;
}
