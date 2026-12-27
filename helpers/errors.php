<?php
/**
 * Error Handling & Logging
 * Centralized error handling, logging, and JSON responses
 * 
 * Usage:
 *   - apiError($message, $code, $status) - return error JSON
 *   - apiSuccess($data, $status) - return success JSON
 *   - logError($message, $context) - log error
 */

/**
 * Log error to file with context
 * @param string $message - error message
 * @param array $context - additional context (e.g., user_id, ip, endpoint)
 */
function logError($message, $context = [])
{
    $logDir = __DIR__ . '/../logs';
    
    // Create logs directory if doesn't exist
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logFile = $logDir . '/error.log';
    $timestamp = date('Y-m-d H:i:s');
    $contextStr = !empty($context) ? ' | Context: ' . json_encode($context) : '';
    $logMessage = "[$timestamp] $message$contextStr\n";
    
    error_log($logMessage, 3, $logFile);
}

/**
 * Return API error response
 * @param string $message - error message to user
 * @param string $code - error code for debugging
 * @param int $status - HTTP status code
 * @param array $extra - additional data to include
 */
function apiError($message, $code = 'ERROR', $status = 400, $extra = [])
{
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($status);
    
    $response = array_merge([
        'success' => false,
        'error' => $message,
        'code' => $code
    ], $extra);
    
    echo json_encode($response);
    exit;
}

/**
 * Return API success response
 * @param array|mixed $data - data to return
 * @param int $status - HTTP status code
 * @param string $message - optional success message
 */
function apiSuccess($data = [], $status = 200, $message = 'Success')
{
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($status);
    
    if (is_array($data)) {
        $response = array_merge([
            'success' => true,
            'message' => $message
        ], $data);
    } else {
        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data
        ];
    }
    
    echo json_encode($response);
    exit;
}

/**
 * Validate required POST/GET parameters
 * @param array $required - array of required field names
 * @param array $input - input data (usually $_POST or $_GET)
 * @throws Exception
 */
function validateRequired($required, $input)
{
    foreach ($required as $field) {
        if (!isset($input[$field]) || $input[$field] === '') {
            throw new Exception("Missing required field: $field");
        }
    }
}

/**
 * Sanitize input string
 * @param string $input - raw input
 * @return string - sanitized output
 */
function sanitizeInput($input)
{
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Get client IP address
 * @return string
 */
function getClientIP()
{
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    }
    return $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
}

/**
 * Get request information for logging
 * @return array
 */
function getRequestInfo()
{
    return [
        'method' => $_SERVER['REQUEST_METHOD'],
        'endpoint' => $_SERVER['REQUEST_URI'] ?? 'UNKNOWN',
        'ip' => getClientIP(),
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN'
    ];
}
