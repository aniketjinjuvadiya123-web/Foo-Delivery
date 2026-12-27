<?php
session_start();
require_once __DIR__ . '/../middleware/auth.php';
requireRole('admin');
require_once __DIR__ . '/../db.php';

header('Content-Type: application/json');

try {
    $pdo = getPDO();
    if ($pdo === null) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Database connection failed. Please ensure MySQL is running in XAMPP.']);
        exit;
    }
    $stmt = $pdo->query("
        SELECT u.id, u.name, u.email, u.is_active, u.created_at,
               COUNT(r.id) as restaurant_count
        FROM users u
        LEFT JOIN restaurants r ON u.id = r.owner_id
        WHERE u.role = 'owner'
        GROUP BY u.id
        ORDER BY u.created_at DESC
    ");
    $owners = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Convert is_active to boolean
    foreach ($owners as &$owner) {
        $owner['is_active'] = (bool)($owner['is_active'] ?? 1);
        $owner['restaurant_count'] = (int)$owner['restaurant_count'];
    }
    
    echo json_encode(['success' => true, 'owners' => $owners]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
