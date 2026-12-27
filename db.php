<?php
// Error handling - disable error display, log errors instead
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/php-errors.log');
error_reporting(E_ALL);

/**
 * Database configuration and helper for the Food Delivery app.
 *
 * This file returns a config array when required by `init.php`, and
 * also exposes a `getPDO()` helper and a `$pdo` instance for legacy
 * callers that include this file directly (e.g. `register.php`).
 */

// Basic DB connection values (adjust for your environment)
$dbHost = "localhost";
$dbName = "food-delivery";
$dbUser = "root";
$dbPass = ""; // XAMPP default empty password
$dbPort = 3306;
$dbCharset = 'utf8mb4';

$config = [
    'db' => [
        'host' => $dbHost,
        'port' => $dbPort,
        'name' => $dbName,
        'user' => $dbUser,
        'pass' => $dbPass,
        'charset' => $dbCharset,
    ]
];

/**
 * Return a PDO instance (singleton)
 * @return PDO
 */
if (!function_exists('getPDO')) {
    function getPDO()
    {
        global $config;
        static $pdo = null;
        if ($pdo !== null) return $pdo;

        $db = $config['db'];
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $db['host'], $db['port'], $db['name'], $db['charset']);
        $opts = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            $pdo = new PDO($dsn, $db['user'], $db['pass'], $opts);
            return $pdo;
        } catch (PDOException $e) {
            // For local development, show an error; in production you may want to log instead
            error_log('Database Connection Error: ' . $e->getMessage());
            // Return null instead of die to allow page to continue
            return null;
        }
    }
}

// Make a PDO instance available as $pdo for files that expect it
// Use try-catch to prevent white screen if connection fails
try {
    $pdo = getPDO();
} catch (Exception $e) {
    error_log('PDO initialization error: ' . $e->getMessage());
    $pdo = null;
}

// Simple JSON responder helper used by several endpoints
if (!function_exists('json_response')) {
    function json_response($data, $status = 200)
    {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        http_response_code($status);
        echo json_encode($data);
        exit;
    }
}

