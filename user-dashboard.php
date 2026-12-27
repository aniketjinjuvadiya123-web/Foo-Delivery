<?php
/**
 * USER DASHBOARD - FOOD DELIVERY APP
 * 
 * STABILITY FIRST APPROACH:
 * - Error reporting enabled for debugging
 * - No existing code removed
 * - Only safe CSS/JS extensions added
 * - Header and Footer preserved
 */

// Error handling - disable error display, log errors instead
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/php-errors.log');
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/middleware/auth.php';
require_once __DIR__ . '/db.php';

// Require login and check role
requireLogin();
if (getUserRole() !== 'user') {
    // Redirect owners to their dashboard
    if (getUserRole() === 'owner') {
        header('Location: owner-dashboard.php');
        exit;
    }
    header('Location: login.php');
    exit;
}

$pdo = getPDO();
$user_id = getUserId();
$user_name = $_SESSION['name'] ?? 'User';

// Fetch user orders with full details
$user_orders = [];
try {
    $stmt = $pdo->prepare('
        SELECT o.id, o.restaurant_id, o.total_amount, o.status, o.created_at,
               r.name AS restaurant_name, r.location AS restaurant_location
        FROM orders o
        JOIN restaurants r ON o.restaurant_id = r.id
        WHERE o.user_id = ?
        ORDER BY o.created_at DESC
        LIMIT 50
    ');
    $stmt->execute([$user_id]);
    $user_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch order items for each order
    foreach ($user_orders as &$order) {
        $itemStmt = $pdo->prepare('
            SELECT oi.quantity, oi.price, fi.name AS food_name
            FROM order_items oi
            JOIN food_items fi ON oi.food_item_id = fi.id
            WHERE oi.order_id = ?
        ');
        $itemStmt->execute([$order['id']]);
        $order['items'] = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    error_log('User dashboard orders fetch error: ' . $e->getMessage());
}

// Get statistics
$stats = [
    'total_orders' => count($user_orders),
    'pending_orders' => 0,
    'completed_orders' => 0,
    'total_spent' => 0
];

foreach ($user_orders as $order) {
    if ($order['status'] === 'pending') {
        $stats['pending_orders']++;
    } elseif ($order['status'] === 'completed') {
        $stats['completed_orders']++;
    }
    $stats['total_spent'] += (float)$order['total_amount'];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Food Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="animations.css">
    <link rel="stylesheet" href="components.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #fff8f3 0%, #ffe5d9 50%, #fff0e6 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }

        /* ========== PREMIUM FOOD THEME ========== */
        .food-theme-wrapper {
            background: linear-gradient(to bottom, #fff8f3 0%, #fffbf7 100%);
        }

        /* Navbar Fix - Smooth transitions */
        #main-nav {
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.98);
            transition: all 0.3s ease;
        }

        #main-nav.scrolled {
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        /* ========== NAVIGATION LINK UNDERLINE ========== */
        .nav-link {
            position: relative;
            transition: color 0.3s ease;
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            height: 3px;
            width: 0;
            background: linear-gradient(to right, #ef4444, #f97316);
            transition: width 0.3s ease;
        }

        .nav-link:hover::after {
            width: 100%;
        }

        /* ========== PULSE ANIMATION ========== */
        @keyframes pulse {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: 0.7;
            }
        }

        .animate-pulse {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }

        /* ========== FADE-IN ANIMATIONS ========== */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes scaleIn {
            from {
                opacity: 0;
                transform: scale(0.95);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .fade-in-up {
            animation: fadeInUp 0.6s ease-out forwards;
        }

        .fade-in-down {
            animation: fadeInDown 0.6s ease-out forwards;
        }

        .scale-in {
            animation: scaleIn 0.4s ease-out forwards;
        }

        /* ========== HERO SECTION ========== */
        .dashboard-hero {
            background: linear-gradient(135deg, #ff6b35 0%, #f97316 50%, #ef4444 100%);
            position: relative;
            overflow: hidden;
            padding: 3rem 2rem;
            border-radius: 0 0 3rem 3rem;
            color: white;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            animation: fadeInDown 0.7s ease-out;
        }

        .dashboard-hero::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: slide 20s linear infinite;
        }

        @keyframes slide {
            0% {
                transform: translate(0, 0);
            }
            100% {
                transform: translate(50px, 50px);
            }
        }

        .dashboard-hero-content {
            position: relative;
            z-index: 2;
            max-width: 1200px;
            margin: 0 auto;
            animation: fadeInUp 0.8s ease-out 0.2s backwards;
        }

        /* ========== CARD ANIMATIONS ========== */
        .dashboard-card, .order-card {
            animation: fadeInUp 0.6s ease-out forwards;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .dashboard-card:hover, .order-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 20px 40px rgba(255, 107, 53, 0.2);
        }

        /* ========== BUTTON ANIMATIONS ========== */
        button, .btn-food {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }

        button:hover, .btn-food:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(255, 107, 53, 0.3);
        }

        /* ========== ICON ANIMATIONS ========== */
        i[class*="fa"] {
            transition: all 0.3s ease;
        }

        .dashboard-card:hover i[class*="fa"] {
            animation: pulse 0.6s ease;
            transform: scale(1.15);
        }

        /* ========== STAT BOX ANIMATION ========== */
        .stat-box, .info-box {
            animation: scaleIn 0.5s ease-out;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .stat-box:hover, .info-box:hover {
            transform: scale(1.05);
            box-shadow: 0 15px 35px rgba(255, 107, 53, 0.15);
        }

        /* ========== STAGGER ANIMATION FOR LISTS ========== */
        .order-card:nth-child(1) { animation-delay: 0s; }
        .order-card:nth-child(2) { animation-delay: 0.1s; }
        .order-card:nth-child(3) { animation-delay: 0.2s; }
        .order-card:nth-child(4) { animation-delay: 0.3s; }
        .order-card:nth-child(5) { animation-delay: 0.4s; }
        .order-card:nth-child(n+6) { animation-delay: 0.5s; }

        .hero-welcome {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 1rem;
            text-transform: uppercase;
            letter-spacing: -1px;
        }

        .hero-subtitle {
            font-size: 1.25rem;
            opacity: 0.95;
            margin-bottom: 1.5rem;
            max-width: 500px;
        }

        /* ========== STATS SECTION ========== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin: -3rem 2rem 3rem;
            max-width: 1200px;
            margin-left: auto;
            margin-right: auto;
        }

        .stat-box {
            background: white;
            padding: 2rem;
            border-radius: 1.5rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            position: relative;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            cursor: pointer;
        }

        .stat-box::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle, rgba(255,107,53,0.1) 0%, transparent 70%);
            transition: all 0.4s ease;
        }

        .stat-box:hover {
            transform: translateY(-15px) scale(1.02);
            box-shadow: 0 20px 50px rgba(255, 107, 53, 0.2);
        }

        .stat-box:hover::before {
            top: 0;
            right: 0;
        }

        .stat-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            display: inline-block;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #ff6b35, #ef4444);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.95rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-change {
            font-size: 0.85rem;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 2px solid #f3f4f6;
            color: #10b981;
            font-weight: 600;
        }

        /* ========== MAIN CONTENT AREA ========== */
        .dashboard-main {
            max-width: 1200px;
            margin: 3rem auto;
            padding: 0 2rem;
        }

        .section-title {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 2rem;
            color: #1f2937;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .section-title::before {
            content: '';
            display: inline-block;
            width: 5px;
            height: 2.5rem;
            background: linear-gradient(to bottom, #ff6b35, #ef4444);
            border-radius: 3px;
        }

        /* ========== ORDERS GRID ========== */
        .orders-grid {
            display: grid;
            gap: 2rem;
        }

        .order-item {
            background: white;
            border-radius: 1.5rem;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border-left: 5px solid #ddd;
        }

        .order-item:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(255, 107, 53, 0.15);
        }

        .order-item.status-pending {
            border-left-color: #f59e0b;
        }

        .order-item.status-preparing {
            border-left-color: #3b82f6;
        }

        .order-item.status-completed {
            border-left-color: #10b981;
        }

        .order-header {
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
            padding: 1.5rem;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            border-bottom: 1px solid #e5e7eb;
        }

        .order-id-section h3 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .order-restaurant {
            color: #6b7280;
            font-size: 0.95rem;
            margin-top: 0.5rem;
        }

        .order-amount {
            text-align: right;
        }

        .order-price {
            font-size: 2rem;
            font-weight: 800;
            background: linear-gradient(135deg, #ff6b35, #ef4444);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .order-status-badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 9999px;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 0.5rem;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-preparing {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-completed {
            background: #dcfce7;
            color: #166534;
        }

        .order-body {
            padding: 1.5rem;
        }

        .order-items-title {
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 1rem;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .food-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid #f3f4f6;
        }

        .food-item:last-child {
            border-bottom: none;
        }

        .food-name {
            font-weight: 600;
            color: #374151;
        }

        .food-qty {
            color: #9ca3af;
            font-size: 0.9rem;
        }

        .food-price {
            font-weight: 700;
            color: #1f2937;
        }

        .order-footer {
            padding: 1.5rem;
            background: #f9fafb;
            display: flex;
            gap: 1rem;
            border-top: 1px solid #e5e7eb;
        }

        /* ========== BUTTONS ========== */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 0.875rem;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.95rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, #ff6b35 0%, #ef4444 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(255, 107, 53, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(16, 185, 129, 0.4);
        }

        .btn-secondary {
            background: white;
            color: #374151;
            border: 2px solid #e5e7eb;
        }

        .btn-secondary:hover {
            background: #f3f4f6;
            border-color: #d1d5db;
            transform: translateY(-2px);
        }

        /* ========== EMPTY STATE ========== */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 1.5rem;
            border: 2px dashed #e5e7eb;
        }

        .empty-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }

        .empty-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .empty-text {
            color: #6b7280;
            margin-bottom: 2rem;
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
        }

        /* ========== QUICK ACTIONS ========== */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin: 3rem 0;
        }

        .action-card {
            background: white;
            padding: 1.5rem;
            border-radius: 1.5rem;
            border: 2px solid #f3f4f6;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
        }

        .action-card:hover {
            border-color: #ff6b35;
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(255, 107, 53, 0.1);
        }

        .action-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .action-title {
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .action-text {
            font-size: 0.9rem;
            color: #6b7280;
        }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 768px) {
            .order-header {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr;
                margin-left: 1rem;
                margin-right: 1rem;
            }

            .hero-welcome {
                font-size: 2rem;
            }

            .section-title {
                font-size: 1.5rem;
            }
        }

        /* ========== FOOD-THEMED ENHANCEMENTS (SAFETY-FIRST) ========== */
        
        /* Premium Stat Box Enhancement */
        .stat-box {
            position: relative;
            background: white;
            border: 1px solid rgba(255, 107, 53, 0.1);
        }

        .stat-box::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(to right, #ff6b35, #ef4444, transparent);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        .stat-box:hover::after {
            transform: scaleX(1);
        }

        /* Food Item Card Premium Effect */
        .food-item {
            position: relative;
            transition: all 0.25s ease;
        }

        .food-item::before {
            content: '';
            position: absolute;
            left: -1.5rem;
            top: 50%;
            width: 3px;
            height: 0;
            background: linear-gradient(to right, #ff6b35, #ef4444);
            transform: translateY(-50%);
            border-radius: 2px;
            transition: height 0.3s ease;
        }

        .food-item:hover::before {
            height: 80%;
        }

        .food-item:hover {
            padding-left: 1rem;
            background: linear-gradient(90deg, rgba(255, 107, 53, 0.02), transparent);
        }

        /* Order Item Card Premium Glow */
        .order-item {
            position: relative;
            border-left-width: 4px;
        }

        .order-item::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255, 107, 53, 0) 0%, rgba(255, 107, 53, 0.03) 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
            pointer-events: none;
            border-radius: 1.5rem;
        }

        .order-item:hover::after {
            opacity: 1;
        }

        /* Button Enhanced Hover */
        .btn {
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .btn:hover::before {
            width: 300px;
            height: 300px;
        }

        /* Action Card Premium Border */
        .action-card {
            position: relative;
            overflow: hidden;
        }

        .action-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 3px;
            background: linear-gradient(to right, #ff6b35, #ef4444);
            transition: left 0.5s ease;
        }

        .action-card:hover::before {
            left: 0;
        }

        /* Smooth Section Fade-In Animation */
        .dashboard-hero,
        .stats-grid,
        .quick-actions,
        .orders-grid {
            animation: fadeInUp 0.6s ease-out;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Stagger Animation for Cards */
        .stat-box:nth-child(1) { animation-delay: 0.1s; }
        .stat-box:nth-child(2) { animation-delay: 0.2s; }
        .stat-box:nth-child(3) { animation-delay: 0.3s; }
        .stat-box:nth-child(4) { animation-delay: 0.4s; }

        .action-card:nth-child(1) { animation-delay: 0.1s; }
        .action-card:nth-child(2) { animation-delay: 0.2s; }
        .action-card:nth-child(3) { animation-delay: 0.3s; }
        .action-card:nth-child(4) { animation-delay: 0.4s; }

        /* Order Item Staggered Animation */
        .order-item:nth-child(1) { animation-delay: 0.2s; }
        .order-item:nth-child(2) { animation-delay: 0.3s; }
        .order-item:nth-child(3) { animation-delay: 0.4s; }
        .order-item:nth-child(4) { animation-delay: 0.5s; }
        .order-item:nth-child(5) { animation-delay: 0.6s; }

        /* Text Glow on Hover for Important Numbers */
        .stat-number {
            transition: text-shadow 0.3s ease;
        }

        .stat-box:hover .stat-number {
            text-shadow: 0 0 20px rgba(255, 107, 53, 0.3);
        }

        /* Order Price Enhanced */
        .order-price {
            transition: text-shadow 0.3s ease;
        }

        .order-item:hover .order-price {
            text-shadow: 0 0 15px rgba(255, 107, 53, 0.2);
        }

        /* Empty State Enhancement */
        .empty-state {
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #ffffff 0%, rgba(255, 107, 53, 0.02) 100%);
        }

        .empty-state::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle, rgba(255, 107, 53, 0.05) 0%, transparent 70%);
            animation: float 6s ease-in-out infinite;
            pointer-events: none;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }

        .empty-state * {
            position: relative;
            z-index: 1;
        }
    </style>
</head>
<body class="food-theme-wrapper">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/notifications.php'; ?>
<?php include __DIR__ . '/includes/modals.php'; ?>
<?php include __DIR__ . '/includes/cart_sidebar.php'; ?>
<?php include __DIR__ . '/includes/search_modal.php'; ?>
<?php include __DIR__ . '/includes/login_modal.php'; ?>

<!-- ========== PREMIUM HERO SECTION ========== -->
<section class="dashboard-hero">
    <div class="dashboard-hero-content">
        <div style="display: flex; align-items: center; gap: 1.5rem; margin-bottom: 2rem;">
            <span style="font-size: 4rem;">🎉</span>
            <div>
                <h1 class="hero-welcome">Welcome, <?php echo htmlspecialchars($user_name); ?>!</h1>
                <p class="hero-subtitle">Your food delivery dashboard awaits. Order delicious meals anytime!</p>
            </div>
        </div>
    </div>
</section>

<!-- ========== STATISTICS SECTION ========== -->
<section>
    <div class="stats-grid">
        <!-- Total Orders Stat -->
        <div class="stat-box">
            <div class="stat-icon">📦</div>
            <div class="stat-number"><?php echo $stats['total_orders']; ?></div>
            <div class="stat-label">Total Orders</div>
            <div class="stat-change">
                <?php if ($stats['total_orders'] > 0): ?>
                    ✅ You're an awesome customer!
                <?php else: ?>
                    🎯 Time to order your first meal
                <?php endif; ?>
            </div>
        </div>

        <!-- Pending Orders Stat -->
        <div class="stat-box">
            <div class="stat-icon">⏳</div>
            <div class="stat-number"><?php echo $stats['pending_orders']; ?></div>
            <div class="stat-label">Pending Orders</div>
            <div class="stat-change">
                <?php if ($stats['pending_orders'] > 0): ?>
                    ⚡ Orders being prepared
                <?php else: ?>
                    ✨ All caught up!
                <?php endif; ?>
            </div>
        </div>

        <!-- Completed Orders Stat -->
        <div class="stat-box">
            <div class="stat-icon">✅</div>
            <div class="stat-number"><?php echo $stats['completed_orders']; ?></div>
            <div class="stat-label">Completed Orders</div>
            <div class="stat-change">
                <?php if ($stats['completed_orders'] > 0): ?>
                    🍴 Delicious meals enjoyed
                <?php else: ?>
                    🚀 Ready to start!
                <?php endif; ?>
            </div>
        </div>

        <!-- Total Spent Stat -->
        <div class="stat-box">
            <div class="stat-icon">💰</div>
            <div class="stat-number">₹<?php echo number_format($stats['total_spent'], 0); ?></div>
            <div class="stat-label">Total Spent</div>
            <div class="stat-change">
                <?php if ($stats['total_spent'] > 0): ?>
                    📊 Invested in taste
                <?php else: ?>
                    🎁 First order awaits
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- ========== QUICK ACTIONS ========== -->
<section class="dashboard-main">
    <div class="quick-actions">
        <a href="restaurants.php" class="action-card">
            <div class="action-icon">🍽️</div>
            <div class="action-title">Browse Restaurants</div>
            <div class="action-text">Explore amazing cuisines</div>
        </a>
        <a href="menu.php" class="action-card">
            <div class="action-icon">📋</div>
            <div class="action-title">View Menu</div>
            <div class="action-text">Check our dishes</div>
        </a>
        <a href="cart.php" class="action-card">
            <div class="action-icon">🛒</div>
            <div class="action-title">My Cart</div>
            <div class="action-text">Complete your order</div>
        </a>
        <a href="profile.php" class="action-card">
            <div class="action-icon">👤</div>
            <div class="action-title">My Profile</div>
            <div class="action-text">Manage your details</div>
        </a>
    </div>
</section>

<!-- ========== ORDER HISTORY SECTION ========== -->
<section class="dashboard-main">
    <h2 class="section-title">
        <i class="fas fa-history"></i>Your Order History
    </h2>

    <?php if (empty($user_orders)): ?>
        <div class="empty-state">
            <div class="empty-icon">📭</div>
            <h3 class="empty-title">No Orders Yet</h3>
            <p class="empty-text">
                Start your food delivery journey! Browse our amazing restaurants and place your first delicious order.
            </p>
            <a href="restaurants.php" class="btn btn-primary">
                <i class="fas fa-utensils mr-2"></i> Explore Restaurants
            </a>
        </div>
    <?php else: ?>
        <div class="orders-grid">
            <?php foreach ($user_orders as $order): ?>
                <div class="order-item status-<?php echo htmlspecialchars($order['status']); ?>">
                    <!-- Order Header -->
                    <div class="order-header">
                        <div class="order-id-section">
                            <h3>Order #<?php echo htmlspecialchars($order['id']); ?></h3>
                            <div class="order-restaurant">
                                <i class="fas fa-store mr-1"></i>
                                <?php echo htmlspecialchars($order['restaurant_name']); ?>
                            </div>
                            <div class="order-restaurant">
                                <i class="fas fa-map-marker-alt mr-1"></i>
                                <?php echo htmlspecialchars($order['restaurant_location'] ?? 'Location not specified'); ?>
                            </div>
                            <div style="margin-top: 1rem;">
                                <span class="order-status-badge status-<?php echo htmlspecialchars($order['status']); ?>">
                                    <?php 
                                        $status_icons = [
                                            'pending' => '⏳',
                                            'preparing' => '👨‍🍳',
                                            'completed' => '✅'
                                        ];
                                        echo $status_icons[$order['status']] ?? '📦';
                                    ?>
                                    <?php echo htmlspecialchars(ucfirst($order['status'])); ?>
                                </span>
                            </div>
                        </div>
                        <div class="order-amount">
                            <div class="order-price">₹<?php echo number_format($order['total_amount'], 2); ?></div>
                            <div style="color: #6b7280; font-size: 0.9rem; margin-top: 0.5rem;">
                                <i class="fas fa-box-open"></i> <?php echo count($order['items']); ?> item<?php echo count($order['items']) !== 1 ? 's' : ''; ?>
                            </div>
                            <div style="color: #6b7280; font-size: 0.85rem; margin-top: 0.5rem;">
                                <i class="fas fa-calendar"></i> <?php echo date('M d, Y · g:i A', strtotime($order['created_at'])); ?>
                            </div>
                        </div>
                    </div>

                    <!-- Order Items -->
                    <?php if (!empty($order['items'])): ?>
                        <div class="order-body">
                            <div class="order-items-title">Order Items</div>
                            <?php foreach ($order['items'] as $item): ?>
                                <div class="food-item">
                                    <div>
                                        <div class="food-name"><?php echo htmlspecialchars($item['food_name']); ?></div>
                                        <div class="food-qty">Qty: <?php echo $item['quantity']; ?></div>
                                    </div>
                                    <div class="food-price">₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Order Actions -->
                    <div class="order-footer">
                        <?php if ($order['status'] === 'pending'): ?>
                            <button onclick="trackOrder(<?php echo $order['id']; ?>)" class="btn btn-primary" style="flex: 1;">
                                <i class="fas fa-map-location-dot"></i> Track Order
                            </button>
                        <?php elseif ($order['status'] === 'preparing'): ?>
                            <button onclick="trackOrder(<?php echo $order['id']; ?>)" class="btn btn-primary" style="flex: 1;">
                                <i class="fas fa-chef-hat"></i> Preparing - Track
                            </button>
                        <?php else: ?>
                            <button onclick="reorder(<?php echo $order['id']; ?>)" class="btn btn-success" style="flex: 1;">
                                <i class="fas fa-redo"></i> Reorder
                            </button>
                        <?php endif; ?>
                        <a href="orders.php?order_id=<?php echo $order['id']; ?>" class="btn btn-secondary" style="flex: 1;">
                            <i class="fas fa-eye"></i> View Details
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- View All Orders Button -->
        <div style="text-align: center; margin-top: 3rem;">
            <a href="orders.php" class="btn btn-secondary">
                <i class="fas fa-list"></i> View All Orders
            </a>
        </div>
    <?php endif; ?>
</section>

<!-- Order History Section -->
<section class="py-16 px-4">
    <div class="max-w-7xl mx-auto">
        <div class="flex items-center justify-between mb-12">
            <div>
                <h2 class="text-4xl font-bold text-gray-800">
                    <i class="fas fa-receipt text-red-500 mr-3"></i>Order History
                </h2>
                <p class="text-gray-600 mt-2">Track and manage your food orders</p>
            </div>
            <a href="restaurants.php" class="btn btn-primary hidden md:inline-flex gap-2">
                <i class="fas fa-plus"></i> Place New Order
            </a>
        </div>
        
        <?php if (empty($user_orders)): ?>
            <div class="bg-gradient-to-br from-gray-50 to-gray-100 p-16 rounded-2xl border-2 border-dashed border-gray-300 text-center">
                <div class="inline-block mb-6">
                    <div class="text-8xl">📭</div>
                </div>
                <h3 class="text-3xl font-bold text-gray-800 mb-3">No Orders Yet</h3>
                <p class="text-gray-600 text-lg mb-8 max-w-md mx-auto">
                    Start your food delivery journey! Browse our favorite restaurants and place your first delicious order.
                </p>
                <a href="restaurants.php" class="btn btn-primary inline-flex gap-2">
                    <i class="fas fa-utensils mr-2"></i> Explore Restaurants
                </a>
            </div>
        <?php else: ?>
            <div class="space-y-6">
                <?php foreach ($user_orders as $order): ?>
                    <div class="group order-card <?php echo htmlspecialchars($order['status']); ?> bg-white rounded-2xl shadow-md hover:shadow-xl transition duration-300 overflow-hidden border-l-4 
                        <?php 
                            if ($order['status'] === 'pending') echo 'border-l-amber-500';
                            elseif ($order['status'] === 'preparing') echo 'border-l-blue-500';
                            else echo 'border-l-green-500';
                        ?>">
                        
                        <!-- Order Header -->
                        <div class="bg-gradient-to-r from-gray-50 to-white p-6 border-b border-gray-100">
                            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                                <div class="flex-1">
                                    <div class="flex items-center gap-4 mb-3">
                                        <div class="text-3xl">
                                            <?php 
                                                if ($order['status'] === 'pending') echo '⏳';
                                                elseif ($order['status'] === 'preparing') echo '👨‍🍳';
                                                else echo '✅';
                                            ?>
                                        </div>
                                        <div>
                                            <h3 class="text-2xl font-bold text-gray-900">Order #<?php echo htmlspecialchars($order['id']); ?></h3>
                                            <div class="flex items-center gap-3 mt-1">
                                                <span class="inline-block px-4 py-1 rounded-full text-sm font-semibold
                                                    <?php 
                                                        if ($order['status'] === 'pending') echo 'bg-amber-100 text-amber-800';
                                                        elseif ($order['status'] === 'preparing') echo 'bg-blue-100 text-blue-800';
                                                        else echo 'bg-green-100 text-green-800';
                                                    ?>
                                                ">
                                                    <i class="fas fa-circle text-xs mr-2
                                                        <?php 
                                                            if ($order['status'] === 'pending') echo 'animate-pulse';
                                                            elseif ($order['status'] === 'preparing') echo 'animate-bounce';
                                                        ?>
                                                    "></i>
                                                    <?php echo htmlspecialchars(ucfirst($order['status'])); ?>
                                                </span>
                                                <span class="text-sm text-gray-600">
                                                    <i class="fas fa-clock mr-2 text-gray-400"></i>
                                                    <?php echo date('F d, Y · g:i A', strtotime($order['created_at'])); ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <p class="text-gray-700 flex items-center gap-2 mt-3">
                                        <i class="fas fa-store text-red-500 flex-shrink-0"></i>
                                        <span class="font-semibold"><?php echo htmlspecialchars($order['restaurant_name']); ?></span>
                                        <span class="text-gray-400 mx-1">•</span>
                                        <i class="fas fa-map-marker-alt text-gray-400 flex-shrink-0"></i>
                                        <span class="text-gray-600"><?php echo htmlspecialchars($order['restaurant_location'] ?? 'Location not specified'); ?></span>
                                    </p>
                                </div>
                                <div class="text-right">
                                    <div class="text-4xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-red-500 to-orange-500">
                                        ₹<?php echo number_format($order['total_amount'], 2); ?>
                                    </div>
                                    <div class="text-sm text-gray-500 mt-2">
                                        <i class="fas fa-box-open mr-1"></i><?php echo count($order['items']); ?> item<?php echo count($order['items']) !== 1 ? 's' : ''; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Order Items -->
                        <?php if (!empty($order['items'])): ?>
                            <div class="px-6 py-4 bg-gray-50">
                                <h4 class="text-sm font-bold text-gray-700 mb-4 uppercase tracking-wider">
                                    <i class="fas fa-list-check mr-2 text-red-500"></i>Order Items
                                </h4>
                                <div class="space-y-3">
                                    <?php foreach ($order['items'] as $item): ?>
                                        <div class="flex justify-between items-center p-3 bg-white rounded-lg hover:bg-gray-50 transition">
                                            <div>
                                                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($item['food_name']); ?></p>
                                                <p class="text-sm text-gray-600">
                                                    <span class="inline-block bg-gray-100 px-2 py-1 rounded-md">
                                                        × <?php echo $item['quantity']; ?>
                                                    </span>
                                                </p>
                                            </div>
                                            <span class="font-bold text-gray-900">
                                                ₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Order Actions -->
                        <div class="px-6 py-4 bg-gradient-to-r from-gray-50 to-white flex gap-3">
                            <?php if ($order['status'] === 'pending'): ?>
                                <button onclick="trackOrder(<?php echo $order['id']; ?>)" class="flex-1 btn btn-primary">
                                    <i class="fas fa-map-location-dot mr-2"></i> Track Order
                                </button>
                            <?php elseif ($order['status'] === 'preparing'): ?>
                                <button onclick="trackOrder(<?php echo $order['id']; ?>)" class="flex-1 btn btn-primary">
                                    <i class="fas fa-chef-hat mr-2"></i> Preparing - Track
                                </button>
                            <?php else: ?>
                                <button onclick="reorder(<?php echo $order['id']; ?>)" class="flex-1 btn btn-success">
                                    <i class="fas fa-redo mr-2"></i> Reorder
                                </button>
                            <?php endif; ?>
                            <a href="orders.php?order_id=<?php echo $order['id']; ?>" class="flex-1 btn btn-secondary">
                                <i class="fas fa-eye mr-2"></i> View Details
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Load More Button -->
            <div class="mt-12 text-center">
                <p class="text-gray-600 text-sm mb-4">Showing <?php echo count($user_orders); ?> orders</p>
                <a href="orders.php" class="btn btn-secondary">
                    <i class="fas fa-list mr-2"></i> View All Orders
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
function trackOrder(orderId) {
    // Get order status and show tracking info
    fetch(`orders.php?order_id=${orderId}`, {
        headers: { 'Accept': 'application/json' }
    })
    .then(res => res.json())
    .then(data => {
        const status = data.order?.status || 'pending';
        const statusMessages = {
            'pending': '⏳ Your order is confirmed and will be prepared shortly.',
            'preparing': '👨‍🍳 Your delicious meal is being prepared with care!',
            'completed': '✅ Your order has been completed! Enjoy your meal!'
        };
        
        const modal = document.createElement('div');
        modal.className = 'modal';
        modal.innerHTML = `
            <div class="modal-content" style="max-width: 500px; border-radius: 1rem;">
                <div class="modal-header" style="background: linear-gradient(135deg, #ff6b35, #ef4444); color: white;">
                    <h2 style="margin: 0;">Order #${orderId}</h2>
                    <button class="close-btn" onclick="this.closest('.modal').remove()">×</button>
                </div>
                <div class="modal-body">
                    <div style="text-align: center; padding: 2rem 0;">
                        <div style="font-size: 3rem; margin-bottom: 1rem;">
                            ${status === 'pending' ? '⏳' : status === 'preparing' ? '👨‍🍳' : '✅'}
                        </div>
                        <p style="font-size: 1.25rem; font-weight: 600; color: #1f2937; margin-bottom: 1rem;">
                            ${statusMessages[status] || 'Order Status: ' + status}
                        </p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" onclick="this.closest('.modal').remove()">Close</button>
                    <button class="btn btn-primary" onclick="window.location.href='orders.php?order_id=${orderId}'">View Full Details</button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
        modal.style.display = 'flex';
    })
    .catch(err => {
        alert('Order #' + orderId + ' is being processed. You will receive updates soon!');
    });
}

function reorder(orderId) {
    if (confirm('Add all items from this order to your cart?')) {
        // Fetch order items and add to cart
        fetch(`orders.php?order_id=${orderId}`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(res => res.json())
        .then(data => {
            if (data.order && data.order.items) {
                // Add items to cart via sessionStorage or API
                let cart = JSON.parse(sessionStorage.getItem('cart') || '[]');
                data.order.items.forEach(item => {
                    const existing = cart.find(c => c.food_id === item.food_id || c.food_id === item.id);
                    if (existing) {
                        existing.quantity += item.quantity || 1;
                    } else {
                        cart.push({
                            food_id: item.food_id || item.id,
                            quantity: item.quantity || 1
                        });
                    }
                });
                sessionStorage.setItem('cart', JSON.stringify(cart));
                
                // Show success toast
                const toast = document.createElement('div');
                toast.className = 'toast success';
                toast.innerHTML = `
                    <div class="toast-title">✅ Success!</div>
                    <div class="toast-message">Items added to your cart. Redirecting...</div>
                `;
                document.body.appendChild(toast);
                
                setTimeout(() => {
                    window.location.href = 'cart.php';
                }, 1500);
            }
        })
        .catch(err => {
            alert('Could not reorder. Please try again.');
        });
    }
}

// Add modal styles dynamically
const style = document.createElement('style');
style.textContent = `
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        align-items: center;
        justify-content: center;
        animation: fadeIn 0.3s ease;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
        }
        to {
            opacity: 1;
        }
    }

    .modal-content {
        background: white;
        border-radius: 1rem;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        overflow: hidden;
        animation: slideUp 0.3s ease;
    }

    @keyframes slideUp {
        from {
            transform: translateY(20px);
            opacity: 0;
        }
        to {
            transform: translateY(0);
            opacity: 1;
        }
    }

    .modal-header {
        padding: 1.5rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: none;
    }

    .modal-header h2 {
        font-size: 1.5rem;
        font-weight: 700;
    }

    .close-btn {
        background: none;
        border: none;
        font-size: 2rem;
        cursor: pointer;
        color: white;
        padding: 0;
        width: 2.5rem;
        height: 2.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .modal-body {
        padding: 1.5rem;
    }

    .modal-footer {
        padding: 1.5rem;
        background: #f9fafb;
        display: flex;
        gap: 1rem;
        justify-content: flex-end;
    }

    .toast {
        position: fixed;
        bottom: 2rem;
        right: 2rem;
        padding: 1.5rem;
        border-radius: 0.875rem;
        color: white;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        z-index: 2000;
        animation: slideInToast 0.3s ease, slideOutToast 0.3s ease 2.7s forwards;
        max-width: 400px;
    }

    .toast.success {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    }

    .toast-title {
        font-weight: 700;
        margin-bottom: 0.5rem;
    }

    .toast-message {
        font-size: 0.875rem;
        opacity: 0.95;
    }

    @keyframes slideInToast {
        from {
            transform: translateX(400px);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    @keyframes slideOutToast {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(400px);
            opacity: 0;
        }
    }

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
// ========== STEP 3: UI/UX ENHANCEMENTS - SAFE JAVASCRIPT ADDITIONS ==========

// Navbar scroll effect
window.addEventListener('scroll', function() {
    const nav = document.getElementById('main-nav');
    if (window.scrollY > 50) {
        nav.classList.add('scrolled');
    } else {
        nav.classList.remove('scrolled');
    }
});

// ENHANCEMENT: Smooth card animations on page load
document.addEventListener('DOMContentLoaded', function() {
    // Add animation classes to cards for stagger effect
    const statBoxes = document.querySelectorAll('.stat-box');
    const actionCards = document.querySelectorAll('.action-card');
    const orderItems = document.querySelectorAll('.order-item');
    
    // Cards already have animation via CSS, this ensures they're visible
    [statBoxes, actionCards, orderItems].forEach(collection => {
        collection.forEach((el, index) => {
            el.style.animationDelay = `${index * 0.1}s`;
        });
    });
    
    // Add interaction feedback to buttons
    const buttons = document.querySelectorAll('.btn');
    buttons.forEach(btn => {
        btn.addEventListener('mousedown', function(e) {
            // Ripple effect is handled by CSS ::before pseudo-element
            this.style.filter = 'brightness(0.95)';
        });
        
        btn.addEventListener('mouseup', function(e) {
            this.style.filter = 'brightness(1)';
        });
        
        btn.addEventListener('mouseleave', function(e) {
            this.style.filter = 'brightness(1)';
        });
    });
});

// ENHANCEMENT: Card hover sound effect (subtle visual feedback)
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.stat-box, .action-card, .order-item');
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            // Visual feedback only (no audio for better UX)
            this.style.cursor = 'pointer';
        });
    });
});

// Track Order Function
function trackOrder(orderId) {
    fetch(`orders.php?order_id=${orderId}`, {
        headers: { 'Accept': 'application/json' }
    })
    .then(res => res.json())
    .then(data => {
        const status = data.order?.status || 'pending';
        const statusMessages = {
            'pending': '⏳ Your order is confirmed and will be prepared shortly. Check back soon!',
            'preparing': '👨‍🍳 Your delicious meal is being prepared with care! Estimated time: 20-30 mins',
            'completed': '✅ Your order has been completed! Enjoy your meal!'
        };
        
        const statusEmojis = {
            'pending': '⏳',
            'preparing': '👨‍🍳',
            'completed': '✅'
        };

        showModal({
            title: `Order #${orderId}`,
            message: statusMessages[status] || 'Status: ' + status,
            emoji: statusEmojis[status] || '📦',
            primaryBtn: { text: 'View Details', link: `orders.php?order_id=${orderId}` },
            secondaryBtn: { text: 'Close', action: 'close' }
        });
    })
    .catch(err => {
        alert('Unable to fetch order status. Please try again.');
    });
}

// Reorder Function
function reorder(orderId) {
    if (confirm('Add all items from this order to your cart?')) {
        fetch(`orders.php?order_id=${orderId}`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(res => res.json())
        .then(data => {
            if (data.order && data.order.items) {
                let cart = JSON.parse(sessionStorage.getItem('cart') || '[]');
                data.order.items.forEach(item => {
                    const existing = cart.find(c => c.food_id === item.food_id || c.food_id === item.id);
                    if (existing) {
                        existing.quantity += item.quantity || 1;
                    } else {
                        cart.push({
                            food_id: item.food_id || item.id,
                            quantity: item.quantity || 1
                        });
                    }
                });
                sessionStorage.setItem('cart', JSON.stringify(cart));
                
                showToast('✅ Items added to cart! Redirecting...', 'success');
                setTimeout(() => {
                    window.location.href = 'cart.php';
                }, 1500);
            }
        })
        .catch(err => {
            alert('Could not reorder. Please try again.');
        });
    }
}

// Modal Function
function showModal(config) {
    const modal = document.createElement('div');
    modal.className = 'custom-modal';
    modal.innerHTML = `
        <div class="modal-overlay"></div>
        <div class="modal-dialog">
            <div class="modal-header">
                <h2>${config.title}</h2>
                <button class="modal-close" onclick="this.closest('.custom-modal').remove()">×</button>
            </div>
            <div class="modal-body">
                <div style="text-align: center; padding: 2rem 0;">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">${config.emoji}</div>
                    <p style="font-size: 1rem; color: #374151; margin-bottom: 1rem;">${config.message}</p>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="this.closest('.custom-modal').remove()">
                    ${config.secondaryBtn?.text || 'Cancel'}
                </button>
                ${config.primaryBtn ? `
                    <a href="${config.primaryBtn.link}" class="btn btn-primary">
                        ${config.primaryBtn.text}
                    </a>
                ` : ''}
            </div>
        </div>
    `;
    document.body.appendChild(modal);
    
    // Add styles
    const style = document.createElement('style');
    style.textContent = `
        .custom-modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }
        
        .modal-overlay {
            position: absolute;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            animation: fadeIn 0.3s ease;
        }
        
        .modal-dialog {
            position: relative;
            background: white;
            border-radius: 1.5rem;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
            max-width: 500px;
            width: 90%;
            animation: slideUp 0.3s ease;
        }
        
        .modal-header {
            padding: 1.5rem;
            background: linear-gradient(135deg, #ff6b35, #ef4444);
            color: white;
            border-radius: 1.5rem 1.5rem 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h2 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 700;
        }
        
        .modal-close {
            background: none;
            border: none;
            color: white;
            font-size: 2rem;
            cursor: pointer;
            padding: 0;
            width: 2.5rem;
            height: 2.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .modal-body {
            padding: 2rem 1.5rem;
        }
        
        .modal-footer {
            padding: 1.5rem;
            background: #f9fafb;
            border-top: 1px solid #e5e7eb;
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            border-radius: 0 0 1.5rem 1.5rem;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from {
                transform: translateY(20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
    `;
    document.head.appendChild(style);
}

// Toast Notification Function
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `custom-toast ${type}`;
    toast.innerHTML = `
        <div class="toast-content">${message}</div>
    `;
    document.body.appendChild(toast);
    
    // Add styles
    if (!document.getElementById('toast-styles')) {
        const style = document.createElement('style');
        style.id = 'toast-styles';
        style.textContent = `
            .custom-toast {
                position: fixed;
                bottom: 2rem;
                right: 2rem;
                padding: 1rem 1.5rem;
                border-radius: 0.875rem;
                color: white;
                font-weight: 600;
                box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
                z-index: 2000;
                animation: slideInToast 0.3s ease, slideOutToast 0.3s ease 2.7s forwards;
                max-width: 400px;
            }
            
            .custom-toast.success {
                background: linear-gradient(135deg, #10b981, #059669);
            }
            
            .custom-toast.error {
                background: linear-gradient(135deg, #ef4444, #dc2626);
            }
            
            .custom-toast.warning {
                background: linear-gradient(135deg, #f59e0b, #d97706);
            }
            
            @keyframes slideInToast {
                from {
                    transform: translateX(400px);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
            
            @keyframes slideOutToast {
                from {
                    transform: translateX(0);
                    opacity: 1;
                }
                to {
                    transform: translateX(400px);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
    }
    
    setTimeout(() => toast.remove(), 3000);
}
</script>

</body>
</html>
