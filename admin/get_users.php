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
        SELECT id, name, email, role, is_active, created_at
        FROM users
        WHERE role = 'user'
        ORDER BY created_at DESC
    ");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Convert is_active to boolean
    foreach ($users as &$user) {
        $user['is_active'] = (bool)($user['is_active'] ?? 1);
    }
    
    echo json_encode(['success' => true, 'users' => $users]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
