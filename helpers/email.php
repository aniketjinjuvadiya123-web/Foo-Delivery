<?php
/**
 * Email Helper for Food Delivery Platform
 * Handles sending order notifications, status updates, etc.
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Check if PHPMailer is available
$phpmailer_available = false;
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
    $phpmailer_available = true;
}

/**
 * Send order confirmation email to user
 */
function sendOrderConfirmationEmail($user_email, $user_name, $order_id, $order_details) {
    $to = $user_email;
    $subject = "Order Confirmation #{$order_id} - Food Delivery";
    
    $items_html = '';
    foreach ($order_details['items'] ?? [] as $item) {
        $items_html .= "
            <tr>
                <td style='padding: 12px; border-bottom: 1px solid #eee;'>{$item['name']}</td>
                <td style='padding: 12px; border-bottom: 1px solid #eee; text-align: center;'>{$item['quantity']}</td>
                <td style='padding: 12px; border-bottom: 1px solid #eee; text-align: right;'>₹{$item['price']}</td>
            </tr>
        ";
    }
    
    $html_content = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px 8px 0 0; }
                .content { background: #f9f9f9; padding: 20px; }
                .order-info { background: white; padding: 15px; margin: 15px 0; border-radius: 5px; border-left: 4px solid #667eea; }
                .items-table { width: 100%; border-collapse: collapse; margin: 15px 0; }
                .total { font-size: 18px; font-weight: bold; color: #667eea; }
                .footer { text-align: center; padding: 15px; color: #666; font-size: 12px; }
                .status-badge { display: inline-block; background: #4CAF50; color: white; padding: 5px 15px; border-radius: 20px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>✓ Order Confirmed!</h1>
                    <p>Your order has been placed successfully</p>
                </div>
                
                <div class='content'>
                    <p>Hi {$user_name},</p>
                    
                    <div class='order-info'>
                        <strong>Order ID:</strong> #{$order_id}<br>
                        <strong>Status:</strong> <span class='status-badge'>CONFIRMED</span><br>
                        <strong>Restaurant:</strong> {$order_details['restaurant_name']}<br>
                        <strong>Order Time:</strong> {$order_details['created_at']}<br>
                        <strong>Estimated Delivery:</strong> 30-45 minutes
                    </div>
                    
                    <h3>Order Items:</h3>
                    <table class='items-table'>
                        <thead>
                            <tr style='background: #f0f0f0;'>
                                <th style='padding: 12px; text-align: left;'>Item</th>
                                <th style='padding: 12px; text-align: center;'>Qty</th>
                                <th style='padding: 12px; text-align: right;'>Price</th>
                            </tr>
                        </thead>
                        <tbody>
                            {$items_html}
                        </tbody>
                    </table>
                    
                    <div class='order-info'>
                        <div style='display: flex; justify-content: space-between; margin: 10px 0;'>
                            <span>Subtotal:</span>
                            <span>₹{$order_details['subtotal']}</span>
                        </div>
                        <div style='display: flex; justify-content: space-between; margin: 10px 0;'>
                            <span>Delivery Charge:</span>
                            <span>₹{$order_details['delivery_charge']}</span>
                        </div>
                        <div style='display: flex; justify-content: space-between; margin: 10px 0;'>
                            <span>Tax:</span>
                            <span>₹{$order_details['tax']}</span>
                        </div>
                        <div style='display: flex; justify-content: space-between; border-top: 2px solid #667eea; padding-top: 10px; margin-top: 10px;' class='total'>
                            <span>Total Amount:</span>
                            <span>₹{$order_details['total']}</span>
                        </div>
                    </div>
                    
                    <div class='order-info' style='border-left-color: #FF9800;'>
                        <strong>Delivery Address:</strong><br>
                        {$order_details['delivery_address']}
                    </div>
                    
                    <p style='margin-top: 20px; color: #666;'>
                        You can track your order status in your dashboard. We'll send you updates as your order progresses.
                    </p>
                </div>
                
                <div class='footer'>
                    <p>© 2026 Food Delivery Platform. All rights reserved.</p>
                    <p><a href='#' style='color: #667eea; text-decoration: none;'>Track Order</a> | <a href='#' style='color: #667eea; text-decoration: none;'>Help</a></p>
                </div>
            </div>
        </body>
        </html>
    ";
    
    return sendEmail($to, $subject, $html_content);
}

/**
 * Send order status update email
 */
function sendOrderStatusUpdateEmail($user_email, $user_name, $order_id, $old_status, $new_status) {
    $to = $user_email;
    $subject = "Order #{$order_id} - Status Update: {$new_status}";
    
    $status_messages = [
        'pending' => 'Your order has been received and is being prepared.',
        'confirmed' => 'Your order has been confirmed by the restaurant.',
        'preparing' => 'Your order is being prepared in the kitchen.',
        'ready' => 'Your order is ready and will be picked up for delivery.',
        'out_for_delivery' => 'Your order is on its way! 🚗',
        'delivered' => 'Your order has been delivered. Enjoy your meal!',
        'cancelled' => 'Your order has been cancelled.'
    ];
    
    $status_color = [
        'pending' => '#FF9800',
        'confirmed' => '#2196F3',
        'preparing' => '#FF5722',
        'ready' => '#8BC34A',
        'out_for_delivery' => '#673AB7',
        'delivered' => '#4CAF50',
        'cancelled' => '#f44336'
    ];
    
    $badge_color = $status_color[$new_status] ?? '#666';
    $message = $status_messages[$new_status] ?? 'Your order status has been updated.';
    
    $html_content = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px 8px 0 0; }
                .content { background: #f9f9f9; padding: 20px; }
                .status-update { background: white; padding: 20px; margin: 15px 0; border-radius: 5px; border-left: 4px solid {$badge_color}; }
                .status-badge { display: inline-block; background: {$badge_color}; color: white; padding: 8px 20px; border-radius: 20px; font-weight: bold; }
                .footer { text-align: center; padding: 15px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>📦 Order Status Update</h1>
                </div>
                
                <div class='content'>
                    <p>Hi {$user_name},</p>
                    
                    <div class='status-update'>
                        <p><strong>Order ID:</strong> #{$order_id}</p>
                        <p style='margin-top: 15px; font-size: 18px;'><span class='status-badge'>{$new_status}</span></p>
                        <p style='margin-top: 15px; color: #666;'>{$message}</p>
                    </div>
                    
                    <p>You can track your complete order history in your account dashboard.</p>
                </div>
                
                <div class='footer'>
                    <p>© 2026 Food Delivery Platform. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
    ";
    
    return sendEmail($to, $subject, $html_content);
}

/**
 * Send email notification to restaurant owner about new order
 */
function sendRestaurantOrderNotification($owner_email, $restaurant_name, $order_id, $order_details) {
    $to = $owner_email;
    $subject = "New Order #{$order_id} - {$restaurant_name}";
    
    $items_html = '';
    foreach ($order_details['items'] ?? [] as $item) {
        $items_html .= "
            <tr>
                <td style='padding: 12px; border-bottom: 1px solid #eee;'>{$item['name']}</td>
                <td style='padding: 12px; border-bottom: 1px solid #eee; text-align: center;'>{$item['quantity']}</td>
            </tr>
        ";
    }
    
    $html_content = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px 8px 0 0; }
                .content { background: #f9f9f9; padding: 20px; }
                .order-info { background: white; padding: 15px; margin: 15px 0; border-radius: 5px; border-left: 4px solid #667eea; }
                .items-table { width: 100%; border-collapse: collapse; margin: 15px 0; }
                .footer { text-align: center; padding: 15px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🔔 New Order Received!</h1>
                </div>
                
                <div class='content'>
                    <p>Hi {$restaurant_name} team,</p>
                    
                    <div class='order-info'>
                        <strong>Order ID:</strong> #{$order_id}<br>
                        <strong>Customer Name:</strong> {$order_details['customer_name']}<br>
                        <strong>Phone:</strong> {$order_details['customer_phone']}<br>
                        <strong>Order Time:</strong> {$order_details['created_at']}<br>
                        <strong>Total Amount:</strong> ₹{$order_details['total']}
                    </div>
                    
                    <h3>Order Items:</h3>
                    <table class='items-table'>
                        <thead>
                            <tr style='background: #f0f0f0;'>
                                <th style='padding: 12px; text-align: left;'>Item</th>
                                <th style='padding: 12px; text-align: center;'>Quantity</th>
                            </tr>
                        </thead>
                        <tbody>
                            {$items_html}
                        </tbody>
                    </table>
                    
                    <div class='order-info' style='border-left-color: #FF9800;'>
                        <strong>Delivery Address:</strong><br>
                        {$order_details['delivery_address']}
                    </div>
                    
                    <p style='margin-top: 20px; color: #666;'>
                        Please prepare this order and update the status in your dashboard.
                    </p>
                </div>
                
                <div class='footer'>
                    <p>© 2026 Food Delivery Platform. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
    ";
    
    return sendEmail($to, $subject, $html_content);
}

/**
 * Generic email sender (uses PHP mail or PHPMailer if available)
 * @param string $to Email recipient
 * @param string $subject Email subject
 * @param string $html_content HTML email content
 * @return bool Success status
 */
function sendEmail($to, $subject, $html_content) {
    global $phpmailer_available;
    
    // For now, log emails instead of sending (safe for development)
    // In production, integrate with PHPMailer or SMTP server
    
    $log_dir = __DIR__ . '/../logs';
    if (!is_dir($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    
    $email_log = $log_dir . '/emails.log';
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "\n" . str_repeat("=", 80) . "\n";
    $log_entry .= "[{$timestamp}] Email Sent\n";
    $log_entry .= "To: {$to}\n";
    $log_entry .= "Subject: {$subject}\n";
    $log_entry .= str_repeat("-", 80) . "\n";
    $log_entry .= $html_content . "\n";
    $log_entry .= str_repeat("=", 80) . "\n";
    
    file_put_contents($email_log, $log_entry, FILE_APPEND);
    
    // TODO: Integrate real email sending:
    // 1. Set up PHPMailer or use system mail()
    // 2. Configure SMTP server in production
    // 3. Test email sending with real SMTP credentials
    
    return true;
}

/**
 * Queue email for sending (for async processing)
 */
function queueEmail($to, $subject, $html_content, $type = 'order') {
    // TODO: Implement email queue table in database
    // This allows for retry logic and async sending
    return true;
}
