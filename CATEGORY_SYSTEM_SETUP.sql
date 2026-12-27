-- ============================================================
-- Category System Setup - Execute these queries in order
-- ============================================================

-- 1. Create global categories table (if not already created via schema migration)
-- This table stores simple categories like Veg and Non-Veg

CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL UNIQUE,
  `description` TEXT DEFAULT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX `idx_categories_status` ON `categories` (`status`);

-- 2. Add global_category_id column to food_items if it doesn't exist
-- This allows each food item to have a global category (Veg/Non-Veg)

ALTER TABLE `food_items` 
ADD COLUMN `global_category_id` INT UNSIGNED DEFAULT NULL AFTER `category_id`,
ADD CONSTRAINT `fk_food_global_category`
FOREIGN KEY (`global_category_id`) REFERENCES `categories`(`id`)
ON DELETE SET NULL ON UPDATE CASCADE;

CREATE INDEX `idx_food_global_category` ON `food_items` (`global_category_id`);

-- 3. Insert default categories (Veg and Non-Veg)
-- Only insert if they don't already exist

INSERT IGNORE INTO `categories` (`name`, `description`, `status`) 
VALUES 
  ('Veg', 'Vegetarian items', 'active'),
  ('Non-Veg', 'Non-vegetarian items', 'active');

-- 4. Verify categories were created
SELECT id, name, status FROM categories WHERE status = 'active' ORDER BY name;

-- ============================================================
-- Notes:
-- ============================================================
-- 
-- After running these queries:
-- 1. Categories table will be created with Veg and Non-Veg
-- 2. food_items table will have global_category_id column
-- 3. All new menu items MUST select a category
-- 4. Categories are loaded via api/get_categories.php
-- 5. Categories dropdown in owner dashboard is populated automatically
--
-- To verify everything worked:
-- - Visit http://localhost/owner-dashboard.php
-- - Add a new menu item
-- - Category dropdown should show Veg and Non-Veg options
-- - Menu item must be saved with selected category
--
-- ============================================================
