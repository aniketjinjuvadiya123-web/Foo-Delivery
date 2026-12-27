<?php
/**
 * Admin Category Management API
 */

require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../helpers/response.php';

// Protect route to admin only
requireRole('admin');

$pdo = getPDO();
if ($pdo === null) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database connection failed. Please ensure MySQL is running in XAMPP.']);
    exit;
}
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $stmt = $pdo->query('SELECT * FROM categories ORDER BY name ASC');
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        json_response(['success' => true, 'categories' => $categories]);
    } 
    
    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $action = $input['action'] ?? '';
        
        if ($action === 'add') {
            $name = trim($input['name'] ?? '');
            $description = trim($input['description'] ?? '');
            
            if (!$name) {
                json_response(['error' => 'Category name is required'], 400);
            }
            
            $stmt = $pdo->prepare('INSERT INTO categories (name, description, status, created_at) VALUES (?, ?, "active", NOW())');
            $stmt->execute([$name, $description]);
            json_response(['success' => true, 'message' => 'Category added successfully']);
        } 
        
        if ($action === 'toggle') {
            $id = (int)($input['id'] ?? 0);
            $status = $input['status'] ?? 'active';
            
            if (!$id) {
                json_response(['error' => 'Invalid category ID'], 400);
            }
            
            $newStatus = ($status === 'active') ? 'inactive' : 'active';
            $stmt = $pdo->prepare('UPDATE categories SET status = ? WHERE id = ?');
            $stmt->execute([$newStatus, $id]);
            json_response(['success' => true, 'message' => 'Category status updated']);
        }
        
        if ($action === 'delete') {
            $id = (int)($input['id'] ?? 0);
            if (!$id) {
                json_response(['error' => 'Invalid category ID'], 400);
            }
            
            $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
            $stmt->execute([$id]);
            json_response(['success' => true, 'message' => 'Category deleted successfully']);
        }
        
        json_response(['error' => 'Invalid action'], 400);
    }
    
    json_response(['error' => 'Method not allowed'], 405);
} catch (Exception $e) {
    error_log('Admin categories error: ' . $e->getMessage());
    json_response(['error' => 'Database error: ' . $e->getMessage()], 500);
}
