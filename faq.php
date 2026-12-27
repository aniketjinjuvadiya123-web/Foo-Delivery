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
    <title>FAQs - Food Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="animations.css">
    <link rel="stylesheet" href="components.css">
    <style>
        .faq-item {
            border-bottom: 1px solid #e5e7eb;
            padding: 1.5rem 0;
        }
        .faq-question {
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            font-size: 1.125rem;
        }
        .faq-answer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            padding-top: 0;
            color: #6b7280;
        }
        .faq-item.active .faq-answer {
            max-height: 500px;
            padding-top: 1rem;
        }
        .faq-item.active .faq-toggle {
            transform: rotate(180deg);
        }
    </style>
</head>
<body class="bg-gray-50">

<?php include __DIR__ . '/includes/header.php'; ?>




<div class="max-w-4xl mx-auto py-12 px-4">
    <div class="text-center mb-12">
        <h1 class="text-5xl font-bold mb-4">❓ Frequently Asked Questions</h1>
        <p class="text-xl text-gray-600">Find answers to common questions</p>
    </div>

    <div class="bg-white rounded-xl shadow-lg p-8">
        <div class="space-y-0">
            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>How do I place an order?</span>
                    <span class="faq-toggle text-red-500 text-2xl transition">▼</span>
                </div>
                <div class="faq-answer">
                    Simply browse our restaurants, select your favorite dishes, add them to your cart, and proceed to checkout. Enter your delivery address and complete the payment to place your order.
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>What payment methods do you accept?</span>
                    <span class="faq-toggle text-red-500 text-2xl transition">▼</span>
                </div>
                <div class="faq-answer">
                    We accept multiple payment methods including Credit/Debit Cards, UPI, Digital Wallets (PayTM, Google Pay, PhonePe), Net Banking, and Cash on Delivery (COD).
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>How long does delivery take?</span>
                    <span class="faq-toggle text-red-500 text-2xl transition">▼</span>
                </div>
                <div class="faq-answer">
                    Delivery time typically ranges from 30-40 minutes depending on your location and restaurant preparation time. You'll receive real-time updates about your order status.
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>Can I cancel my order?</span>
                    <span class="faq-toggle text-red-500 text-2xl transition">▼</span>
                </div>
                <div class="faq-answer">
                    Yes, you can cancel your order if it hasn't been confirmed by the restaurant yet. Once the restaurant starts preparing your order, cancellation may not be possible. Check your order status in the "My Orders" section.
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>Is there a minimum order amount?</span>
                    <span class="faq-toggle text-red-500 text-2xl transition">▼</span>
                </div>
                <div class="faq-answer">
                    Most restaurants have a minimum order amount, which varies by restaurant. This information is displayed on each restaurant's page. Delivery charges may apply based on distance.
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>How do I track my order?</span>
                    <span class="faq-toggle text-red-500 text-2xl transition">▼</span>
                </div>
                <div class="faq-answer">
                    After placing an order, you can track it in real-time from the "My Orders" section. You'll receive SMS updates at each stage: Order Confirmed, Preparing, Out for Delivery, and Delivered.
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>What if I receive wrong or damaged items?</span>
                    <span class="faq-toggle text-red-500 text-2xl transition">▼</span>
                </div>
                <div class="faq-answer">
                    If you receive incorrect or damaged items, please contact our customer support immediately. We'll investigate and provide a full refund or replacement. You can reach us at +91 9638420425 or email us at aniketjinjuvadiya123@gmail.com.
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>Do you offer discounts or promotions?</span>
                    <span class="faq-toggle text-red-500 text-2xl transition">▼</span>
                </div>
                <div class="faq-answer">
                    Yes! We regularly offer discounts, promo codes, and special deals. Check our homepage and restaurant pages for current offers. You can also subscribe to our newsletter to receive exclusive deals.
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>How do I become a restaurant partner?</span>
                    <span class="faq-toggle text-red-500 text-2xl transition">▼</span>
                </div>
                <div class="faq-answer">
                    If you're a restaurant owner interested in partnering with us, please register as a restaurant owner and create your restaurant profile. Our team will review and approve your application. You can also contact us directly for more information.
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>Is my personal information secure?</span>
                    <span class="faq-toggle text-red-500 text-2xl transition">▼</span>
                </div>
                <div class="faq-answer">
                    Absolutely! We take your privacy seriously. All your personal and payment information is encrypted and securely stored. We never share your data with third parties. Please review our Privacy Policy for more details.
                </div>
            </div>
        </div>
    </div>

    <div class="mt-12 text-center">
        <p class="text-gray-600 mb-4">Still have questions?</p>
        <a href="contact-us.php" class="inline-block bg-red-500 text-white px-8 py-3 rounded-lg hover:bg-red-600 font-semibold">
            Contact Us
        </a>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
function toggleFaq(element) {
    const faqItem = element.closest('.faq-item');
    const isActive = faqItem.classList.contains('active');
    
    // Close all FAQs
    document.querySelectorAll('.faq-item').forEach(item => {
        item.classList.remove('active');
    });
    
    // Open clicked FAQ if it wasn't active
    if (!isActive) {
        faqItem.classList.add('active');
    }
}
</script>

</body>
</html>
