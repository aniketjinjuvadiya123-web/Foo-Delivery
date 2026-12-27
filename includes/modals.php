<?php
/**
 * Modal Components
 * Reusable modal dialogs for the application
 */
?>

<!-- Generic Modal -->
<div id="modal-overlay" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 1000; animation: fadeIn 0.3s ease;">
</div>

<div id="modal-container" style="display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: 1001; width: 90%; max-width: 500px;">
    <div style="background: white; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); overflow: hidden;">
        <!-- Modal Header -->
        <div style="padding: 24px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
            <h2 id="modal-title" style="margin: 0; font-size: 1.5rem; font-weight: 700; color: #1f2937;">Modal Title</h2>
            <button id="modal-close" onclick="closeModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #6b7280; padding: 0; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <!-- Modal Body -->
        <div id="modal-body" style="padding: 24px; color: #374151; line-height: 1.6;">
            <!-- Content goes here -->
        </div>
        <!-- Modal Footer -->
        <div id="modal-footer" style="padding: 16px 24px; border-top: 1px solid #e5e7eb; display: flex; gap: 12px; justify-content: flex-end;">
            <button onclick="closeModal()" style="padding: 10px 20px; border: 1px solid #e5e7eb; background: white; border-radius: 6px; cursor: pointer; font-weight: 500; color: #374151; transition: all 0.2s;">
                Cancel
            </button>
            <button id="modal-confirm" style="padding: 10px 20px; background: linear-gradient(135deg, #ff6b35 0%, #ef4444 100%); color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 500; transition: all 0.2s;">
                Confirm
            </button>
        </div>
    </div>
</div>

<script>
(function() {
/**
 * Open modal with custom content
 */
function openModal(title, content, onConfirm) {
    const overlay = document.getElementById('modal-overlay');
    const container = document.getElementById('modal-container');
    const titleEl = document.getElementById('modal-title');
    const bodyEl = document.getElementById('modal-body');
    const confirmBtn = document.getElementById('modal-confirm');

    titleEl.textContent = title;
    bodyEl.innerHTML = content;

    if (onConfirm) {
        confirmBtn.onclick = () => {
            onConfirm();
            closeModal();
        };
    }

    overlay.style.display = 'block';
    container.style.display = 'block';
    document.body.style.overflow = 'hidden';
}

/**
 * Close modal
 */
function closeModal() {
    const overlay = document.getElementById('modal-overlay');
    const container = document.getElementById('modal-container');

    overlay.style.display = 'none';
    container.style.display = 'none';
    document.body.style.overflow = 'auto';
}

// Close on overlay click
document.addEventListener('DOMContentLoaded', () => {
    const overlay = document.getElementById('modal-overlay');
    if (overlay) {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) {
                closeModal();
            }
        });
    }

    // Escape key closes modal
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeModal();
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
    #modal-container {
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
`;
document.head.appendChild(style);
})();
</script>
