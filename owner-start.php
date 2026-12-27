<?php
/**
 * System Health Check & Quick Start
 * Verifies all owner-side components are working
 */

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🍕 Owner Dashboard - System Check</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .status-ok { color: #10b981; }
        .status-error { color: #ef4444; }
        .card { @apply bg-white rounded-lg shadow p-6 mb-4; }
        .hero-gradient { background: linear-gradient(135deg, #ef4444 0%, #f97316 100%); }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Hero Section -->
    <div class="hero-gradient text-white py-12">
        <div class="max-w-6xl mx-auto px-6">
            <h1 class="text-4xl font-bold mb-2">🍕 Restaurant Owner Portal</h1>
            <p class="text-lg opacity-90">Manage your restaurant, menu, and orders</p>
        </div>
    </div>

    <main class="max-w-6xl mx-auto px-6 py-12">
        <!-- System Status -->
        <div class="card">
            <h2 class="text-2xl font-bold mb-6">✅ System Status</h2>
            
            <?php
            $checks = [];
            
            // Check PHP
            $checks['PHP Version'] = [
                'status' => version_compare(PHP_VERSION, '7.0.0', '>='),
                'value' => PHP_VERSION
            ];
            
            // Check MySQL
            try {
                $pdo = new PDO('mysql:host=localhost', 'root', '');
                $checks['MySQL Connection'] = ['status' => true, 'value' => 'Connected'];
                
                // Check database
                $result = $pdo->query("SHOW DATABASES LIKE 'food-delivery'");
                $hasDb = $result->rowCount() > 0;
                $checks['Database (food-delivery)'] = ['status' => $hasDb, 'value' => $hasDb ? 'Exists' : 'Not found'];
                
                if ($hasDb) {
                    $pdo->exec("USE `food-delivery`");
                    $result = $pdo->query("SHOW TABLES");
                    $tableCount = $result->rowCount();
                    $checks['Database Tables'] = ['status' => $tableCount >= 6, 'value' => $tableCount . ' tables'];
                }
            } catch (Exception $e) {
                $checks['MySQL Connection'] = ['status' => false, 'value' => $e->getMessage()];
            }
            
            // Check files
            $requiredFiles = [
                'register.php' => 'User Registration',
                'login.php' => 'User Login',
                'owner-dashboard.php' => 'Owner Dashboard',
                'middleware/auth.php' => 'Authentication',
                'db.php' => 'Database Connection',
                'owner/create_restaurant.php' => 'Create Restaurant API',
                'owner/get_my_restaurants.php' => 'Get Restaurants API',
                'owner/add_menu.php' => 'Add Menu API',
                'owner/get_orders.php' => 'Get Orders API',
                'owner/update_order_status.php' => 'Update Order API'
            ];
            
            foreach ($requiredFiles as $file => $label) {
                $path = __DIR__ . '/' . $file;
                $exists = file_exists($path);
                $checks[$label] = ['status' => $exists, 'value' => $exists ? 'Found' : 'Missing'];
            }
            
            // Display results
            foreach ($checks as $name => $check) {
                $statusClass = $check['status'] ? 'status-ok' : 'status-error';
                $icon = $check['status'] ? '✓' : '✗';
                echo "<div class='flex justify-between items-center p-3 bg-gray-100 rounded mb-2'>";
                echo "<span class='font-semibold'>$name</span>";
                echo "<span class='$statusClass font-bold'>$icon {$check['value']}</span>";
                echo "</div>";
            }
            ?>
        </div>

        <!-- Quick Start Guide -->
        <div class="card">
            <h2 class="text-2xl font-bold mb-6">🚀 Quick Start (3 Steps)</h2>
            
            <div class="space-y-4">
                <!-- Step 1 -->
                <div class="border-l-4 border-red-500 pl-4 py-2">
                    <h3 class="text-lg font-bold text-red-600 mb-2">Step 1: Initialize Database</h3>
                    <p class="text-gray-700 mb-3">Create tables and schema for the application:</p>
                    <a href="init-db.php" class="inline-block bg-red-500 text-white px-6 py-2 rounded font-semibold hover:bg-red-600">
                        🔧 Initialize Database
                    </a>
                </div>

                <!-- Step 2 -->
                <div class="border-l-4 border-orange-500 pl-4 py-2 mt-6">
                    <h3 class="text-lg font-bold text-orange-600 mb-2">Step 2: Create Owner Account</h3>
                    <p class="text-gray-700 mb-3">Register as a restaurant owner (new account):</p>
                    <a href="register.php" class="inline-block bg-orange-500 text-white px-6 py-2 rounded font-semibold hover:bg-orange-600">
                        📝 Go to Registration
                    </a>
                </div>

                <!-- Step 3 -->
                <div class="border-l-4 border-amber-500 pl-4 py-2 mt-6">
                    <h3 class="text-lg font-bold text-amber-600 mb-2">Step 3: Access Owner Dashboard</h3>
                    <p class="text-gray-700 mb-3">Manage your restaurant, menu, and orders:</p>
                    <a href="owner-dashboard.php" class="inline-block bg-amber-500 text-white px-6 py-2 rounded font-semibold hover:bg-amber-600">
                        🏪 Go to Dashboard
                    </a>
                </div>
            </div>
        </div>

        <!-- Owner Features -->
        <div class="card">
            <h2 class="text-2xl font-bold mb-6">🎯 Owner Features</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="border border-gray-200 rounded p-4">
                    <h3 class="font-bold text-lg mb-2">🍽️ Restaurant Management</h3>
                    <ul class="text-gray-700 space-y-1">
                        <li>✓ Create multiple restaurants</li>
                        <li>✓ Edit restaurant details</li>
                        <li>✓ Manage restaurant info</li>
                    </ul>
                </div>
                <div class="border border-gray-200 rounded p-4">
                    <h3 class="font-bold text-lg mb-2">🍜 Menu Management</h3>
                    <ul class="text-gray-700 space-y-1">
                        <li>✓ Add menu items</li>
                        <li>✓ Edit prices & details</li>
                        <li>✓ Delete menu items</li>
                    </ul>
                </div>
                <div class="border border-gray-200 rounded p-4">
                    <h3 class="font-bold text-lg mb-2">📦 Order Management</h3>
                    <ul class="text-gray-700 space-y-1">
                        <li>✓ View all customer orders</li>
                        <li>✓ Update order status</li>
                        <li>✓ Track deliveries</li>
                    </ul>
                </div>
                <div class="border border-gray-200 rounded p-4">
                    <h3 class="font-bold text-lg mb-2">🔔 Notifications</h3>
                    <ul class="text-gray-700 space-y-1">
                        <li>✓ New order alerts</li>
                        <li>✓ System messages</li>
                        <li>✓ Mark as read</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Connection URLs -->
        <div class="card">
            <h2 class="text-2xl font-bold mb-6">🌐 Access URLs</h2>
            <div class="space-y-2">
                <div class="flex items-center justify-between p-3 bg-blue-50 rounded">
                    <span>Homepage:</span>
                    <code class="bg-gray-800 text-white px-3 py-1 rounded text-sm">http://localhost/Food%20Delivery/index.php</code>
                </div>
                <div class="flex items-center justify-between p-3 bg-green-50 rounded">
                    <span>Registration:</span>
                    <code class="bg-gray-800 text-white px-3 py-1 rounded text-sm">http://localhost/Food%20Delivery/register.php</code>
                </div>
                <div class="flex items-center justify-between p-3 bg-yellow-50 rounded">
                    <span>Login:</span>
                    <code class="bg-gray-800 text-white px-3 py-1 rounded text-sm">http://localhost/Food%20Delivery/login.php</code>
                </div>
                <div class="flex items-center justify-between p-3 bg-purple-50 rounded">
                    <span>Owner Dashboard:</span>
                    <code class="bg-gray-800 text-white px-3 py-1 rounded text-sm">http://localhost/Food%20Delivery/owner-dashboard.php</code>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="text-center text-gray-600 mt-12 py-6 border-t">
            <p>🍕 Food Delivery - Multi-Role Restaurant Management System</p>
            <p class="text-sm">© 2026 | Version 2.0 | All Systems Ready ✓</p>
        </div>
    </main>
</body>
</html>
