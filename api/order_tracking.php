<?php
/**
 * Order Tracking & Status API
 * Endpoints:
 * GET /api/orders/{id}/track - Get real-time order tracking
 * GET /api/orders/{id}/status-history - Get order status timeline
 * GET /api/orders - Get user's orders
 * POST /api/orders/{id}/status - Update order status (owner/admin)
 */

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../helpers/response.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$method = strtoupper($_SERVER['REQUEST_METHOD']);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$parts = explode('/', trim($path, '/'));

// Extract order ID and action
$order_id = null;
$action = null;

// Find order_id and action from path like /api/orders/123/track
for ($i = count($parts) - 1; $i >= 0; $i--) {
    if ($parts[$i] === 'orders' && isset($parts[$i + 1])) {
        $order_id = intval($parts[$i + 1]);
        if (isset($parts[$i + 2])) {
            $action = $parts[$i + 2];
        }
        break;
    }
}

$user_id = $_SESSION['user_id'] ?? null;

try {
    $pdo = getPDO();
    if (!$pdo) throw new Exception('Database connection failed');
    
    if ($method === 'GET') {
        if ($action === 'track') {
            // Get real-time tracking info
            if (!$order_id) {
                json_response(['error' => 'Order ID required'], 400);
            }
            
            // Get order details with restaurant and delivery info
            $stmt = $pdo->prepare('
                SELECT 
                    o.id, o.user_id, o.restaurant_id, o.total_amount,
                    o.status, o.delivery_address, o.estimated_delivery_time,
                    o.assigned_delivery_person_id, o.created_at, o.updated_at,
                    r.name as restaurant_name, r.location as restaurant_location,
                    u.name as user_name, u.phone as user_phone,
                    dp.id as delivery_person_id, dp.name as delivery_person_name,
                    dp.phone as delivery_person_phone, dp.vehicle_type
                FROM orders o
                LEFT JOIN restaurants r ON o.restaurant_id = r.id
                LEFT JOIN users u ON o.user_id = u.id
                LEFT JOIN delivery_persons dp ON o.assigned_delivery_person_id = dp.id
                WHERE o.id = :id
                LIMIT 1
            ');
            $stmt->execute([':id' => $order_id]);
            $order = $stmt->fetch();
            
            if (!$order) {
                json_response(['error' => 'Order not found'], 404);
            }
            
            // Check authorization (owner or order user)
            if ($user_id && ($order['user_id'] !== $user_id)) {
                // Check if user is owner of the restaurant
                $ownerStmt = $pdo->prepare('SELECT id FROM restaurants WHERE id = :id AND owner_id = :owner_id');
                $ownerStmt->execute([':id' => $order['restaurant_id'], ':owner_id' => $user_id]);
                if (!$ownerStmt->fetch()) {
                    json_response(['error' => 'Unauthorized'], 403);
                }
            }
            
            // Get latest delivery tracking
            $trackStmt = $pdo->prepare('
                SELECT * FROM delivery_status_tracking
                WHERE order_id = :order_id
                ORDER BY created_at DESC
                LIMIT 1
            ');
            $trackStmt->execute([':order_id' => $order_id]);
            $tracking = $trackStmt->fetch();
            
            json_response([
                'success' => true,
                'order' => $order,
                'tracking' => $tracking
            ]);
            
        } else if ($action === 'status-history') {
            // Get order status timeline
            if (!$order_id) {
                json_response(['error' => 'Order ID required'], 400);
            }
            
            // Verify authorization
            $orderStmt = $pdo->prepare('SELECT user_id, restaurant_id FROM orders WHERE id = :id');
            $orderStmt->execute([':id' => $order_id]);
            $order = $orderStmt->fetch();
            
            if (!$order) {
                json_response(['error' => 'Order not found'], 404);
            }
            
            if ($user_id && ($order['user_id'] !== $user_id)) {
                $ownerStmt = $pdo->prepare('SELECT id FROM restaurants WHERE id = :id AND owner_id = :owner_id');
                $ownerStmt->execute([':id' => $order['restaurant_id'], ':owner_id' => $user_id]);
                if (!$ownerStmt->fetch()) {
                    json_response(['error' => 'Unauthorized'], 403);
                }
            }
            
            // Get status history
            $stmt = $pdo->prepare('
                SELECT 
                    osh.id, osh.status, osh.notes, osh.created_at,
                    u.name as changed_by_name
                FROM order_status_history osh
                LEFT JOIN users u ON osh.changed_by = u.id
                WHERE osh.order_id = :order_id
                ORDER BY osh.created_at ASC
            ');
            $stmt->execute([':order_id' => $order_id]);
            $history = $stmt->fetchAll();
            
            json_response([
                'success' => true,
                'timeline' => $history,
                'count' => count($history)
            ]);
            
        } else {
            // Get user's orders
            if (!$user_id) {
                json_response(['error' => 'Authentication required'], 401);
            }
            
            requireLogin();
            
            $page = max(1, intval($_GET['page'] ?? 1));
            $limit = 10;
            $offset = ($page - 1) * $limit;
            $status_filter = $_GET['status'] ?? null;
            
            $query = '
                SELECT 
                    o.id, o.restaurant_id, o.total_amount, o.status,
                    o.created_at, o.updated_at,
                    r.name as restaurant_name, r.image as restaurant_image
                FROM orders o
                LEFT JOIN restaurants r ON o.restaurant_id = r.id
                WHERE o.user_id = :user_id
            ';
            
            $params = [':user_id' => $user_id];
            
            if ($status_filter && in_array($status_filter, ['pending', 'preparing', 'out_for_delivery', 'completed', 'cancelled'])) {
                $query .= ' AND o.status = :status';
                $params[':status'] = $status_filter;
            }
            
            // Get total count
            $countStmt = $pdo->prepare('SELECT COUNT(*) as cnt FROM (' . $query . ') as t');
            $countStmt->execute($params);
            $total = $countStmt->fetch()['cnt'];
            
            // Get paginated results
            $query .= ' ORDER BY o.created_at DESC LIMIT :limit OFFSET :offset';
            $stmt = $pdo->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $orders = $stmt->fetchAll();
            
            json_response([
                'success' => true,
                'orders' => $orders,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'pages' => ceil($total / $limit)
                ]
            ]);
        }
        
    } else if ($method === 'POST' && $action === 'status') {
        // Update order status (restaurant owner or admin)
        if (!$user_id) {
            json_response(['error' => 'Authentication required'], 401);
        }
        
        if (!$order_id) {
            json_response(['error' => 'Order ID required'], 400);
        }
        
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $new_status = $input['status'] ?? null;
        $notes = trim($input['notes'] ?? '');
        
        $valid_statuses = ['pending', 'preparing', 'out_for_delivery', 'completed', 'cancelled'];
        if (!in_array($new_status, $valid_statuses)) {
            json_response(['error' => 'Invalid status'], 400);
        }
        
        // Get order and verify ownership
        $orderStmt = $pdo->prepare('SELECT id, restaurant_id, status FROM orders WHERE id = :id');
        $orderStmt->execute([':id' => $order_id]);
        $order = $orderStmt->fetch();
        
        if (!$order) {
            json_response(['error' => 'Order not found'], 404);
        }
        
        // Check ownership (must be restaurant owner or admin)
        requireRole('owner,admin');
        
        $ownerStmt = $pdo->prepare('SELECT id FROM restaurants WHERE id = :id AND owner_id = :owner_id');
        $ownerStmt->execute([':id' => $order['restaurant_id'], ':owner_id' => $user_id]);
        $isOwner = $ownerStmt->fetch() !== false;
        
        $isAdmin = ($_SESSION['role'] ?? null) === 'admin';
        
        if (!$isOwner && !$isAdmin) {
            json_response(['error' => 'Unauthorized'], 403);
        }
        
        // Update order status
        $updateStmt = $pdo->prepare('UPDATE orders SET status = :status WHERE id = :id');
        $updateStmt->execute([':status' => $new_status, ':id' => $order_id]);
        
        // Record in history
        $historyStmt = $pdo->prepare('
            INSERT INTO order_status_history (order_id, status, changed_by, notes)
            VALUES (:order_id, :status, :user_id, :notes)
        ');
        $historyStmt->execute([
            ':order_id' => $order_id,
            ':status' => $new_status,
            ':user_id' => $user_id,
            ':notes' => $notes
        ]);
        
        json_response([
            'success' => true,
            'message' => 'Order status updated successfully',
            'new_status' => $new_status
        ]);
        
    } else {
        json_response(['error' => 'Method not allowed'], 405);
    }
    
} catch (Exception $e) {
    error_log('Order Tracking API Error: ' . $e->getMessage());
    json_response(['error' => 'An error occurred'], 500);
}
?>
