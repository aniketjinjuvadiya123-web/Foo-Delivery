<?php
// Error handling - disable error display, log errors instead
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/php-errors.log');
error_reporting(E_ALL);

require_once __DIR__ . '/middleware/auth.php';
requireRole('owner');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Owner Dashboard - Food Delivery</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="animations.css">
  <link rel="stylesheet" href="components.css">
  <link rel="stylesheet" href="owner-styles.css">
  <style>
    body {
      background: linear-gradient(135deg, #f0fdfa 0%, #ffffff 100%);
      margin: 0;
      padding: 0;
      font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
    }

    /* ========== DASHBOARD ANIMATIONS ========== */
    @keyframes fadeInUp {
      from {
        opacity: 0;
        transform: translateY(30px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    @keyframes fadeInDown {
      from {
        opacity: 0;
        transform: translateY(-30px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    @keyframes scaleIn {
      from {
        opacity: 0;
        transform: scale(0.95);
      }
      to {
        opacity: 1;
        transform: scale(1);
      }
    }

    @keyframes slideInLeft {
      from {
        opacity: 0;
        transform: translateX(-30px);
      }
      to {
        opacity: 1;
        transform: translateX(0);
      }
    }

    /* ========== ANIMATION CLASSES ========== */
    .fade-in-up {
      animation: fadeInUp 0.6s ease-out forwards;
    }

    .fade-in-down {
      animation: fadeInDown 0.6s ease-out forwards;
    }

    .scale-in {
      animation: scaleIn 0.4s ease-out forwards;
    }

    .slide-in-left {
      animation: slideInLeft 0.5s ease-out forwards;
    }

    /* ========== HEADER ANIMATION ========== */
    .owner-header {
      animation: fadeInDown 0.6s ease-out;
    }

    /* ========== TAB ANIMATIONS ========== */
    .owner-nav-tabs {
      animation: slideInLeft 0.6s ease-out;
    }

    .owner-nav-tab {
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .owner-nav-tab:hover {
      transform: scale(1.05);
      box-shadow: 0 4px 12px rgba(255, 107, 53, 0.2);
    }

    .owner-nav-tab.active {
      animation: scaleIn 0.3s ease-out;
    }

    /* ========== SECTION ANIMATIONS ========== */
    .owner-section {
      animation: fadeInUp 0.6s ease-out;
    }

    .owner-section-title {
      animation: fadeInDown 0.5s ease-out 0.1s backwards;
    }

    /* ========== CARD ANIMATIONS ========== */
    .owner-card, .restaurant-card, .order-card {
      animation: fadeInUp 0.6s ease-out forwards;
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .owner-card:nth-child(1) { animation-delay: 0s; }
    .owner-card:nth-child(2) { animation-delay: 0.1s; }
    .owner-card:nth-child(3) { animation-delay: 0.2s; }
    .owner-card:nth-child(4) { animation-delay: 0.3s; }
    .owner-card:nth-child(n+5) { animation-delay: 0.4s; }

    .owner-card:hover, .restaurant-card:hover, .order-card:hover {
      transform: translateY(-8px) scale(1.02);
      box-shadow: 0 20px 40px rgba(255, 107, 53, 0.2);
    }

    /* ========== BUTTON ANIMATIONS ========== */
    .owner-btn, button {
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      position: relative;
      overflow: hidden;
    }

    .owner-btn:hover, button:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 25px rgba(255, 107, 53, 0.3);
    }

    .owner-btn:active, button:active {
      transform: translateY(0);
    }

    /* ========== FORM ELEMENT ANIMATIONS ========== */
    .form-group {
      animation: fadeInUp 0.5s ease-out forwards;
    }

    .form-group:nth-child(1) { animation-delay: 0s; }
    .form-group:nth-child(2) { animation-delay: 0.1s; }
    .form-group:nth-child(3) { animation-delay: 0.2s; }
    .form-group:nth-child(4) { animation-delay: 0.3s; }
    .form-group:nth-child(n+5) { animation-delay: 0.4s; }

    .form-input, .form-select, .form-textarea {
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .form-input:focus, .form-select:focus, .form-textarea:focus {
      transform: translateY(-2px);
      box-shadow: 0 8px 16px rgba(255, 107, 53, 0.15);
    }

    /* ========== ICON ANIMATIONS ========== */
    i[class*="fa"] {
      transition: all 0.3s ease;
    }

    .owner-card:hover i[class*="fa"] {
      animation: pulse 0.6s ease;
      transform: scale(1.15);
    }

    /* ========== LOADING SPINNER ========== */
    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }

    .owner-spinner {
      animation: spin 1s linear infinite;
    }

    .owner-loading {
      animation: fadeInUp 0.6s ease-out;
    }

    /* ========== GRID ANIMATIONS ========== */
    .owner-grid {
      animation: fadeInUp 0.6s ease-out;
    }

    /* ========== NOTIFICATION ANIMATIONS ========== */
    .notification, .alert, [role="alert"] {
      animation: slideInLeft 0.4s ease-out;
    }

    /* ========== SUCCESS/ERROR MESSAGE ANIMATIONS ========== */
    .success, .error, .warning {
      animation: fadeInDown 0.5s ease-out;
    }

    /* ========== MODAL ANIMATIONS ========== */
    @keyframes modalSlideIn {
      from {
        opacity: 0;
        transform: scale(0.9) translateY(-30px);
      }
      to {
        opacity: 1;
        transform: scale(1) translateY(0);
      }
    }

    .modal, .dialog, [role="dialog"] {
      animation: modalSlideIn 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
    }
  </style>
</head>
<body>

<?php include __DIR__ . '/includes/notifications.php'; ?>
<?php include __DIR__ . '/includes/modals.php'; ?>
<?php include __DIR__ . '/includes/search_modal.php'; ?>

<div class="owner-page-wrapper">
  <!-- Header -->
  <header class="owner-header bg-gradient-to-r from-teal-600 to-cyan-600 text-white shadow-lg">
    <div style="max-width: 1400px; margin: 0 auto; padding: 2rem; display: flex; justify-content: space-between; align-items: center;">
      <div>
        <h1 class="text-4xl font-bold flex items-center gap-3">
          <i class="fas fa-store-alt"></i>
          Restaurant Owner Portal
        </h1>
        <p class="text-cyan-100 text-lg mt-2">Manage your restaurants, menus, orders & notifications</p>
      </div>
      <div style="display: flex; gap: 1rem; align-items: center;">
        <div class="bg-white/20 px-4 py-2 rounded-lg backdrop-blur">
          <span class="text-white font-semibold">👋 <?php echo htmlspecialchars($_SESSION['name'] ?? 'Owner'); ?></span>
        </div>
        <a href="index.php" class="bg-white text-teal-600 px-4 py-2 rounded-lg font-semibold hover:bg-cyan-100 transition-all duration-200 text-decoration-none flex items-center gap-2">
          <i class="fas fa-home"></i> Home
        </a>
        <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg font-semibold transition-all duration-200 text-decoration-none flex items-center gap-2">
          <i class="fas fa-sign-out-alt"></i> Logout
        </a>
      </div>
    </div>
  </header>

  <!-- Main Content -->
  <main style="max-width: 1400px; margin: 0 auto; padding: 2rem;">
    
    <!-- Navigation Tabs -->
    <div class="owner-nav-tabs flex gap-2 mb-8 flex-wrap bg-white p-4 rounded-lg shadow-md fade-in-down">
      <button class="owner-nav-tab active bg-gradient-to-r from-teal-500 to-cyan-500 text-white px-6 py-3 rounded-lg font-semibold hover:shadow-lg transition-all duration-200 flex items-center gap-2" onclick="switchSection('restaurants')">
        <i class="fas fa-utensils"></i> Restaurants
      </button>
      <button class="owner-nav-tab text-gray-600 hover:text-teal-600 px-6 py-3 rounded-lg font-semibold hover:bg-gray-100 transition-all duration-200 flex items-center gap-2" onclick="switchSection('orders')">
        <i class="fas fa-box"></i> Orders
      </button>
      <button class="owner-nav-tab text-gray-600 hover:text-teal-600 px-6 py-3 rounded-lg font-semibold hover:bg-gray-100 transition-all duration-200 flex items-center gap-2" onclick="switchSection('menu')">
        <i class="fas fa-list"></i> Menu Items
      </button>
      <button class="owner-nav-tab text-gray-600 hover:text-teal-600 px-6 py-3 rounded-lg font-semibold hover:bg-gray-100 transition-all duration-200 flex items-center gap-2" onclick="switchSection('notifications')">
        <i class="fas fa-bell"></i> Notifications
      </button>
      <button class="owner-nav-tab text-gray-600 hover:text-teal-600 px-6 py-3 rounded-lg font-semibold hover:bg-gray-100 transition-all duration-200 flex items-center gap-2" onclick="switchSection('create')">
        <i class="fas fa-plus"></i> Add Restaurant
      </button>
    </div>

    <!-- Restaurants Section -->
    <section id="restaurants-section" class="owner-section active fade-in-up">
      <h2 class="owner-section-title text-3xl font-bold mb-8 text-gray-800 flex items-center gap-2">
        <i class="fas fa-utensils text-teal-600"></i> Your Restaurants
      </h2>
      <div id="rest" class="owner-grid owner-grid-3 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
        <div class="owner-loading bg-white p-8 rounded-lg shadow text-center">
          <div class="owner-spinner inline-block mb-4">
            <i class="fas fa-spinner fa-spin text-3xl text-teal-600"></i>
          </div>
          <span class="text-gray-600 font-semibold">Loading restaurants...</span>
        </div>
      </div>
    </section>

    <!-- Orders Section -->
    <section id="orders-section" class="owner-section">
      <h2 class="owner-section-title">Recent Orders</h2>
      <div id="orders" style="display: grid; gap: 1.5rem;">
        <div class="owner-loading">
          <div class="owner-spinner"></div>
          <span>Loading orders...</span>
        </div>
      </div>
    </section>

    <!-- Menu Items Section -->
    <section id="menu-section" class="owner-section fade-in-up">
      <h2 class="owner-section-title text-3xl font-bold mb-8 text-gray-800 flex items-center gap-2">
        <i class="fas fa-utensils text-teal-600"></i> Add Menu Item
      </h2>
      <form id="addMenu" class="bg-white rounded-xl shadow-md p-8 max-w-2xl">
        <div class="mb-6">
          <label class="block text-gray-700 font-semibold mb-2">Select Restaurant *</label>
          <select name="restaurant_id" id="menuRestSelect" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-teal-500" required>
            <option value="">Choose a restaurant...</option>
          </select>
        </div>
        <div class="mb-6">
          <label class="block text-gray-700 font-semibold mb-2">Category *</label>
          <select name="category_id" id="categorySelect" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-teal-500">
            <option value="">Select a category...</option>
          </select>
          <p class="text-gray-500 text-sm mt-1">Choose the category for this menu item (Pizza, Burger, etc.)</p>
        </div>
        <div class="grid md:grid-cols-2 gap-6 mb-6">
          <div>
            <label class="block text-gray-700 font-semibold mb-2">Item Name *</label>
            <input type="text" name="name" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-teal-500" placeholder="e.g. Margherita Pizza" required>
          </div>
          <div>
            <label class="block text-gray-700 font-semibold mb-2">Price (₹) *</label>
            <input type="number" name="price" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-teal-500" placeholder="299" step="0.01" min="0.01" required>
          </div>
        </div>
        <div class="mb-6">
          <label class="block text-gray-700 font-semibold mb-2">Description (Optional)</label>
          <textarea name="description" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-teal-500" rows="4" placeholder="Describe this menu item..."></textarea>
        </div>
        <div class="mb-6">
          <label class="block text-gray-700 font-semibold mb-2">Food Image (Optional)</label>
          <div id="imageUploadDropZone" class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center cursor-pointer hover:border-teal-500 hover:bg-teal-50 transition-all duration-200 bg-gray-50">
            <input type="file" id="foodImageInput" name="food_image" class="hidden" accept="image/jpeg,image/jpg,image/png,image/webp">
            <div class="flex flex-col items-center justify-center gap-3">
              <i class="fas fa-cloud-upload-alt text-4xl text-teal-500"></i>
              <div>
                <p class="text-gray-700 font-semibold">Drag & drop your image here</p>
                <p class="text-gray-500 text-sm">or click to select (JPG, PNG, WebP - Max 5MB)</p>
              </div>
            </div>
          </div>
          <div id="foodImagePreview" class="mt-4 hidden">
            <div class="relative inline-block">
              <img id="previewImg" src="" alt="Preview" style="max-width: 200px; max-height: 200px; border-radius: 8px; border: 2px solid #f0f0f0;">
              <button type="button" id="removeImageBtn" class="absolute top-1 right-1 bg-red-500 hover:bg-red-600 text-white rounded-full w-8 h-8 flex items-center justify-center transition-colors">
                <i class="fas fa-times"></i>
              </button>
            </div>
            <p class="text-sm text-gray-600 mt-2 flex items-center gap-2">
              <i class="fas fa-check-circle text-green-500"></i>
              <span id="selectedFileName">Image selected</span>
            </p>
          </div>
        </div>
        <button type="submit" class="bg-gradient-to-r from-teal-500 to-cyan-500 hover:shadow-lg text-white px-8 py-3 rounded-lg font-semibold transition-all duration-200 flex items-center gap-2">
          <i class="fas fa-plus"></i> Add Menu Item
        </button>
      </form>
    </section>

    <!-- Notifications Section -->
    <section id="notifications-section" class="owner-section fade-in-up">
      <h2 class="owner-section-title text-3xl font-bold mb-8 text-gray-800 flex items-center gap-2">
        <i class="fas fa-bell text-teal-600"></i> Notifications
      </h2>
      <div style="margin-bottom: 1.5rem;">
        <button id="markAll" class="bg-teal-500 hover:bg-teal-600 text-white px-6 py-2 rounded-lg font-semibold transition-all duration-200 flex items-center gap-2">
          <i class="fas fa-check"></i> Mark All as Read
        </button>
      </div>
      <div id="notifications" style="display: grid; gap: 1rem;">
        <div class="bg-white p-8 rounded-lg shadow text-center">
          <i class="fas fa-spinner fa-spin text-3xl text-teal-600 mb-4 inline-block"></i>
          <span class="text-gray-600 font-semibold">Loading notifications...</span>
        </div>
      </div>
    </section>

    <!-- Create Restaurant Section -->
    <section id="create-section" class="owner-section fade-in-up">
      <h2 class="owner-section-title text-3xl font-bold mb-8 text-gray-800 flex items-center gap-2">
        <i class="fas fa-plus text-teal-600"></i> Create New Restaurant
      </h2>
      <form id="createRest" class="bg-white rounded-xl shadow-md p-8 max-w-2xl">
        <div class="mb-6">
          <label class="block text-gray-700 font-semibold mb-2">Restaurant Name *</label>
          <input type="text" name="name" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-teal-500" placeholder="e.g. Delicious Pizzeria" required>
          <p class="text-gray-500 text-sm mt-1">Choose a unique and catchy name</p>
        </div>
        <div class="mb-6">
          <label class="block text-gray-700 font-semibold mb-2">Location / Address</label>
          <input type="text" name="location" class="form-input" placeholder="e.g. Downtown, New York">
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-textarea" placeholder="Describe your restaurant, specialty dishes, ambiance, etc."></textarea>
        </div>
        <div class="mb-6">
          <label class="block text-gray-700 font-semibold mb-2">Restaurant Image (Optional)</label>
          <div id="restImageUploadDropZone" class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center cursor-pointer hover:border-teal-500 hover:bg-teal-50 transition-all duration-200 bg-gray-50">
            <input type="file" id="restImageInput" name="rest_image" class="hidden" accept="image/jpeg,image/jpg,image/png,image/webp">
            <div class="flex flex-col items-center justify-center gap-3">
              <i class="fas fa-cloud-upload-alt text-4xl text-teal-500"></i>
              <div>
                <p class="text-gray-700 font-semibold">Drag & drop your restaurant image here</p>
                <p class="text-gray-500 text-sm">or click to select (JPG, PNG, WebP - Max 5MB)</p>
              </div>
            </div>
          </div>
          <div id="restImagePreview" class="mt-4 hidden">
            <div class="relative inline-block">
              <img id="restPreviewImg" src="" alt="Preview" style="max-width: 200px; max-height: 200px; border-radius: 8px; border: 2px solid #f0f0f0;">
              <button type="button" id="removeRestImageBtn" class="absolute top-1 right-1 bg-red-500 hover:bg-red-600 text-white rounded-full w-8 h-8 flex items-center justify-center transition-colors">
                <i class="fas fa-times"></i>
              </button>
            </div>
            <p class="text-sm text-gray-600 mt-2 flex items-center gap-2">
              <i class="fas fa-check-circle text-green-500"></i>
              <span id="selectedRestFileName">Image selected</span>
            </p>
          </div>
        </div>
        <button type="submit" class="owner-btn owner-btn-primary">
          🏪 Create Restaurant
        </button>
      </form>
    </section>

  </main>
</div>

<!-- Scripts -->
<script>
// Tab switching with animation
function switchSection(sectionName) {
  // Hide all sections
  document.querySelectorAll('.owner-section').forEach(section => {
    section.classList.remove('active');
  });
  // Deactivate all tabs
  document.querySelectorAll('.owner-nav-tab').forEach(tab => {
    tab.classList.remove('active');
  });
  
  // Show selected section
  const sectionId = sectionName + '-section';
  const section = document.getElementById(sectionId);
  if (section) {
    section.classList.add('active');
  }
  
  // Activate clicked tab
  event.target.classList.add('active');
}

async function loadDashboard(){
  // Load categories first
  try {
    const cRes = await fetch('api/get_categories.php');
    const cData = await cRes.json();
    if (cData.success && cData.categories.length > 0) {
      const catSelect = document.getElementById('categorySelect');
      catSelect.innerHTML = '<option value="">Select a category...</option>';
      cData.categories.forEach(cat => {
        const opt = document.createElement('option');
        opt.value = cat.id;
        opt.textContent = cat.name;
        catSelect.appendChild(opt);
      });
    }
  } catch (e) {
    console.error('Error loading categories:', e);
  }

  // load restaurants and menu
  try{
    const r = await fetch('owner/get_my_restaurants.php');
    const j = await r.json();
    if (j.success) {
      const restEl = document.getElementById('rest');
      restEl.innerHTML = '';
      const select = document.getElementById('menuRestSelect');
      select.innerHTML = '<option value="">Choose a restaurant...</option>';
      j.restaurants.forEach((rest, idx) => {
        const card = document.createElement('div');
        card.className = 'bg-white rounded-xl shadow-md hover:shadow-xl transition-all duration-300 overflow-hidden border border-gray-100 food-pop hover:scale-105';
        card.style.animationDelay = (idx * 0.1) + 's';
        
        // Restaurant info
        let menuHtml = '';
        if (rest.menu && rest.menu.length > 0) {
          menuHtml = '<div class="bg-gray-50 p-4 border-t border-gray-200"><div class="font-semibold text-gray-700 mb-3 flex items-center gap-2"><i class="fas fa-list text-teal-600"></i> Menu Items (' + rest.menu.length + ')</div>';
          rest.menu.forEach(mi => {
            const statusClass = mi.status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800';
            menuHtml += `
              <div class="bg-white p-3 mb-2 rounded border border-gray-200 flex justify-between items-center gap-3">
                <div class="flex items-center gap-3">
                  ${mi.image ? `<img src="${mi.image}" alt="${mi.name}" class="w-12 h-12 rounded object-cover shadow-sm cursor-pointer hover:opacity-85 transition-opacity" title="Click to change image" onclick="triggerFoodImageUpload(${mi.id})">` : `<div class="w-12 h-12 bg-gray-100 flex items-center justify-center rounded text-lg cursor-pointer hover:bg-gray-200 transition-colors" title="Click to upload image" onclick="triggerFoodImageUpload(${mi.id})">📸</div>` }
                  <div>
                    <div class="font-semibold text-gray-800">${mi.name}</div>
                    <div class="text-teal-600 font-bold">₹${parseFloat(mi.price).toFixed(2)}</div>
                  </div>
                </div>
                <div class="flex items-center gap-2">
                  <span class="px-2 py-1 rounded text-xs font-semibold ${statusClass}">${mi.status}</span>
                  <button class="bg-blue-500 hover:bg-blue-600 text-white px-2 py-1 rounded text-xs transition-colors" onclick="editMenuItem(${mi.id}, '${mi.name}', ${mi.price}, '${mi.status}')">Edit</button>
                  <button class="bg-red-500 hover:bg-red-600 text-white px-2 py-1 rounded text-xs transition-colors" onclick="deleteMenuItem(${mi.id})">Delete</button>
                </div>
              </div>
            `;
          });
          menuHtml += '</div>';
        } else {
          menuHtml = '<div class="bg-gray-50 p-4 border-t border-gray-200"><p class="text-gray-500 italic text-sm">No menu items yet</p></div>';
        }
        
        const imgHtml = rest.image ? 
          `<div class="relative h-48 w-full overflow-hidden bg-gray-100 group">
            <img src="${rest.image}" alt="${rest.name}" class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-black bg-opacity-45 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-200 cursor-pointer" onclick="triggerRestImageUpload(${rest.id})">
              <span class="text-white font-semibold flex items-center gap-2"><i class="fas fa-camera"></i> Change Image</span>
            </div>
          </div>` : 
          `<div class="relative h-48 w-full overflow-hidden bg-gray-100 group">
            <img src="assets/images/restaurant-placeholder.jpg" alt="${rest.name}" class="w-full h-full object-cover opacity-60">
            <div class="absolute inset-0 bg-black bg-opacity-45 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-200 cursor-pointer" onclick="triggerRestImageUpload(${rest.id})">
              <span class="text-white font-semibold flex items-center gap-2"><i class="fas fa-camera"></i> Upload Image</span>
            </div>
          </div>`;
        
        card.innerHTML = `
          ${imgHtml}
          <div class="p-5 border-b border-gray-200 flex justify-between items-start">
            <div>
              <h3 class="text-xl font-bold text-gray-900">${rest.name}</h3>
              <p class="text-gray-600 text-sm flex items-center gap-1"><i class="fas fa-map-marker-alt text-red-500"></i> ${rest.location || 'No location'}</p>
            </div>
            <button class="bg-teal-500 hover:bg-teal-600 text-white px-4 py-2 rounded-lg font-semibold transition-colors flex items-center gap-2" onclick="editRestaurant(${rest.id}, '${rest.name}', '${rest.location || ''}', '${rest.description || ''}')">
              <i class="fas fa-edit"></i> Edit
            </button>
          </div>
          <div class="p-5">
            <p class="text-gray-700">${rest.description || 'No description'}</p>
          </div>
          ${menuHtml}
        `;
        restEl.appendChild(card);

        // populate select for menu add form
        const opt = document.createElement('option');
        opt.value = rest.id;
        opt.innerText = rest.name + ' (ID:' + rest.id + ')';
        select.appendChild(opt);
      });
      
      if (j.restaurants.length === 0) {
        restEl.innerHTML = `
          <div class="col-span-3 bg-white rounded-xl shadow-md p-12 text-center fade-in-up">
            <div class="text-6xl mb-4">🏪</div>
            <h3 class="text-2xl font-bold text-gray-900 mb-2">No Restaurants Yet</h3>
            <p class="text-gray-600 mb-6">Create your first restaurant to get started</p>
            <button class="bg-gradient-to-r from-teal-500 to-cyan-500 hover:shadow-lg text-white px-8 py-3 rounded-lg font-semibold transition-all duration-200 flex items-center gap-2 mx-auto" onclick="switchSection('create')">
              <i class="fas fa-plus"></i> Create Restaurant
            </button>
          </div>
        `;
      }
    }
  }catch(e){console.error('Error loading restaurants:', e);}

  // load orders
  try{
    const ro = await fetch('owner/get_orders.php');
    const jo = await ro.json();
    if (jo.success) {
      const orders = jo.orders || [];
      const el = document.getElementById('orders');
      el.innerHTML = '';
      if (orders.length === 0) {
        el.innerHTML = `
          <div class="col-span-3 bg-white rounded-xl shadow-md p-12 text-center fade-in-up">
            <div class="text-6xl mb-4">📦</div>
            <h3 class="text-2xl font-bold text-gray-900 mb-2">No Orders Yet</h3>
            <p class="text-gray-600">Orders from customers will appear here</p>
          </div>
        `;
      } else {
        orders.forEach((o, idx) => {
          const d = document.createElement('div');
          d.className = 'bg-white rounded-xl shadow-md hover:shadow-lg transition-all duration-300 overflow-hidden border-l-4 border-teal-500 slide-in-left';
          d.style.animationDelay = (idx * 0.05) + 's';
          
          let itemsHtml = '';
          if (o.items && o.items.length > 0) {
            itemsHtml = '<div class="bg-gray-50 p-4 border-t border-gray-200"><div class="font-semibold text-gray-700 mb-3">📋 Items Ordered</div>';
            o.items.forEach(item => {
              itemsHtml += `<div class="flex justify-between text-sm py-1 text-gray-700"><span>${item.name} x${item.quantity}</span><span class="font-semibold">₹${(item.price * item.quantity).toFixed(2)}</span></div>`;
            });
            itemsHtml += '</div>';
          }
          
          d.innerHTML = `
            <div class="p-5 border-b border-gray-200 flex justify-between items-start">
              <div>
                <div class="text-xl font-bold text-gray-900">Order #${o.order_id}</div>
                <div class="text-sm text-gray-500">${new Date(o.created_at || Date.now()).toLocaleString()}</div>
              </div>
              <span class="px-3 py-1 rounded-full text-sm font-semibold ${o.status === 'delivered' ? 'bg-green-100 text-green-800' : o.status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800'}">${o.status}</span>
            </div>
            <div class="p-5 space-y-3">
              <div class="flex justify-between">
                <span class="text-gray-600">Restaurant:</span>
                <span class="font-semibold text-gray-900">${o.restaurant_name}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-600">Customer:</span>
                <span class="font-semibold text-gray-900">${o.user_name || 'Guest'}</span>
              </div>
              <div class="flex justify-between text-lg border-t pt-2">
                <span class="text-gray-600">Total Amount:</span>
                <span class="font-bold text-teal-600">₹${parseFloat(o.total_amount).toFixed(2)}</span>
              </div>
            </div>
            ${itemsHtml}
            <div class="order-actions">
              <button class="owner-btn owner-btn-warning owner-btn-sm" onclick="updateOrderStatus(${o.order_id}, 'pending')">⏳ Pending</button>
              <button class="owner-btn owner-btn-info owner-btn-sm" onclick="updateOrderStatus(${o.order_id}, 'preparing')" style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); color: white; border: none;">👨‍🍳 Preparing</button>
              <button class="owner-btn owner-btn-success owner-btn-sm" onclick="updateOrderStatus(${o.order_id}, 'completed')">✓ Completed</button>
            </div>
          `;
          el.appendChild(d);
        });
      }
    }
  }catch(e){console.error('Error loading orders:', e);}

  // load notifications
  try{
    const rn = await fetch('notifications/get.php');
    const jn = await rn.json();
    if (jn.success) {
      const no = document.getElementById('notifications');
      no.innerHTML = '';
      if (jn.notifications && jn.notifications.length > 0) {
        jn.notifications.forEach((n, idx) => {
          const nd = document.createElement('div');
          nd.className = 'owner-card';
          nd.style.animationDelay = (idx * 0.05) + 's';
          const isNew = !n.is_read;
          nd.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem;">
              <div style="flex: 1;">
                ${isNew ? '<span class="owner-badge owner-badge-info">NEW</span>' : ''}
                <p style="margin-top: 0.5rem; margin-bottom: 0.5rem;">${n.message}</p>
                <small style="color: #9ca3af;">${new Date(n.created_at).toLocaleString()}</small>
              </div>
              ${isNew ? `<button class="owner-btn owner-btn-secondary owner-btn-sm" onclick="markNotificationRead(${n.id})">Mark Read</button>` : ''}
            </div>
          `;
          no.appendChild(nd);
        });
      } else {
        no.innerHTML = `
          <div class="owner-empty-state">
            <div class="owner-empty-state-icon">🔔</div>
            <h3 class="owner-empty-state-title">No Notifications</h3>
            <p class="owner-empty-state-text">You're all caught up!</p>
          </div>
        `;
      }
    }
  }catch(e){console.error('Error loading notifications:', e);}
}

/* ==================== IMAGE UPLOAD HANDLERS ==================== */

// Helper function to validate image
function validateImage(file) {
  const maxSize = 5 * 1024 * 1024; // 5MB
  const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
  const validExtensions = ['.jpg', '.jpeg', '.png', '.webp'];
  
  if (!validTypes.includes(file.type)) {
    alert('❌ Invalid file type. Only JPG, PNG, and WebP are allowed.');
    return false;
  }
  
  const ext = '.' + file.name.split('.').pop().toLowerCase();
  if (!validExtensions.includes(ext)) {
    alert('❌ Invalid file extension. Only .jpg, .jpeg, .png, .webp are allowed.');
    return false;
  }
  
  if (file.size > maxSize) {
    alert('❌ File is too large. Maximum size is 5MB.');
    return false;
  }
  
  return true;
}

// Food image upload handling
document.getElementById('imageUploadDropZone').addEventListener('click', () => {
  document.getElementById('foodImageInput').click();
});

document.getElementById('foodImageInput').addEventListener('change', (e) => {
  const file = e.target.files[0];
  if (file && validateImage(file)) {
    displayImagePreview(file, 'previewImg', 'foodImagePreview', 'selectedFileName');
  } else if (file) {
    e.target.value = ''; // Clear input
  }
});

// Food image drag and drop
document.getElementById('imageUploadDropZone').addEventListener('dragover', (e) => {
  e.preventDefault();
  e.stopPropagation();
  document.getElementById('imageUploadDropZone').style.borderColor = '#14b8a6';
  document.getElementById('imageUploadDropZone').style.backgroundColor = '#f0fdfa';
});

document.getElementById('imageUploadDropZone').addEventListener('dragleave', (e) => {
  e.preventDefault();
  e.stopPropagation();
  document.getElementById('imageUploadDropZone').style.borderColor = '#d1d5db';
  document.getElementById('imageUploadDropZone').style.backgroundColor = '#f9fafb';
});

document.getElementById('imageUploadDropZone').addEventListener('drop', (e) => {
  e.preventDefault();
  e.stopPropagation();
  document.getElementById('imageUploadDropZone').style.borderColor = '#d1d5db';
  document.getElementById('imageUploadDropZone').style.backgroundColor = '#f9fafb';
  
  const files = e.dataTransfer.files;
  if (files.length > 0) {
    const file = files[0];
    if (validateImage(file)) {
      document.getElementById('foodImageInput').files = files;
      displayImagePreview(file, 'previewImg', 'foodImagePreview', 'selectedFileName');
    }
  }
});

document.getElementById('removeImageBtn').addEventListener('click', () => {
  document.getElementById('foodImageInput').value = '';
  document.getElementById('foodImagePreview').classList.add('hidden');
});

// Restaurant image upload handling
document.getElementById('restImageUploadDropZone').addEventListener('click', () => {
  document.getElementById('restImageInput').click();
});

document.getElementById('restImageInput').addEventListener('change', (e) => {
  const file = e.target.files[0];
  if (file && validateImage(file)) {
    displayImagePreview(file, 'restPreviewImg', 'restImagePreview', 'selectedRestFileName');
  } else if (file) {
    e.target.value = ''; // Clear input
  }
});

// Restaurant image drag and drop
document.getElementById('restImageUploadDropZone').addEventListener('dragover', (e) => {
  e.preventDefault();
  e.stopPropagation();
  document.getElementById('restImageUploadDropZone').style.borderColor = '#14b8a6';
  document.getElementById('restImageUploadDropZone').style.backgroundColor = '#f0fdfa';
});

document.getElementById('restImageUploadDropZone').addEventListener('dragleave', (e) => {
  e.preventDefault();
  e.stopPropagation();
  document.getElementById('restImageUploadDropZone').style.borderColor = '#d1d5db';
  document.getElementById('restImageUploadDropZone').style.backgroundColor = '#f9fafb';
});

document.getElementById('restImageUploadDropZone').addEventListener('drop', (e) => {
  e.preventDefault();
  e.stopPropagation();
  document.getElementById('restImageUploadDropZone').style.borderColor = '#d1d5db';
  document.getElementById('restImageUploadDropZone').style.backgroundColor = '#f9fafb';
  
  const files = e.dataTransfer.files;
  if (files.length > 0) {
    const file = files[0];
    if (validateImage(file)) {
      document.getElementById('restImageInput').files = files;
      displayImagePreview(file, 'restPreviewImg', 'restImagePreview', 'selectedRestFileName');
    }
  }
});

document.getElementById('removeRestImageBtn').addEventListener('click', () => {
  document.getElementById('restImageInput').value = '';
  document.getElementById('restImagePreview').classList.add('hidden');
});

// Display image preview
function displayImagePreview(file, imgId, previewContainerId, fileNameId) {
  const reader = new FileReader();
  reader.onload = (e) => {
    document.getElementById(imgId).src = e.target.result;
    document.getElementById(previewContainerId).classList.remove('hidden');
    document.getElementById(fileNameId).textContent = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
  };
  reader.readAsDataURL(file);
}

/* ==================== FORM HANDLERS ==================== */

document.getElementById('createRest').addEventListener('submit', async e=>{
  e.preventDefault();
  
  const formElement = e.target;
  const restImageInput = document.getElementById('restImageInput');
  
  // Show loading state
  const submitBtn = formElement.querySelector('button[type="submit"]');
  const originalText = submitBtn.innerHTML;
  submitBtn.disabled = true;
  submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating...';
  
  try {
    let restaurantId = null;
    
    // First, create restaurant without image
    const formData = new FormData(formElement);
    const data = Object.fromEntries(formData.entries());
    delete data.rest_image; // Remove file from data
    
    const res = await fetch('owner/create_restaurant.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data)
    });
    const result = await res.json();
    
    if (!result.success) {
      alert('❌ Error: ' + (result.error || 'Failed to create'));
      submitBtn.disabled = false;
      submitBtn.innerHTML = originalText;
      return;
    }
    
    restaurantId = result.restaurant_id || result.id;
    
    // If image is selected, upload it
    if (restImageInput.files.length > 0) {
      const imageData = new FormData();
      imageData.append('image', restImageInput.files[0]);
      imageData.append('type', 'restaurant');
      imageData.append('id', restaurantId);
      
      try {
        const imgRes = await fetch('api/upload_image.php', {
          method: 'POST',
          body: imageData
        });
        const imgResult = await imgRes.json();
        if (!imgResult.success) {
          console.warn('⚠️ Image upload failed: ' + imgResult.error);
        }
      } catch (err) {
        console.error('Image upload error:', err);
      }
    }
    
    alert('✅ Restaurant created successfully!');
    formElement.reset();
    document.getElementById('restImagePreview').classList.add('hidden');
    loadDashboard();
    switchSection('restaurants');
    
  } catch(err) {
    alert('❌ Error: ' + err.message);
  } finally {
    submitBtn.disabled = false;
    submitBtn.innerHTML = originalText;
  }
});

// Add menu item handler with image upload
document.getElementById('addMenu').addEventListener('submit', async e=>{
  e.preventDefault();
  
  const formElement = e.target;
  const foodImageInput = document.getElementById('foodImageInput');
  
  // Show loading state
  const submitBtn = formElement.querySelector('button[type="submit"]');
  const originalText = submitBtn.innerHTML;
  submitBtn.disabled = true;
  submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
  
  try {
    const formData = new FormData(formElement);
    const data = Object.fromEntries(formData.entries());
    
    // Validate category
    if (!data.category_id || data.category_id === '') {
      alert('❌ Please select a category for this menu item');
      submitBtn.disabled = false;
      submitBtn.innerHTML = originalText;
      return;
    }
    
    // Convert price to number
    if (data.price) {
      data.price = parseFloat(data.price);
    }
    
    delete data.food_image; // Remove file from data
    
    const res = await fetch('owner/add_menu.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data)
    });
    const result = await res.json();
    
    if (!result.success) {
      alert('❌ Error: ' + (result.error || result.message || 'Failed to add'));
      submitBtn.disabled = false;
      submitBtn.innerHTML = originalText;
      return;
    }
    
    const foodId = result.food_item_id || result.id;
    const restaurantId = data.restaurant_id;
    
    // If image is selected, upload it
    if (foodImageInput.files.length > 0) {
      const imageData = new FormData();
      imageData.append('image', foodImageInput.files[0]);
      imageData.append('type', 'food');
      imageData.append('id', foodId);
      
      try {
        const imgRes = await fetch('api/upload_image.php', {
          method: 'POST',
          body: imageData
        });
        const imgResult = await imgRes.json();
        if (!imgResult.success) {
          console.warn('⚠️ Image upload failed: ' + imgResult.error);
        }
      } catch (err) {
        console.error('Image upload error:', err);
      }
    }
    
    const message = result.message || (result.updated ? 'Menu item updated successfully!' : 'Menu item added successfully!');
    alert('✅ ' + message);
    formElement.reset();
    document.getElementById('foodImagePreview').classList.add('hidden');
    
    // Reset category select
    const catSelect = document.getElementById('categorySelect');
    if (catSelect) catSelect.value = '';
    
    loadDashboard();
    
  } catch(err) {
    alert('❌ Error: ' + err.message);
  } finally {
    submitBtn.disabled = false;
    submitBtn.innerHTML = originalText;
  }
});

// Upload restaurant image dynamically
function triggerRestImageUpload(restaurantId) {
  const input = document.createElement('input');
  input.type = 'file';
  input.accept = 'image/jpeg,image/jpg,image/png,image/webp';
  input.onchange = async (e) => {
    const file = e.target.files[0];
    if (file && validateImage(file)) {
      const imageData = new FormData();
      imageData.append('image', file);
      imageData.append('type', 'restaurant');
      imageData.append('id', restaurantId);
      
      try {
        const imgRes = await fetch('api/upload_image.php', {
          method: 'POST',
          body: imageData
        });
        const imgResult = await imgRes.json();
        if (imgResult.success) {
          alert('✅ Restaurant image updated successfully!');
          loadDashboard();
        } else {
          alert('❌ Failed to upload image: ' + (imgResult.error || 'Unknown error'));
        }
      } catch (err) {
        console.error('Image upload error:', err);
        alert('❌ Error uploading image: ' + err.message);
      }
    }
  };
  input.click();
}

// Upload food image dynamically
function triggerFoodImageUpload(foodItemId) {
  const input = document.createElement('input');
  input.type = 'file';
  input.accept = 'image/jpeg,image/jpg,image/png,image/webp';
  input.onchange = async (e) => {
    const file = e.target.files[0];
    if (file && validateImage(file)) {
      const imageData = new FormData();
      imageData.append('image', file);
      imageData.append('type', 'food');
      imageData.append('id', foodItemId);
      
      try {
        const imgRes = await fetch('api/upload_image.php', {
          method: 'POST',
          body: imageData
        });
        const imgResult = await imgRes.json();
        if (imgResult.success) {
          alert('✅ Food image updated successfully!');
          loadDashboard();
        } else {
          alert('❌ Failed to upload image: ' + (imgResult.error || 'Unknown error'));
        }
      } catch (err) {
        console.error('Image upload error:', err);
        alert('❌ Error uploading image: ' + err.message);
      }
    }
  };
  input.click();
}

// Edit restaurant
async function editRestaurant(id, name, location, description) {
  const newName = prompt('Restaurant name', name);
  if (!newName) return;
  const newLocation = prompt('Location', location);
  const newDesc = prompt('Description', description);
  
  try {
    const res = await fetch('owner/edit_restaurant.php',{
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body:JSON.stringify({restaurant_id:id, name:newName, location:newLocation||'', description:newDesc||''})
    });
    const result = await res.json();
    if (result.success) {
      alert('✅ Restaurant updated!');
      loadDashboard();
    } else {
      alert('❌ Error: ' + (result.error || 'Failed'));
    }
  } catch(err) {
    alert('❌ Error: ' + err.message);
  }
}

// Edit menu item
async function editMenuItem(id, name, price, status) {
  const newName = prompt('Item name', name);
  if (!newName) return;
  const newPrice = prompt('Price', price);
  const newStatus = prompt('Status (active/inactive)', status);
  
  try {
    const res = await fetch('owner/edit_menu_item.php',{
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body:JSON.stringify({food_item_id:id, name:newName, price:newPrice, status:newStatus})
    });
    const result = await res.json();
    if (result.success) {
      alert('✅ Menu item updated!');
      loadDashboard();
    } else {
      alert('❌ Error: ' + (result.error || 'Failed'));
    }
  } catch(err) {
    alert('❌ Error: ' + err.message);
  }
}

// Delete menu item
async function deleteMenuItem(id) {
  if (!confirm('Delete this item?')) return;
  
  try {
    const res = await fetch('owner/delete_menu_item.php',{
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body:JSON.stringify({food_item_id:id})
    });
    const result = await res.json();
    if (result.success) {
      alert('✅ Item deleted!');
      loadDashboard();
    } else {
      alert('❌ Error: ' + (result.error || 'Failed'));
    }
  } catch(err) {
    alert('❌ Error: ' + err.message);
  }
}

// Update order status
async function updateOrderStatus(orderId, status) {
  try {
    const res = await fetch('owner/update_order_status.php',{
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body:JSON.stringify({order_id:orderId, status:status})
    });
    const result = await res.json();
    if (result.success) {
      loadDashboard();
    } else {
      alert('❌ Error: ' + (result.error || 'Failed'));
    }
  } catch(err) {
    alert('❌ Error: ' + err.message);
  }
}

// Mark notification as read
async function markNotificationRead(id) {
  try {
    await fetch('notifications/mark_read.php',{
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body:JSON.stringify({notification_id:id})
    });
    loadDashboard();
  } catch(err) {
    console.error(err);
  }
}

// Mark all as read
document.getElementById('markAll').addEventListener('click', async () => {
  try {
    await fetch('notifications/mark_read.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({})});
    loadDashboard();
  } catch(err) {
    console.error(err);
  }
});

// Initial load
loadDashboard();
</script>

</body>
</html>
