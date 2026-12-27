<?php
/**
 * Admin Delivery Partner Management API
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
        $stmt = $pdo->query('SELECT * FROM delivery_persons ORDER BY name ASC');
        $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        json_response(['success' => true, 'drivers' => $drivers]);
    } 
    
    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $action = $input['action'] ?? '';
        
        if ($action === 'add') {
            $name = trim($input['name'] ?? '');
            $phone = trim($input['phone'] ?? '');
            $vehicle_type = trim($input['vehicle_type'] ?? 'Bicycle');
            
            if (!$name || !$phone) {
                json_response(['error' => 'Name and phone number are required'], 400);
            }
            
            $stmt = $pdo->prepare('
                INSERT INTO delivery_persons (name, phone, vehicle_type, is_active, created_at) 
                VALUES (?, ?, ?, 1, NOW())
            ');
            $stmt->execute([$name, $phone, $vehicle_type]);
            json_response(['success' => true, 'message' => 'Delivery partner added successfully']);
        } 
        
        if ($action === 'toggle') {
            $id = (int)($input['id'] ?? 0);
            $status = (int)($input['status'] ?? 0);
            
            if (!$id) {
                json_response(['error' => 'Invalid delivery partner ID'], 400);
            }
            
            $newStatus = $status ? 0 : 1;
            $stmt = $pdo->prepare('UPDATE delivery_persons SET is_active = ? WHERE id = ?');
            $stmt->execute([$newStatus, $id]);
            json_response(['success' => true, 'message' => 'Delivery partner status updated']);
        }
        
        if ($action === 'delete') {
            $id = (int)($input['id'] ?? 0);
            if (!$id) {
                json_response(['error' => 'Invalid delivery partner ID'], 400);
            }
            
            $stmt = $pdo->prepare('DELETE FROM delivery_persons WHERE id = ?');
            $stmt->execute([$id]);
            json_response(['success' => true, 'message' => 'Delivery partner deleted successfully']);
        }
        
        json_response(['error' => 'Invalid action'], 400);
    }
    
    json_response(['error' => 'Method not allowed'], 405);
} catch (Exception $e) {
    error_log('Admin delivery error: ' . $e->getMessage());
    json_response(['error' => 'Database error: ' . $e->getMessage()], 500);
}
