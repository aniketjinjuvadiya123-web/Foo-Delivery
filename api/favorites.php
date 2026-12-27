<?php
/**
 * Favorites/Wishlist API
 * Endpoints:
 * GET /api/favorites - Get user's favorite restaurants
 * POST /api/favorites - Add to favorites
 * DELETE /api/favorites/{id} - Remove from favorites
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
$restaurant_id = end($parts);

if (!is_numeric($restaurant_id)) {
    $restaurant_id = null;
}

$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    json_response(['error' => 'Unauthorized'], 401);
}

try {
    $pdo = getPDO();
    if (!$pdo) throw new Exception('Database connection failed');
    
    if ($method === 'GET') {
        // Get all favorites with restaurant details
        $stmt = $pdo->prepare('
            SELECT 
                rf.added_at,
                r.id, r.name, r.location, r.description, r.image,
                r.rating, r.delivery_time, r.is_approved
            FROM restaurant_favorites rf
            JOIN restaurants r ON rf.restaurant_id = r.id
            WHERE rf.user_id = :user_id
            ORDER BY rf.added_at DESC
        ');
        $stmt->execute([':user_id' => $user_id]);
        $favorites = $stmt->fetchAll();
        
        json_response([
            'success' => true,
            'favorites' => $favorites,
            'count' => count($favorites)
        ]);
        
    } else if ($method === 'POST') {
        // Add to favorites
        if (!$restaurant_id) {
            json_response(['error' => 'Restaurant ID required'], 400);
        }
        
        // Verify restaurant exists
        $restStmt = $pdo->prepare('SELECT id FROM restaurants WHERE id = :id');
        $restStmt->execute([':id' => $restaurant_id]);
        if (!$restStmt->fetch()) {
            json_response(['error' => 'Restaurant not found'], 404);
        }
        
        // Check if already favorited
        $checkStmt = $pdo->prepare('
            SELECT id FROM restaurant_favorites 
            WHERE user_id = :user_id AND restaurant_id = :rest_id
        ');
        $checkStmt->execute([':user_id' => $user_id, ':rest_id' => $restaurant_id]);
        if ($checkStmt->fetch()) {
            json_response(['error' => 'Already in favorites'], 400);
        }
        
        // Add to favorites
        $stmt = $pdo->prepare('
            INSERT INTO restaurant_favorites (user_id, restaurant_id)
            VALUES (:user_id, :rest_id)
        ');
        $stmt->execute([':user_id' => $user_id, ':rest_id' => $restaurant_id]);
        
        json_response([
            'success' => true,
            'message' => 'Added to favorites'
        ], 201);
        
    } else if ($method === 'DELETE') {
        // Remove from favorites
        if (!$restaurant_id) {
            json_response(['error' => 'Restaurant ID required'], 400);
        }
        
        $stmt = $pdo->prepare('
            DELETE FROM restaurant_favorites 
            WHERE user_id = :user_id AND restaurant_id = :rest_id
        ');
        $result = $stmt->execute([':user_id' => $user_id, ':rest_id' => $restaurant_id]);
        
        if ($stmt->rowCount() === 0) {
            json_response(['error' => 'Not in favorites'], 404);
        }
        
        json_response([
            'success' => true,
            'message' => 'Removed from favorites'
        ]);
        
    } else {
        json_response(['error' => 'Method not allowed'], 405);
    }
    
} catch (Exception $e) {
    error_log('Favorites API Error: ' . $e->getMessage());
    json_response(['error' => 'An error occurred'], 500);
}
?>
