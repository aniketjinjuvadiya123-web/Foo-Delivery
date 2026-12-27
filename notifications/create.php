<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../middleware/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$owner_id = (int)($input['owner_id'] ?? 0);
$message = trim($input['message'] ?? '');

if (!$owner_id || !$message) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing owner_id or message']);
    exit;
}

try {
    $pdo = getPDO();
    $stmt = $pdo->prepare('INSERT INTO notifications (owner_id, message) VALUES (:owner_id, :message)');
    $stmt->execute([':owner_id' => $owner_id, ':message' => $message]);
    echo json_encode(['success' => true, 'id' => (int)$pdo->lastInsertId()]);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error', 'message' => $e->getMessage()]);
    exit;
}
