<?php
/**
 * Login Modal Component
 * Quick login form for non-authenticated users
 */
?>

<!-- Login Modal -->
<div id="login-modal-overlay" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 999; animation: fadeIn 0.3s ease;"></div>

<div id="login-modal" style="display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: 1000; width: 90%; max-width: 400px;">
    <div style="background: white; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); overflow: hidden;">
        <!-- Modal Header -->
        <div style="padding: 24px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
            <h2 style="margin: 0; font-size: 1.5rem; font-weight: 700;">
                <i class="fas fa-sign-in-alt" style="color: #ef4444;"></i> Quick Login
            </h2>
            <button onclick="closeLoginModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #6b7280;">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Modal Body -->
        <div style="padding: 24px;">
            <form id="quick-login-form" onsubmit="handleQuickLogin(event)">
                <div style="margin-bottom: 16px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #1f2937; font-size: 0.95rem;">Email</label>
                    <input type="email" placeholder="your@email.com" style="width: 100%; padding: 10px 12px; border: 1px solid #e5e7eb; border-radius: 6px; font-size: 1rem; transition: all 0.2s;" required>
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #1f2937; font-size: 0.95rem;">Password</label>
                    <input type="password" placeholder="••••••••" style="width: 100%; padding: 10px 12px; border: 1px solid #e5e7eb; border-radius: 6px; font-size: 1rem; transition: all 0.2s;" required>
                </div>

                <button type="submit" style="width: 100%; padding: 12px; background: linear-gradient(135deg, #ff6b35 0%, #ef4444 100%); color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; transition: all 0.3s; margin-bottom: 12px;">
                    <i class="fas fa-sign-in-alt mr-2"></i> Sign In
                </button>
            </form>

            <div style="text-align: center; margin-bottom: 16px; color: #6b7280;">
                <span>or</span>
            </div>

            <div style="display: grid; gap: 12px;">
                <a href="register.php" onclick="closeLoginModal()" style="display: block; padding: 12px; border: 1px solid #e5e7eb; background: white; border-radius: 6px; text-align: center; text-decoration: none; color: #1f2937; font-weight: 600; transition: all 0.3s;">
                    <i class="fas fa-user-plus mr-2"></i> Create Account
                </a>
            </div>

            <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid #e5e7eb; text-align: center; color: #6b7280; font-size: 0.85rem;">
                <p style="margin: 0;">Your data is secure. We never share your information.</p>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
/**
 * Open login modal
 */
function openLoginModal() {
    const overlay = document.getElementById('login-modal-overlay');
    const modal = document.getElementById('login-modal');
    
    if (overlay && modal) {
        overlay.style.display = 'block';
        modal.style.display = 'block';
        document.body.style.overflow = 'hidden';
    }
}

/**
 * Close login modal
 */
function closeLoginModal() {
    const overlay = document.getElementById('login-modal-overlay');
    const modal = document.getElementById('login-modal');
    
    if (overlay && modal) {
        overlay.style.display = 'none';
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

/**
 * Handle quick login form submission
 */
function handleQuickLogin(event) {
    event.preventDefault();
    const form = event.target;
    const email = form.querySelector('input[type="email"]').value;
    const password = form.querySelector('input[type="password"]').value;

    // Show loading state
    const button = form.querySelector('button[type="submit"]');
    const originalText = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Signing in...';
    button.disabled = true;

    // Submit form to login.php
    const loginForm = document.createElement('form');
    loginForm.method = 'POST';
    loginForm.action = 'login.php';
    
    const emailInput = document.createElement('input');
    emailInput.type = 'hidden';
    emailInput.name = 'email';
    emailInput.value = email;
    
    const passwordInput = document.createElement('input');
    passwordInput.type = 'hidden';
    passwordInput.name = 'password';
    passwordInput.value = password;
    
    loginForm.appendChild(emailInput);
    loginForm.appendChild(passwordInput);
    document.body.appendChild(loginForm);
    loginForm.submit();
}

// Close on overlay click
document.addEventListener('DOMContentLoaded', () => {
    const overlay = document.getElementById('login-modal-overlay');
    if (overlay) {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) {
                closeLoginModal();
            }
        });
    }

    // Escape key closes modal
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeLoginModal();
        }
    });
});

// Add animations
const style = document.createElement('style');
style.textContent = `
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    #login-modal {
        animation: slideDown 0.3s ease;
    }
    @keyframes slideDown {
        from {
            transform: translate(-50%, -60%);
            opacity: 0;
        }
        to {
            transform: translate(-50%, -50%);
            opacity: 1;
        }
    }
    input:focus {
        border-color: #ef4444 !important;
        outline: none;
        box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1) !important;
    }
    button:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
`;
document.head.appendChild(style);
})();
</script>
