<?php
/**
 * User Profile API - GET/UPDATE user profile information
 * 
 * Endpoints:
 * GET /api/user/profile - Get current user's profile
 * POST /api/user/profile - Update current user's profile
 * PUT /api/user/profile - Update specific fields
 */

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../helpers/response.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Require authentication
requireLogin();

$method = strtoupper($_SERVER['REQUEST_METHOD']);
$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    json_response(['error' => 'Unauthorized'], 401);
}

try {
    $pdo = getPDO();
    if (!$pdo) throw new Exception('Database connection failed');
    
    if ($method === 'GET') {
        // Get user profile
        $stmt = $pdo->prepare('
            SELECT 
                id, name, email, phone, address, role, 
                is_active, created_at, last_login, verified_at, phone_verified
            FROM users 
            WHERE id = :id AND is_active = 1
            LIMIT 1
        ');
        $stmt->execute([':id' => $user_id]);
        $user = $stmt->fetch();
        
        if (!$user) {
            json_response(['error' => 'User not found'], 404);
        }
        
        // Get default delivery address
        $addrStmt = $pdo->prepare('
            SELECT * FROM delivery_addresses 
            WHERE user_id = :id AND is_default = 1
            LIMIT 1
        ');
        $addrStmt->execute([':id' => $user_id]);
        $defaultAddress = $addrStmt->fetch();
        
        json_response([
            'success' => true,
            'user' => $user,
            'defaultAddress' => $defaultAddress ?: null
        ]);
        
    } else if ($method === 'POST' || $method === 'PUT') {
        // Update user profile
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        
        $name = trim($input['name'] ?? '');
        $phone = trim($input['phone'] ?? '');
        $address = trim($input['address'] ?? '');
        
        // Validation
        if (strlen($name) < 2) {
            json_response(['error' => 'Name must be at least 2 characters'], 400);
        }
        
        if (!empty($phone) && strlen($phone) < 10) {
            json_response(['error' => 'Phone must be at least 10 digits'], 400);
        }
        
        // Update user
        $updates = [];
        $params = [':id' => $user_id];
        
        if ($name) {
            $updates[] = 'name = :name';
            $params[':name'] = $name;
        }
        
        if ($phone) {
            $updates[] = 'phone = :phone';
            $params[':phone'] = $phone;
        }
        
        if ($address) {
            $updates[] = 'address = :address';
            $params[':address'] = $address;
        }
        
        if (empty($updates)) {
            json_response(['error' => 'No fields to update'], 400);
        }
        
        $query = 'UPDATE users SET ' . implode(', ', $updates) . ' WHERE id = :id';
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        
        // Get updated user
        $stmt = $pdo->prepare('SELECT id, name, email, phone, address, role FROM users WHERE id = :id');
        $stmt->execute([':id' => $user_id]);
        $updated_user = $stmt->fetch();
        
        json_response([
            'success' => true,
            'message' => 'Profile updated successfully',
            'user' => $updated_user
        ]);
        
    } else {
        json_response(['error' => 'Method not allowed'], 405);
    }
    
} catch (Exception $e) {
    error_log('Profile API Error: ' . $e->getMessage());
    json_response(['error' => 'An error occurred'], 500);
}
?>
