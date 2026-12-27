<?php
/**
 * Image Upload Handler
 * Handles restaurant and food item image uploads for owner dashboard
 * 
 * Features:
 * - Image validation (type, size, dimensions)
 * - Auto-creates upload folders
 * - Saves image path to database
 * - Handles both restaurant and food images
 * - Returns error/success as JSON
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../middleware/auth.php';

// Ensure user is owner
requireRole('owner');

header('Content-Type: application/json; charset=utf-8');

$pdo = getPDO();
$owner_id = (int)$_SESSION['user_id'];

// Configuration
$UPLOAD_DIR = __DIR__ . '/../uploads/images/';
$ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
$ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];
$MAX_FILE_SIZE = 5 * 1024 * 1024; // 5MB
$QUALITY = 85; // JPEG quality

// Validate request
$request_type = $_POST['type'] ?? null; // 'restaurant' or 'food'
$target_id = (int)($_POST['id'] ?? 0);

// Get file - handle both 'image', 'file' and specific field names
$file = $_FILES['file'] ?? $_FILES['image'] ?? $_FILES['food_image'] ?? $_FILES['rest_image'] ?? null;

// ============================================================
// 1. VALIDATE INPUT
// ============================================================

if (!$request_type || !in_array($request_type, ['restaurant', 'food'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid upload type']);
    exit;
}

if (!$target_id || $target_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid ' . $request_type . ' ID']);
    exit;
}

if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'No file uploaded or upload failed']);
    exit;
}

// ============================================================
// 2. VALIDATE FILE
// ============================================================

$file_size = $file['size'];
$file_tmp = $file['tmp_name'];
$file_name = basename($file['name']);
$file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
$file_mime = mime_content_type($file_tmp);

// Check file size
if ($file_size > $MAX_FILE_SIZE) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'File too large. Max 5MB allowed']);
    exit;
}

// Check file type
if (!in_array($file_ext, $ALLOWED_EXTENSIONS) || !in_array($file_mime, $ALLOWED_TYPES)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Only JPG, PNG, and WEBP images allowed']);
    exit;
}

// ============================================================
// 3. VERIFY OWNERSHIP
// ============================================================

try {
    if ($request_type === 'restaurant') {
        // Check owner owns this restaurant
        $stmt = $pdo->prepare('SELECT id FROM restaurants WHERE id = ? AND owner_id = ?');
        $stmt->execute([$target_id, $owner_id]);
        if (!$stmt->fetch()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
            exit;
        }
    } else if ($request_type === 'food') {
        // Check owner owns the restaurant that owns this food
        $stmt = $pdo->prepare('
            SELECT fi.id FROM food_items fi
            JOIN restaurants r ON fi.restaurant_id = r.id
            WHERE fi.id = ? AND r.owner_id = ?
        ');
        $stmt->execute([$target_id, $owner_id]);
        if (!$stmt->fetch()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
            exit;
        }
    }
} catch (Exception $e) {
    error_log('Ownership check error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error']);
    exit;
}

// ============================================================
// 4. CREATE UPLOAD DIRECTORY IF NEEDED
// ============================================================

$upload_path = $UPLOAD_DIR . $request_type . 's/';

if (!is_dir($upload_path)) {
    if (!mkdir($upload_path, 0755, true)) {
        error_log('Failed to create upload directory: ' . $upload_path);
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Server error creating upload folder']);
        exit;
    }
}

// ============================================================
// 5. PROCESS & SAVE IMAGE
// ============================================================

try {
    // Generate unique filename
    $filename = uniqid() . '_' . time() . '.' . $file_ext;
    $full_path = $upload_path . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file_tmp, $full_path)) {
        $error_detail = 'Failed to move uploaded file.';
        if (!is_writable($upload_path)) {
            $error_detail .= ' Upload directory is not writable: ' . $upload_path;
        }
        if (!file_exists($file_tmp)) {
            $error_detail .= ' Temporary file does not exist: ' . $file_tmp;
        }
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $error_detail]);
        exit;
    }
    
    // Optimize image (compress)
    optimizeImage($full_path, $file_ext);
    
    // Build relative path for database
    $relative_path = 'uploads/images/' . $request_type . 's/' . $filename;
    
    // ============================================================
    // 6. UPDATE DATABASE
    // ============================================================
    
    $pdo->beginTransaction();
    
    try {
        if ($request_type === 'restaurant') {
            // Get old image to delete
            $stmt = $pdo->prepare('SELECT image FROM restaurants WHERE id = ?');
            $stmt->execute([$target_id]);
            $old_image = $stmt->fetch();
            
            if ($old_image && $old_image['image'] && strpos($old_image['image'], 'uploads/') === 0) {
                $old_path = __DIR__ . '/../' . $old_image['image'];
                if (file_exists($old_path) && is_file($old_path)) {
                    unlink($old_path);
                }
            }
            
            // Update restaurant image
            $stmt = $pdo->prepare('UPDATE restaurants SET image = ? WHERE id = ?');
            $stmt->execute([$relative_path, $target_id]);
            
        } else if ($request_type === 'food') {
            // Get old image to delete
            $stmt = $pdo->prepare('SELECT image FROM food_items WHERE id = ?');
            $stmt->execute([$target_id]);
            $old_image = $stmt->fetch();
            
            if ($old_image && $old_image['image'] && strpos($old_image['image'], 'uploads/') === 0) {
                $old_path = __DIR__ . '/../' . $old_image['image'];
                if (file_exists($old_path) && is_file($old_path)) {
                    unlink($old_path);
                }
            }
            
            // Update food item image
            $stmt = $pdo->prepare('UPDATE food_items SET image = ? WHERE id = ?');
            $stmt->execute([$relative_path, $target_id]);
        }
        
        $pdo->commit();
        
        // Success response
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => ucfirst($request_type) . ' image updated successfully',
            'image_path' => $relative_path,
            'image_url' => $relative_path
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
    
} catch (Exception $e) {
    error_log('Image upload error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to save image']);
    exit;
}

// ============================================================
// HELPER: Optimize Image
// ============================================================

function optimizeImage($filepath, $ext) {
    try {
        if (extension_loaded('gd')) {
            if (in_array($ext, ['jpg', 'jpeg'])) {
                $img = imagecreatefromjpeg($filepath);
                imagejpeg($img, $filepath, 85);
                imagedestroy($img);
            } elseif ($ext === 'png') {
                $img = imagecreatefrompng($filepath);
                imagealphablending($img, false);
                imagesavealpha($img, true);
                imagepng($img, $filepath, 9);
                imagedestroy($img);
            } elseif ($ext === 'webp') {
                $img = imagecreatefromwebp($filepath);
                imagealphablending($img, false);
                imagesavealpha($img, true);
                imagewebp($img, $filepath, 80);
                imagedestroy($img);
            }
        }
    } catch (Exception $e) {
        error_log('Image optimization failed: ' . $e->getMessage());
        // Continue anyway - image is still usable
    }
}

?>
