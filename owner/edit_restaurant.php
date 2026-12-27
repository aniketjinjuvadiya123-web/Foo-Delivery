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
$rid = (int)($input['restaurant_id'] ?? 0);
$name = trim($input['name'] ?? '');
$location = trim($input['location'] ?? '');
$description = trim($input['description'] ?? '');

if (!$rid || !$name) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing fields']);
    exit;
}

try {
    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT owner_id FROM restaurants WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $rid]);
    $row = $stmt->fetch();
    if (!$row || (int)$row['owner_id'] !== getUserId()) {
        http_response_code(403);
        echo json_encode(['error' => 'Not authorized']);
        exit;
    }

    $ustmt = $pdo->prepare('UPDATE restaurants SET name = :name, location = :location, description = :description WHERE id = :id');
    $ustmt->execute([':name' => $name, ':location' => $location, ':description' => $description, ':id' => $rid]);

    echo json_encode(['success' => true]);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error', 'message' => $e->getMessage()]);
    exit;
}
