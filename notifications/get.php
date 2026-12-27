<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../middleware/auth.php';

requireRole('owner');

try {
    $pdo = getPDO();
    $ownerId = getUserId();
    $stmt = $pdo->prepare('SELECT id, message, is_read, created_at FROM notifications WHERE owner_id = :oid ORDER BY created_at DESC LIMIT 200');
    $stmt->execute([':oid' => $ownerId]);
    $rows = $stmt->fetchAll();
    echo json_encode(['success' => true, 'notifications' => $rows]);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error', 'message' => $e->getMessage()]);
    exit;
}
