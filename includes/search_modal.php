<?php
/**
 * Search Modal Component
 * Global search functionality for restaurants and food items
 */
?>

<!-- Search Modal -->
<div id="search-modal-overlay" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 999; animation: fadeIn 0.2s ease;"></div>

<div id="search-modal" style="display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: 1000; width: 90%; max-width: 600px;">
    <div style="background: white; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); overflow: hidden;">
        <!-- Search Header -->
        <div style="padding: 20px;">
            <div style="position: relative;">
                <input 
                    id="search-input" 
                    type="text" 
                    placeholder="Search restaurants or food items..." 
                    style="width: 100%; padding: 12px 40px 12px 16px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 1rem; transition: all 0.2s;"
                    onkeyup="performSearch()"
                >
                <button onclick="closeSearchModal()" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; font-size: 1.2rem; cursor: pointer; color: #6b7280;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        <!-- Search Results -->
        <div id="search-results" style="max-height: 400px; overflow-y: auto; padding: 0;">
            <div style="padding: 40px 20px; text-align: center; color: #9ca3af;">
                <i class="fas fa-search" style="font-size: 2rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                <p>Start typing to search...</p>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
/**
 * Open search modal
 */
function openSearchModal() {
    const overlay = document.getElementById('search-modal-overlay');
    const modal = document.getElementById('search-modal');
    const input = document.getElementById('search-input');
    
    if (overlay && modal) {
        overlay.style.display = 'block';
        modal.style.display = 'block';
        document.body.style.overflow = 'hidden';
        input.focus();
    }
}

/**
 * Close search modal
 */
function closeSearchModal() {
    const overlay = document.getElementById('search-modal-overlay');
    const modal = document.getElementById('search-modal');
    
    if (overlay && modal) {
        overlay.style.display = 'none';
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

/**
 * Perform search
 */
function performSearch() {
    const input = document.getElementById('search-input');
    const query = input.value.trim();
    const resultsContainer = document.getElementById('search-results');

    if (query.length < 2) {
        resultsContainer.innerHTML = `
            <div style="padding: 40px 20px; text-align: center; color: #9ca3af;">
                <i class="fas fa-search" style="font-size: 2rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                <p>Start typing to search...</p>
            </div>
        `;
        return;
    }

    // Simulate search results
    const results = [
        { type: 'restaurant', name: 'Pizza Palace', location: 'Downtown' },
        { type: 'restaurant', name: 'Burger King', location: 'Mall' },
        { type: 'food', name: 'Margherita Pizza', restaurant: 'Pizza Palace' },
        { type: 'food', name: 'Classic Burger', restaurant: 'Burger King' },
    ].filter(item => 
        item.name.toLowerCase().includes(query.toLowerCase()) ||
        item.location?.toLowerCase().includes(query.toLowerCase()) ||
        item.restaurant?.toLowerCase().includes(query.toLowerCase())
    );

    if (results.length === 0) {
        resultsContainer.innerHTML = `
            <div style="padding: 40px 20px; text-align: center; color: #9ca3af;">
                <i class="fas fa-search" style="font-size: 2rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                <p>No results found for "${query}"</p>
            </div>
        `;
        return;
    }

    resultsContainer.innerHTML = results.map(item => `
        <div onclick="handleSearchResult('${item.type}', '${item.name}')" style="padding: 12px 20px; border-bottom: 1px solid #e5e7eb; cursor: pointer; transition: all 0.2s; display: flex; align-items: center; gap: 12px;">
            <i class="fas fa-${item.type === 'restaurant' ? 'store' : 'utensils'}" style="color: #ef4444; width: 20px;"></i>
            <div style="flex: 1;">
                <div style="font-weight: 600; color: #1f2937;">${item.name}</div>
                ${item.location ? `<div style="font-size: 0.85rem; color: #6b7280;">${item.location}</div>` : ''}
                ${item.restaurant ? `<div style="font-size: 0.85rem; color: #6b7280;">${item.restaurant}</div>` : ''}
            </div>
        </div>
    `).join('');
}

/**
 * Handle search result selection
 */
function handleSearchResult(type, name) {
    closeSearchModal();
    if (type === 'restaurant') {
        window.location.href = `restaurants.php?search=${encodeURIComponent(name)}`;
    } else {
        window.location.href = `food.php?search=${encodeURIComponent(name)}`;
    }
}

// Close on overlay click or escape key
document.addEventListener('DOMContentLoaded', () => {
    const overlay = document.getElementById('search-modal-overlay');
    if (overlay) {
        overlay.addEventListener('click', closeSearchModal);
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeSearchModal();
        }
        // Open search with Ctrl+K or Cmd+K
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            openSearchModal();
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
    #search-modal {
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
    #search-input:focus {
        border-color: #ef4444 !important;
        outline: none;
        box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1);
    }
`;
document.head.appendChild(style);
})();
</script>
