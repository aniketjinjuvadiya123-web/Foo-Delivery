<?php
/**
 * Address Management Page
 * Allows users to add, edit, delete, and manage delivery addresses
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/db.php';

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

try {
    $pdo = getPDO();
    if (!$pdo) throw new Exception('Database connection failed');
    
    // Get all addresses
    $stmt = $pdo->prepare('
        SELECT * FROM delivery_addresses 
        WHERE user_id = :user_id
        ORDER BY is_default DESC, created_at DESC
    ');
    $stmt->execute([':user_id' => $user_id]);
    $addresses = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Addresses - Food Delivery</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .page-title {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 30px;
            color: #333;
        }

        .add-address-btn {
            background: #ff6b6b;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            margin-bottom: 30px;
        }

        .address-card {
            background: white;
            border: 1px solid #ddd;
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 8px;
            position: relative;
        }

        .address-card.default {
            border-left: 4px solid #ff6b6b;
            background: #fff9f9;
        }

        .default-badge {
            display: inline-block;
            background: #ff6b6b;
            color: white;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 12px;
            margin-bottom: 10px;
        }

        .address-content h3 {
            margin: 0 0 10px 0;
            color: #333;
        }

        .address-details {
            color: #666;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        .address-actions {
            display: flex;
            gap: 10px;
        }

        .btn-small {
            padding: 8px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }

        .btn-edit {
            background: #007bff;
            color: white;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
        }

        .btn-default {
            background: #28a745;
            color: white;
        }

        .form-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .form-modal.active {
            display: flex;
        }

        .form-content {
            background: white;
            padding: 30px;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: inherit;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .btn-submit {
            background: #ff6b6b;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .btn-cancel {
            background: #ccc;
            color: #333;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #999;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox-group input[type="checkbox"] {
            width: auto;
        }

        .alert {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>

    <div class="container">
        <h1 class="page-title">🏠 Delivery Addresses</h1>

        <?php if ($message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <button class="add-address-btn" onclick="openAddressForm()">+ Add New Address</button>

        <?php if (empty($addresses)): ?>
        <div class="empty-state">
            <p>No delivery addresses yet.</p>
            <p>Click the "Add New Address" button to get started.</p>
        </div>
        <?php else: ?>
        <?php foreach ($addresses as $addr): ?>
        <div class="address-card <?php echo $addr['is_default'] ? 'default' : ''; ?>">
            <?php if ($addr['is_default']): ?>
            <span class="default-badge">DEFAULT</span>
            <?php endif; ?>
            
            <div class="address-content">
                <h3><?php echo htmlspecialchars($addr['address_line1']); ?></h3>
                <div class="address-details">
                    <?php if ($addr['address_line2']): ?>
                    <div><?php echo htmlspecialchars($addr['address_line2']); ?></div>
                    <?php endif; ?>
                    <div><?php echo htmlspecialchars($addr['city']) . ', ' . htmlspecialchars($addr['state']) . ' ' . htmlspecialchars($addr['zip_code']); ?></div>
                    <div><?php echo htmlspecialchars($addr['country']); ?></div>
                </div>

                <div class="address-actions">
                    <button class="btn-small btn-edit" onclick="editAddress(<?php echo $addr['id']; ?>)">Edit</button>
                    <button class="btn-small btn-delete" onclick="deleteAddress(<?php echo $addr['id']; ?>)">Delete</button>
                    <?php if (!$addr['is_default']): ?>
                    <button class="btn-small btn-default" onclick="setDefault(<?php echo $addr['id']; ?>)">Set as Default</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Add/Edit Address Modal -->
    <div class="form-modal" id="addressModal">
        <div class="form-content">
            <h2 id="formTitle">Add New Address</h2>
            <form id="addressForm">
                <input type="hidden" id="addressId" value="">

                <div class="form-group">
                    <label>Address Line 1 *</label>
                    <input type="text" id="address_line1" required>
                </div>

                <div class="form-group">
                    <label>Address Line 2</label>
                    <input type="text" id="address_line2">
                </div>

                <div class="form-group">
                    <label>City *</label>
                    <input type="text" id="city" required>
                </div>

                <div class="form-group">
                    <label>State *</label>
                    <input type="text" id="state" required>
                </div>

                <div class="form-group">
                    <label>Postal Code *</label>
                    <input type="text" id="zip_code" required>
                </div>

                <div class="form-group">
                    <label>Country</label>
                    <input type="text" id="country" value="India">
                </div>

                <div class="form-group checkbox-group">
                    <input type="checkbox" id="is_default">
                    <label for="is_default" style="margin: 0;">Set as Default Address</label>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="closeAddressForm()">Cancel</button>
                    <button type="submit" class="btn-submit">Save Address</button>
                </div>
            </form>
        </div>
    </div>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script>
        function openAddressForm() {
            document.getElementById('addressId').value = '';
            document.getElementById('formTitle').innerText = 'Add New Address';
            document.getElementById('addressForm').reset();
            document.getElementById('addressModal').classList.add('active');
        }

        function closeAddressForm() {
            document.getElementById('addressModal').classList.remove('active');
        }

        function editAddress(id) {
            // TODO: Fetch address details and populate form
            alert('Edit functionality coming soon');
        }

        function deleteAddress(id) {
            if (!confirm('Are you sure you want to delete this address?')) return;
            
            fetch('api/addresses.php', {
                method: 'DELETE',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id: id})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error: ' + (data.error || 'Failed to delete'));
                }
            })
            .catch(error => alert('Error: ' + error.message));
        }

        function setDefault(id) {
            fetch('api/addresses.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({address_id: id, action: 'set-default'})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error: ' + (data.error || 'Failed'));
                }
            })
            .catch(error => alert('Error: ' + error.message));
        }

        document.getElementById('addressForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const method = document.getElementById('addressId').value ? 'PUT' : 'POST';
            const endpoint = document.getElementById('addressId').value 
                ? 'api/addresses/' + document.getElementById('addressId').value
                : 'api/addresses.php';

            const data = {
                address_line1: document.getElementById('address_line1').value,
                address_line2: document.getElementById('address_line2').value,
                city: document.getElementById('city').value,
                state: document.getElementById('state').value,
                zip_code: document.getElementById('zip_code').value,
                country: document.getElementById('country').value,
                is_default: document.getElementById('is_default').checked ? 1 : 0
            };

            fetch(endpoint, {
                method: method,
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    closeAddressForm();
                    location.reload();
                } else {
                    alert('Error: ' + (data.error || 'Failed to save'));
                }
            })
            .catch(error => alert('Error: ' + error.message));
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeAddressForm();
            }
        });
    </script>
</body>
</html>
