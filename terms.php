<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/php-errors.log');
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
    <title>Terms & Conditions - Food Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="animations.css">
    <link rel="stylesheet" href="components.css">
</head>
<body class="bg-gray-50">

<?php include __DIR__ . '/includes/header.php'; ?>

<div class="max-w-4xl mx-auto py-12 px-4">
    <div class="text-center mb-12">
        <h1 class="text-5xl font-bold mb-4">📜 Terms & Conditions</h1>
        <p class="text-gray-600">Last updated: <?php echo date('F d, Y'); ?></p>
    </div>

    <div class="bg-white rounded-xl shadow-lg p-8 prose max-w-none">
        <section class="mb-8">
            <h2 class="text-2xl font-bold mb-4">1. Acceptance of Terms</h2>
            <p class="text-gray-700 leading-relaxed mb-4">
                By accessing and using the Food Delivery platform, you accept and agree to be bound by these Terms and Conditions. If you do not agree with any part of these terms, you must not use our service.
            </p>
        </section>

        <section class="mb-8">
            <h2 class="text-2xl font-bold mb-4">2. Use of Service</h2>
            <p class="text-gray-700 leading-relaxed mb-4">
                You agree to use our service only for lawful purposes and in accordance with these Terms. You are responsible for maintaining the confidentiality of your account credentials and for all activities that occur under your account.
            </p>
        </section>

        <section class="mb-8">
            <h2 class="text-2xl font-bold mb-4">3. Orders and Payments</h2>
            <ul class="list-disc list-inside text-gray-700 space-y-2">
                <li>All orders are subject to acceptance by the restaurant</li>
                <li>Prices displayed are final and include applicable taxes</li>
                <li>Payment must be completed before order confirmation</li>
                <li>We accept multiple payment methods including COD</li>
                <li>Refunds will be processed according to our refund policy</li>
            </ul>
        </section>

        <section class="mb-8">
            <h2 class="text-2xl font-bold mb-4">4. Delivery</h2>
            <p class="text-gray-700 leading-relaxed mb-4">
                Delivery times are estimates and may vary based on factors including restaurant preparation time, traffic conditions, and weather. We are not liable for delays beyond our reasonable control.
            </p>
        </section>

        <section class="mb-8">
            <h2 class="text-2xl font-bold mb-4">5. Cancellation and Refunds</h2>
            <ul class="list-disc list-inside text-gray-700 space-y-2">
                <li>Orders can be cancelled before restaurant confirmation</li>
                <li>Refunds for cancelled orders will be processed within 5-7 business days</li>
                <li>No refunds for orders already prepared or delivered</li>
                <li>Refunds for incorrect or damaged items will be processed after investigation</li>
            </ul>
        </section>

        <section class="mb-8">
            <h2 class="text-2xl font-bold mb-4">6. User Responsibilities</h2>
            <p class="text-gray-700 leading-relaxed mb-4">
                You are responsible for providing accurate delivery information, ensuring someone is available to receive the order, and making payment as agreed. You must not misuse our service or attempt to gain unauthorized access.
            </p>
        </section>

        <section class="mb-8">
            <h2 class="text-2xl font-bold mb-4">7. Limitation of Liability</h2>
            <p class="text-gray-700 leading-relaxed mb-4">
                To the maximum extent permitted by law, Food Delivery shall not be liable for any indirect, incidental, special, or consequential damages arising from your use of the service.
            </p>
        </section>

        <section class="mb-8">
            <h2 class="text-2xl font-bold mb-4">8. Intellectual Property</h2>
            <p class="text-gray-700 leading-relaxed mb-4">
                All content on this platform, including logos, text, graphics, and software, is the property of Food Delivery or its licensors and is protected by copyright and trademark laws.
            </p>
        </section>

        <section class="mb-8">
            <h2 class="text-2xl font-bold mb-4">9. Changes to Terms</h2>
            <p class="text-gray-700 leading-relaxed mb-4">
                We reserve the right to modify these Terms at any time. Changes will be effective immediately upon posting. Your continued use of the service constitutes acceptance of modified terms.
            </p>
        </section>

        <section class="mb-8">
            <h2 class="text-2xl font-bold mb-4">10. Contact Information</h2>
            <p class="text-gray-700 leading-relaxed mb-4">
                For questions about these Terms, please contact us at:
            </p>
            <p class="text-gray-700">
                Email: <a href="mailto:aniketjinjuvadiya123@gmail.com" class="text-red-600 hover:text-red-700">aniketjinjuvadiya123@gmail.com</a><br>
                Phone: <a href="tel:+919638420425" class="text-red-600 hover:text-red-700">+91 9638420425</a>
            </p>
        </section>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
