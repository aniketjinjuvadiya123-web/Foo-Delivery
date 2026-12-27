<?php
/**
 * Cart Sidebar Component
 * Displays shopping cart in a slide-out sidebar
 */
?>

<!-- Cart Sidebar Overlay -->
<div id="cart-overlay" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 999; animation: fadeIn 0.3s ease;"></div>

<!-- Cart Sidebar -->
<aside id="cart-sidebar" style="position: fixed; top: 0; right: -400px; width: 400px; height: 100vh; background: white; box-shadow: -2px 0 10px rgba(0,0,0,0.1); z-index: 1000; display: flex; flex-direction: column; transition: right 0.3s ease; max-width: 90vw;">
    <!-- Cart Header -->
    <div style="padding: 20px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
        <h2 style="margin: 0; font-size: 1.5rem; font-weight: 700;">
            <i class="fas fa-shopping-cart" style="color: #ef4444;"></i> Your Cart
        </h2>
        <button id="cart-close" onclick="closeCart()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #6b7280;">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <!-- Cart Items -->
    <div id="cart-items" style="flex: 1; overflow-y: auto; padding: 20px; display: flex; flex-direction: column; gap: 12px;">
        <!-- Items loaded via JavaScript -->
    </div>

    <!-- Empty Cart Message -->
    <div id="empty-cart-message" style="flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #9ca3af; padding: 40px 20px;">
        <i class="fas fa-shopping-bag" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;"></i>
        <p style="text-align: center; margin: 0;">Your cart is empty. Add items to get started!</p>
    </div>

    <!-- Cart Footer -->
    <div style="padding: 20px; border-top: 1px solid #e5e7eb;">
        <div style="display: flex; justify-content: space-between; margin-bottom: 16px; font-size: 1.1rem; font-weight: 600;">
            <span>Total:</span>
            <span id="cart-total" style="color: #ef4444;">₹0.00</span>
        </div>
        <a href="checkout.php" onclick="closeCart()" style="display: block; width: 100%; padding: 12px; background: linear-gradient(135deg, #ff6b35 0%, #ef4444 100%); color: white; text-align: center; border-radius: 8px; border: none; cursor: pointer; text-decoration: none; font-weight: 600; transition: all 0.3s;">
            Proceed to Checkout
        </a>
    </div>
</aside>

<script>
(function() {
/**
 * Open cart sidebar
 */
function openCart() {
    const sidebar = document.getElementById('cart-sidebar');
    const overlay = document.getElementById('cart-overlay');
    if (sidebar && overlay) {
        sidebar.style.right = '0';
        overlay.style.display = 'block';
        document.body.style.overflow = 'hidden';
        loadCartItems();
    }
}

/**
 * Close cart sidebar
 */
function closeCart() {
    const sidebar = document.getElementById('cart-sidebar');
    const overlay = document.getElementById('cart-overlay');
    if (sidebar && overlay) {
        sidebar.style.right = '-400px';
        overlay.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

/**
 * Load cart items from localStorage
 */
function loadCartItems() {
    const itemsContainer = document.getElementById('cart-items');
    const emptyMessage = document.getElementById('empty-cart-message');
    const totalEl = document.getElementById('cart-total');

    const cart = JSON.parse(localStorage.getItem('cart') || '[]');

    if (cart.length === 0) {
        itemsContainer.style.display = 'none';
        emptyMessage.style.display = 'flex';
        totalEl.textContent = '₹0.00';
        return;
    }

    itemsContainer.innerHTML = '';
    emptyMessage.style.display = 'none';
    let total = 0;

    cart.forEach((item, index) => {
        total += item.price * item.quantity;
        const itemDiv = document.createElement('div');
        itemDiv.style.cssText = `
            background: #f9fafb;
            padding: 12px;
            border-radius: 8px;
            display: flex;
            gap: 12px;
            border: 1px solid #e5e7eb;
        `;
        itemDiv.innerHTML = `
            <div style="flex: 1;">
                <div style="font-weight: 600; color: #1f2937; font-size: 0.95rem;">${item.name}</div>
                <div style="color: #6b7280; font-size: 0.85rem; margin-top: 4px;">₹${item.price.toFixed(2)}</div>
            </div>
            <div style="display: flex; align-items: center; gap: 8px;">
                <button onclick="updateCartQuantity(${index}, -1)" style="width: 24px; height: 24px; border: 1px solid #e5e7eb; background: white; border-radius: 4px; cursor: pointer; font-weight: 600;">-</button>
                <span style="min-width: 20px; text-align: center; font-weight: 600;">${item.quantity}</span>
                <button onclick="updateCartQuantity(${index}, 1)" style="width: 24px; height: 24px; border: 1px solid #e5e7eb; background: white; border-radius: 4px; cursor: pointer; font-weight: 600;">+</button>
            </div>
            <button onclick="removeFromCart(${index})" style="background: none; border: none; color: #ef4444; cursor: pointer; font-size: 0.9rem;">
                <i class="fas fa-trash"></i>
            </button>
        `;
        itemsContainer.appendChild(itemDiv);
    });

    totalEl.textContent = '₹' + total.toFixed(2);
}

/**
 * Update cart item quantity
 */
function updateCartQuantity(index, change) {
    const cart = JSON.parse(localStorage.getItem('cart') || '[]');
    if (cart[index]) {
        cart[index].quantity = Math.max(1, cart[index].quantity + change);
        localStorage.setItem('cart', JSON.stringify(cart));
        loadCartItems();
    }
}

/**
 * Remove from cart
 */
function removeFromCart(index) {
    const cart = JSON.parse(localStorage.getItem('cart') || '[]');
    cart.splice(index, 1);
    localStorage.setItem('cart', JSON.stringify(cart));
    loadCartItems();
}

// Close on overlay click
document.addEventListener('DOMContentLoaded', () => {
    const overlay = document.getElementById('cart-overlay');
    if (overlay) {
        overlay.addEventListener('click', closeCart);
    }
});

// Add animations
const style = document.createElement('style');
style.textContent = `
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
`;
document.head.appendChild(style);
})();
</script>
