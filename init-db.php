<?php
/**
 * Database Auto-Initializer
 * Creates database, runs schema, seeds categories, runs migrations, and creates admin user.
 */

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$status = [];
$step = 0;
$has_error = false;

// 1. Load config
require_once __DIR__ . '/db.php';
global $config;

$dbHost = $config['db']['host'] ?? 'localhost';
$dbPort = $config['db']['port'] ?? 3306;
$dbUser = $config['db']['user'] ?? 'root';
$dbPass = $config['db']['pass'] ?? '';
$dbName = $config['db']['name'] ?? 'food-delivery';
$dbCharset = $config['db']['charset'] ?? 'utf8mb4';

function log_status($message, $type = 'info') {
    global $status;
    $status[] = ['message' => $message, 'type' => $type];
}

try {
    // Connect to MySQL server (without specifying DB name yet)
    $dsn = sprintf('mysql:host=%s;port=%s;charset=%s', $dbHost, $dbPort, $dbCharset);
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    log_status("✓ Connected to MySQL server at $dbHost:$dbPort.", "success");

    // 2. Create database if it does not exist
    // Use backticks since database name might contain hyphens
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    log_status("✓ Database `$dbName` verified / created successfully.", "success");

    // Connect to the specific database
    $pdo->exec("USE `$dbName`");
    log_status("✓ Switched to database `$dbName`.", "success");

    // 3. Import schema.sql
    $schemaFile = __DIR__ . '/database/schema.sql';
    if (file_exists($schemaFile)) {
        $sql = file_get_contents($schemaFile);
        
        // Split by semicolon to run statements one by one (rough split, but works if schema doesn't have complex comments/procedures)
        // A better approach is executing the whole string or filtering comments
        $queries = preg_split('/;\s*$/m', $sql);
        $executed = 0;
        foreach ($queries as $query) {
            $query = trim($query);
            if (!empty($query)) {
                try {
                    $pdo->exec($query);
                    $executed++;
                } catch (PDOException $ex) {
                    $errCode = $ex->errorInfo[1] ?? 0;
                    // 1061: Duplicate key name, 1050: Table already exists, 1060: Duplicate column name
                    if (in_array($errCode, [1061, 1050, 1060])) {
                        continue;
                    }
                    throw $ex;
                }
            }
        }
        log_status("✓ Base schema imported. Executed $executed tables/statements from schema.sql.", "success");
    } else {
        log_status("⚠️ database/schema.sql file not found. Skipping base import.", "warning");
    }

    // 4. Import CATEGORY_SYSTEM_SETUP.sql (Veg/Non-Veg Seed)
    $categoryFile = __DIR__ . '/CATEGORY_SYSTEM_SETUP.sql';
    if (file_exists($categoryFile)) {
        $sql = file_get_contents($categoryFile);
        $queries = preg_split('/;\s*$/m', $sql);
        $executed = 0;
        foreach ($queries as $query) {
            $query = trim($query);
            // Skip SELECT verification queries
            if (!empty($query) && stripos($query, 'SELECT') === false) {
                try {
                    $pdo->exec($query);
                    $executed++;
                } catch (PDOException $ex) {
                    $errCode = $ex->errorInfo[1] ?? 0;
                    // 1061: Duplicate key name, 1050: Table already exists, 1060: Duplicate column name
                    if (in_array($errCode, [1061, 1050, 1060]) || strpos($ex->getMessage(), 'Duplicate column') !== false) {
                        continue;
                    }
                    throw $ex;
                }
            }
        }
        log_status("✓ Global categories setup executed ($executed statements).", "success");
    } else {
        log_status("⚠️ CATEGORY_SYSTEM_SETUP.sql file not found. Skipping categories setup.", "warning");
    }

    // 5. Run migrations from migrate_production.php
    // We run the queries directly to ensure compatibility and schema patching
    log_status("⚙ Running production database migrations...", "info");
    
    // Add columns to orders table
    $alterOrders = [
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS tax_amount DECIMAL(10,2) DEFAULT 0.00",
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS delivery_charge DECIMAL(10,2) DEFAULT 0.00",
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS discount_amount DECIMAL(10,2) DEFAULT 0.00",
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS estimated_delivery_time DATETIME DEFAULT NULL",
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS notes TEXT DEFAULT NULL",
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS assigned_delivery_person_id INT UNSIGNED DEFAULT NULL"
    ];
    foreach ($alterOrders as $sql) {
        try {
            $pdo->exec($sql);
        } catch (Exception $e) {
            // Ignore duplicate column errors
        }
    }
    
    // Add foreign key constraint to orders
    try {
        $pdo->exec("ALTER TABLE orders ADD CONSTRAINT fk_orders_delivery_person FOREIGN KEY (assigned_delivery_person_id) REFERENCES delivery_persons(id) ON DELETE SET NULL ON UPDATE CASCADE");
    } catch (Exception $e) {}

    // Add columns to users table
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS verified_at TIMESTAMP NULL DEFAULT NULL");
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS phone_verified TINYINT(1) DEFAULT 0");
    } catch (Exception $e) {}

    // Add index to orders
    try {
        $pdo->exec("ALTER TABLE orders ADD INDEX idx_orders_user_status (user_id, status)");
    } catch (Exception $e) {}

    // Create production tables
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS order_status_history (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            order_id INT UNSIGNED NOT NULL,
            status ENUM('pending','preparing','out_for_delivery','completed','cancelled') NOT NULL,
            changed_by INT UNSIGNED DEFAULT NULL,
            notes TEXT DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
            FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_order_status_history_order (order_id),
            INDEX idx_order_status_history_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_otps (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            otp_code VARCHAR(6) NOT NULL,
            otp_type ENUM('email','phone','login','password_reset') NOT NULL,
            verified_at TIMESTAMP NULL DEFAULT NULL,
            expires_at TIMESTAMP NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_otps_user (user_id),
            INDEX idx_user_otps_expires (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS delivery_status_tracking (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            order_id INT UNSIGNED NOT NULL,
            delivery_person_id INT UNSIGNED DEFAULT NULL,
            latitude DECIMAL(10,8) DEFAULT NULL,
            longitude DECIMAL(11,8) DEFAULT NULL,
            status VARCHAR(50) DEFAULT 'assigned',
            updated_by INT UNSIGNED DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
            FOREIGN KEY (delivery_person_id) REFERENCES delivery_persons(id) ON DELETE SET NULL,
            INDEX idx_delivery_tracking_order (order_id),
            INDEX idx_delivery_tracking_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS refunds (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            order_id INT UNSIGNED NOT NULL,
            payment_id INT UNSIGNED DEFAULT NULL,
            user_id INT UNSIGNED NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            reason TEXT NOT NULL,
            status ENUM('pending','approved','rejected','processed') NOT NULL DEFAULT 'pending',
            requested_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            processed_at TIMESTAMP NULL DEFAULT NULL,
            PRIMARY KEY (id),
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
            FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_refunds_order (order_id),
            INDEX idx_refunds_user (user_id),
            INDEX idx_refunds_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS api_keys (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            api_key VARCHAR(255) UNIQUE NOT NULL,
            api_secret VARCHAR(255) DEFAULT NULL,
            name VARCHAR(150) NOT NULL,
            is_active TINYINT(1) DEFAULT 1,
            last_used_at TIMESTAMP NULL DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_api_keys_user (user_id),
            INDEX idx_api_keys_key (api_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    log_status("✓ Production tables (`refunds`, `order_status_history`, `user_otps`, etc.) successfully migrated/verified.", "success");

    // 6. Create default admin user
    $name = 'Administrator';
    $email = 'admin@example.com';
    $password = 'Admin@123';
    $role = 'admin';

    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    if (!$stmt->fetch()) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users (name,email,password,role,is_active,created_at) VALUES (?,?,?,?,1,NOW())');
        $stmt->execute([$name, $email, $hash, $role]);
        log_status("✓ Created default admin user: <strong>$email</strong> with password: <strong>$password</strong>.", "success");
    } else {
        log_status("⊘ Admin user <strong>$email</strong> already exists.", "info");
    }

    log_status("🎉 Database Initialization Completed Successfully!", "completed");

} catch (Exception $e) {
    $has_error = true;
    log_status("❌ Database Initialization Failed: " . $e->getMessage(), "error");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup - Food Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background: radial-gradient(circle at 10% 20%, rgb(90, 92, 234) 0%, rgb(32, 45, 100) 90.1%);
            min-height: 100vh;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.25);
        }
        .pulse-logo {
            animation: pulse 2.5s infinite;
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
    </style>
</head>
<body class="flex items-center justify-center p-6">
    <div class="w-full max-w-2xl glass-card rounded-3xl p-8 text-white fade-in">
        <!-- Header -->
        <div class="flex flex-col items-center text-center mb-8">
            <div class="text-6xl mb-4 pulse-logo">⚙️</div>
            <h1 class="text-4xl font-bold tracking-tight bg-gradient-to-r from-yellow-300 to-pink-500 bg-clip-text text-transparent">
                Database Auto-Initializer
            </h1>
            <p class="text-indigo-200 mt-2">Setting up and upgrading your food delivery platform database schema</p>
        </div>

        <!-- Execution Steps -->
        <div class="bg-slate-900/60 rounded-2xl p-6 border border-white/10 space-y-3 mb-8 max-h-[300px] overflow-y-auto">
            <?php foreach ($status as $log): ?>
                <?php if ($log['type'] === 'success'): ?>
                    <div class="flex items-start text-emerald-400 font-medium">
                        <span class="mr-2">✔</span>
                        <span><?php echo $log['message']; ?></span>
                    </div>
                <?php elseif ($log['type'] === 'warning'): ?>
                    <div class="flex items-start text-amber-400 font-medium">
                        <span class="mr-2">⚠</span>
                        <span><?php echo $log['message']; ?></span>
                    </div>
                <?php elseif ($log['type'] === 'error'): ?>
                    <div class="flex items-start text-rose-400 font-semibold">
                        <span class="mr-2">✘</span>
                        <span><?php echo $log['message']; ?></span>
                    </div>
                <?php elseif ($log['type'] === 'completed'): ?>
                    <div class="flex items-start text-cyan-300 font-bold border-t border-slate-700/60 pt-3 mt-3">
                        <span class="mr-2">🎉</span>
                        <span><?php echo $log['message']; ?></span>
                    </div>
                <?php else: ?>
                    <div class="flex items-start text-indigo-300">
                        <span class="mr-2">ℹ</span>
                        <span><?php echo $log['message']; ?></span>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <!-- Action / Credentials -->
        <?php if (!$has_error): ?>
            <div class="bg-indigo-950/70 border border-indigo-500/30 rounded-2xl p-6 mb-8 text-indigo-100">
                <h3 class="text-lg font-bold text-yellow-400 mb-3">🔑 Administrator Log-In Credentials</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm font-medium">
                    <div>
                        <span class="text-indigo-300">Email Address:</span>
                        <div class="text-white bg-slate-800/80 px-3 py-1.5 rounded mt-1 font-mono select-all">admin@example.com</div>
                    </div>
                    <div>
                        <span class="text-indigo-300">Default Password:</span>
                        <div class="text-white bg-slate-800/80 px-3 py-1.5 rounded mt-1 font-mono select-all">Admin@123</div>
                    </div>
                </div>
                <p class="text-xs text-indigo-300 mt-4">Note: If you have already changed the password or modified the account, those updates remain unaffected.</p>
            </div>

            <div class="flex justify-center">
                <a href="login.php" class="bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-400 hover:to-teal-500 text-white font-bold text-lg px-8 py-3.5 rounded-xl shadow-lg transition-all duration-300 transform hover:scale-105">
                    🚀 Go to Admin Login
                </a>
            </div>
        <?php else: ?>
            <div class="bg-rose-950/60 border border-rose-500/30 rounded-2xl p-6 text-rose-100 mb-8 text-center">
                <h3 class="text-lg font-bold text-rose-400 mb-2">❌ Database initialization failed</h3>
                <p class="text-sm">Please ensure that your MySQL/MariaDB server is running (e.g., from the XAMPP Control Panel) and retry the script.</p>
            </div>
            
            <div class="flex justify-center">
                <button onclick="window.location.reload();" class="bg-rose-600 hover:bg-rose-500 text-white font-bold text-lg px-8 py-3.5 rounded-xl transition duration-300">
                    🔄 Retry Initialization
                </button>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
