<?php
/**
 * Admin Coupon Management API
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
        $stmt = $pdo->query('SELECT * FROM coupons ORDER BY valid_to DESC');
        $coupons = $stmt->fetchAll(PDO::FETCH_ASSOC);
        json_response(['success' => true, 'coupons' => $coupons]);
    } 
    
    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $action = $input['action'] ?? '';
        
        if ($action === 'add') {
            $code = strtoupper(trim($input['code'] ?? ''));
            $description = trim($input['description'] ?? '');
            $discount_type = $input['discount_type'] ?? 'percentage';
            $discount_value = floatval($input['discount_value'] ?? 0);
            $valid_from = $input['valid_from'] ?? date('Y-m-d');
            $valid_to = $input['valid_to'] ?? date('Y-m-d', strtotime('+30 days'));
            
            if (!$code || $discount_value <= 0) {
                json_response(['error' => 'Coupon code and a valid discount value are required'], 400);
            }
            
            $stmt = $pdo->prepare('
                INSERT INTO coupons (code, description, discount_type, discount_value, valid_from, valid_to, is_active, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, 1, NOW())
            ');
            $stmt->execute([$code, $description, $discount_type, $discount_value, $valid_from, $valid_to]);
            json_response(['success' => true, 'message' => 'Coupon added successfully']);
        } 
        
        if ($action === 'toggle') {
            $id = (int)($input['id'] ?? 0);
            $status = (int)($input['status'] ?? 0);
            
            if (!$id) {
                json_response(['error' => 'Invalid coupon ID'], 400);
            }
            
            $newStatus = $status ? 0 : 1;
            $stmt = $pdo->prepare('UPDATE coupons SET is_active = ? WHERE id = ?');
            $stmt->execute([$newStatus, $id]);
            json_response(['success' => true, 'message' => 'Coupon status updated']);
        }
        
        if ($action === 'delete') {
            $id = (int)($input['id'] ?? 0);
            if (!$id) {
                json_response(['error' => 'Invalid coupon ID'], 400);
            }
            
            $stmt = $pdo->prepare('DELETE FROM coupons WHERE id = ?');
            $stmt->execute([$id]);
            json_response(['success' => true, 'message' => 'Coupon deleted successfully']);
        }
        
        json_response(['error' => 'Invalid action'], 400);
    }
    
    json_response(['error' => 'Method not allowed'], 405);
} catch (Exception $e) {
    error_log('Admin coupons error: ' . $e->getMessage());
    json_response(['error' => 'Database error: ' . $e->getMessage()], 500);
}
