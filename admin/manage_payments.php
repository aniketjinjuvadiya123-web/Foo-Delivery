<?php
/**
 * Admin Payments & Refunds Management API
 */

require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/razorpay.php';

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
            SELECT p.*, o.id as order_id, u.name as user_name, r.name as restaurant_name
            FROM payments p
            JOIN orders o ON p.order_id = o.id
            JOIN users u ON p.user_id = u.id
            LEFT JOIN restaurants r ON o.restaurant_id = r.id
            ORDER BY p.created_at DESC
        ');
        $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        json_response(['success' => true, 'payments' => $payments]);
    } 
    
    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $action = $input['action'] ?? '';
        
        if ($action === 'refund') {
            $payment_id = (int)($input['id'] ?? 0);
            $reason = trim($input['reason'] ?? 'Requested by admin');
            
            if (!$payment_id) {
                json_response(['error' => 'Invalid payment ID'], 400);
            }
            
            // Get payment details
            $stmt = $pdo->prepare('SELECT * FROM payments WHERE id = ?');
            $stmt->execute([$payment_id]);
            $payment = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$payment) {
                json_response(['error' => 'Payment record not found'], 404);
            }
            
            if ($payment['payment_status'] !== 'completed') {
                json_response(['error' => 'Only completed payments can be refunded'], 400);
            }
            
            // Trigger Razorpay Refund
            $txn_id = $payment['transaction_id'];
            $is_refunded = false;
            
            if (!$txn_id || strpos($txn_id, 'pay_sim_') === 0 || strpos($txn_id, 'TXN_') === 0) {
                // Simulated transaction success bypass
                $is_refunded = true;
            } else {
                // Actual Razorpay Refund API
                $refund_res = refundRazorpayPayment($txn_id, (float)$payment['amount']);
                if ($refund_res && !isset($refund_res['error'])) {
                    $is_refunded = true;
                }
            }
            
            if ($is_refunded) {
                $pdo->beginTransaction();
                try {
                    // Update payments table to failed
                    $stmt = $pdo->prepare('UPDATE payments SET payment_status = "failed", updated_at = NOW() WHERE id = ?');
                    $stmt->execute([$payment_id]);
                    
                    // Insert refund log
                    $stmt = $pdo->prepare('
                        INSERT INTO refunds (order_id, payment_id, user_id, amount, reason, status, requested_at, processed_at)
                        VALUES (?, ?, ?, ?, ?, "processed", NOW(), NOW())
                    ');
                    $stmt->execute([$payment['order_id'], $payment_id, $payment['user_id'], $payment['amount'], $reason]);
                    
                    // Update order status to cancelled
                    $stmt = $pdo->prepare('UPDATE orders SET status = "cancelled", updated_at = NOW() WHERE id = ?');
                    $stmt->execute([$payment['order_id']]);
                    
                    $pdo->commit();
                    json_response(['success' => true, 'message' => 'Payment refunded successfully']);
                } catch (Exception $ex) {
                    $pdo->rollBack();
                    throw $ex;
                }
            } else {
                json_response(['error' => 'Razorpay API refund failure. Please check transactions dashboard.'], 400);
            }
        }
        
        json_response(['error' => 'Invalid action'], 400);
    }
    
    json_response(['error' => 'Method not allowed'], 405);
} catch (Exception $e) {
    error_log('Admin payments refund error: ' . $e->getMessage());
    json_response(['error' => 'Database error: ' . $e->getMessage()], 500);
}
