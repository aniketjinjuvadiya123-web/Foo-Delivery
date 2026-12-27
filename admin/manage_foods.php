<?php
/**
 * Admin Food Management API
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
        $stmt = $pdo->query('
            SELECT f.*, r.name as restaurant_name 
            FROM food_items f 
            JOIN restaurants r ON f.restaurant_id = r.id 
            ORDER BY r.name ASC, f.name ASC
        ');
        $foods = $stmt->fetchAll(PDO::FETCH_ASSOC);
        json_response(['success' => true, 'foods' => $foods]);
    } 
    
    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $action = $input['action'] ?? '';
        
        if ($action === 'toggle') {
            $id = (int)($input['id'] ?? 0);
            $status = $input['status'] ?? 'active';
            
            if (!$id) {
                json_response(['error' => 'Invalid food item ID'], 400);
            }
            
            $newStatus = ($status === 'active') ? 'inactive' : 'active';
            $stmt = $pdo->prepare('UPDATE food_items SET status = ? WHERE id = ?');
            $stmt->execute([$newStatus, $id]);
            json_response(['success' => true, 'message' => 'Food item status updated']);
        }
        
        if ($action === 'delete') {
            $id = (int)($input['id'] ?? 0);
            if (!$id) {
                json_response(['error' => 'Invalid food item ID'], 400);
            }
            
            $stmt = $pdo->prepare('DELETE FROM food_items WHERE id = ?');
            $stmt->execute([$id]);
            json_response(['success' => true, 'message' => 'Food item deleted successfully']);
        }
        
        json_response(['error' => 'Invalid action'], 400);
    }
    
    json_response(['error' => 'Method not allowed'], 405);
} catch (Exception $e) {
    error_log('Admin foods error: ' . $e->getMessage());
    json_response(['error' => 'Database error: ' . $e->getMessage()], 500);
}
