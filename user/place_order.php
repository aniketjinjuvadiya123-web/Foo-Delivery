<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../middleware/auth.php';

requireLogin(); // any logged-in user

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$restaurant_id = (int)($input['restaurant_id'] ?? 0);
$items = $input['items'] ?? [];

if (!$restaurant_id || !is_array($items) || count($items) === 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing restaurant or items']);
    exit;
}

try {
    $pdo = getPDO();
    $pdo->beginTransaction();

    // Verify restaurant exists
    $stmt = $pdo->prepare('SELECT id, owner_id FROM restaurants WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $restaurant_id]);
    $rest = $stmt->fetch();
    if (!$rest) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['error' => 'Restaurant not found']);
        exit;
    }

    $total = 0.0;
    $orderItemsData = [];

    // Validate items and compute total
    $fstmt = $pdo->prepare('SELECT id, price FROM food_items WHERE id = :id AND restaurant_id = :rid AND status = "active" LIMIT 1');
    foreach ($items as $it) {
        $fid = (int)($it['id'] ?? 0);
        $qty = max(1, (int)($it['quantity'] ?? 1));
        if (!$fid) continue;
        $fstmt->execute([':id' => $fid, ':rid' => $restaurant_id]);
        $row = $fstmt->fetch();
        if (!$row) {
            $pdo->rollBack();
            http_response_code(400);
            echo json_encode(['error' => 'Invalid item in order']);
            exit;
        }
        $price = (float)$row['price'];
        $total += $price * $qty;
        $orderItemsData[] = ['food_item_id' => $fid, 'quantity' => $qty, 'price' => $price];
    }

    if (count($orderItemsData) === 0) {
        $pdo->rollBack();
        http_response_code(400);
        echo json_encode(['error' => 'No valid items in order']);
        exit;
    }

    // Insert order
    $ostmt = $pdo->prepare('INSERT INTO orders (user_id, restaurant_id, total_amount, status) VALUES (:uid, :rid, :total, :status)');
    $ostmt->execute([':uid' => getUserId(), ':rid' => $restaurant_id, ':total' => $total, ':status' => 'pending']);
    $orderId = (int)$pdo->lastInsertId();

    // Insert order_items
    $istmt = $pdo->prepare('INSERT INTO order_items (order_id, food_item_id, quantity, price) VALUES (:oid, :fid, :qty, :price)');
    foreach ($orderItemsData as $oi) {
        $istmt->execute([':oid' => $orderId, ':fid' => $oi['food_item_id'], ':qty' => $oi['quantity'], ':price' => $oi['price']]);
    }

    // Create notification for owner
    $nstmt = $pdo->prepare('INSERT INTO notifications (owner_id, message) VALUES (:owner_id, :message)');
    $msg = sprintf('New order #%d received for your restaurant (%.2f)', $orderId, $total);
    $nstmt->execute([':owner_id' => $rest['owner_id'], ':message' => $msg]);

    $pdo->commit();

    echo json_encode(['success' => true, 'order_id' => $orderId]);
    exit;

} catch (Exception $e) {
    if ($pdo && $pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Server error', 'message' => $e->getMessage()]);
    exit;
}
