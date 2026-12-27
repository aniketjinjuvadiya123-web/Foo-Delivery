<?php
/**
 * Coupons/Discount API
 * Endpoints:
 * GET /api/coupons - Get available coupons
 * POST /api/coupons/validate - Validate coupon code
 * POST /api/coupons/apply - Apply coupon to order
 */

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers/response.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$method = strtoupper($_SERVER['REQUEST_METHOD']);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$action = basename($path);

try {
    $pdo = getPDO();
    if (!$pdo) throw new Exception('Database connection failed');
    
    if ($method === 'GET') {
        // Get all available coupons (public endpoint)
        $today = date('Y-m-d');
        
        $stmt = $pdo->prepare('
            SELECT 
                id, code, description, discount_type, discount_value,
                valid_from, valid_to, is_active
            FROM coupons
            WHERE is_active = 1
            AND valid_from <= :today
            AND valid_to >= :today
            ORDER BY valid_to ASC
        ');
        $stmt->execute([':today' => $today]);
        $coupons = $stmt->fetchAll();
        
        json_response([
            'success' => true,
            'coupons' => $coupons,
            'count' => count($coupons)
        ]);
        
    } else if ($method === 'POST') {
        if ($action === 'validate') {
            // Validate coupon code
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $code = strtoupper(trim($input['code'] ?? ''));
            $order_total = floatval($input['order_total'] ?? 0);
            
            if (!$code) {
                json_response(['error' => 'Coupon code required'], 400);
            }
            
            $today = date('Y-m-d');
            
            // Find coupon
            $stmt = $pdo->prepare('
                SELECT id, code, description, discount_type, discount_value, valid_from, valid_to
                FROM coupons
                WHERE UPPER(code) = UPPER(:code)
                AND is_active = 1
                AND valid_from <= :today
                AND valid_to >= :today
                LIMIT 1
            ');
            $stmt->execute([':code' => $code, ':today' => $today]);
            $coupon = $stmt->fetch();
            
            if (!$coupon) {
                json_response(['error' => 'Invalid or expired coupon code'], 400);
            }
            
            // Calculate discount
            $discount = 0;
            if ($coupon['discount_type'] === 'percentage') {
                $discount = ($order_total * $coupon['discount_value']) / 100;
            } else {
                $discount = $coupon['discount_value'];
            }
            
            // Cap discount to order total
            $discount = min($discount, $order_total);
            
            json_response([
                'success' => true,
                'coupon' => $coupon,
                'discount_amount' => round($discount, 2),
                'final_total' => round($order_total - $discount, 2)
            ]);
            
        } else if ($action === 'apply') {
            // Apply coupon to order (requires authentication)
            require_once __DIR__ . '/../middleware/auth.php';
            requireLogin();
            
            $user_id = $_SESSION['user_id'] ?? null;
            
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $code = strtoupper(trim($input['code'] ?? ''));
            $order_id = intval($input['order_id'] ?? 0);
            
            if (!$code || !$order_id) {
                json_response(['error' => 'Coupon code and order ID required'], 400);
            }
            
            // Verify order belongs to user
            $orderStmt = $pdo->prepare('SELECT id FROM orders WHERE id = :id AND user_id = :user_id');
            $orderStmt->execute([':id' => $order_id, ':user_id' => $user_id]);
            if (!$orderStmt->fetch()) {
                json_response(['error' => 'Order not found'], 404);
            }
            
            $today = date('Y-m-d');
            
            // Find coupon
            $stmt = $pdo->prepare('
                SELECT id FROM coupons
                WHERE UPPER(code) = UPPER(:code)
                AND is_active = 1
                AND valid_from <= :today
                AND valid_to >= :today
                LIMIT 1
            ');
            $stmt->execute([':code' => $code, ':today' => $today]);
            $coupon = $stmt->fetch();
            
            if (!$coupon) {
                json_response(['error' => 'Invalid or expired coupon code'], 400);
            }
            
            // Check if already applied to this order
            $checkStmt = $pdo->prepare('
                SELECT id FROM order_coupons 
                WHERE order_id = :order_id AND coupon_id = :coupon_id
            ');
            $checkStmt->execute([':order_id' => $order_id, ':coupon_id' => $coupon['id']]);
            if ($checkStmt->fetch()) {
                json_response(['error' => 'Coupon already applied'], 400);
            }
            
            // Apply coupon
            $applyStmt = $pdo->prepare('
                INSERT INTO order_coupons (order_id, coupon_id)
                VALUES (:order_id, :coupon_id)
            ');
            $applyStmt->execute([':order_id' => $order_id, ':coupon_id' => $coupon['id']]);
            
            // Record usage
            $usageStmt = $pdo->prepare('
                INSERT INTO coupon_usages (coupon_id, user_id)
                VALUES (:coupon_id, :user_id)
            ');
            $usageStmt->execute([':coupon_id' => $coupon['id'], ':user_id' => $user_id]);
            
            json_response([
                'success' => true,
                'message' => 'Coupon applied successfully',
                'coupon_id' => $coupon['id']
            ]);
            
        } else {
            json_response(['error' => 'Invalid action'], 400);
        }
        
    } else {
        json_response(['error' => 'Method not allowed'], 405);
    }
    
} catch (Exception $e) {
    error_log('Coupons API Error: ' . $e->getMessage());
    json_response(['error' => 'An error occurred'], 500);
}
?>
