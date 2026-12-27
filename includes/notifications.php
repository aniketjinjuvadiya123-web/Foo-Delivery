<?php
/**
 * Notifications Component
 * Displays system notifications and alerts to users
 */
?>

<!-- Notifications Container -->
<div id="notifications-container" style="position: fixed; top: 20px; right: 20px; z-index: 9999; max-width: 400px;">
</div>

<script>
(function() {
/**
 * Show notification toast
 */
function showNotification(message, type = 'info', duration = 3000) {
    const container = document.getElementById('notifications-container');
    if (!container) return;

    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.style.cssText = `
        margin-bottom: 10px;
        padding: 16px 20px;
        border-radius: 8px;
        background: ${
            type === 'success' ? '#dcfce7' :
            type === 'error' ? '#fee2e2' :
            type === 'warning' ? '#fef3c7' :
            '#dbeafe'
        };
        border-left: 4px solid ${
            type === 'success' ? '#16a34a' :
            type === 'error' ? '#dc2626' :
            type === 'warning' ? '#f59e0b' :
            '#0284c7'
        };
        color: ${
            type === 'success' ? '#166534' :
            type === 'error' ? '#991b1b' :
            type === 'warning' ? '#92400e' :
            '#0c4a6e'
        };
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 14px;
        font-weight: 500;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        animation: slideInRight 0.3s ease;
    `;

    const icon = document.createElement('i');
    icon.className = `fas ${
        type === 'success' ? 'fa-check-circle' :
        type === 'error' ? 'fa-exclamation-circle' :
        type === 'warning' ? 'fa-exclamation-triangle' :
        'fa-info-circle'
    }`;
    notification.appendChild(icon);
    notification.appendChild(document.createTextNode(message));

    container.appendChild(notification);

    if (duration > 0) {
        setTimeout(() => {
            notification.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => notification.remove(), 300);
        }, duration);
    }

    return notification;
}

// Add animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInRight {
        from {
            transform: translateX(400px);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    @keyframes slideOutRight {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(400px);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);
})();
</script>
