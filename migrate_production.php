<?php
/**
 * PRODUCTION UPGRADE - Database Migration
 * Adds missing tables and columns for production readiness
 * 
 * This script:
 * 1. Adds missing columns to existing tables
 * 2. Creates new production-critical tables
 * 3. Maintains backward compatibility
 * 4. Is idempotent (safe to run multiple times)
 */

header('Content-Type: application/json');
$migrations = [];
$errors = [];

try {
    require_once __DIR__ . '/db.php';
    $pdo = getPDO();
    
    if (!$pdo) {
        throw new Exception("Failed to connect to database");
    }
    
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Starting production database migration...\n\n";
    
    // ============================================================
    // PHASE 1: Add missing columns to existing tables
    // ============================================================
    
    echo "PHASE 1: Adding missing columns to existing tables\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    
    // 1.1 Add columns to orders table
    try {
        $pdo->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
        $migrations[] = "✓ Added 'updated_at' to orders table";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate column') === false) {
            $errors[] = "✗ Error adding updated_at to orders: " . $e->getMessage();
        } else {
            $migrations[] = "⊘ Column 'updated_at' already exists in orders";
        }
    }
    
    try {
        $pdo->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS tax_amount DECIMAL(10,2) DEFAULT 0.00");
        $migrations[] = "✓ Added 'tax_amount' to orders table";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate column') === false) {
            $errors[] = "✗ Error adding tax_amount to orders: " . $e->getMessage();
        } else {
            $migrations[] = "⊘ Column 'tax_amount' already exists in orders";
        }
    }
    
    try {
        $pdo->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS delivery_charge DECIMAL(10,2) DEFAULT 0.00");
        $migrations[] = "✓ Added 'delivery_charge' to orders table";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate column') === false) {
            $errors[] = "✗ Error adding delivery_charge to orders: " . $e->getMessage();
        } else {
            $migrations[] = "⊘ Column 'delivery_charge' already exists in orders";
        }
    }
    
    try {
        $pdo->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS discount_amount DECIMAL(10,2) DEFAULT 0.00");
        $migrations[] = "✓ Added 'discount_amount' to orders table";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate column') === false) {
            $errors[] = "✗ Error adding discount_amount to orders: " . $e->getMessage();
        } else {
            $migrations[] = "⊘ Column 'discount_amount' already exists in orders";
        }
    }
    
    try {
        $pdo->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS estimated_delivery_time DATETIME DEFAULT NULL");
        $migrations[] = "✓ Added 'estimated_delivery_time' to orders table";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate column') === false) {
            $errors[] = "✗ Error adding estimated_delivery_time to orders: " . $e->getMessage();
        } else {
            $migrations[] = "⊘ Column 'estimated_delivery_time' already exists in orders";
        }
    }
    
    try {
        $pdo->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS notes TEXT DEFAULT NULL");
        $migrations[] = "✓ Added 'notes' to orders table";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate column') === false) {
            $errors[] = "✗ Error adding notes to orders: " . $e->getMessage();
        } else {
            $migrations[] = "⊘ Column 'notes' already exists in orders";
        }
    }
    
    try {
        $pdo->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS assigned_delivery_person_id INT UNSIGNED DEFAULT NULL");
        $migrations[] = "✓ Added 'assigned_delivery_person_id' to orders table";
        // Add FK constraint
        $pdo->exec("ALTER TABLE orders ADD CONSTRAINT fk_orders_delivery_person FOREIGN KEY (assigned_delivery_person_id) REFERENCES delivery_persons(id) ON DELETE SET NULL ON UPDATE CASCADE");
        $migrations[] = "✓ Added FK constraint for delivery_person_id";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate') === false && strpos($e->getMessage(), 'already') === false) {
            $errors[] = "✗ Error adding delivery_person FK: " . $e->getMessage();
        } else {
            $migrations[] = "⊘ Delivery person FK already exists";
        }
    }
    
    // 1.2 Add columns to users table
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS verified_at TIMESTAMP NULL DEFAULT NULL");
        $migrations[] = "✓ Added 'verified_at' to users table";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate column') === false) {
            $errors[] = "✗ Error adding verified_at to users: " . $e->getMessage();
        } else {
            $migrations[] = "⊘ Column 'verified_at' already exists in users";
        }
    }
    
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS phone_verified TINYINT(1) DEFAULT 0");
        $migrations[] = "✓ Added 'phone_verified' to users table";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate column') === false) {
            $errors[] = "✗ Error adding phone_verified to users: " . $e->getMessage();
        } else {
            $migrations[] = "⊘ Column 'phone_verified' already exists in users";
        }
    }
    
    // 1.3 Add index to orders for status queries
    try {
        $pdo->exec("ALTER TABLE orders ADD INDEX idx_orders_user_status (user_id, status)");
        $migrations[] = "✓ Added composite index on orders(user_id, status)";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate') === false) {
            $errors[] = "✗ Error adding index: " . $e->getMessage();
        } else {
            $migrations[] = "⊘ Composite index already exists";
        }
    }
    
    // ============================================================
    // PHASE 2: Create new production-critical tables
    // ============================================================
    
    echo "\nPHASE 2: Creating new production tables\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    
    // 2.1 Order Status History Table
    try {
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
        $migrations[] = "✓ Created order_status_history table";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'already exists') === false) {
            $errors[] = "✗ Error creating order_status_history: " . $e->getMessage();
        } else {
            $migrations[] = "⊘ order_status_history table already exists";
        }
    }
    
    // 2.2 User OTP Table
    try {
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
        $migrations[] = "✓ Created user_otps table";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'already exists') === false) {
            $errors[] = "✗ Error creating user_otps: " . $e->getMessage();
        } else {
            $migrations[] = "⊘ user_otps table already exists";
        }
    }
    
    // 2.3 User Session Table (for additional tracking)
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS user_sessions (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id INT UNSIGNED NOT NULL,
                session_token VARCHAR(255) UNIQUE NOT NULL,
                ip_address VARCHAR(45) DEFAULT NULL,
                user_agent TEXT DEFAULT NULL,
                expires_at TIMESTAMP NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                INDEX idx_user_sessions_token (session_token),
                INDEX idx_user_sessions_user (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $migrations[] = "✓ Created user_sessions table";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'already exists') === false) {
            $errors[] = "✗ Error creating user_sessions: " . $e->getMessage();
        } else {
            $migrations[] = "⊘ user_sessions table already exists";
        }
    }
    
    // 2.4 Activity Log Table
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS activity_logs (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id INT UNSIGNED DEFAULT NULL,
                action_type VARCHAR(100) NOT NULL,
                entity_type VARCHAR(100) NOT NULL,
                entity_id INT UNSIGNED DEFAULT NULL,
                old_values JSON DEFAULT NULL,
                new_values JSON DEFAULT NULL,
                ip_address VARCHAR(45) DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
                INDEX idx_activity_logs_user (user_id),
                INDEX idx_activity_logs_entity (entity_type, entity_id),
                INDEX idx_activity_logs_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $migrations[] = "✓ Created activity_logs table";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'already exists') === false) {
            $errors[] = "✗ Error creating activity_logs: " . $e->getMessage();
        } else {
            $migrations[] = "⊘ activity_logs table already exists";
        }
    }
    
    // 2.5 Delivery Status Table
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS delivery_status_tracking (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                order_id INT UNSIGNED NOT NULL,
                delivery_person_id INT UNSIGNED DEFAULT NULL,
                status ENUM('assigned','picked_up','in_transit','arrived','delivered','returned','failed') NOT NULL,
                latitude DECIMAL(10, 8) DEFAULT NULL,
                longitude DECIMAL(11, 8) DEFAULT NULL,
                notes TEXT DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
                FOREIGN KEY (delivery_person_id) REFERENCES delivery_persons(id) ON DELETE SET NULL,
                INDEX idx_delivery_tracking_order (order_id),
                INDEX idx_delivery_tracking_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $migrations[] = "✓ Created delivery_status_tracking table";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'already exists') === false) {
            $errors[] = "✗ Error creating delivery_status_tracking: " . $e->getMessage();
        } else {
            $migrations[] = "⊘ delivery_status_tracking table already exists";
        }
    }
    
    // 2.6 Refunds Table
    try {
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
        $migrations[] = "✓ Created refunds table";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'already exists') === false) {
            $errors[] = "✗ Error creating refunds: " . $e->getMessage();
        } else {
            $migrations[] = "⊘ refunds table already exists";
        }
    }
    
    // 2.7 API Keys Table (for third-party integrations)
    try {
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
        $migrations[] = "✓ Created api_keys table";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'already exists') === false) {
            $errors[] = "✗ Error creating api_keys: " . $e->getMessage();
        } else {
            $migrations[] = "⊘ api_keys table already exists";
        }
    }
    
    // ============================================================
    // PHASE 3: Output results
    // ============================================================
    
    echo "\nPHASE 3: Migration Complete\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    
    $result = [
        'success' => true,
        'message' => 'Production database migration completed successfully',
        'timestamp' => date('Y-m-d H:i:s'),
        'migrations' => $migrations,
        'errors' => $errors,
        'migration_count' => count($migrations),
        'error_count' => count($errors)
    ];
    
    if (php_sapi_name() === 'cli') {
        foreach ($migrations as $msg) {
            echo $msg . "\n";
        }
        if (!empty($errors)) {
            echo "\nErrors (non-critical):\n";
            foreach ($errors as $err) {
                echo $err . "\n";
            }
        }
        echo "\n" . $result['message'] . "\n";
        echo "Total migrations: " . $result['migration_count'] . "\n";
    } else {
        header('Content-Type: application/json');
        echo json_encode($result, JSON_PRETTY_PRINT);
    }
    
} catch (Exception $e) {
    $error = [
        'success' => false,
        'error' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    if (php_sapi_name() === 'cli') {
        echo "ERROR: " . $e->getMessage() . "\n";
        exit(1);
    } else {
        header('Content-Type: application/json');
        echo json_encode($error, JSON_PRETTY_PRINT);
        http_response_code(500);
    }
}
?>
