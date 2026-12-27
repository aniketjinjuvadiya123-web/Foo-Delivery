<?php
/**
 * Database Schema Patch Migration
 * Safely adds missing columns and recreates tables.
 */

header('Content-Type: text/plain; charset=utf-8');

try {
    require_once __DIR__ . '/../db.php';
    $pdo = getPDO();
    if (!$pdo) {
        throw new Exception("Failed to connect to database");
    }
    
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Starting database schema patch execution...\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

    // 1. delivery_addresses table additions
    echo "Checking 'delivery_addresses' for 'country' column...\n";
    $stmt = $pdo->query("SHOW COLUMNS FROM `delivery_addresses` LIKE 'country'");
    if ($stmt->rowCount() === 0) {
        $pdo->exec("ALTER TABLE `delivery_addresses` ADD COLUMN `country` VARCHAR(100) DEFAULT 'India' AFTER `zip_code`");
        echo "  ✓ Added 'country' column to delivery_addresses\n";
    } else {
        echo "  ⊘ 'country' column already exists\n";
    }

    // 2. restaurants table additions
    echo "Checking 'restaurants' for query-dependent columns...\n";
    $cols = [
        'cuisine_types' => "ALTER TABLE `restaurants` ADD COLUMN `cuisine_types` VARCHAR(255) DEFAULT 'Fast Food, Indian' AFTER `description`",
        'delivery_charge' => "ALTER TABLE `restaurants` ADD COLUMN `delivery_charge` DECIMAL(10,2) DEFAULT 40.00 AFTER `cuisine_types`",
        'is_active' => "ALTER TABLE `restaurants` ADD COLUMN `is_active` TINYINT(1) DEFAULT 1 AFTER `is_approved`"
    ];
    foreach ($cols as $colName => $alterSql) {
        $stmt = $pdo->query("SHOW COLUMNS FROM `restaurants` LIKE '$colName'");
        if ($stmt->rowCount() === 0) {
            $pdo->exec($alterSql);
            echo "  ✓ Added '$colName' column to restaurants\n";
        } else {
            echo "  ⊘ '$colName' column already exists\n";
        }
    }

    // 3. food_items table additions
    echo "Checking 'food_items' for query-dependent columns...\n";
    $foodCols = [
        'rating' => "ALTER TABLE `food_items` ADD COLUMN `rating` DECIMAL(3,2) DEFAULT 4.50 AFTER `price`",
        'category' => "ALTER TABLE `food_items` ADD COLUMN `category` VARCHAR(100) DEFAULT 'General' AFTER `rating`",
        'prep_time' => "ALTER TABLE `food_items` ADD COLUMN `prep_time` INT DEFAULT 30 AFTER `description`"
    ];
    foreach ($foodCols as $colName => $alterSql) {
        $stmt = $pdo->query("SHOW COLUMNS FROM `food_items` LIKE '$colName'");
        if ($stmt->rowCount() === 0) {
            $pdo->exec($alterSql);
            echo "  ✓ Added '$colName' column to food_items\n";
        } else {
            echo "  ⊘ '$colName' column already exists\n";
        }
    }

    // 4. Re-create user_otps table
    echo "Checking/Creating 'user_otps' table with correct timestamps...\n";
    $pdo->exec("DROP TABLE IF EXISTS `user_otps`");
    $pdo->exec("
        CREATE TABLE `user_otps` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` INT UNSIGNED NOT NULL,
            `otp_code` VARCHAR(6) NOT NULL,
            `otp_type` ENUM('email','phone','login','password_reset') NOT NULL,
            `verified_at` TIMESTAMP NULL DEFAULT NULL,
            `expires_at` TIMESTAMP NULL DEFAULT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            CONSTRAINT `fk_user_otps_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "  ✓ Created user_otps table successfully\n";

    echo "\n✓ Schema patching execution completed successfully!\n";

} catch (Exception $e) {
    echo "\n✗ Schema patching failed: " . $e->getMessage() . "\n";
    exit(1);
}
