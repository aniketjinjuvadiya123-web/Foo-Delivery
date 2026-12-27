<?php
/**
 * Logout Handler
 * Clears session, revokes tokens, and redirects to login
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers/response.php';
require_once __DIR__ . '/middleware/auth.php';

// Log the logout
$user_id = $_SESSION['user_id'] ?? null;
if ($user_id) {
    error_log("User $user_id logged out from " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown IP'));
}

// Clear session variables
$_SESSION = [];

// Destroy session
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
    echo json_encode([
        'success' => true,
        'message' => 'You have been logged out successfully'
    ]);
    exit;
}

// HTML redirect to login
header('Location: login.php');
exit;

