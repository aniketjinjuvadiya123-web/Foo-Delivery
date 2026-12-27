<?php
/**
 * Authentication Middleware
 * Provides utilities for protecting routes and checking user permissions
 * 
 * Usage:
 *   - requireLogin() - redirect to login if not authenticated
 *   - requireRole($role) - check if user has specific role
 *   - checkUserOwnership($user_id) - verify user owns resource
 *   - getAuthUser() - get current authenticated user
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 * Returns user array or false
 */
function getAuthUser()
{
    if (isset($_SESSION['user_id'])) {
        return [
            'id' => $_SESSION['user_id'],
            'name' => $_SESSION['name'] ?? '',
            'email' => $_SESSION['email'] ?? '',
            'role' => $_SESSION['role'] ?? 'user',
            'logged_in' => $_SESSION['logged_in'] ?? false
        ];
    }
    return false;
}

/**
 * Require login - redirect to login page if not authenticated
 * Use this at the top of protected pages
 */
function requireLogin()
{
    if (!isset($_SESSION['user_id']) || empty($_SESSION['logged_in'])) {
        // Check if API request (JSON)
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        
        if (stripos($accept, 'application/json') !== false || 
            stripos($contentType, 'application/json') !== false) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(401);
            echo json_encode(['error' => 'not authenticated', 'code' => 'AUTH_REQUIRED']);
            exit;
        }
        
        // HTML redirect to login
        header('Location: login.php');
        exit;
    }
}

/**
 * Require specific role
 * @param string|array $requiredRole - single role or array of roles
 */
function requireRole($requiredRole)
{
    requireLogin();
    
    $userRole = $_SESSION['role'] ?? 'user';
    $allowedRoles = is_array($requiredRole) ? $requiredRole : [$requiredRole];
    
    if (!in_array($userRole, $allowedRoles)) {
        // Check if API request
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        
        if (stripos($accept, 'application/json') !== false) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(403);
            echo json_encode(['error' => 'insufficient permissions', 'code' => 'FORBIDDEN']);
            exit;
        }
        
        // HTML error page
        http_response_code(403);
        echo '<h1>Access Denied</h1><p>You do not have permission to access this resource.</p>';
        exit;
    }
}

/**
 * Check if current user owns a resource
 * @param int $resourceOwnerId - ID of resource owner
 * @return bool
 */
function checkUserOwnership($resourceOwnerId)
{
    requireLogin();
    
    $currentUserId = (int)($_SESSION['user_id'] ?? 0);
    $resourceOwnerId = (int)$resourceOwnerId;
    
    if ($currentUserId !== $resourceOwnerId) {
        // Check if API request
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        
        if (stripos($accept, 'application/json') !== false) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(403);
            echo json_encode(['error' => 'access denied', 'code' => 'FORBIDDEN']);
            exit;
        }
        
        return false;
    }
    
    return true;
}

/**
 * Get user ID from session
 * @return int|null
 */
function getUserId()
{
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

/**
 * Get user role from session
 * @return string|null
 */
function getUserRole()
{
    return $_SESSION['role'] ?? null;
}

/**
 * Check if user is admin
 * @return bool
 */
function isAdmin()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Check if user is restaurant owner
 * @return bool
 */
function isRestaurant()
{
    // Accept both legacy 'restaurant' and the newer 'owner' role values
    return isset($_SESSION['role']) && in_array($_SESSION['role'], ['restaurant', 'owner']);
}

/**
 * Alias for owner role check
 */
function isOwner()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'owner';
}

/**
 * Check if user is regular user
 * @return bool
 */
function isRegularUser()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'user';
}

/**
 * Logout current user - clear session and redirect
 */
function logout($redirectTo = 'login.php')
{
    // Clear session
    $_SESSION = [];
    
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    
    session_destroy();
    
    // Check if API request
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    if (stripos($accept, 'application/json') !== false) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => true, 'message' => 'logged out']);
        exit;
    }
    
    // HTML redirect
    header("Location: $redirectTo");
    exit;
}
