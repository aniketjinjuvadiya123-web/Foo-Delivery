<?php
/**
 * Review/Rating API
 * Endpoints:
 * GET /api/reviews?type=restaurant&id=1 - Get reviews for restaurant
 * POST /api/reviews - Submit new review
 * PUT /api/reviews/{id} - Update review
 * DELETE /api/reviews/{id} - Delete review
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
$review_id = end($parts);

if (!is_numeric($review_id)) {
    $review_id = null;
}

$user_id = $_SESSION['user_id'] ?? null;

try {
    $pdo = getPDO();
    if (!$pdo) throw new Exception('Database connection failed');
    
    if ($method === 'GET') {
        // Get reviews for restaurant or delivery person
        $type = $_GET['type'] ?? 'restaurant';
        $entity_id = intval($_GET['id'] ?? 0);
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = 10;
        $offset = ($page - 1) * $limit;
        
        if (!$entity_id) {
            json_response(['error' => 'Entity ID required'], 400);
        }
        
        if ($type === 'restaurant') {
            // Get restaurant reviews
            $stmt = $pdo->prepare('
                SELECT 
                    rr.id, rr.restaurant_id, rr.user_id, rr.rating, rr.comment, rr.created_at,
                    u.name as reviewer_name
                FROM restaurant_reviews rr
                JOIN users u ON rr.user_id = u.id
                WHERE rr.restaurant_id = :id
                ORDER BY rr.created_at DESC
                LIMIT :limit OFFSET :offset
            ');
            $stmt->bindParam(':id', $entity_id, PDO::PARAM_INT);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $reviews = $stmt->fetchAll();
            
            // Get average rating
            $avgStmt = $pdo->prepare('
                SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews
                FROM restaurant_reviews WHERE restaurant_id = :id
            ');
            $avgStmt->execute([':id' => $entity_id]);
            $rating_info = $avgStmt->fetch();
            
            json_response([
                'success' => true,
                'reviews' => $reviews,
                'rating_info' => $rating_info,
                'page' => $page,
                'limit' => $limit
            ]);
            
        } else if ($type === 'delivery') {
            // Get delivery person reviews
            $stmt = $pdo->prepare('
                SELECT 
                    dr.id, dr.delivery_person_id, dr.user_id, dr.rating, dr.comment, dr.created_at,
                    u.name as reviewer_name
                FROM delivery_reviews dr
                JOIN users u ON dr.user_id = u.id
                WHERE dr.delivery_person_id = :id
                ORDER BY dr.created_at DESC
                LIMIT :limit OFFSET :offset
            ');
            $stmt->bindParam(':id', $entity_id, PDO::PARAM_INT);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $reviews = $stmt->fetchAll();
            
            json_response([
                'success' => true,
                'reviews' => $reviews,
                'page' => $page,
                'limit' => $limit
            ]);
        } else {
            json_response(['error' => 'Invalid review type'], 400);
        }
        
    } else if ($method === 'POST') {
        // Create review
        if (!$user_id) {
            json_response(['error' => 'Authentication required'], 401);
        }
        
        requireLogin();
        
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        
        $type = $input['type'] ?? 'restaurant';
        $entity_id = intval($input['id'] ?? 0);
        $rating = intval($input['rating'] ?? 0);
        $comment = trim($input['comment'] ?? '');
        $order_id = intval($input['order_id'] ?? 0);
        
        // Validation
        if ($rating < 1 || $rating > 5) {
            json_response(['error' => 'Rating must be between 1 and 5'], 400);
        }
        
        if (!$entity_id) {
            json_response(['error' => 'Entity ID required'], 400);
        }
        
        if ($type === 'restaurant') {
            // Check if restaurant exists
            $restStmt = $pdo->prepare('SELECT id FROM restaurants WHERE id = :id');
            $restStmt->execute([':id' => $entity_id]);
            if (!$restStmt->fetch()) {
                json_response(['error' => 'Restaurant not found'], 404);
            }
            
            // Check if user already reviewed
            $checkStmt = $pdo->prepare('
                SELECT id FROM restaurant_reviews 
                WHERE restaurant_id = :rest_id AND user_id = :user_id
            ');
            $checkStmt->execute([':rest_id' => $entity_id, ':user_id' => $user_id]);
            if ($checkStmt->fetch()) {
                json_response(['error' => 'You have already reviewed this restaurant'], 400);
            }
            
            // Insert review
            $stmt = $pdo->prepare('
                INSERT INTO restaurant_reviews (restaurant_id, user_id, rating, comment)
                VALUES (:rest_id, :user_id, :rating, :comment)
            ');
            $stmt->execute([
                ':rest_id' => $entity_id,
                ':user_id' => $user_id,
                ':rating' => $rating,
                ':comment' => $comment
            ]);
            
            $review_id = $pdo->lastInsertId();
            
            // Update restaurant average rating
            $updateStmt = $pdo->prepare('
                UPDATE restaurants SET rating = (
                    SELECT AVG(rating) FROM restaurant_reviews WHERE restaurant_id = :id
                ) WHERE id = :id
            ');
            $updateStmt->execute([':id' => $entity_id]);
            
        } else if ($type === 'delivery') {
            // Similar for delivery reviews
            $delStmt = $pdo->prepare('SELECT id FROM delivery_persons WHERE id = :id');
            $delStmt->execute([':id' => $entity_id]);
            if (!$delStmt->fetch()) {
                json_response(['error' => 'Delivery person not found'], 404);
            }
            
            // Insert review
            $stmt = $pdo->prepare('
                INSERT INTO delivery_reviews (delivery_person_id, user_id, rating, comment)
                VALUES (:del_id, :user_id, :rating, :comment)
            ');
            $stmt->execute([
                ':del_id' => $entity_id,
                ':user_id' => $user_id,
                ':rating' => $rating,
                ':comment' => $comment
            ]);
            
            $review_id = $pdo->lastInsertId();
        }
        
        json_response([
            'success' => true,
            'message' => 'Review submitted successfully',
            'review_id' => $review_id
        ], 201);
        
    } else if ($method === 'PUT' && $review_id) {
        // Update review
        if (!$user_id) {
            json_response(['error' => 'Authentication required'], 401);
        }
        
        requireLogin();
        
        // Check ownership
        $checkStmt = $pdo->prepare('SELECT id FROM restaurant_reviews WHERE id = :id AND user_id = :user_id');
        $checkStmt->execute([':id' => $review_id, ':user_id' => $user_id]);
        if (!$checkStmt->fetch()) {
            $checkStmt = $pdo->prepare('SELECT id FROM delivery_reviews WHERE id = :id AND user_id = :user_id');
            $checkStmt->execute([':id' => $review_id, ':user_id' => $user_id]);
            if (!$checkStmt->fetch()) {
                json_response(['error' => 'Review not found or unauthorized'], 404);
            }
        }
        
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $rating = intval($input['rating'] ?? 0);
        $comment = trim($input['comment'] ?? '');
        
        if ($rating < 1 || $rating > 5) {
            json_response(['error' => 'Rating must be between 1 and 5'], 400);
        }
        
        // Try restaurant reviews first
        $stmt = $pdo->prepare('UPDATE restaurant_reviews SET rating = :rating, comment = :comment WHERE id = :id');
        $result = $stmt->execute([':id' => $review_id, ':rating' => $rating, ':comment' => $comment]);
        
        if ($stmt->rowCount() === 0) {
            $stmt = $pdo->prepare('UPDATE delivery_reviews SET rating = :rating, comment = :comment WHERE id = :id');
            $stmt->execute([':id' => $review_id, ':rating' => $rating, ':comment' => $comment]);
        }
        
        json_response([
            'success' => true,
            'message' => 'Review updated successfully'
        ]);
        
    } else if ($method === 'DELETE' && $review_id) {
        // Delete review
        if (!$user_id) {
            json_response(['error' => 'Authentication required'], 401);
        }
        
        requireLogin();
        
        // Check ownership
        $checkStmt = $pdo->prepare('SELECT id FROM restaurant_reviews WHERE id = :id AND user_id = :user_id');
        $checkStmt->execute([':id' => $review_id, ':user_id' => $user_id]);
        if (!$checkStmt->fetch()) {
            $checkStmt = $pdo->prepare('SELECT id FROM delivery_reviews WHERE id = :id AND user_id = :user_id');
            $checkStmt->execute([':id' => $review_id, ':user_id' => $user_id]);
            if (!$checkStmt->fetch()) {
                json_response(['error' => 'Review not found or unauthorized'], 404);
            }
        }
        
        $stmt = $pdo->prepare('DELETE FROM restaurant_reviews WHERE id = :id');
        $stmt->execute([':id' => $review_id]);
        
        if ($stmt->rowCount() === 0) {
            $stmt = $pdo->prepare('DELETE FROM delivery_reviews WHERE id = :id');
            $stmt->execute([':id' => $review_id]);
        }
        
        json_response([
            'success' => true,
            'message' => 'Review deleted successfully'
        ]);
        
    } else {
        json_response(['error' => 'Method not allowed'], 405);
    }
    
} catch (Exception $e) {
    error_log('Review API Error: ' . $e->getMessage());
    json_response(['error' => 'An error occurred'], 500);
}
?>
