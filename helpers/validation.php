<?php
/**
 * Input Validation Helpers
 * Comprehensive validation functions for common inputs
 */

/**
 * Validate email format
 * @param string $email - email to validate
 * @return bool
 */
function validate_email($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate positive integer
 * @param mixed $value - value to validate
 * @return bool
 */
function validate_positive_int($value)
{
    return is_numeric($value) && (int)$value > 0;
}

/**
 * Validate positive decimal/price
 * @param mixed $value - value to validate
 * @param int $decimals - number of decimals allowed
 * @return bool
 */
function validate_price($value, $decimals = 2)
{
    if (!is_numeric($value)) {
        return false;
    }
    
    $value = (float)$value;
    if ($value <= 0) {
        return false;
    }
    
    // Check decimal places
    $parts = explode('.', $value);
    if (isset($parts[1]) && strlen($parts[1]) > $decimals) {
        return false;
    }
    
    return true;
}

/**
 * Validate quantity (positive integer, typically 1-100)
 * @param mixed $quantity - quantity to validate
 * @param int $max - maximum allowed quantity
 * @return bool
 */
function validate_quantity($quantity, $max = 100)
{
    if (!validate_positive_int($quantity)) {
        return false;
    }
    
    return (int)$quantity <= $max;
}

/**
 * Validate name/text field
 * @param string $value - value to validate
 * @param int $min - minimum length
 * @param int $max - maximum length
 * @return bool
 */
function validate_name($value, $min = 2, $max = 191)
{
    $value = trim($value);
    $length = strlen($value);
    return $length >= $min && $length <= $max;
}

/**
 * Validate password strength
 * @param string $password - password to validate
 * @return array - ['valid' => bool, 'errors' => array]
 */
function validate_password($password)
{
    $errors = [];
    
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters';
    }
    
    if (strlen($password) > 128) {
        $errors[] = 'Password is too long (max 128 characters)';
    }
    
    // Optional: enforce strong passwords (uncomment if needed)
    // if (!preg_match('/[A-Z]/', $password)) {
    //     $errors[] = 'Password must contain at least one uppercase letter';
    // }
    // if (!preg_match('/[0-9]/', $password)) {
    //     $errors[] = 'Password must contain at least one digit';
    // }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

/**
 * Validate enum/select field
 * @param mixed $value - value to validate
 * @param array $allowedValues - array of allowed values
 * @return bool
 */
function validate_enum($value, $allowedValues)
{
    return in_array($value, $allowedValues);
}

/**
 * Validate URL
 * @param string $url - URL to validate
 * @return bool
 */
function validate_url($url)
{
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

/**
 * Sanitize string input
 * @param string $input - raw input string
 * @return string - sanitized output
 */
function sanitize_string($input)
{
    $input = trim($input);
    $input = stripslashes($input);
    $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    return $input;
}

/**
 * Sanitize integer input
 * @param mixed $input - raw input
 * @return int|null - sanitized integer or null
 */
function sanitize_int($input)
{
    $value = filter_var($input, FILTER_VALIDATE_INT);
    return $value !== false ? (int)$value : null;
}

/**
 * Sanitize float input
 * @param mixed $input - raw input
 * @return float|null - sanitized float or null
 */
function sanitize_float($input)
{
    $value = filter_var($input, FILTER_VALIDATE_FLOAT);
    return $value !== false ? (float)$value : null;
}

/**
 * Sanitize email input
 * @param string $input - raw email
 * @return string|null - sanitized email or null
 */
function sanitize_email($input)
{
    $email = trim($input);
    $email = filter_var($email, FILTER_VALIDATE_EMAIL);
    return $email !== false ? strtolower($email) : null;
}

/**
 * Sanitize phone number (remove non-numeric characters)
 * @param string $input - raw phone number
 * @return string|null - sanitized phone or null
 */
function sanitize_phone($input)
{
    $phone = trim($input);
    $phone = preg_replace('/[^0-9+\-\s()]/', '', $phone);
    return !empty($phone) ? $phone : null;
}

/**
 * Sanitize URL
 * @param string $input - raw URL
 * @return string|null - sanitized URL or null
 */
function sanitize_url($input)
{
    $url = trim($input);
    $url = filter_var($url, FILTER_SANITIZE_URL);
    return filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
}

/**
 * Ensure condition is true, exit if false
 * @param bool $condition - condition to check
 * @param string $message - error message
 * @param int $statusCode - HTTP status code
 */
function ensure($condition, $message = 'Validation failed', $statusCode = 400)
{
    if (!$condition) {
        // Check if API request
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        
        if (stripos($accept, 'application/json') !== false) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code($statusCode);
            echo json_encode(['success' => false, 'error' => $message]);
            exit;
        }
        
        http_response_code($statusCode);
        echo htmlspecialchars($message);
        exit;
    }
}

