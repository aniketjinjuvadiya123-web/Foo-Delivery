<?php
/**
 * Place Order Endpoint
 * Creates order from cart and processes payment
 * Method: POST
 * Required: user_id (session), address_id, payment_method
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';

header('Content-Type: application/json');

try {
    // Verify user is logged in
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Not logged in', 'code' => 'NOT_LOGGED_IN']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $user_id = (int)$_SESSION['user_id'];
    $address_id = (int)($input['address_id'] ?? 0);
    $payment_method = $input['payment_method'] ?? 'cod'; // cod, card, upi, etc.

    // Validate inputs
    if ($address_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid address', 'code' => 'INVALID_ADDRESS']);
        exit;
    }

    $pdo = getPDO();

    // Start transaction
    $pdo->beginTransaction();

    try {
        // 1. Get user's cart
        $stmt = $pdo->prepare('SELECT id FROM cart WHERE user_id = ?');
        $stmt->execute([$user_id]);
        $cart = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$cart) {
            throw new Exception('Cart not found');
        }

        $cart_id = (int)$cart['id'];

        // 2. Get cart items
        $stmt = $pdo->prepare('
            SELECT ci.food_item_id, ci.quantity, fi.price, fi.restaurant_id
            FROM cart_items ci
            JOIN food_items fi ON ci.food_item_id = fi.id
            WHERE ci.cart_id = ?
        ');
        $stmt->execute([$cart_id]);
        $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($cart_items) === 0) {
            throw new Exception('Cart is empty');
        }

        // 3. Get delivery address and verify it belongs to user
        $stmt = $pdo->prepare('SELECT * FROM delivery_addresses WHERE id = ? AND user_id = ?');
        $stmt->execute([$address_id, $user_id]);
        $address = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$address) {
            throw new Exception('Invalid delivery address');
        }

        // Format address
        $delivery_address = $address['address_line1'];
        if (!empty($address['address_line2'])) {
            $delivery_address .= ', ' . $address['address_line2'];
        }
        $delivery_address .= ', ' . $address['city'] . ', ' . $address['state'] . ' ' . $address['zip_code'];

        // 4. Calculate order total
        $subtotal = 0;
        $restaurant_id = null; // Will use the restaurant from first item (or handle multiple restaurants)

        foreach ($cart_items as $item) {
            $subtotal += (float)$item['price'] * (int)$item['quantity'];
            if ($restaurant_id === null) {
                $restaurant_id = (int)$item['restaurant_id'];
            }
        }

        $delivery_charge = 50;
        $gst = $subtotal * 0.05; // 5% GST
        $total_amount = $subtotal + $delivery_charge + $gst;

        // 5. Create order
        $stmt = $pdo->prepare('
            INSERT INTO orders (user_id, restaurant_id, total_amount, delivery_address, status)
            VALUES (?, ?, ?, ?, ?)
        ');
        $stmt->execute([$user_id, $restaurant_id, $total_amount, $delivery_address, 'pending']);
        $order_id = $pdo->lastInsertId();

        // 6. Create order items
        $stmt = $pdo->prepare('
            INSERT INTO order_items (order_id, food_item_id, quantity, price)
            VALUES (?, ?, ?, ?)
        ');

        foreach ($cart_items as $item) {
            $stmt->execute([
                $order_id,
                (int)$item['food_item_id'],
                (int)$item['quantity'],
                (float)$item['price']
            ]);
        }

        // 7. Create payment record
        $payment_status = ($payment_method === 'cod') ? 'pending' : 'pending';
        $stmt = $pdo->prepare('
            INSERT INTO payments (order_id, user_id, amount, payment_method, payment_status)
            VALUES (?, ?, ?, ?, ?)
        ');
        $stmt->execute([$order_id, $user_id, $total_amount, $payment_method, $payment_status]);

        // 8. Clear user's cart
        $stmt = $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ?');
        $stmt->execute([$cart_id]);

        // 9. Send notification to restaurant owner
        $owner_stmt = $pdo->prepare('SELECT owner_id FROM restaurants WHERE id = ?');
        $owner_stmt->execute([$restaurant_id]);
        $owner = $owner_stmt->fetch(PDO::FETCH_ASSOC);

        if ($owner) {
            $owner_id = (int)$owner['owner_id'];
            $notif_stmt = $pdo->prepare('
                INSERT INTO notifications (owner_id, message)
                VALUES (?, ?)
            ');
            $notif_stmt->execute([$owner_id, 'New order #' . $order_id . ' received']);
        }

        // Commit transaction
        $pdo->commit();

        // Return success with order details and redirect URL
        echo json_encode([
            'success' => true,
            'message' => 'Order placed successfully',
            'order_id' => (int)$order_id,
            'payment_method' => $payment_method,
            'total_amount' => (float)$total_amount,
            'redirect_url' => 'payments.php?order_id=' . $order_id . '&method=' . urlencode($payment_method)
        ]);

    } catch (Exception $e) {
        // Rollback on error
        $pdo->rollBack();
        throw $e;
    }

} catch (Exception $e) {
    error_log('Place order error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'code' => 'ORDER_FAILED'
    ]);
}
