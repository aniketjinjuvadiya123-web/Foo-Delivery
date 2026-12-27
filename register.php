<?php
// Error handling - disable error display, log errors instead
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/php-errors.log');
error_reporting(E_ALL);

/**
 * User Registration Form Handler
 * Accepts both form POST and JSON API requests
 * Automatically logs in user after successful registration
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers/response.php';
require_once __DIR__ . '/helpers/validation.php';

$error = '';

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Detect if JSON or form POST
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $isJson = stripos($contentType, 'application/json') !== false;
    
    if ($isJson) {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
    } else {
        $data = $_POST;
    }

    $name = trim($data["name"] ?? "");
    $email = strtolower(trim($data["email"] ?? ""));
    $password = $data["password"] ?? "";
    $password_confirm = $data["password_confirm"] ?? "";
    $role = $data["role"] ?? 'user';

    // Validation
    if ($name === "" || $email === "" || $password === "") {
        $error = "All fields are required";
        if ($isJson) {
            json_response(['success' => false, 'error' => $error], 400);
        }
    } elseif (strlen($name) < 2) {
        $error = "Name must be at least 2 characters";
        if ($isJson) {
            json_response(['success' => false, 'error' => $error], 400);
        }
    } elseif (!validate_email($email)) {
        $error = "Invalid email address";
        if ($isJson) {
            json_response(['success' => false, 'error' => $error], 400);
        }
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters";
        if ($isJson) {
            json_response(['success' => false, 'error' => $error], 400);
        }
    } elseif ($password !== $password_confirm) {
        $error = "Passwords do not match";
        if ($isJson) {
            json_response(['success' => false, 'error' => $error], 400);
        }
    } else {
        try {
            $pdo = getPDO();
            
            // Check if email already exists
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                $error = "Email already registered";
                if ($isJson) {
                    json_response(['success' => false, 'error' => $error], 409);
                }
            } else {
                // Hash password using bcrypt
                $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                
                // Ensure role is allowed (only 'user' or 'owner')
                $allowedRoles = ['user', 'owner'];
                if (!in_array($role, $allowedRoles)) {
                  $role = 'user';
                }

                // Insert new user
                $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())');
                
                if ($stmt->execute([$name, $email, $hash, $role])) {
                  $user_id = (int)$pdo->lastInsertId();
                    
                  // Auto-login: set session variables
                  $_SESSION['user_id'] = $user_id;
                  $_SESSION['name'] = $name;
                  $_SESSION['email'] = $email;
                  $_SESSION['role'] = $role;
                  $_SESSION['logged_in'] = true;
                    
                    // API response
                    if ($isJson) {
                      json_response([
                        'success' => true,
                        'message' => 'Registration successful',
                        'user' => [
                          'id' => $user_id,
                          'name' => $name,
                          'email' => $email,
                          'role' => $role
                        ],
                        'redirect' => $role === 'owner' ? 'owner-dashboard.php' : 'food.php'
                      ], 201);
                    }

                    // Form POST - redirect based on role
                    if ($role === 'owner') {
                      header("Location: owner-dashboard.php");
                    } else {
                      header("Location: food.php");
                    }
                    exit;
                } else {
                    $error = "Registration failed. Please try again.";
                    if ($isJson) {
                        json_response(['success' => false, 'error' => $error], 500);
                    }
                }
            }
        } catch (Exception $e) {
            error_log('Register error: ' . $e->getMessage());
            $error = "Registration failed. Please try again later.";
            if ($isJson) {
                json_response(['success' => false, 'error' => $error], 500);
            }
        }
    }
}

?>
<!DOCTYPE html>
<html>
<head>
  <title>Register - Food Delivery</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="animations.css">
  <link rel="stylesheet" href="components.css">
  <style>
    .error-message {
      color: #dc2626;
      font-size: 0.875rem;
      margin-top: 0.5rem;
    }
    .register-container {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    }
  </style>
</head>
<body class="bg-gray-50">

<div class="register-container">
  <div class="w-full max-w-md">
    <div class="bg-white rounded-2xl shadow-2xl p-8 fade-in">
      <!-- Header -->
      <div class="text-center mb-8">
        <div class="text-5xl mb-4">🎉</div>
        <h2 class="text-3xl font-bold text-gray-900">Create Account</h2>
        <p class="text-gray-600 mt-2">Join our food delivery platform</p>
      </div>

      <!-- Error Message -->
      <?php if (!empty($error)): ?>
        <div class="error-message mb-4 p-4 bg-red-50 border border-red-200 rounded-lg">
          ❌ <?php echo htmlspecialchars($error); ?>
        </div>
      <?php endif; ?>

      <!-- Registration Form -->
      <form action="register.php" method="POST" class="space-y-4">
        <!-- Full Name Input -->
        <div>
          <label class="block text-gray-700 font-semibold mb-2">Full Name</label>
          <input 
            name="name" 
            placeholder="John Doe" 
            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-pink-500"
            required
          >
        </div>

        <!-- Email Input -->
        <div>
          <label class="block text-gray-700 font-semibold mb-2">Email Address</label>
          <input 
            name="email" 
            placeholder="you@example.com" 
            type="email" 
            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-pink-500"
            required
          >
        </div>

        <!-- Role Select -->
        <div>
          <label class="block text-gray-700 font-semibold mb-2">Account Type</label>
          <select name="role" class="w-full px-4 py-2 border border-gray-300 rounded-lg" aria-label="Account type">
            <option value="user" selected>Customer (default)</option>
            <option value="owner">Restaurant Owner</option>
          </select>
          <p class="text-xs text-gray-500 mt-1">Choose "Restaurant Owner" if you want to manage restaurants and orders.</p>
        </div>

        <!-- Password Input -->
        <div>
          <label class="block text-gray-700 font-semibold mb-2">Password</label>
          <input 
            name="password" 
            type="password" 
            placeholder="Create a strong password" 
            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-pink-500"
            minlength="6"
            required
          >
          <p class="text-xs text-gray-500 mt-1">Password must be at least 6 characters</p>
        </div>

        <!-- Confirm Password Input -->
        <div>
          <label class="block text-gray-700 font-semibold mb-2">Confirm Password</label>
          <input 
            name="password_confirm" 
            type="password" 
            placeholder="Confirm your password" 
            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-pink-500"
            minlength="6"
            required
          >
        </div>

        <!-- Terms & Conditions -->
        <div class="flex items-center">
          <input type="checkbox" id="terms" class="w-4 h-4 rounded" required>
          <label for="terms" class="ml-2 text-sm text-gray-700">
            I agree to the Terms of Service
          </label>
        </div>

        <!-- Register Button -->
        <button 
          type="submit" 
          class="w-full bg-pink-600 text-white font-bold text-lg py-3 rounded-lg hover:bg-pink-700 transition mt-6"
        >
          Create Account
        </button>
      </form>

      <!-- Login Link -->
      <p class="text-center mt-6 text-gray-600">
        Already have an account? 
        <a href="login.php" class="text-pink-600 hover:text-pink-700 font-bold">Sign in</a>
      </p>
    </div>

    <!-- Footer Text -->
    <div class="text-center mt-8 text-white text-sm">
      <p>© 2026 Food Delivery. All rights reserved.</p>
    </div>
  </div>
</div>
</body>
</html>
