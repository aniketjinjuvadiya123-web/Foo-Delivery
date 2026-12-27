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
    $ownerId = getUserId();

    $stmt = $pdo->prepare('SELECT id, name, location, description, image, created_at FROM restaurants WHERE owner_id = :oid ORDER BY created_at DESC');
    $stmt->execute([':oid' => $ownerId]);
    $rests = $stmt->fetchAll();

    foreach ($rests as &$r) {
        $mstmt = $pdo->prepare('SELECT id, name, price, image, status FROM food_items WHERE restaurant_id = :rid ORDER BY id ASC');
        $mstmt->execute([':rid' => $r['id']]);
        $r['menu'] = $mstmt->fetchAll();
    }

    echo json_encode(['success' => true, 'restaurants' => $rests]);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error', 'message' => $e->getMessage()]);
    exit;
}
