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
$fid = (int)($input['food_item_id'] ?? 0);

if (!$fid) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing food_item_id']);
    exit;
}

try {
    $pdo = getPDO();
    // Verify ownership
    $stmt = $pdo->prepare('SELECT r.owner_id FROM food_items f JOIN restaurants r ON r.id = f.restaurant_id WHERE f.id = :fid LIMIT 1');
    $stmt->execute([':fid' => $fid]);
    $row = $stmt->fetch();
    if (!$row || (int)$row['owner_id'] !== getUserId()) {
        http_response_code(403);
        echo json_encode(['error' => 'Not authorized']);
        exit;
    }

    $dstmt = $pdo->prepare('DELETE FROM food_items WHERE id = :id');
    $dstmt->execute([':id' => $fid]);

    echo json_encode(['success' => true]);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error', 'message' => $e->getMessage()]);
    exit;
}
