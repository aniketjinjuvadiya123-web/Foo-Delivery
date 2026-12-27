<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - Food Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="animations.css">
    <link rel="stylesheet" href="components.css">
</head>
<body class="bg-gray-50">

<?php include __DIR__ . '/includes/header.php'; ?>

<div class="max-w-6xl mx-auto py-12 px-4">
    <div class="text-center mb-12">
        <h1 class="text-5xl font-bold mb-4">🍽️ About Us</h1>
        <p class="text-xl text-gray-600">Delivering happiness, one meal at a time</p>
    </div>

    <!-- Mission Section -->
    <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
        <h2 class="text-3xl font-bold mb-6 text-center">Our Mission</h2>
        <p class="text-gray-700 text-lg leading-relaxed text-center max-w-3xl mx-auto">
            At Food Delivery, we believe that great food should be accessible to everyone, anytime, anywhere. Our mission is to connect food lovers with their favorite restaurants, making it easy and convenient to enjoy delicious meals delivered right to your doorstep.
        </p>
    </div>

    <!-- Story Section -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-12">
        <div class="bg-gradient-to-br from-red-50 to-orange-50 rounded-xl p-8">
            <h3 class="text-2xl font-bold mb-4">Our Story</h3>
            <p class="text-gray-700 leading-relaxed">
                Founded with a simple vision - to revolutionize food delivery in India. We started as a small team passionate about food and technology, and today we're proud to serve thousands of customers across the country.
            </p>
        </div>
        <div class="bg-gradient-to-br from-blue-50 to-indigo-50 rounded-xl p-8">
            <h3 class="text-2xl font-bold mb-4">Our Values</h3>
            <ul class="text-gray-700 space-y-2">
                <li>✓ Quality food and service</li>
                <li>✓ Customer satisfaction first</li>
                <li>✓ Fast and reliable delivery</li>
                <li>✓ Supporting local restaurants</li>
                <li>✓ Innovation and technology</li>
            </ul>
        </div>
    </div>

    <!-- Features Section -->
    <div class="mb-12">
        <h2 class="text-3xl font-bold mb-8 text-center">Why Choose Us?</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <div class="text-5xl mb-4">🚀</div>
                <h3 class="text-xl font-bold mb-3">Fast Delivery</h3>
                <p class="text-gray-600">Get your food delivered in 30-40 minutes, guaranteed fresh and hot.</p>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <div class="text-5xl mb-4">🍕</div>
                <h3 class="text-xl font-bold mb-3">Wide Selection</h3>
                <p class="text-gray-600">Choose from hundreds of restaurants and thousands of dishes.</p>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <div class="text-5xl mb-4">💳</div>
                <h3 class="text-xl font-bold mb-3">Easy Payment</h3>
                <p class="text-gray-600">Multiple payment options including COD, cards, UPI, and wallets.</p>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <div class="text-5xl mb-4">⭐</div>
                <h3 class="text-xl font-bold mb-3">Quality Assured</h3>
                <p class="text-gray-600">We partner only with verified restaurants for quality food.</p>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <div class="text-5xl mb-4">📱</div>
                <h3 class="text-xl font-bold mb-3">Real-Time Tracking</h3>
                <p class="text-gray-600">Track your order from kitchen to your doorstep in real-time.</p>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <div class="text-5xl mb-4">🎁</div>
                <h3 class="text-xl font-bold mb-3">Great Offers</h3>
                <p class="text-gray-600">Enjoy exclusive discounts, deals, and cashback offers.</p>
            </div>
        </div>
    </div>

    <!-- Stats Section -->
    <div class="bg-gradient-to-r from-red-500 to-orange-500 text-white rounded-xl shadow-lg p-8 mb-12">
        <h2 class="text-3xl font-bold mb-8 text-center">Our Impact</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6 text-center">
            <div>
                <div class="text-4xl font-bold mb-2">50+</div>
                <div class="text-lg">Restaurants</div>
            </div>
            <div>
                <div class="text-4xl font-bold mb-2">1000+</div>
                <div class="text-lg">Happy Customers</div>
            </div>
            <div>
                <div class="text-4xl font-bold mb-2">5000+</div>
                <div class="text-lg">Orders Delivered</div>
            </div>
            <div>
                <div class="text-4xl font-bold mb-2">4.5★</div>
                <div class="text-lg">Average Rating</div>
            </div>
        </div>
    </div>

    <!-- CTA Section -->
    <div class="text-center">
        <h2 class="text-3xl font-bold mb-4">Join Us Today!</h2>
        <p class="text-gray-600 mb-8 text-lg">Experience the convenience of food delivery at your fingertips</p>
        <div class="flex gap-4 justify-center flex-wrap">
            <a href="register.php" class="bg-red-500 text-white px-8 py-3 rounded-lg hover:bg-red-600 font-semibold transition">
                Sign Up Now
            </a>
            <a href="restaurants.php" class="border-2 border-red-500 text-red-500 px-8 py-3 rounded-lg hover:bg-red-50 font-semibold transition">
                Browse Restaurants
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
