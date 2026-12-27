<?php
/**
 * Available Coupons & Promotions Page
 * Browse and manage discount codes
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

try {
    $pdo = getPDO();
    if (!$pdo) throw new Exception('Database connection failed');
    
    $today = date('Y-m-d');
    
    // Get available coupons
    $stmt = $pdo->prepare('
        SELECT 
            id, code, description, discount_type, discount_value,
            valid_from, valid_to, is_active
        FROM coupons
        WHERE is_active = 1
        AND valid_from <= :today
        AND valid_to >= :today
        ORDER BY valid_to ASC
    ');
    $stmt->execute([':today' => $today]);
    $coupons = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coupons & Offers - Food Delivery</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .page-title {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 10px;
            color: #333;
        }

        .page-subtitle {
            color: #666;
            margin-bottom: 30px;
        }

        .coupon-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }

        .coupon-card {
            background: white;
            border: 2px dashed #ff6b6b;
            border-radius: 8px;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        .coupon-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255,107,107,0.1) 0%, transparent 100%);
            pointer-events: none;
        }

        .coupon-header {
            position: relative;
            z-index: 1;
            margin-bottom: 15px;
        }

        .coupon-code {
            font-size: 24px;
            font-weight: bold;
            color: #ff6b6b;
            font-family: monospace;
            margin-bottom: 10px;
        }

        .coupon-description {
            font-size: 14px;
            color: #333;
            line-height: 1.4;
        }

        .discount-badge {
            display: inline-block;
            background: #ff6b6b;
            color: white;
            padding: 8px 12px;
            border-radius: 4px;
            font-weight: bold;
            margin-top: 10px;
        }

        .coupon-validity {
            position: relative;
            z-index: 1;
            font-size: 12px;
            color: #999;
            margin: 15px 0;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        .coupon-actions {
            position: relative;
            z-index: 1;
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .btn-copy {
            flex: 1;
            padding: 10px;
            background: #f0f0f0;
            border: 1px solid #ddd;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
        }

        .btn-apply {
            flex: 1;
            padding: 10px;
            background: #ff6b6b;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
        }

        .btn-apply:hover {
            background: #ff5252;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .empty-state h2 {
            color: #666;
        }

        .toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #28a745;
            color: white;
            padding: 15px 20px;
            border-radius: 4px;
            display: none;
            z-index: 1000;
            animation: slideIn 0.3s ease-out;
        }

        .toast.show {
            display: block;
        }

        @keyframes slideIn {
            from {
                transform: translateX(400px);
            }
            to {
                transform: translateX(0);
            }
        }

        .filters {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 8px 15px;
            border: 1px solid #ddd;
            background: white;
            border-radius: 20px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }

        .filter-btn.active {
            background: #ff6b6b;
            color: white;
            border-color: #ff6b6b;
        }

        .coupon-card.expired {
            opacity: 0.6;
            pointer-events: none;
        }

        .expired-badge {
            display: inline-block;
            background: #dc3545;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>

    <div class="container">
        <h1 class="page-title">🎉 Exclusive Coupons & Offers</h1>
        <p class="page-subtitle">Save big with our latest coupon codes</p>

        <?php if (isset($error)): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 4px; margin-bottom: 20px;">
            <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <div class="filters">
            <button class="filter-btn active" onclick="filterCoupons('all')">All Offers</button>
            <button class="filter-btn" onclick="filterCoupons('percentage')">Percentage Off</button>
            <button class="filter-btn" onclick="filterCoupons('fixed')">Fixed Amount</button>
        </div>

        <?php if (empty($coupons)): ?>
        <div class="empty-state">
            <h2>No active coupons at the moment</h2>
            <p>Check back later for amazing offers!</p>
        </div>
        <?php else: ?>
        <div class="coupon-grid">
            <?php foreach ($coupons as $coupon): ?>
            <div class="coupon-card" data-type="<?php echo $coupon['discount_type']; ?>">
                <div class="coupon-header">
                    <div class="coupon-code"><?php echo htmlspecialchars($coupon['code']); ?></div>
                    <div class="coupon-description">
                        <?php echo htmlspecialchars($coupon['description']); ?>
                    </div>
                    <div class="discount-badge">
                        <?php if ($coupon['discount_type'] === 'percentage'): ?>
                        <?php echo intval($coupon['discount_value']); ?>% OFF
                        <?php else: ?>
                        ₹<?php echo number_format($coupon['discount_value'], 0); ?> OFF
                        <?php endif; ?>
                    </div>
                </div>

                <div class="coupon-validity">
                    Valid until: <?php echo date('M d, Y', strtotime($coupon['valid_to'])); ?>
                </div>

                <div class="coupon-actions">
                    <button class="btn-copy" onclick="copyCouponCode('<?php echo htmlspecialchars($coupon['code']); ?>')">
                        📋 Copy Code
                    </button>
                    <?php if (isset($_SESSION['user_id'])): ?>
                    <button class="btn-apply" onclick="applyCoupon('<?php echo htmlspecialchars($coupon['code']); ?>')">
                        ✓ Apply Now
                    </button>
                    <?php else: ?>
                    <button class="btn-apply" onclick="window.location.href='login.php'">
                        Log In to Use
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="toast" id="toast"></div>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script>
        function copyCouponCode(code) {
            navigator.clipboard.writeText(code).then(function() {
                showToast('✓ Coupon code copied to clipboard!');
            }).catch(function(err) {
                alert('Failed to copy: ' + err);
            });
        }

        function applyCoupon(code) {
            // Store in session or redirect to checkout with coupon
            sessionStorage.setItem('selectedCoupon', code);
            showToast('✓ Coupon selected! Proceed to checkout.');
            setTimeout(() => {
                window.location.href = 'checkout.php?coupon=' + encodeURIComponent(code);
            }, 1000);
        }

        function showToast(message) {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.classList.add('show');
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }

        function filterCoupons(type) {
            // Update active button
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');

            // Filter cards
            document.querySelectorAll('.coupon-card').forEach(card => {
                if (type === 'all' || card.dataset.type === type) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>
