<?php
// Error handling - disable error display, log errors instead
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/php-errors.log');
error_reporting(E_ALL);

/**
 * Login Form Handler
 * Accepts both form POST and JSON API requests
 * Redirects to appropriate dashboard after successful login
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers/response.php';
require_once __DIR__ . '/helpers/validation.php';

$error = '';
$success = false;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Detect if JSON or form POST
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $isJson = stripos($contentType, 'application/json') !== false;
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $wantsJson = stripos($accept, 'application/json') !== false;
    
    if ($isJson) {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
    } else {
        $data = $_POST;
    }

    $email = strtolower(trim($data['email'] ?? ''));
    $password = $data['password'] ?? '';

    // Validation
    if (!$email || !$password) {
        $error = "Email and password are required";
        if ($isJson || $wantsJson) {
            json_response(['success' => false, 'error' => $error], 400);
        }
    } else {
        try {
            $pdo = getPDO();
            
            // Fetch user from database
            $stmt = $pdo->prepare('SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            // Verify password
            if (!$user || !password_verify($password, $user['password'])) {
                $error = "Invalid email or password";
                if ($isJson || $wantsJson) {
                    json_response(['success' => false, 'error' => $error], 401);
                }
            } else {
                // Successfully authenticated - set all session variables
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['logged_in'] = true;
                
                // Update last login timestamp
                $stmt = $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = ?');
                $stmt->execute([(int)$user['id']]);
                
                // API response
                if ($isJson || $wantsJson) {
                    unset($user['password']);
                    json_response([
                        'success' => true,
                        'message' => 'Login successful',
                        'user' => $user,
                        'redirect' => ($user['role'] === 'admin') ? 'admin-panel.php' : 'food.php'
                    ], 200);
                }
                
                // Form POST - redirect based on role
                if ($user['role'] === 'admin') {
                    header('Location: admin-panel.php');
                    exit;
                } elseif ($user['role'] === 'owner') {
                    header('Location: owner-dashboard.php');
                    exit;
                } else {
                    // Regular user - redirect to homepage
                    header('Location: index.php');
                    exit;
                }
            }
        } catch (Exception $e) {
            error_log('Login DB error: ' . $e->getMessage());
            $error = "Server error. Please try again later.";
            if ($isJson || $wantsJson) {
                json_response(['success' => false, 'error' => $error], 500);
            }
        }
    }
}

?>
<!DOCTYPE html>
<html>
<head>
  <title>Login - Food Delivery</title>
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
    .success-message {
      color: #16a34a;
      font-size: 0.875rem;
      margin-top: 0.5rem;
    }
    .login-container {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }
  </style>
</head>
<body class="bg-gray-50">

<div class="login-container">
  <div class="w-full max-w-md">
    <div class="bg-white rounded-2xl shadow-2xl p-8 fade-in">
      <!-- Header -->
      <div class="text-center mb-8">
        <div class="text-5xl mb-4">🍽️</div>
        <h2 class="text-3xl font-bold text-gray-900">Welcome Back</h2>
        <p class="text-gray-600 mt-2">Sign in to your account</p>
      </div>

      <!-- Error Message -->
      <?php if (!empty($error)): ?>
        <div class="error-message mb-4 p-4 bg-red-50 border border-red-200 rounded-lg">
          ❌ <?php echo htmlspecialchars($error); ?>
        </div>
      <?php endif; ?>

      <!-- Login Form -->
      <form method="POST" action="login.php" class="space-y-4">
        <!-- Email Input -->
        <div>
          <label class="block text-gray-700 font-semibold mb-2">Email Address</label>
          <input 
            name="email" 
            type="email" 
            placeholder="you@example.com" 
            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500" 
            required
          >
        </div>

        <!-- Password Input -->
        <div>
          <label class="block text-gray-700 font-semibold mb-2">Password</label>
          <input 
            name="password" 
            type="password" 
            placeholder="Enter your password" 
            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500" 
            required
          >
        </div>

        <!-- Remember & Forgot -->
        <div class="flex items-center justify-between text-sm">
          <label class="flex items-center cursor-pointer">
            <input type="checkbox" class="w-4 h-4 rounded" name="remember">
            <span class="ml-2 text-gray-700">Remember me</span>
          </label>
          <a href="#" class="text-purple-600 hover:text-purple-700 font-medium">Forgot password?</a>
        </div>

        <!-- Login Button -->
        <button 
          type="submit" 
          class="w-full bg-purple-600 text-white font-bold text-lg py-3 rounded-lg hover:bg-purple-700 transition mt-6"
        >
          Sign In
        </button>
      </form>

      <!-- Divider -->
      <div class="flex items-center my-6">
        <div class="flex-1 border-t border-gray-300"></div>
        <span class="px-4 text-gray-500 text-sm">or</span>
        <div class="flex-1 border-t border-gray-300"></div>
      </div>

      <!-- Sign Up Link -->
      <p class="text-center mt-6 text-gray-600">
        Don't have an account? 
        <a href="register.php" class="text-purple-600 hover:text-purple-700 font-bold">Create one</a>
      </p>

      <!-- Guest Access -->
      <div class="mt-6 p-4 bg-blue-50 border border-blue-200 rounded-lg text-center">
        <p class="text-sm text-gray-600">Want to browse first?</p>
        <a href="restaurants.php" class="text-blue-600 hover:text-blue-700 font-medium">Browse Restaurants</a>
      </div>
    </div>

    <!-- Footer Text -->
    <div class="text-center mt-8 text-white text-sm">
      <p>© 2026 Food Delivery. All rights reserved.</p>
    </div>
  </div>
</div>


</body>
</html>
