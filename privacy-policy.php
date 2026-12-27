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
    <title>Privacy Policy - Food Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="animations.css">
    <link rel="stylesheet" href="components.css">
</head>
<body class="bg-gray-50">

<?php include __DIR__ . '/includes/header.php'; ?>

<div class="max-w-4xl mx-auto py-12 px-4">
    <div class="text-center mb-12">
        <h1 class="text-5xl font-bold mb-4">🔒 Privacy Policy</h1>
        <p class="text-gray-600">Last updated: <?php echo date('F d, Y'); ?></p>
    </div>

    <div class="bg-white rounded-xl shadow-lg p-8 prose max-w-none">
        <section class="mb-8">
            <h2 class="text-2xl font-bold mb-4">1. Information We Collect</h2>
            <p class="text-gray-700 leading-relaxed mb-4">
                We collect information that you provide directly to us, including:
            </p>
            <ul class="list-disc list-inside text-gray-700 space-y-2">
                <li>Personal information (name, email, phone number, address)</li>
                <li>Payment information (processed securely through payment gateways)</li>
                <li>Order history and preferences</li>
                <li>Device information and usage data</li>
            </ul>
        </section>

        <section class="mb-8">
            <h2 class="text-2xl font-bold mb-4">2. How We Use Your Information</h2>
            <p class="text-gray-700 leading-relaxed mb-4">
                We use the information we collect to:
            </p>
            <ul class="list-disc list-inside text-gray-700 space-y-2">
                <li>Process and fulfill your orders</li>
                <li>Communicate with you about your orders</li>
                <li>Improve our services and user experience</li>
                <li>Send promotional offers (with your consent)</li>
                <li>Comply with legal obligations</li>
            </ul>
        </section>

        <section class="mb-8">
            <h2 class="text-2xl font-bold mb-4">3. Information Sharing</h2>
            <p class="text-gray-700 leading-relaxed mb-4">
                We do not sell your personal information. We may share your information only with:
            </p>
            <ul class="list-disc list-inside text-gray-700 space-y-2">
                <li>Restaurants to fulfill your orders</li>
                <li>Delivery partners for order delivery</li>
                <li>Payment processors for transaction processing</li>
                <li>Service providers who assist in our operations</li>
                <li>Legal authorities when required by law</li>
            </ul>
        </section>

        <section class="mb-8">
            <h2 class="text-2xl font-bold mb-4">4. Data Security</h2>
            <p class="text-gray-700 leading-relaxed mb-4">
                We implement appropriate technical and organizational measures to protect your personal information against unauthorized access, alteration, disclosure, or destruction. However, no method of transmission over the internet is 100% secure.
            </p>
        </section>

        <section class="mb-8">
            <h2 class="text-2xl font-bold mb-4">5. Your Rights</h2>
            <p class="text-gray-700 leading-relaxed mb-4">
                You have the right to:
            </p>
            <ul class="list-disc list-inside text-gray-700 space-y-2">
                <li>Access your personal information</li>
                <li>Correct inaccurate information</li>
                <li>Request deletion of your data</li>
                <li>Opt-out of marketing communications</li>
                <li>Withdraw consent at any time</li>
            </ul>
        </section>

        <section class="mb-8">
            <h2 class="text-2xl font-bold mb-4">6. Cookies and Tracking</h2>
            <p class="text-gray-700 leading-relaxed mb-4">
                We use cookies and similar tracking technologies to enhance your experience, analyze usage patterns, and personalize content. You can control cookie preferences through your browser settings.
            </p>
        </section>

        <section class="mb-8">
            <h2 class="text-2xl font-bold mb-4">7. Third-Party Links</h2>
            <p class="text-gray-700 leading-relaxed mb-4">
                Our platform may contain links to third-party websites. We are not responsible for the privacy practices of these external sites. We encourage you to review their privacy policies.
            </p>
        </section>

        <section class="mb-8">
            <h2 class="text-2xl font-bold mb-4">8. Children's Privacy</h2>
            <p class="text-gray-700 leading-relaxed mb-4">
                Our service is not intended for children under 18 years of age. We do not knowingly collect personal information from children. If you believe we have collected information from a child, please contact us immediately.
            </p>
        </section>

        <section class="mb-8">
            <h2 class="text-2xl font-bold mb-4">9. Changes to Privacy Policy</h2>
            <p class="text-gray-700 leading-relaxed mb-4">
                We may update this Privacy Policy from time to time. We will notify you of any changes by posting the new policy on this page and updating the "Last updated" date.
            </p>
        </section>

        <section class="mb-8">
            <h2 class="text-2xl font-bold mb-4">10. Contact Us</h2>
            <p class="text-gray-700 leading-relaxed mb-4">
                If you have questions about this Privacy Policy or wish to exercise your rights, please contact us:
            </p>
            <p class="text-gray-700">
                Email: <a href="mailto:aniketjinjuvadiya123@gmail.com" class="text-red-600 hover:text-red-700">aniketjinjuvadiya123@gmail.com</a><br>
                Phone: <a href="tel:+919638420425" class="text-red-600 hover:text-red-700">+91 9638420425</a><br>
                Address: 123 Food Street, Rajkot, Gujarat, India - 360001
            </p>
        </section>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
