<?php
/**
 * Get Categories API
 * Returns all active global categories (Veg, Non-Veg)
 * GET /api/get_categories.php
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../db.php';

try {
    $pdo = getPDO();
    
    // Get all active global categories
    $stmt = $pdo->prepare('
        SELECT id, name, description, status
        FROM categories
        WHERE status = "active"
        ORDER BY name ASC
    ');
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Return success response with categories
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'categories' => $categories,
        'count' => count($categories)
    ], JSON_UNESCAPED_SLASHES);
    exit;
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch categories',
        'message' => $e->getMessage()
    ]);
    exit;
}
