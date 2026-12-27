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
        SELECT r.id, r.name, r.location, r.is_approved, r.created_at,
               u.name as owner_name
        FROM restaurants r
        LEFT JOIN users u ON r.owner_id = u.id
        ORDER BY r.is_approved ASC, r.created_at DESC
    ");
    $restaurants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Convert is_approved to boolean
    foreach ($restaurants as &$rest) {
        $rest['is_approved'] = (bool)($rest['is_approved'] ?? 0);
    }
    
    echo json_encode(['success' => true, 'restaurants' => $restaurants]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
