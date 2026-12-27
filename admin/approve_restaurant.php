<?php
session_start();
require_once __DIR__ . '/../middleware/auth.php';
requireRole('admin');
require_once __DIR__ . '/../db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$restaurant_id = isset($input['restaurant_id']) ? (int)$input['restaurant_id'] : 0;
$approve = isset($input['approve']) ? (int)$input['approve'] : 0;

if (!$restaurant_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Restaurant ID required']);
    exit;
}

try {
    $pdo = getPDO();
    if ($pdo === null) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Database connection failed. Please ensure MySQL is running in XAMPP.']);
        exit;
    }
    $stmt = $pdo->prepare('UPDATE restaurants SET is_approved = ? WHERE id = ?');
    $stmt->execute([$approve, $restaurant_id]);
    
    echo json_encode(['success' => true, 'message' => $approve ? 'Restaurant approved' : 'Restaurant blocked']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
