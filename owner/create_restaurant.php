<?php
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../middleware/auth.php';

// Owner only
requireRole('owner');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$name = trim($input['name'] ?? '');
$location = trim($input['location'] ?? '');
$description = trim($input['description'] ?? '');
$image = trim($input['image'] ?? '');
$delivery_time = trim($input['delivery_time'] ?? '30-40 mins');

if (!$name) {
    http_response_code(400);
    echo json_encode(['error' => 'Restaurant name required']);
    exit;
}

try {
    $pdo = getPDO();
    $owner_id = getUserId();
    
    // Check for duplicate restaurant name for this owner
    $checkStmt = $pdo->prepare('SELECT id, name FROM restaurants WHERE owner_id = :owner_id AND LOWER(TRIM(name)) = LOWER(TRIM(:name)) LIMIT 1');
    $checkStmt->execute([
        ':owner_id' => $owner_id,
        ':name' => $name
    ]);
    $existing = $checkStmt->fetch();
    
    if ($existing) {
        http_response_code(409);
        echo json_encode([
            'error' => 'Duplicate restaurant name',
            'message' => "You already have a restaurant named '{$existing['name']}'. Please use a different name."
        ]);
        exit;
    }
    
    // Insert new restaurant
    $stmt = $pdo->prepare('INSERT INTO restaurants (owner_id, name, location, description, image, delivery_time) VALUES (:owner_id, :name, :location, :description, :image, :delivery_time)');
    $stmt->execute([
        ':owner_id' => $owner_id,
        ':name' => $name,
        ':location' => $location,
        ':description' => $description,
        ':image' => $image ?: null,
        ':delivery_time' => $delivery_time
    ]);

    echo json_encode(['success' => true, 'restaurant_id' => (int)$pdo->lastInsertId()]);
    exit;
} catch (PDOException $e) {
    // Handle UNIQUE constraint violation
    if ($e->getCode() == 23000 || strpos($e->getMessage(), 'Duplicate entry') !== false) {
        http_response_code(409);
        echo json_encode([
            'error' => 'Duplicate restaurant name',
            'message' => "A restaurant with this name already exists. Please use a different name."
        ]);
        exit;
    }
    
    http_response_code(500);
    echo json_encode(['error' => 'Server error', 'message' => $e->getMessage()]);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error', 'message' => $e->getMessage()]);
    exit;
}
