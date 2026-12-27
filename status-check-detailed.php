<?php
/**
 * System Status Check
 * Verifies all critical components are working
 */

header('Content-Type: application/json; charset=utf-8');

try {
    require_once __DIR__ . '/db.php';
    
    $pdo = getPDO();
    $results = [
        'database' => [],
        'tables' => [],
        'errors' => []
    ];
    
    // Test database connection
    try {
        $pdo->query("SELECT 1");
        $results['database']['connected'] = true;
        $results['database']['status'] = 'OK';
    } catch (Exception $e) {
        $results['database']['connected'] = false;
        $results['database']['error'] = $e->getMessage();
    }
    
    // Check critical tables
    $tables = ['users', 'restaurants', 'categories', 'food_items', 'cart', 'orders'];
    
    foreach ($tables as $table) {
        try {
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM `$table`");
            $row = $stmt->fetch();
            $results['tables'][$table] = [
                'exists' => true,
                'rows' => (int)$row['count']
            ];
        } catch (Exception $e) {
            $results['tables'][$table] = [
                'exists' => false,
                'error' => $e->getMessage()
            ];
            $results['errors'][] = "Table '$table' missing or inaccessible";
        }
    }
    
    // Check if categories are seeded
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM categories");
        $row = $stmt->fetch();
        $catCount = (int)$row['count'];
        
        if ($catCount === 0) {
            $results['warnings'][] = "No categories found. Run init_categories.php to create default categories (Veg/Non-Veg)";
        } else {
            $results['categories_seeded'] = true;
            $results['category_count'] = $catCount;
        }
    } catch (Exception $e) {
        $results['errors'][] = "Error checking categories: " . $e->getMessage();
    }
    
    // Final status
    $hasErrors = !empty($results['errors']);
    $results['status'] = $hasErrors ? 'INCOMPLETE' : 'OK';
    
    http_response_code($hasErrors ? 500 : 200);
    echo json_encode($results, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'ERROR',
        'error' => $e->getMessage(),
        'message' => 'Failed to check system status'
    ], JSON_PRETTY_PRINT);
}
?>
