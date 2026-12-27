<?php
/**
 * Razorpay pure-PHP cURL Integration Helper
 * Provides order creation, signature verification, and refund support.
 */

require_once __DIR__ . '/../db.php';

/**
 * Get Razorpay config values
 */
function getRazorpayConfig()
{
    static $config = null;
    if ($config === null) {
        $path = __DIR__ . '/../config/razorpay.php';
        if (file_exists($path)) {
            $config = require $path;
        } else {
            // Fallback default structure
            $config = [
                'key_id' => 'rzp_test_hiren_demo_id',
                'key_secret' => 'demo_secret_key_antigravity',
                'mode' => 'test'
            ];
        }
    }
    return $config;
}

/**
 * Call Razorpay API endpoints via cURL
 */
function callRazorpayAPI($endpoint, $method = 'POST', $data = [])
{
    $config = getRazorpayConfig();
    $url = 'https://api.razorpay.com/v1/' . ltrim($endpoint, '/');
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, $config['key_id'] . ':' . $config['key_secret']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    if (strtoupper($method) === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    } else {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
    }
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        error_log('Razorpay API cURL Error: ' . $error);
        return false;
    }
    
    $decoded = json_decode($response, true);
    if ($http_code >= 400) {
        error_log('Razorpay API Error Response: ' . $response);
        return [
            'error' => true,
            'status' => $http_code,
            'message' => $decoded['error']['description'] ?? 'Razorpay API failure'
        ];
    }
    
    return $decoded;
}

/**
 * Create a Razorpay Order
 * @param float $amount - amount in INR
 * @param string $receipt - receipt identifier (e.g. order_id)
 * @return string|false - returns Razorpay Order ID or false
 */
function createRazorpayOrder($amount, $receipt)
{
    $amountInPaise = round($amount * 100);
    $data = [
        'amount' => $amountInPaise,
        'currency' => 'INR',
        'receipt' => 'receipt_' . $receipt,
        'payment_capture' => 1 // auto-capture payment
    ];
    
    $response = callRazorpayAPI('orders', 'POST', $data);
    if ($response && !isset($response['error'])) {
        return $response['id']; // Razorpay Order ID
    }
    return false;
}

/**
 * Verify Razorpay payment signature
 */
function verifyRazorpaySignature($razorpayOrderId, $razorpayPaymentId, $razorpaySignature)
{
    $config = getRazorpayConfig();
    $generatedSignature = hash_hmac(
        'sha256',
        $razorpayOrderId . '|' . $razorpayPaymentId,
        $config['key_secret']
    );
    return hash_equals($generatedSignature, $razorpaySignature);
}

/**
 * Initiate Refund via Razorpay API
 * @param string $paymentId - Razorpay Payment ID to refund
 * @param float|null $amount - Refund amount in INR (null for full refund)
 * @return array|false
 */
function refundRazorpayPayment($paymentId, $amount = null)
{
    $data = [];
    if ($amount !== null) {
        $data['amount'] = round($amount * 100); // convert to paise
    }
    
    $response = callRazorpayAPI("payments/{$paymentId}/refund", 'POST', $data);
    if ($response && !isset($response['error'])) {
        return $response; // Return success payload
    }
    return false;
}
