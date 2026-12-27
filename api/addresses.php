<?php
/**
 * Delivery Address Management API
 * 
 * Endpoints:
 * GET /api/addresses - Get all addresses for current user
 * GET /api/addresses/{id} - Get specific address
 * POST /api/addresses - Create new address
 * PUT /api/addresses/{id} - Update address
 * DELETE /api/addresses/{id} - Delete address
 * POST /api/addresses/{id}/set-default - Set as default
 */

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../helpers/response.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireLogin();

$method = strtoupper($_SERVER['REQUEST_METHOD']);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$parts = explode('/', trim($path, '/'));
$action = end($parts);
$address_id = $parts[count($parts) - 1] ?? null;

// Check if it's a numeric ID or action
if (!is_numeric($address_id)) {
    $action = $address_id;
    $address_id = null;
}

$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    json_response(['error' => 'Unauthorized'], 401);
}

try {
    $pdo = getPDO();
    if (!$pdo) throw new Exception('Database connection failed');
    
    if ($method === 'GET') {
        // Get all addresses
        $stmt = $pdo->prepare('
            SELECT * FROM delivery_addresses 
            WHERE user_id = :user_id
            ORDER BY is_default DESC, created_at DESC
        ');
        $stmt->execute([':user_id' => $user_id]);
        $addresses = $stmt->fetchAll();
        
        json_response([
            'success' => true,
            'addresses' => $addresses,
            'count' => count($addresses)
        ]);
        
    } else if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        
        if ($action === 'set-default' && $address_id) {
            // Set address as default
            $verifyStmt = $pdo->prepare('SELECT id FROM delivery_addresses WHERE id = :id AND user_id = :user_id');
            $verifyStmt->execute([':id' => $address_id, ':user_id' => $user_id]);
            if (!$verifyStmt->fetch()) {
                json_response(['error' => 'Address not found'], 404);
            }
            
            // Remove previous default
            $pdo->prepare('UPDATE delivery_addresses SET is_default = 0 WHERE user_id = :user_id AND is_default = 1')
                ->execute([':user_id' => $user_id]);
            
            // Set new default
            $stmt = $pdo->prepare('UPDATE delivery_addresses SET is_default = 1 WHERE id = :id');
            $stmt->execute([':id' => $address_id]);
            
            json_response(['success' => true, 'message' => 'Address set as default']);
            
        } else {
            // Create new address
            $address_line1 = trim($input['address_line1'] ?? '');
            $address_line2 = trim($input['address_line2'] ?? '');
            $city = trim($input['city'] ?? '');
            $state = trim($input['state'] ?? '');
            $zip_code = trim($input['zip_code'] ?? '');
            $country = trim($input['country'] ?? 'India');
            $is_default = intval($input['is_default'] ?? 0);
            
            // Validation
            if (!$address_line1 || !$city || !$state || !$zip_code) {
                json_response(['error' => 'Missing required fields'], 400);
            }
            
            if (strlen($zip_code) < 4 || strlen($zip_code) > 10) {
                json_response(['error' => 'Invalid postal code'], 400);
            }
            
            // If marking as default, unset previous default
            if ($is_default) {
                $pdo->prepare('UPDATE delivery_addresses SET is_default = 0 WHERE user_id = :user_id')
                    ->execute([':user_id' => $user_id]);
            }
            
            $stmt = $pdo->prepare('
                INSERT INTO delivery_addresses 
                (user_id, address_line1, address_line2, city, state, zip_code, country, is_default)
                VALUES (:user_id, :addr1, :addr2, :city, :state, :zip, :country, :default)
            ');
            
            $stmt->execute([
                ':user_id' => $user_id,
                ':addr1' => $address_line1,
                ':addr2' => $address_line2,
                ':city' => $city,
                ':state' => $state,
                ':zip' => $zip_code,
                ':country' => $country,
                ':default' => $is_default
            ]);
            
            $address_id = $pdo->lastInsertId();
            
            $getStmt = $pdo->prepare('SELECT * FROM delivery_addresses WHERE id = :id');
            $getStmt->execute([':id' => $address_id]);
            $newAddress = $getStmt->fetch();
            
            json_response([
                'success' => true,
                'message' => 'Address created successfully',
                'address' => $newAddress
            ], 201);
        }
        
    } else if ($method === 'PUT') {
        // Update address
        if (!$address_id || !is_numeric($address_id)) {
            json_response(['error' => 'Address ID required'], 400);
        }
        
        // Verify ownership
        $verifyStmt = $pdo->prepare('SELECT id FROM delivery_addresses WHERE id = :id AND user_id = :user_id');
        $verifyStmt->execute([':id' => $address_id, ':user_id' => $user_id]);
        if (!$verifyStmt->fetch()) {
            json_response(['error' => 'Address not found or unauthorized'], 404);
        }
        
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        
        $updates = [];
        $params = [':id' => $address_id];
        
        $fields = ['address_line1', 'address_line2', 'city', 'state', 'zip_code', 'country'];
        foreach ($fields as $field) {
            if (isset($input[$field])) {
                $value = trim($input[$field]);
                if (!empty($value)) {
                    $updates[] = $field . ' = :' . $field;
                    $params[':' . $field] = $value;
                }
            }
        }
        
        if (empty($updates)) {
            json_response(['error' => 'No fields to update'], 400);
        }
        
        $query = 'UPDATE delivery_addresses SET ' . implode(', ', $updates) . ' WHERE id = :id';
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        
        // Get updated address
        $getStmt = $pdo->prepare('SELECT * FROM delivery_addresses WHERE id = :id');
        $getStmt->execute([':id' => $address_id]);
        $updated = $getStmt->fetch();
        
        json_response([
            'success' => true,
            'message' => 'Address updated successfully',
            'address' => $updated
        ]);
        
    } else if ($method === 'DELETE') {
        // Delete address
        if (!$address_id || !is_numeric($address_id)) {
            json_response(['error' => 'Address ID required'], 400);
        }
        
        // Verify ownership
        $verifyStmt = $pdo->prepare('SELECT id, is_default FROM delivery_addresses WHERE id = :id AND user_id = :user_id');
        $verifyStmt->execute([':id' => $address_id, ':user_id' => $user_id]);
        $addr = $verifyStmt->fetch();
        
        if (!$addr) {
            json_response(['error' => 'Address not found or unauthorized'], 404);
        }
        
        // Don't delete if it's the only address
        $countStmt = $pdo->prepare('SELECT COUNT(*) as cnt FROM delivery_addresses WHERE user_id = :user_id');
        $countStmt->execute([':user_id' => $user_id]);
        $count = $countStmt->fetch()['cnt'];
        
        if ($count <= 1) {
            json_response(['error' => 'Cannot delete the only address'], 400);
        }
        
        // Delete
        $stmt = $pdo->prepare('DELETE FROM delivery_addresses WHERE id = :id');
        $stmt->execute([':id' => $address_id]);
        
        // If deleted address was default, set first remaining as default
        if ($addr['is_default']) {
            $firstStmt = $pdo->prepare('
                SELECT id FROM delivery_addresses 
                WHERE user_id = :user_id 
                LIMIT 1
            ');
            $firstStmt->execute([':user_id' => $user_id]);
            $first = $firstStmt->fetch();
            if ($first) {
                $pdo->prepare('UPDATE delivery_addresses SET is_default = 1 WHERE id = :id')
                    ->execute([':id' => $first['id']]);
            }
        }
        
        json_response([
            'success' => true,
            'message' => 'Address deleted successfully'
        ]);
        
    } else {
        json_response(['error' => 'Method not allowed'], 405);
    }
    
} catch (Exception $e) {
    error_log('Address API Error: ' . $e->getMessage());
    json_response(['error' => 'An error occurred'], 500);
}
?>
