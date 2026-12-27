<?php
// backend/create_admin.php
// Utility to create an example admin user for testing.

require_once __DIR__ . '/config/init.php';

$pdo = getPDO();

$name = 'Administrator';
$email = 'admin@example.com';
$password = 'Admin@123';
$role = 'admin';

// Check if admin exists
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    header('Content-Type: text/plain; charset=utf-8');
    echo "Admin user already exists: $email\n";
    exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare('INSERT INTO users (name,email,password,role,created_at) VALUES (?,?,?,?,NOW())');
$stmt->execute([$name,$email,$hash,$role]);
$id = (int)$pdo->lastInsertId();

header('Content-Type: text/plain; charset=utf-8');
echo "Created admin user:\n";
echo "ID: $id\n";
echo "Email: $email\n";
echo "Password: $password\n";

echo "\nVisit /login.php and sign in as the admin.\n";
