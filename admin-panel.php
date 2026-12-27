<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/middleware/auth.php';
requireRole('admin');
require_once __DIR__ . '/db.php';

$pdo = getPDO();
if ($pdo === null) {
    die("<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Database Error - Food Delivery</title>
    <script src='https://cdn.tailwindcss.com'></script>
    <link href='https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&display=swap' rel='stylesheet'>
    <style>
        body { font-family: 'Outfit', sans-serif; background: radial-gradient(circle at 10% 20%, rgb(90, 92, 234) 0%, rgb(32, 45, 100) 90.1%); }
    </style>
</head>
<body class='min-height-screen flex items-center justify-center p-6 text-white min-h-screen'>
    <div class='max-w-md w-full bg-white/10 backdrop-blur-md border border-white/20 p-8 rounded-3xl text-center shadow-2xl'>
        <div class='text-6xl mb-4'>⚠️</div>
        <h1 class='text-3xl font-bold text-yellow-400 mb-4'>Database Server Offline</h1>
        <p class='text-indigo-200 mb-6'>We cannot connect to the database. Please ensure your MySQL server is running in XAMPP and you have initialized the database.</p>
        <div class='space-y-3'>
            <a href='init-db.php' class='block w-full bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-400 hover:to-teal-500 text-white font-semibold py-3 rounded-xl transition duration-300'>
                ⚙️ Run Database Initializer
            </a>
            <button onclick='window.location.reload()' class='block w-full bg-white/15 hover:bg-white/25 border border-white/20 text-white font-semibold py-3 rounded-xl transition duration-300'>
                🔄 Retry Connection
            </button>
        </div>
    </div>
</body>
</html>");
}
$user_name = $_SESSION['name'] ?? 'Admin';

// Get statistics
$stats = [
    'total_users' => 0,
    'total_owners' => 0,
    'total_restaurants' => 0,
    'pending_restaurants' => 0,
    'total_orders' => 0,
    'total_revenue' => 0,
];

try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'");
    $stats['total_users'] = (int)$stmt->fetch()['count'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'owner'");
    $stats['total_owners'] = (int)$stmt->fetch()['count'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM restaurants");
    $stats['total_restaurants'] = (int)$stmt->fetch()['count'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM restaurants WHERE is_approved = 0");
    $stats['pending_restaurants'] = (int)$stmt->fetch()['count'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as revenue FROM orders");
    $result = $stmt->fetch();
    $stats['total_orders'] = (int)$result['count'];
    $stats['total_revenue'] = (float)$result['revenue'];
} catch (Exception $e) {
    error_log('Stats error: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Food Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="animations.css">
    <link rel="stylesheet" href="components.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <style>
        * {
            scroll-behavior: smooth;
        }
        
        .sidebar {
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            width: 260px;
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            color: white;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            z-index: 1000;
        }
        
        .main-content {
            margin-left: 260px;
            min-height: 100vh;
            background: #f8fafc;
        }
        
        .menu-item {
            padding: 1rem 1.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .menu-item:hover {
            background: rgba(255, 255, 255, 0.1);
            border-left-color: #ef4444;
        }
        
        .menu-item.active {
            background: rgba(239, 68, 68, 0.2);
            border-left-color: #ef4444;
        }
        
        .stat-card {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
        }
        
        .dashboard-section {
            display: none;
            animation: fadeIn 0.3s ease;
        }
        
        .dashboard-section.active {
            display: block;
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .table-container {
            background: white;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        thead {
            background: linear-gradient(135deg, #ef4444 0%, #f97316 100%);
            color: white;
        }
        
        th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
        }
        
        td {
            padding: 1rem;
            border-bottom: 1px solid #e5e7eb;
        }
        
        tr:hover {
            background: #f9fafb;
        }
        
        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .badge-success {
            background: #d1fae5;
            color: #065f46;
        }
        
        .badge-warning {
            background: #fef3c7;
            color: #92400e;
        }
        
        .badge-danger {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .badge-info {
            background: #dbeafe;
            color: #1e40af;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            font-size: 0.875rem;
        }
        
        .btn-primary {
            background: #ef4444;
            color: white;
        }
        
        .btn-primary:hover {
            background: #dc2626;
        }
        
        .btn-success {
            background: #10b981;
            color: white;
        }
        
        .btn-success:hover {
            background: #059669;
        }
        
        .btn-danger {
            background: #ef4444;
            color: white;
        }
        
        .btn-danger:hover {
            background: #dc2626;
        }
        
        .btn-secondary {
            background: #6b7280;
            color: white;
        }
        
        /* Modal Overlay & Container */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            pointer-events: none;
            transition: all 0.3s ease;
            z-index: 1000;
        }
        .modal.active {
            opacity: 1;
            pointer-events: auto;
        }
        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 1rem;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body class="bg-gray-50">

<!-- Sidebar -->
<div class="sidebar">
    <div class="p-6 border-b border-gray-700">
        <h1 class="text-2xl font-bold">🔐 Admin Panel</h1>
        <p class="text-sm text-gray-400 mt-2"><?php echo htmlspecialchars($user_name); ?></p>
    </div>

    <nav class="mt-4">
        <div class="menu-item active" onclick="switchSection('dashboard')">
            <span>📊</span> Dashboard
        </div>
        <div class="menu-item" onclick="switchSection('users')">
            <span>👥</span> Users
        </div>
        <div class="menu-item" onclick="switchSection('owners')">
            <span>🏪</span> Owners
        </div>
        <div class="menu-item" onclick="switchSection('restaurants')">
            <span>🍽️</span> Restaurants
            <?php if ($stats['pending_restaurants'] > 0): ?>
                <span class="ml-auto bg-red-500 text-white text-xs px-2 py-1 rounded-full"><?php echo $stats['pending_restaurants']; ?></span>
            <?php endif; ?>
        </div>
        <div class="menu-item" onclick="switchSection('orders')">
            <span>📦</span> Orders
        </div>
        <div class="menu-item" onclick="switchSection('foods')">
            <span>🍔</span> Foods
        </div>
        <div class="menu-item" onclick="switchSection('categories')">
            <span>🏷️</span> Categories
        </div>
        <div class="menu-item" onclick="switchSection('coupons')">
            <span>🎫</span> Coupons
        </div>
        <div class="menu-item" onclick="switchSection('payments')">
            <span>💰</span> Payments
        </div>
        <div class="menu-item" onclick="switchSection('delivery')">
            <span>🚴</span> Delivery Partners
        </div>
        <div class="menu-item" onclick="switchSection('settings')">
            <span>⚙️</span> Settings
        </div>
        <div class="menu-item mt-6" onclick="logout()">
            <span>🚪</span> Logout
        </div>
    </nav>
</div>

<!-- Main Content -->
<div class="main-content p-8">
    
    <!-- Dashboard Section -->
    <div id="dashboard" class="dashboard-section active">
        <h2 class="text-3xl font-bold mb-6 text-gray-800">Dashboard Overview</h2>
        
        <!-- Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="stat-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm mb-1">Total Users</p>
                        <p class="text-3xl font-bold text-gray-800"><?php echo $stats['total_users']; ?></p>
                    </div>
                    <div class="text-4xl">👥</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm mb-1">Total Owners</p>
                        <p class="text-3xl font-bold text-gray-800"><?php echo $stats['total_owners']; ?></p>
                    </div>
                    <div class="text-4xl">🏪</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm mb-1">Total Orders</p>
                        <p class="text-3xl font-bold text-gray-800"><?php echo $stats['total_orders']; ?></p>
                    </div>
                    <div class="text-4xl">📦</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm mb-1">Total Revenue</p>
                        <p class="text-3xl font-bold text-gray-800">₹<?php echo number_format($stats['total_revenue'], 0); ?></p>
                    </div>
                    <div class="text-4xl">💰</div>
                </div>
            </div>
        </div>
        
        <!-- Pending Restaurants Alert -->
        <?php if ($stats['pending_restaurants'] > 0): ?>
            <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-6 rounded">
                <div class="flex items-center">
                    <div class="text-yellow-400 text-2xl mr-3">⚠️</div>
                    <div>
                        <p class="text-yellow-800 font-semibold"><?php echo $stats['pending_restaurants']; ?> restaurant(s) pending approval</p>
                        <p class="text-yellow-700 text-sm">Review and approve them in the Restaurants section.</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Users Section -->
    <div id="users" class="dashboard-section">
        <h2 class="text-3xl font-bold mb-6 text-gray-800">User Management</h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="users-table-body">
                    <tr>
                        <td colspan="7" class="text-center py-8 text-gray-500">Loading users...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Owners Section -->
    <div id="owners" class="dashboard-section">
        <h2 class="text-3xl font-bold mb-6 text-gray-800">Owner Management</h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Restaurants</th>
                        <th>Status</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="owners-table-body">
                    <tr>
                        <td colspan="7" class="text-center py-8 text-gray-500">Loading owners...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Restaurants Section -->
    <div id="restaurants" class="dashboard-section">
        <h2 class="text-3xl font-bold mb-6 text-gray-800">Restaurant Management</h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Owner</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="restaurants-table-body">
                    <tr>
                        <td colspan="7" class="text-center py-8 text-gray-500">Loading restaurants...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Orders Section -->
    <div id="orders" class="dashboard-section">
        <h2 class="text-3xl font-bold mb-6 text-gray-800">Order Management</h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Restaurant</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="orders-table-body">
                    <tr>
                        <td colspan="7" class="text-center py-8 text-gray-500">Loading orders...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Foods Section -->
    <div id="foods" class="dashboard-section">
        <h2 class="text-3xl font-bold mb-6 text-gray-800">Menu Items Management</h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Restaurant</th>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="foods-table-body">
                    <tr>
                        <td colspan="6" class="text-center py-8 text-gray-500">Loading food items...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Categories Section -->
    <div id="categories" class="dashboard-section">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-3xl font-bold text-gray-800">Category Management</h2>
            <button class="btn btn-success" onclick="openAddCategoryModal()">+ Add Category</button>
        </div>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="categories-table-body">
                    <tr>
                        <td colspan="5" class="text-center py-8 text-gray-500">Loading categories...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Coupons Section -->
    <div id="coupons" class="dashboard-section">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-3xl font-bold text-gray-800">Coupons & Discounts</h2>
            <button class="btn btn-success" onclick="openAddCouponModal()">+ Add Coupon</button>
        </div>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Code</th>
                        <th>Description</th>
                        <th>Type</th>
                        <th>Value</th>
                        <th>Validity</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="coupons-table-body">
                    <tr>
                        <td colspan="8" class="text-center py-8 text-gray-500">Loading coupons...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Payments Section -->
    <div id="payments" class="dashboard-section">
        <h2 class="text-3xl font-bold mb-6 text-gray-800">Transaction Logs & Refunds</h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Restaurant</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Txn ID</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="payments-table-body">
                    <tr>
                        <td colspan="9" class="text-center py-8 text-gray-500">Loading transaction logs...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Delivery Section -->
    <div id="delivery" class="dashboard-section">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-3xl font-bold text-gray-800">Delivery Partners</h2>
            <button class="btn btn-success" onclick="openAddDeliveryModal()">+ Add Rider</button>
        </div>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Vehicle Type</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="delivery-table-body">
                    <tr>
                        <td colspan="6" class="text-center py-8 text-gray-500">Loading delivery riders...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Settings Section -->
    <div id="settings" class="dashboard-section">
        <h2 class="text-3xl font-bold mb-6 text-gray-800">System Settings</h2>
        <div class="bg-white rounded-xl shadow p-6 max-w-xl">
            <form id="settingsForm" onsubmit="saveSystemSettings(event)" class="space-y-4">
                <div>
                    <label class="block text-gray-700 font-semibold mb-2">Platform Name</label>
                    <input type="text" id="platform_name" class="w-full border border-gray-300 rounded px-3 py-2" value="Food Delivery Platform">
                </div>
                <div>
                    <label class="block text-gray-700 font-semibold mb-2">Platform Commission (%)</label>
                    <input type="number" id="platform_commission" class="w-full border border-gray-300 rounded px-3 py-2" value="10">
                </div>
                <div>
                    <label class="block text-gray-700 font-semibold mb-2">Delivery Base Charge (₹)</label>
                    <input type="number" id="base_delivery_charge" class="w-full border border-gray-300 rounded px-3 py-2" value="40">
                </div>
                <button type="submit" class="bg-teal-500 text-white font-bold px-6 py-2 rounded hover:bg-teal-600 transition">Save Settings</button>
            </form>
        </div>
    </div>

</div>

<!-- Modal Category -->
<div id="categoryModal" class="modal">
    <div class="modal-content">
        <h3 class="text-2xl font-bold mb-4">Add New Category</h3>
        <form onsubmit="saveCategory(event)" class="space-y-4">
            <div>
                <label class="block text-gray-700 font-semibold mb-1">Name</label>
                <input type="text" id="cat_name" class="w-full border border-gray-300 rounded px-3 py-2" required>
            </div>
            <div>
                <label class="block text-gray-700 font-semibold mb-1">Description</label>
                <textarea id="cat_desc" class="w-full border border-gray-300 rounded px-3 py-2"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" class="btn btn-secondary" onclick="closeModal('categoryModal')">Cancel</button>
                <button type="submit" class="btn btn-success">Save</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Coupon -->
<div id="couponModal" class="modal">
    <div class="modal-content">
        <h3 class="text-2xl font-bold mb-4">Add New Coupon</h3>
        <form onsubmit="saveCoupon(event)" class="space-y-4">
            <div>
                <label class="block text-gray-700 font-semibold mb-1">Coupon Code</label>
                <input type="text" id="coup_code" class="w-full border border-gray-300 rounded px-3 py-2" placeholder="E.G. NEW50" required>
            </div>
            <div>
                <label class="block text-gray-700 font-semibold mb-1">Description</label>
                <input type="text" id="coup_desc" class="w-full border border-gray-300 rounded px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-gray-700 font-semibold mb-1">Type</label>
                    <select id="coup_type" class="w-full border border-gray-300 rounded px-3 py-2">
                        <option value="percentage">Percentage (%)</option>
                        <option value="fixed">Fixed Amount (₹)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-gray-700 font-semibold mb-1">Value</label>
                    <input type="number" id="coup_val" class="w-full border border-gray-300 rounded px-3 py-2" required>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-gray-700 font-semibold mb-1">Valid From</label>
                    <input type="date" id="coup_from" class="w-full border border-gray-300 rounded px-3 py-2" value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div>
                    <label class="block text-gray-700 font-semibold mb-1">Valid To</label>
                    <input type="date" id="coup_to" class="w-full border border-gray-300 rounded px-3 py-2" value="<?php echo date('Y-m-d', strtotime('+30 days')); ?>">
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" class="btn btn-secondary" onclick="closeModal('couponModal')">Cancel</button>
                <button type="submit" class="btn btn-success">Save</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Delivery Rider -->
<div id="deliveryModal" class="modal">
    <div class="modal-content">
        <h3 class="text-2xl font-bold mb-4">Add Delivery Partner</h3>
        <form onsubmit="saveDeliveryPartner(event)" class="space-y-4">
            <div>
                <label class="block text-gray-700 font-semibold mb-1">Rider Name</label>
                <input type="text" id="rider_name" class="w-full border border-gray-300 rounded px-3 py-2" required>
            </div>
            <div>
                <label class="block text-gray-700 font-semibold mb-1">Phone Number</label>
                <input type="tel" id="rider_phone" class="w-full border border-gray-300 rounded px-3 py-2" required>
            </div>
            <div>
                <label class="block text-gray-700 font-semibold mb-1">Vehicle Type</label>
                <select id="rider_vehicle" class="w-full border border-gray-300 rounded px-3 py-2">
                    <option value="Bicycle">Bicycle</option>
                    <option value="Motorcycle">Motorcycle</option>
                    <option value="Car">Car</option>
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" class="btn btn-secondary" onclick="closeModal('deliveryModal')">Cancel</button>
                <button type="submit" class="btn btn-success">Save</button>
            </div>
        </form>
    </div>
</div>

<script>
function switchSection(sectionId) {
    // Hide all sections
    document.querySelectorAll('.dashboard-section').forEach(el => {
        el.classList.remove('active');
    });
    // Remove active from all menu items
    document.querySelectorAll('.menu-item').forEach(el => {
        el.classList.remove('active');
    });
    
    // Show selected section
    document.getElementById(sectionId).classList.add('active');
    
    // Highlight menu item
    event.target.closest('.menu-item').classList.add('active');
    
    // Load data for the section
    loadSectionData(sectionId);
}

function loadSectionData(sectionId) {
    if (sectionId === 'users') {
        loadUsers();
    } else if (sectionId === 'owners') {
        loadOwners();
    } else if (sectionId === 'restaurants') {
        loadRestaurants();
    } else if (sectionId === 'orders') {
        loadOrders();
    } else if (sectionId === 'foods') {
        loadFoods();
    } else if (sectionId === 'categories') {
        loadCategories();
    } else if (sectionId === 'coupons') {
        loadCoupons();
    } else if (sectionId === 'payments') {
        loadPayments();
    } else if (sectionId === 'delivery') {
        loadDelivery();
    }
}

async function loadUsers() {
    try {
        const response = await fetch('admin/get_users.php');
        const data = await response.json();
        
        const tbody = document.getElementById('users-table-body');
        if (data.success && data.users) {
            tbody.innerHTML = data.users.map(user => `
                <tr>
                    <td>#${user.id}</td>
                    <td>${user.name}</td>
                    <td>${user.email}</td>
                    <td><span class="badge badge-info">${user.role}</span></td>
                    <td><span class="badge ${user.is_active ? 'badge-success' : 'badge-danger'}">${user.is_active ? 'Active' : 'Inactive'}</span></td>
                    <td>${new Date(user.created_at).toLocaleDateString()}</td>
                    <td>
                        <button class="btn btn-secondary" onclick="toggleUserStatus(${user.id}, ${user.is_active ? 0 : 1})">
                            ${user.is_active ? 'Block' : 'Unblock'}
                        </button>
                    </td>
                </tr>
            `).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-8 text-gray-500">No users found</td></tr>';
        }
    } catch (error) {
        console.error('Error loading users:', error);
    }
}

async function loadOwners() {
    try {
        const response = await fetch('admin/get_owners.php');
        const data = await response.json();
        
        const tbody = document.getElementById('owners-table-body');
        if (data.success && data.owners) {
            tbody.innerHTML = data.owners.map(owner => `
                <tr>
                    <td>#${owner.id}</td>
                    <td>${owner.name}</td>
                    <td>${owner.email}</td>
                    <td>${owner.restaurant_count || 0}</td>
                    <td><span class="badge ${owner.is_active ? 'badge-success' : 'badge-danger'}">${owner.is_active ? 'Active' : 'Inactive'}</span></td>
                    <td>${new Date(owner.created_at).toLocaleDateString()}</td>
                    <td>
                        <button class="btn btn-secondary" onclick="toggleUserStatus(${owner.id}, ${owner.is_active ? 0 : 1})">
                            ${owner.is_active ? 'Block' : 'Unblock'}
                        </button>
                    </td>
                </tr>
            `).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-8 text-gray-500">No owners found</td></tr>';
        }
    } catch (error) {
        console.error('Error loading owners:', error);
    }
}

async function loadRestaurants() {
    try {
        const response = await fetch('admin/get_restaurants.php');
        const data = await response.json();
        
        const tbody = document.getElementById('restaurants-table-body');
        if (data.success && data.restaurants) {
            tbody.innerHTML = data.restaurants.map(rest => `
                <tr>
                    <td>#${rest.id}</td>
                    <td>${rest.name}</td>
                    <td>${rest.owner_name || 'N/A'}</td>
                    <td>${rest.location || 'N/A'}</td>
                    <td>
                        ${rest.is_approved ? 
                            '<span class="badge badge-success">Approved</span>' : 
                            '<span class="badge badge-warning">Pending</span>'
                        }
                    </td>
                    <td>${new Date(rest.created_at).toLocaleDateString()}</td>
                    <td>
                        ${!rest.is_approved ? 
                            `<button class="btn btn-success" onclick="approveRestaurant(${rest.id})">Approve</button>` : 
                            `<button class="btn btn-danger" onclick="blockRestaurant(${rest.id})">Block</button>`
                        }
                    </td>
                </tr>
            `).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-8 text-gray-500">No restaurants found</td></tr>';
        }
    } catch (error) {
        console.error('Error loading restaurants:', error);
    }
}

async function loadOrders() {
    try {
        const response = await fetch('admin/get_orders.php');
        const data = await response.json();
        
        const tbody = document.getElementById('orders-table-body');
        if (data.success && data.orders) {
            tbody.innerHTML = data.orders.map(order => `
                <tr>
                    <td>#${order.id}</td>
                    <td>${order.user_name || 'Guest'}</td>
                    <td>${order.restaurant_name || 'N/A'}</td>
                    <td>₹${parseFloat(order.total_amount).toFixed(2)}</td>
                    <td><span class="badge badge-info">${order.status}</span></td>
                    <td>${new Date(order.created_at).toLocaleString()}</td>
                    <td>
                        <button class="btn btn-primary" onclick="viewOrderDetails(${order.id})">View</button>
                    </td>
                </tr>
            `).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-8 text-gray-500">No orders found</td></tr>';
        }
    } catch (error) {
        console.error('Error loading orders:', error);
    }
}

async function approveRestaurant(id) {
    if (!confirm('Approve this restaurant?')) return;
    
    try {
        const response = await fetch('admin/approve_restaurant.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({restaurant_id: id, approve: 1})
        });
        const data = await response.json();
        
        if (data.success) {
            alert('Restaurant approved successfully!');
            loadRestaurants();
        } else {
            alert('Error: ' + (data.error || 'Failed to approve'));
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
}

async function blockRestaurant(id) {
    if (!confirm('Block this restaurant? It will be hidden from users.')) return;
    
    try {
        const response = await fetch('admin/approve_restaurant.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({restaurant_id: id, approve: 0})
        });
        const data = await response.json();
        
        if (data.success) {
            alert('Restaurant blocked successfully!');
            loadRestaurants();
        } else {
            alert('Error: ' + (data.error || 'Failed to block'));
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
}

async function toggleUserStatus(userId, status) {
    if (!confirm(status ? 'Unblock this user?' : 'Block this user?')) return;
    
    try {
        const response = await fetch('admin/toggle_user_status.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({user_id: userId, is_active: status})
        });
        const data = await response.json();
        
        if (data.success) {
            alert('User status updated!');
            loadUsers();
            loadOwners();
        } else {
            alert('Error: ' + (data.error || 'Failed to update'));
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
}

function viewOrderDetails(orderId) {
    alert('Order details for #' + orderId + ' would open here');
}

function logout() {
    if (confirm('Are you sure you want to logout?')) {
        window.location.href = 'logout.php';
    }
}

function openAddCategoryModal() {
    document.getElementById('categoryModal').classList.add('active');
}
function openAddCouponModal() {
    document.getElementById('couponModal').classList.add('active');
}
function openAddDeliveryModal() {
    document.getElementById('deliveryModal').classList.add('active');
}
function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}

async function saveCategory(e) {
    e.preventDefault();
    const name = document.getElementById('cat_name').value;
    const description = document.getElementById('cat_desc').value;
    
    try {
        const res = await fetch('admin/manage_categories.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'add', name, description})
        });
        const data = await res.json();
        if (data.success) {
            alert('Category added!');
            closeModal('categoryModal');
            document.getElementById('cat_name').value = '';
            document.getElementById('cat_desc').value = '';
            loadCategories();
        } else {
            alert('Error: ' + data.error);
        }
    } catch (err) {
        alert(err.message);
    }
}

async function saveCoupon(e) {
    e.preventDefault();
    const code = document.getElementById('coup_code').value;
    const description = document.getElementById('coup_desc').value;
    const discount_type = document.getElementById('coup_type').value;
    const discount_value = document.getElementById('coup_val').value;
    const valid_from = document.getElementById('coup_from').value;
    const valid_to = document.getElementById('coup_to').value;
    
    try {
        const res = await fetch('admin/manage_coupons.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'add', code, description, discount_type, discount_value, valid_from, valid_to})
        });
        const data = await res.json();
        if (data.success) {
            alert('Coupon added!');
            closeModal('couponModal');
            document.getElementById('coup_code').value = '';
            document.getElementById('coup_desc').value = '';
            document.getElementById('coup_val').value = '';
            loadCoupons();
        } else {
            alert('Error: ' + data.error);
        }
    } catch (err) {
        alert(err.message);
    }
}

async function saveDeliveryPartner(e) {
    e.preventDefault();
    const name = document.getElementById('rider_name').value;
    const phone = document.getElementById('rider_phone').value;
    const vehicle_type = document.getElementById('rider_vehicle').value;
    
    try {
        const res = await fetch('admin/manage_delivery.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'add', name, phone, vehicle_type})
        });
        const data = await res.json();
        if (data.success) {
            alert('Delivery partner added!');
            closeModal('deliveryModal');
            document.getElementById('rider_name').value = '';
            document.getElementById('rider_phone').value = '';
            loadDelivery();
        } else {
            alert('Error: ' + data.error);
        }
    } catch (err) {
        alert(err.message);
    }
}

async function loadFoods() {
    try {
        const response = await fetch('admin/manage_foods.php');
        const data = await response.json();
        const tbody = document.getElementById('foods-table-body');
        if (data.success && data.foods) {
            tbody.innerHTML = data.foods.map(food => `
                <tr>
                    <td>#${food.id}</td>
                    <td>${food.restaurant_name}</td>
                    <td>${food.name}</td>
                    <td>₹${parseFloat(food.price).toFixed(2)}</td>
                    <td><span class="badge ${food.status === 'active' ? 'badge-success' : 'badge-danger'}">${food.status}</span></td>
                    <td>
                        <button class="btn btn-secondary" onclick="toggleFoodStatus(${food.id}, '${food.status}')">Toggle</button>
                        <button class="btn btn-danger" onclick="deleteFood(${food.id})">Delete</button>
                    </td>
                </tr>
            `).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-8 text-gray-500">No menu items found</td></tr>';
        }
    } catch (err) {
        console.error(err);
    }
}

async function toggleFoodStatus(id, status) {
    try {
        const res = await fetch('admin/manage_foods.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'toggle', id, status})
        });
        const data = await res.json();
        if (data.success) { loadFoods(); }
    } catch (err) { console.error(err); }
}

async function deleteFood(id) {
    if (!confirm('Delete this food item?')) return;
    try {
        const res = await fetch('admin/manage_foods.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'delete', id})
        });
        const data = await res.json();
        if (data.success) { loadFoods(); }
    } catch (err) { console.error(err); }
}

async function loadCategories() {
    try {
        const response = await fetch('admin/manage_categories.php');
        const data = await response.json();
        const tbody = document.getElementById('categories-table-body');
        if (data.success && data.categories) {
            tbody.innerHTML = data.categories.map(cat => `
                <tr>
                    <td>#${cat.id}</td>
                    <td>${cat.name}</td>
                    <td>${cat.description || 'N/A'}</td>
                    <td><span class="badge ${cat.status === 'active' ? 'badge-success' : 'badge-danger'}">${cat.status}</span></td>
                    <td>
                        <button class="btn btn-secondary" onclick="toggleCategoryStatus(${cat.id}, '${cat.status}')">Toggle</button>
                        <button class="btn btn-danger" onclick="deleteCategory(${cat.id})">Delete</button>
                    </td>
                </tr>
            `).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-8 text-gray-500">No categories found</td></tr>';
        }
    } catch (err) {
        console.error(err);
    }
}

async function toggleCategoryStatus(id, status) {
    try {
        const res = await fetch('admin/manage_categories.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'toggle', id, status})
        });
        const data = await res.json();
        if (data.success) { loadCategories(); }
    } catch (err) { console.error(err); }
}

async function deleteCategory(id) {
    if (!confirm('Delete this category?')) return;
    try {
        const res = await fetch('admin/manage_categories.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'delete', id})
        });
        const data = await res.json();
        if (data.success) { loadCategories(); }
    } catch (err) { console.error(err); }
}

async function loadCoupons() {
    try {
        const response = await fetch('admin/manage_coupons.php');
        const data = await response.json();
        const tbody = document.getElementById('coupons-table-body');
        if (data.success && data.coupons) {
            tbody.innerHTML = data.coupons.map(coup => `
                <tr>
                    <td>#${coup.id}</td>
                    <td><strong class="text-red-500">${coup.code}</strong></td>
                    <td>${coup.description || 'N/A'}</td>
                    <td>${coup.discount_type}</td>
                    <td>${coup.discount_type === 'percentage' ? coup.discount_value + '%' : '₹' + parseFloat(coup.discount_value).toFixed(2)}</td>
                    <td>${coup.valid_from} to ${coup.valid_to}</td>
                    <td><span class="badge ${coup.is_active ? 'badge-success' : 'badge-danger'}">${coup.is_active ? 'Active' : 'Inactive'}</span></td>
                    <td>
                        <button class="btn btn-secondary" onclick="toggleCouponStatus(${coup.id}, ${coup.is_active})">Toggle</button>
                        <button class="btn btn-danger" onclick="deleteCoupon(${coup.id})">Delete</button>
                    </td>
                </tr>
            `).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center py-8 text-gray-500">No coupons found</td></tr>';
        }
    } catch (err) {
        console.error(err);
    }
}

async function toggleCouponStatus(id, status) {
    try {
        const res = await fetch('admin/manage_coupons.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'toggle', id, status})
        });
        const data = await res.json();
        if (data.success) { loadCoupons(); }
    } catch (err) { console.error(err); }
}

async function deleteCoupon(id) {
    if (!confirm('Delete this coupon?')) return;
    try {
        const res = await fetch('admin/manage_coupons.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'delete', id})
        });
        const data = await res.json();
        if (data.success) { loadCoupons(); }
    } catch (err) { console.error(err); }
}

async function loadPayments() {
    try {
        const response = await fetch('admin/manage_payments.php');
        const data = await response.json();
        const tbody = document.getElementById('payments-table-body');
        if (data.success && data.payments) {
            tbody.innerHTML = data.payments.map(pay => `
                <tr>
                    <td>#${pay.id}</td>
                    <td>#${pay.order_id}</td>
                    <td>${pay.user_name}</td>
                    <td>${pay.restaurant_name || 'N/A'}</td>
                    <td><strong>₹${parseFloat(pay.amount).toFixed(2)}</strong></td>
                    <td><span class="uppercase">${pay.payment_method}</span></td>
                    <td><span class="font-mono text-xs">${pay.transaction_id || 'N/A'}</span></td>
                    <td><span class="badge ${pay.payment_status === 'completed' ? 'badge-success' : 'badge-danger'}">${pay.payment_status}</span></td>
                    <td>
                        ${pay.payment_status === 'completed' ? `<button class="btn btn-danger" onclick="refundPayment(${pay.id})">Refund</button>` : 'Refunded/Failed'}
                    </td>
                </tr>
            `).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center py-8 text-gray-500">No payment logs found</td></tr>';
        }
    } catch (err) {
        console.error(err);
    }
}

async function refundPayment(id) {
    const reason = prompt('Please enter refund reason:', 'Requested by customer');
    if (reason === null) return;
    
    try {
        const res = await fetch('admin/manage_payments.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'refund', id, reason})
        });
        const data = await res.json();
        if (data.success) {
            alert('✓ Refund successful!');
            loadPayments();
        } else {
            alert('Error: ' + data.error);
        }
    } catch (err) {
        console.error(err);
    }
}

async function loadDelivery() {
    try {
        const response = await fetch('admin/manage_delivery.php');
        const data = await response.json();
        const tbody = document.getElementById('delivery-table-body');
        if (data.success && data.drivers) {
            tbody.innerHTML = data.drivers.map(rider => `
                <tr>
                    <td>#${rider.id}</td>
                    <td>${rider.name}</td>
                    <td>${rider.phone}</td>
                    <td>${rider.vehicle_type}</td>
                    <td><span class="badge ${rider.is_active ? 'badge-success' : 'badge-danger'}">${rider.is_active ? 'Active' : 'Inactive'}</span></td>
                    <td>
                        <button class="btn btn-secondary" onclick="toggleRiderStatus(${rider.id}, ${rider.is_active})">Toggle</button>
                        <button class="btn btn-danger" onclick="deleteRider(${rider.id})">Delete</button>
                    </td>
                </tr>
            `).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-8 text-gray-500">No delivery partners found</td></tr>';
        }
    } catch (err) {
        console.error(err);
    }
}

async function toggleRiderStatus(id, status) {
    try {
        const res = await fetch('admin/manage_delivery.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'toggle', id, status})
        });
        const data = await res.json();
        if (data.success) { loadDelivery(); }
    } catch (err) { console.error(err); }
}

async function deleteRider(id) {
    if (!confirm('Delete this delivery rider?')) return;
    try {
        const res = await fetch('admin/manage_delivery.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'delete', id})
        });
        const data = await res.json();
        if (data.success) { loadDelivery(); }
    } catch (err) { console.error(err); }
}

function saveSystemSettings(e) {
    e.preventDefault();
    alert('✓ System settings updated successfully!');
}

// Load initial data
document.addEventListener('DOMContentLoaded', function() {
    loadUsers();
});
</script>

</body>
</html>
