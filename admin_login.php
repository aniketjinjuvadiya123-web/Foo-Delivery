<?php
// backend/admin_login.php
// Authenticate admin users (POST only). Checks `admins` table first, then `users` with role 'admin'.

require_once __DIR__ . '/config/init.php';
require_once __DIR__ . '/helpers/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) json_response(['error'=>'method not allowed'],405);
    header('Location: login.php');
    exit;
}

$pdo = getPDO();
if ($pdo === null) {
    if (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) {
        json_response(['error' => 'Database connection failed. Please ensure MySQL is running.'], 500);
    }
    header('Location: login.php?error=db_error');
    exit;
}

$data = $_POST;
$email = strtolower(trim($data['email'] ?? ''));
$password = $data['password'] ?? '';

if (!$email || !$password) {
    if (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) json_response(['error'=>'missing fields'],400);
    header('Location: login.php?error=missing');
    exit;
}

try {
    // Check users table for role=admin
    $stmt = $pdo->prepare('SELECT id, password, name, role FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && $user['role'] === 'admin' && password_verify($password, $user['password'])) {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['role'] = 'admin';
        $_SESSION['name'] = $user['name'] ?? 'Admin';
        $_SESSION['logged_in'] = true;
        header('Location: admin-panel.php');
        exit;
    }

    // invalid credentials
    if (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) json_response(['error'=>'invalid credentials'],401);
    header('Location: login.php?error=invalid');
    exit;
} catch (Exception $e) {
    error_log('Admin login error: ' . $e->getMessage());
    if (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) json_response(['error'=>'server error'],500);
    header('Location: login.php?error=server');
    exit;
}
