<?php
/**
 * User Profile Page
 * View and edit user profile, manage addresses
 */

// Check if this is an API request early
$isApiRequest = ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']));

// Suppress error display for API requests
if ($isApiRequest) {
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/middleware/auth.php';

requireLogin();

// Set JSON header immediately for API requests
if ($isApiRequest) {
    header('Content-Type: application/json; charset=utf-8');
}

// =====================
// HANDLE API REQUESTS FIRST
// =====================

if ($isApiRequest) {
    require_once __DIR__ . '/helpers/response.php';
    require_once __DIR__ . '/helpers/validation.php';
    
    $pdo = getPDO();
    $user_id = getUserId();
    
    $action = $_GET['action'] ?? '';
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    
    try {
        if ($action === 'update') {
            $name = trim($input['name'] ?? '');
            $phone = trim($input['phone'] ?? '');
            $address = trim($input['address'] ?? '');
            
            if (!$name) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Name is required']);
                exit;
            }
            
            $stmt = $pdo->prepare('UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?');
            $stmt->execute([$name, $phone, $address, $user_id]);
            
            $_SESSION['name'] = $name;
            $_SESSION['phone'] = $phone;
            $_SESSION['address'] = $address;
            
            echo json_encode(['success' => true]);
        } elseif ($action === 'save_address') {
            $address_line1 = trim($input['address_line1'] ?? '');
            $address_line2 = trim($input['address_line2'] ?? '');
            $city = trim($input['city'] ?? '');
            $state = trim($input['state'] ?? '');
            $zip_code = trim($input['zip_code'] ?? '');
            
            if (!$address_line1 || !$city || !$state || !$zip_code) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Required fields missing']);
                exit;
            }
            
            // Check if user already has addresses to set default status
            $countStmt = $pdo->prepare('SELECT COUNT(*) as count FROM delivery_addresses WHERE user_id = ?');
            $countStmt->execute([$user_id]);
            $is_default = ((int)$countStmt->fetch()['count'] === 0) ? 1 : 0;
            
            $stmt = $pdo->prepare('
                INSERT INTO delivery_addresses (user_id, address_line1, address_line2, city, state, zip_code, country, is_default)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([$user_id, $address_line1, $address_line2, $city, $state, $zip_code, 'India', $is_default]);
            
            echo json_encode(['success' => true]);
        } elseif ($action === 'set_default_address') {
            $address_id = (int)($input['address_id'] ?? 0);
            
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('UPDATE delivery_addresses SET is_default = 0 WHERE user_id = ?');
                $stmt->execute([$user_id]);
                
                $stmt = $pdo->prepare('UPDATE delivery_addresses SET is_default = 1 WHERE id = ? AND user_id = ?');
                $stmt->execute([$address_id, $user_id]);
                
                $pdo->commit();
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                $pdo->rollBack();
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
        } elseif ($action === 'delete_address') {
            $address_id = (int)($input['address_id'] ?? 0);
            
            $stmt = $pdo->prepare('DELETE FROM delivery_addresses WHERE id = ? AND user_id = ?');
            $stmt->execute([$address_id, $user_id]);
            
            echo json_encode(['success' => true]);
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
        }
    } catch (Exception $e) {
        error_log('Profile action error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Server error']);
    }
    exit;
}

// =====================
// HTML PAGE RENDERING
// =====================

$pdo = getPDO();
$user_id = getUserId();
$user_name = $_SESSION['name'] ?? '';
$user_email = $_SESSION['email'] ?? '';
$user_phone = $_SESSION['phone'] ?? '';
$user_address = $_SESSION['address'] ?? '';

// Fetch user details
try {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    if ($user) {
        $user_name = $user['name'] ?? $user_name;
        $user_email = $user['email'] ?? $user_email;
        $user_phone = $user['phone'] ?? $user_phone;
        $user_address = $user['address'] ?? $user_address;
    }
} catch (Exception $e) {
    error_log('User fetch error: ' . $e->getMessage());
}

// Fetch saved addresses
$saved_addresses = [];
try {
    $stmt = $pdo->prepare('SELECT * FROM delivery_addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC');
    $stmt->execute([$user_id]);
    $saved_addresses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log('Address fetch error: ' . $e->getMessage());
}

// Fetch order stats
$order_stats = [
    'total_orders' => 0,
    'total_spent' => 0,
    'pending_orders' => 0
];
try {
    $stmt = $pdo->prepare('
        SELECT 
            COUNT(*) as total_orders,
            COALESCE(SUM(total_amount), 0) as total_spent,
            SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending_orders
        FROM orders 
        WHERE user_id = ?
    ');
    $stmt->execute([$user_id]);
    $stats = $stmt->fetch();
    if ($stats) {
        $order_stats = [
            'total_orders' => (int)$stats['total_orders'],
            'total_spent' => (float)$stats['total_spent'],
            'pending_orders' => (int)$stats['pending_orders']
        ];
    }
} catch (Exception $e) {
    error_log('Stats fetch error: ' . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Food Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="animations.css">
    <link rel="stylesheet" href="components.css">
    <style>
        .profile-section {
            background: white;
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
            margin-bottom: 2rem;
        }
        .stat-card {
            background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
            border-radius: 0.75rem;
            padding: 1.5rem;
            text-align: center;
        }
        .address-card {
            border: 2px solid #e5e7eb;
            border-radius: 0.75rem;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }
        .address-card:hover {
            border-color: #ef4444;
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.15);
        }
    </style>
</head>
<body class="bg-gray-50">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/notifications.php'; ?>
<?php include __DIR__ . '/includes/modals.php'; ?>
<?php include __DIR__ . '/includes/cart_sidebar.php'; ?>
<?php include __DIR__ . '/includes/search_modal.php'; ?>
<?php include __DIR__ . '/includes/login_modal.php'; ?>

<div class="max-w-6xl mx-auto py-8 px-4">
    <div class="mb-6">
        <h1 class="text-4xl font-bold mb-2">👤 My Profile</h1>
        <p class="text-gray-600">Manage your account and preferences</p>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="stat-card">
            <div class="text-4xl font-bold text-red-600 mb-2"><?php echo $order_stats['total_orders']; ?></div>
            <div class="text-gray-700 font-semibold">Total Orders</div>
        </div>
        <div class="stat-card">
            <div class="text-4xl font-bold text-red-600 mb-2">₹<?php echo number_format($order_stats['total_spent'], 0); ?></div>
            <div class="text-gray-700 font-semibold">Total Spent</div>
        </div>
        <div class="stat-card">
            <div class="text-4xl font-bold text-red-600 mb-2"><?php echo $order_stats['pending_orders']; ?></div>
            <div class="text-gray-700 font-semibold">Pending Orders</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Profile Information -->
        <div class="profile-section">
            <h2 class="text-2xl font-bold mb-6 flex items-center gap-2">
                📝 Personal Information
            </h2>
            <form id="profileForm" class="space-y-4">
                <div>
                    <label class="block text-gray-700 font-semibold mb-2">Full Name</label>
                    <input type="text" name="name" id="name" 
                           value="<?php echo htmlspecialchars($user_name); ?>"
                           class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500" 
                           required>
                </div>
                <div>
                    <label class="block text-gray-700 font-semibold mb-2">Email</label>
                    <input type="email" name="email" id="email" 
                           value="<?php echo htmlspecialchars($user_email); ?>"
                           class="w-full p-3 border border-gray-300 rounded-lg bg-gray-100" 
                           disabled>
                    <p class="text-gray-500 text-sm mt-1">Email cannot be changed</p>
                </div>
                <div>
                    <label class="block text-gray-700 font-semibold mb-2">Phone Number</label>
                    <input type="tel" name="phone" id="phone" 
                           value="<?php echo htmlspecialchars($user_phone); ?>"
                           class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500">
                </div>
                <div>
                    <label class="block text-gray-700 font-semibold mb-2">Address</label>
                    <textarea name="address" id="address" rows="3"
                              class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500"><?php echo htmlspecialchars($user_address); ?></textarea>
                </div>
                <button type="submit" 
                        class="w-full bg-red-500 text-white py-3 rounded-lg hover:bg-red-600 font-bold transition">
                    Save Changes
                </button>
            </form>
        </div>

        <!-- Saved Addresses -->
        <div class="profile-section">
            <h2 class="text-2xl font-bold mb-6 flex items-center gap-2">
                📍 Saved Addresses
            </h2>
            
            <?php if (empty($saved_addresses)): ?>
                <div class="text-center py-8 text-gray-500">
                    <div class="text-4xl mb-4">📍</div>
                    <p>No saved addresses yet</p>
                    <p class="text-sm">Add an address when placing your next order</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($saved_addresses as $addr): ?>
                        <div class="address-card">
                            <div class="flex justify-between items-start mb-2">
                                <div class="flex-1">
                                    <div class="font-semibold text-lg mb-1"><?php echo htmlspecialchars($addr['address_line1']); ?></div>
                                    <?php if (!empty($addr['address_line2'])): ?>
                                        <div class="text-gray-600 mb-1"><?php echo htmlspecialchars($addr['address_line2']); ?></div>
                                    <?php endif; ?>
                                    <div class="text-gray-600 text-sm">
                                        <?php echo htmlspecialchars($addr['city'] . ', ' . $addr['state'] . ' - ' . $addr['zip_code']); ?>
                                    </div>
                                </div>
                                <?php if ($addr['is_default']): ?>
                                    <span class="bg-red-100 text-red-700 px-3 py-1 rounded-full text-xs font-semibold">Default</span>
                                <?php endif; ?>
                            </div>
                            <div class="flex gap-2 mt-3">
                                <button onclick="setDefaultAddress(<?php echo $addr['id']; ?>)" 
                                        class="text-sm text-blue-600 hover:text-blue-700 font-semibold">
                                    Set as Default
                                </button>
                                <button onclick="deleteAddress(<?php echo $addr['id']; ?>)" 
                                        class="text-sm text-red-600 hover:text-red-700 font-semibold ml-auto">
                                    Delete
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="profile-section mt-6">
        <h2 class="text-2xl font-bold mb-6 flex items-center gap-2">
            ⚡ Quick Actions
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <a href="orders.php" class="bg-blue-50 hover:bg-blue-100 p-4 rounded-lg text-center transition">
                <div class="text-3xl mb-2">📦</div>
                <div class="font-semibold text-gray-800">My Orders</div>
            </a>
            <a href="restaurants.php" class="bg-green-50 hover:bg-green-100 p-4 rounded-lg text-center transition">
                <div class="text-3xl mb-2">🍽️</div>
                <div class="font-semibold text-gray-800">Order Food</div>
            </a>
            <a href="logout.php" class="bg-red-50 hover:bg-red-100 p-4 rounded-lg text-center transition">
                <div class="text-3xl mb-2">🚪</div>
                <div class="font-semibold text-gray-800">Logout</div>
            </a>
        </div>
    </div>
</div>

<script>
document.getElementById('profileForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = {
        name: document.getElementById('name').value,
        phone: document.getElementById('phone').value,
        address: document.getElementById('address').value
    };
    
    try {
        const response = await fetch('profile.php?action=update', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(formData)
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('✅ Profile updated successfully!');
            location.reload();
        } else {
            alert('❌ Error: ' + (data.error || 'Failed to update'));
        }
    } catch (err) {
        console.error('Update error:', err);
        alert('❌ Error updating profile');
    }
});

async function setDefaultAddress(addressId) {
    try {
        const response = await fetch('profile.php?action=set_default_address', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ address_id: addressId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            location.reload();
        } else {
            alert('❌ Error: ' + (data.error || 'Failed to set default'));
        }
    } catch (err) {
        console.error('Set default error:', err);
        alert('❌ Error setting default address');
    }
}

async function deleteAddress(addressId) {
    if (!confirm('Delete this address?')) return;
    
    try {
        const response = await fetch('profile.php?action=delete_address', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ address_id: addressId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            location.reload();
        } else {
            alert('❌ Error: ' + (data.error || 'Failed to delete'));
        }
    } catch (err) {
        console.error('Delete error:', err);
        alert('❌ Error deleting address');
    }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>

</body>
</html>

