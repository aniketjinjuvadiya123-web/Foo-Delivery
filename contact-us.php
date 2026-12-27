<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$is_logged_in = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Food Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="animations.css">
    <link rel="stylesheet" href="components.css">
</head>
<body class="bg-gray-50">

<?php include __DIR__ . '/includes/header.php'; ?>

<div class="max-w-6xl mx-auto py-12 px-4">
    <div class="text-center mb-12">
        <h1 class="text-5xl font-bold mb-4">📞 Contact Us</h1>
        <p class="text-xl text-gray-600">We're here to help! Get in touch with us</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-12">
        <!-- Contact Form -->
        <div class="bg-white rounded-xl shadow-lg p-8">
            <h2 class="text-2xl font-bold mb-6">Send us a Message</h2>
            <form id="contactForm" class="space-y-4">
                <div>
                    <label class="block text-gray-700 font-semibold mb-2">Your Name *</label>
                    <input type="text" name="name" required
                           value="<?php echo htmlspecialchars($_SESSION['name'] ?? ''); ?>"
                           class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500">
                </div>
                <div>
                    <label class="block text-gray-700 font-semibold mb-2">Email *</label>
                    <input type="email" name="email" required
                           value="<?php echo htmlspecialchars($_SESSION['email'] ?? ''); ?>"
                           class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500">
                </div>
                <div>
                    <label class="block text-gray-700 font-semibold mb-2">Phone</label>
                    <input type="tel" name="phone"
                           value="<?php echo htmlspecialchars($_SESSION['phone'] ?? ''); ?>"
                           class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500">
                </div>
                <div>
                    <label class="block text-gray-700 font-semibold mb-2">Subject *</label>
                    <select name="subject" required
                            class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500">
                        <option value="">Select a subject</option>
                        <option value="order">Order Issue</option>
                        <option value="payment">Payment Problem</option>
                        <option value="delivery">Delivery Question</option>
                        <option value="restaurant">Restaurant Inquiry</option>
                        <option value="feedback">Feedback</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div>
                    <label class="block text-gray-700 font-semibold mb-2">Message *</label>
                    <textarea name="message" rows="5" required
                              class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500"></textarea>
                </div>
                <button type="submit" 
                        class="w-full bg-red-500 text-white py-3 rounded-lg hover:bg-red-600 font-bold transition">
                    Send Message
                </button>
            </form>
        </div>

        <!-- Contact Information -->
        <div class="space-y-6">
            <div class="bg-white rounded-xl shadow-lg p-8">
                <h2 class="text-2xl font-bold mb-6">Get in Touch</h2>
                <div class="space-y-6">
                    <div class="flex items-start gap-4">
                        <div class="text-3xl">📧</div>
                        <div>
                            <div class="font-semibold text-lg mb-1">Email</div>
                            <a href="mailto:aniketjinjuvadiya123@gmail.com" class="text-red-600 hover:text-red-700">
                                aniketjinjuvadiya123@gmail.com
                            </a>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <div class="text-3xl">📞</div>
                        <div>
                            <div class="font-semibold text-lg mb-1">Phone</div>
                            <a href="tel:+919638420425" class="text-red-600 hover:text-red-700">
                                +91 9638420425
                            </a>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <div class="text-3xl">📍</div>
                        <div>
                            <div class="font-semibold text-lg mb-1">Address</div>
                            <div class="text-gray-600">
                                123 Food Street<br>
                                Rajkot, Gujarat<br>
                                India - 360001
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-r from-red-500 to-orange-500 text-white rounded-xl shadow-lg p-8">
                <h3 class="text-xl font-bold mb-4">Business Hours</h3>
                <div class="space-y-2">
                    <div class="flex justify-between">
                        <span>Monday - Friday</span>
                        <span class="font-semibold">9:00 AM - 10:00 PM</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Saturday</span>
                        <span class="font-semibold">10:00 AM - 11:00 PM</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Sunday</span>
                        <span class="font-semibold">10:00 AM - 9:00 PM</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
document.getElementById('contactForm').addEventListener('submit', function(e) {
    e.preventDefault();
    alert('✅ Thank you for contacting us! We will get back to you soon.');
    this.reset();
});
</script>

</body>
</html>
